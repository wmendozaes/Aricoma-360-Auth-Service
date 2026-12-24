<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\CreateUserRequest;
use App\Http\Requests\Api\V1\Admin\ListUsersRequest;
use App\Http\Requests\Api\V1\Admin\ResetUserPasswordRequest;
use App\Http\Requests\Api\V1\Admin\UpdateUserRequest;
use App\Models\AuthAuditLog;
use App\Models\RefreshToken;
use App\Models\Role;
use App\Models\User;
use App\Models\UserSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;

class UserController extends Controller
{
    public function index(ListUsersRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $query = User::query()
            ->select(['id', 'name', 'email', 'is_active', 'created_at'])
            ->orderBy('id');

        if (is_array($validated['ids'] ?? null) && $validated['ids'] !== []) {
            $query->whereIn('id', $validated['ids']);
        }

        if (is_string($validated['search'] ?? null) && $validated['search'] !== '') {
            $search = $validated['search'];
            $query->where(function ($query) use ($search): void {
                $query->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%');
            });
        }

        foreach (['name', 'email'] as $field) {
            $value = trim((string) ($validated[$field] ?? ''));
            if ($value !== '') {
                $query->where($field, 'like', '%'.$value.'%');
            }
        }

        if (array_key_exists('is_active', $validated) && $validated['is_active'] !== null) {
            $activeValue = $validated['is_active'];
            if (is_string($activeValue)) {
                $activeValue = in_array(strtolower(trim($activeValue)), ['active', 'true', '1'], true);
            }
            $query->where('is_active', $activeValue);
        }

        $users = $query->paginate($request->integer('per_page', 10));

        return response()->json([
            'success' => true,
            'message' => 'Usuarios consultados.',
            'data' => [
                'items' => $users->items(),
                'pagination' => [
                    'current_page' => $users->currentPage(),
                    'last_page' => $users->lastPage(),
                    'per_page' => $users->perPage(),
                    'total' => $users->total(),
                ],
            ],
            'meta' => [
                'request_id' => $request->attributes->get('request_id'),
            ],
        ]);
    }

    public function store(CreateUserRequest $request): JsonResponse
    {
        $actorUserId = $request->attributes->get('auth_user_id');

        if (! is_int($actorUserId)) {
            throw new LogicException('The Auth token middleware did not attach an authenticated user.');
        }

        $validated = $request->safe()->only(['name', 'email', 'password']);

        $user = DB::transaction(function () use ($actorUserId, $request, $validated): User {
            $user = User::query()->create($validated + ['is_active' => true]);

            AuthAuditLog::query()->create([
                'event_uuid' => (string) Str::uuid(),
                'actor_user_id' => $actorUserId,
                'subject_user_id' => $user->getKey(),
                'action' => 'user.create',
                'old_values' => null,
                'new_values' => $user->only(['name', 'email', 'is_active']),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'request_id' => $request->attributes->get('request_id'),
            ]);

            return $user;
        }, attempts: 3);

        return response()->json([
            'success' => true,
            'message' => 'Usuario creado.',
            'data' => $user->only(['id', 'name', 'email', 'is_active', 'created_at']),
            'meta' => [
                'request_id' => $request->attributes->get('request_id'),
            ],
        ], 201);
    }

    public function update(UpdateUserRequest $request, string $user): JsonResponse
    {
        $actorUserId = $this->actorUserId($request);
        $validated = $request->validated();

        $subject = DB::transaction(function () use ($actorUserId, $request, $user, $validated): ?User {
            $subject = User::query()->lockForUpdate()->find($user);

            if ($subject === null) {
                return null;
            }

            $oldValues = $subject->only(['name', 'email']);
            $subject->fill($validated);
            $newValues = $subject->only(['name', 'email']);

            if ($oldValues !== $newValues) {
                $subject->saveOrFail();
                $this->audit(
                    $request,
                    $actorUserId,
                    $subject,
                    'user.update',
                    $oldValues,
                    $newValues,
                );
            }

            return $subject;
        }, attempts: 3);

        if ($subject === null) {
            return $this->failure($request, 404, 'No se encontró el usuario.', [
                'user' => ['El usuario solicitado no existe.'],
            ]);
        }

        return $this->success(
            $request,
            'Usuario actualizado.',
            $subject->only(['id', 'name', 'email', 'is_active', 'created_at']),
        );
    }

    public function activate(Request $request, string $user): JsonResponse
    {
        return $this->changeStatus($request, $user, true);
    }

