<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Auth\LoginRequest;
use App\Models\LoginAttempt;
use App\Models\User;
use App\Models\UserSession;
use App\Services\Auth\JwtTokenService;
use App\Services\Auth\RefreshTokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use RuntimeException;

class LoginController extends Controller
{
    private static ?string $dummyPasswordHash = null;

    public function __invoke(
        LoginRequest $request,
        JwtTokenService $tokens,
        RefreshTokenService $refreshTokens,
    ): JsonResponse {
        $credentials = $request->validated();
        $email = Str::lower(trim($credentials['email']));
        $password = $credentials['password'];
        $key = $this->failureKey($email, $request->ip());
        $maxFailures = (int) config('auth_tokens.login.max_failures');
        $failureWindow = (int) config('auth_tokens.login.failure_window_seconds');

        if ($maxFailures < 1 || $failureWindow < 1) {
            throw new RuntimeException('The login failure policy is misconfigured.');
        }

        if (RateLimiter::tooManyAttempts($key, $maxFailures)) {
            $this->recordAttempt($request, $email, null, false);
            $retryAfter = max(1, RateLimiter::availableIn($key));

            return $this->failure($request, 429, 'Credenciales inválidas o acceso temporalmente bloqueado.')
                ->header('Retry-After', (string) $retryAfter);
        }

        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->first();

        $passwordMatches = Hash::check(
            $password,
            $user?->getAuthPassword() ?? (self::$dummyPasswordHash ??= Hash::make(Str::random(64))),
        );

        if ($user === null || ! $passwordMatches || ! $user->is_active) {
            $this->recordAttempt($request, $email, $user, false);
            RateLimiter::hit($key, $failureWindow);

            return $this->failure($request, 401, 'Credenciales inválidas.');
        }

        $now = now();
        $expiresAt = $now->copy()->addSeconds((int) config('auth_tokens.access_ttl_seconds'));

        $response = DB::transaction(function () use (
            $email,
            $expiresAt,
            $now,
            $refreshTokens,
            $request,
            $tokens,
            $user,
        ): JsonResponse {
            $session = UserSession::query()->create([
                'id' => (string) Str::uuid(),
                'user_id' => $user->getKey(),
                'started_at' => $now,
                'last_activity_at' => $now,
                'access_expires_at' => $expiresAt,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            $user->forceFill(['last_login_at' => $now])->saveOrFail();

            $this->recordAttempt($request, $email, $user, true);

            $token = $tokens->issue(
                $user,
                $session,
                $now->getTimestamp(),
                $expiresAt->getTimestamp(),
            );

            $refreshCookies = $refreshTokens->issueInitial($user, $session, $request);
            $response = response()->json([
                'success' => true,
                'message' => 'Autenticación correcta',
                'data' => [
                    'access_token' => $token,
                    'token_type' => 'Bearer',
                    'expires_in' => (int) config('auth_tokens.access_ttl_seconds'),
                    'user' => [
                        'id' => $user->getKey(),
                        'name' => $user->name,
                        'email' => $user->email,
                    ],
                    'session' => [
                        'id' => $session->getKey(),
                        'expires_at' => $expiresAt->toISOString(),
                    ],
                ],
                'meta' => [
                    'request_id' => $request->attributes->get('request_id'),
                ],
            ]);

            foreach ($refreshCookies as $cookie) {
                $response->withCookie($cookie);
            }

            return $response;
        });

        RateLimiter::clear($key);

        return $response;
    }

    private function failureKey(string $email, ?string $ipAddress): string
    {
        $fingerprint = hash_hmac(
            'sha256',
            $email."\0".($ipAddress ?? 'unknown'),
            (string) config('app.key'),
        );

        return 'auth-login-failure:'.$fingerprint;
    }

    private function recordAttempt(LoginRequest $request, string $email, ?User $user, bool $succeeded): void
    {
        LoginAttempt::query()->create([
            'user_id' => $user?->getKey(),
            'email_hash' => hash_hmac('sha256', $email, (string) config('app.key')),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'succeeded' => $succeeded,
            'attempted_at' => now(),
        ]);
    }

    private function failure(LoginRequest $request, int $status, string $message): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'No fue posible iniciar sesión.',
            'errors' => [
                'credentials' => [$message],
            ],
            'meta' => [
                'request_id' => $request->attributes->get('request_id'),
            ],
        ], $status);
    }
}
