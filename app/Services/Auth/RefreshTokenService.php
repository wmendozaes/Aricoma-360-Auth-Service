<?php

namespace App\Services\Auth;

use App\Models\RefreshToken;
use App\Models\User;
use App\Models\UserSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\Cookie as SymfonyCookie;

class RefreshTokenService
{
    public function issueInitial(User $user, UserSession $session, Request $request): array
    {
        $familyId = (string) Str::uuid();

        return DB::transaction(function () use ($familyId, $request, $session, $user): array {
            $token = Str::random(64);
            $csrfToken = Str::random(48);
            $now = now();

            RefreshToken::query()->create([
                'id' => (string) Str::uuid(),
                'user_id' => $user->getKey(),
                'session_id' => $session->getKey(),
                'family_id' => $familyId,
                'token_hash' => $this->tokenHash($token),
                'csrf_hash' => $this->tokenHash($csrfToken),
                'expires_at' => $now->copy()->addDays($this->refreshTtlDays()),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return $this->cookies($token, $csrfToken);
        });
    }

    public function rotate(Request $request, JwtTokenService $tokens): array
    {
        $refreshToken = $request->cookie('aricoma_refresh_token');
        $csrfToken = $request->header('X-CSRF-Token');

        if (! is_string($refreshToken) || $refreshToken === ''
            || ! is_string($csrfToken) || $csrfToken === '') {
            throw new RuntimeException('Invalid refresh credentials.');
        }

        $result = DB::transaction(function () use ($csrfToken, $refreshToken, $request, $tokens): array {
            $current = RefreshToken::query()
                ->with(['user', 'session'])
                ->where('token_hash', $this->tokenHash($refreshToken))
                ->lockForUpdate()
                ->first();

            if ($current === null) {
                return ['reuse_detected' => true];
            }

            if ($current->expires_at->isPast()
                || $current->consumed_at !== null
                || $current->revoked_at !== null
                || $current->session->revoked_at !== null
                || ! $current->user->is_active) {
                $this->revokeFamily($current->family_id);

                return ['reuse_detected' => true];
            }

            if (! hash_equals($current->csrf_hash, $this->tokenHash($csrfToken))) {
                $this->revokeFamily($current->family_id);

                return ['reuse_detected' => true];
            }

            $now = now();
            $expiresAt = $now->copy()->addSeconds((int) config('auth_tokens.access_ttl_seconds'));
            $nextToken = Str::random(64);
            $nextCsrfToken = Str::random(48);
            $replacementId = (string) Str::uuid();

            $current->forceFill([
                'consumed_at' => $now,
                'replacement_id' => $replacementId,
            ])->saveOrFail();

            RefreshToken::query()->create([
                'id' => $replacementId,
                'user_id' => $current->user_id,
                'session_id' => $current->session_id,
                'family_id' => $current->family_id,
                'token_hash' => $this->tokenHash($nextToken),
                'csrf_hash' => $this->tokenHash($nextCsrfToken),
                'expires_at' => $now->copy()->addDays($this->refreshTtlDays()),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            $current->session->forceFill([
                'last_activity_at' => $now,
                'access_expires_at' => $expiresAt,
            ])->saveOrFail();

            $accessToken = $tokens->issue(
                $current->user,
                $current->session,
                $now->getTimestamp(),
                $expiresAt->getTimestamp(),
            );

            return [
                'access_token' => $accessToken,
                'expires_in' => (int) config('auth_tokens.access_ttl_seconds'),
                'session' => $current->session,
                'cookies' => $this->cookies($nextToken, $nextCsrfToken),
            ];
        });

        if (($result['reuse_detected'] ?? false) === true) {
            throw new RuntimeException('Refresh token expired, revoked, or reused.');
        }

        return $result;
    }

    public function revokeCurrent(Request $request): bool
    {
        $refreshToken = $request->cookie('aricoma_refresh_token');
        $csrfToken = $request->header('X-CSRF-Token');

        if (! is_string($refreshToken) || ! is_string($csrfToken)) {
            return false;
        }

        return DB::transaction(function () use ($csrfToken, $refreshToken): bool {
            $current = RefreshToken::query()
                ->with('session')
                ->where('token_hash', $this->tokenHash($refreshToken))
                ->lockForUpdate()
                ->first();

            if ($current === null
                || ! hash_equals($current->csrf_hash, $this->tokenHash($csrfToken))) {
                return false;
            }

            $this->revokeFamily($current->family_id);

            return true;
        });
    }

    public function revokeAll(Request $request): bool
    {
        $refreshToken = $request->cookie('aricoma_refresh_token');
        $csrfToken = $request->header('X-CSRF-Token');

        if (! is_string($refreshToken) || ! is_string($csrfToken)) {
            return false;
        }

        return DB::transaction(function () use ($csrfToken, $refreshToken): bool {
            $current = RefreshToken::query()
                ->with('session')
                ->where('token_hash', $this->tokenHash($refreshToken))
                ->lockForUpdate()
                ->first();

            if ($current === null
                || ! hash_equals($current->csrf_hash, $this->tokenHash($csrfToken))) {
                return false;
            }

            RefreshToken::query()
                ->where('user_id', $current->user_id)
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);

            UserSession::query()
                ->where('user_id', $current->user_id)
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);

            return true;
        });
    }

    /**
     * @return list<SymfonyCookie>
     */
    public function clearCookies(): array
    {
        return [
            Cookie::forget('aricoma_refresh_token', '/', null),
            Cookie::forget('aricoma_refresh_csrf', '/', null),
        ];
    }

    /**
     * @return list<SymfonyCookie>
     */
    private function cookies(string $refreshToken, string $csrfToken): array
    {
        $minutes = $this->refreshTtlDays() * 24 * 60;
        $secure = (bool) config('auth_tokens.cookie_secure');

        return [
            Cookie::make(
                'aricoma_refresh_token',
                $refreshToken,
                $minutes,
                '/',
                null,
                $secure,
                true,
                false,
                'lax',
            ),
            Cookie::make(
                'aricoma_refresh_csrf',
                $csrfToken,
                $minutes,
                '/',
                null,
                $secure,
                false,
                false,
                'lax',
            ),
        ];
    }

    private function revokeFamily(string $familyId): void
    {
        $now = now();

        RefreshToken::query()
            ->where('family_id', $familyId)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => $now]);

        $sessionIds = RefreshToken::query()
            ->where('family_id', $familyId)
            ->distinct()
            ->pluck('session_id');

        if ($sessionIds->isNotEmpty()) {
            UserSession::query()
                ->whereKey($sessionIds)
                ->whereNull('revoked_at')
                ->update(['revoked_at' => $now]);
        }
    }

    private function refreshTtlDays(): int
    {
        $days = (int) config('auth_tokens.refresh_ttl_days');

        if ($days < 1) {
            throw new RuntimeException('The refresh-token lifetime is misconfigured.');
        }

        return $days;
    }

    private function tokenHash(string $token): string
    {
        return hash_hmac('sha256', $token, (string) config('app.key'));
    }
}
