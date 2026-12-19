<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Auth\ChangeOwnPasswordRequest;
use App\Models\AuthAuditLog;
use App\Models\RefreshToken;
use App\Models\User;
use App\Models\UserSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use LogicException;
use stdClass;

class OwnPasswordController extends Controller
{
    public function __invoke(ChangeOwnPasswordRequest $request): JsonResponse
    {
        $userId = $request->attributes->get('auth_user_id');
        $claims = $request->attributes->get('auth_claims');
        $sessionId = $claims instanceof stdClass ? ($claims->sid ?? null) : null;
        if (! is_int($userId) || ! is_string($sessionId) || $sessionId === '') {
            throw new LogicException('The Auth token middleware did not attach the authenticated session.');
        }

        $validated = $request->validated();
        $changed = DB::transaction(function () use ($request, $userId, $sessionId, $validated): bool {
            $user = User::query()->lockForUpdate()->find($userId);
            if ($user === null) return false;

            if (! Hash::check($validated['current_password'], $user->getAuthPassword())) {
                return false;
            }

            $user->password = $validated['password'];
            $user->saveOrFail();

            $now = now();
            RefreshToken::query()->where('user_id', $userId)->where('session_id', '<>', $sessionId)->whereNull('revoked_at')->update(['revoked_at' => $now]);
            UserSession::query()->where('user_id', $userId)->where('id', '<>', $sessionId)->whereNull('revoked_at')->update(['revoked_at' => $now]);

            AuthAuditLog::query()->create([
                'event_uuid' => (string) Str::uuid(),
                'actor_user_id' => $userId,
                'subject_user_id' => $userId,
                'subject_type' => 'user',
                'subject_id' => (string) $userId,
                'action' => 'user.password.change',
                'old_values' => null,
                'new_values' => ['password_changed' => true],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'request_id' => $request->attributes->get('request_id'),
            ]);

            return true;
        }, attempts: 3);

        if (! $changed) {
            return response()->json([
                'success' => false,
                'message' => 'La contraseña actual no es correcta.',
                'errors' => ['current_password' => ['La contraseña actual no es correcta.']],
                'meta' => ['request_id' => $request->attributes->get('request_id')],
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Contraseña actualizada. Las demás sesiones se cerraron.',
            'data' => ['password_changed' => true],
            'meta' => ['request_id' => $request->attributes->get('request_id')],
        ]);
    }
}