    public function resetPassword(ResetUserPasswordRequest $request, string $user): JsonResponse
    {
        $actorUserId = $this->actorUserId($request);
        $password = $request->validated('password');

        $subject = DB::transaction(function () use ($actorUserId, $password, $request, $user): ?User {
            $subject = User::query()->lockForUpdate()->find($user);
            if ($subject === null) return null;

            $subject->password = $password;
            $subject->saveOrFail();
            $now = now();
            RefreshToken::query()->where('user_id', $subject->getKey())->whereNull('revoked_at')->update(['revoked_at' => $now]);
            UserSession::query()->where('user_id', $subject->getKey())->whereNull('revoked_at')->update(['revoked_at' => $now]);
            $this->audit($request, $actorUserId, $subject, 'user.password.reset', null, ['password_reset' => true]);

            return $subject;
        }, attempts: 3);

        if ($subject === null) {
            return $this->failure($request, 404, 'No se encontró el usuario.', ['user' => ['El usuario solicitado no existe.']]);
        }

        return $this->success($request, 'Contraseña restablecida. Se cerraron las sesiones existentes.', $subject->only(['id', 'name', 'email']));
    }

    public function deactivate(Request $request, string $user): JsonResponse
    {
        return $this->changeStatus($request, $user, false);
    }

    private function changeStatus(Request $request, string $user, bool $isActive): JsonResponse
    {
        $actorUserId = $this->actorUserId($request);

        $subject = DB::transaction(function () use ($actorUserId, $isActive, $request, $user): User|array|null {
            if (! $isActive) {
                Role::query()->where('code', 'SUPER_ADMIN')->lockForUpdate()->first();
            }

            $subject = User::query()->lockForUpdate()->find($user);

            if ($subject === null) {
                return null;
            }

            if (! $isActive && $subject->is_active) {
                if ($actorUserId === $subject->getKey()) {
                    return ['conflict' => 'No puedes desactivar tu propia cuenta.'];
                }

                $isSuperAdmin = $subject->roles()
                    ->where('roles.code', 'SUPER_ADMIN')
                    ->where('roles.is_active', true)
                    ->exists();
                $activeSuperAdminCount = User::query()
                    ->where('is_active', true)
                    ->whereHas('roles', function ($query): void {
                        $query->where('roles.code', 'SUPER_ADMIN')
                            ->where('roles.is_active', true);
                    })
                    ->count();

                if ($isSuperAdmin && $activeSuperAdminCount <= 1) {
                    return ['conflict' => 'No se puede desactivar al último SUPER_ADMIN activo.'];
                }
            }

            if ($subject->is_active !== $isActive) {
                $oldValues = ['is_active' => $subject->is_active];
                $subject->is_active = $isActive;
                $subject->saveOrFail();

                if (! $isActive) {
                    $now = now();
                    RefreshToken::query()
                        ->where('user_id', $subject->getKey())
                        ->whereNull('revoked_at')
                        ->update(['revoked_at' => $now]);
                    UserSession::query()
                        ->where('user_id', $subject->getKey())
                        ->whereNull('revoked_at')
                        ->update(['revoked_at' => $now]);
                }

                $this->audit(
                    $request,
                    $actorUserId,
                    $subject,
                    $isActive ? 'user.activate' : 'user.deactivate',
                    $oldValues,
                    ['is_active' => $isActive],
                );
            }

            return $subject;
        }, attempts: 3);

        if ($subject === null) {
            return $this->failure($request, 404, 'No se encontró el usuario.', [
                'user' => ['El usuario solicitado no existe.'],
            ]);
        }

        if (is_array($subject)) {
            return $this->failure($request, 409, $subject['conflict'], [
                'user' => [$subject['conflict']],
            ]);
        }

        return $this->success(
            $request,
            $isActive ? 'Usuario activado.' : 'Usuario desactivado.',
            $subject->only(['id', 'name', 'email', 'is_active', 'created_at']),
        );
    }

    private function actorUserId(Request $request): int
    {
        $actorUserId = $request->attributes->get('auth_user_id');

        if (! is_int($actorUserId)) {
            throw new LogicException('The Auth token middleware did not attach an authenticated user.');
        }

        return $actorUserId;
    }

    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>  $newValues
     */
    private function audit(
        Request $request,
        int $actorUserId,
        User $subject,
        string $action,
        ?array $oldValues,
        array $newValues,
    ): void {
        AuthAuditLog::query()->create([
            'event_uuid' => (string) Str::uuid(),
            'actor_user_id' => $actorUserId,
            'subject_user_id' => $subject->getKey(),
            'subject_type' => 'user',
            'subject_id' => (string) $subject->getKey(),
            'action' => $action,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'request_id' => $request->attributes->get('request_id'),
        ]);
    }

    /**
     * @param  array<string, list<string>>  $errors
     */
    private function failure(Request $request, int $status, string $message, array $errors): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'errors' => $errors,
            'meta' => [
                'request_id' => $request->attributes->get('request_id'),
            ],
        ], $status);
    }

    private function success(Request $request, string $message, array $data, int $status = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'meta' => [
                'request_id' => $request->attributes->get('request_id'),
            ],
        ], $status);
    }
}
