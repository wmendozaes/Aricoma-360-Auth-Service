<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\CreateRoleRequest;
use App\Http\Requests\Api\V1\Admin\ReplaceRolePermissionsRequest;
use App\Http\Requests\Api\V1\Admin\UpdateRoleRequest;
use App\Models\AuthAuditLog;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;

class RoleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $roles = Role::query()
            ->with(['permissions' => fn ($query) => $query
                ->where('permissions.is_active', true)
                ->orderBy('permissions.code')
                ->select(['permissions.id', 'permissions.code', 'permissions.name'])])
            ->orderBy('code')
            ->get()
            ->map(fn (Role $role): array => [
                ...$role->only(['id', 'code', 'name', 'description', 'is_system', 'is_active']),
                'permissions' => $role->permissions
                    ->map(fn (Permission $permission): array => $permission->only(['id', 'code', 'name']))
                    ->values()
                    ->all(),
            ])
            ->all();

        return $this->success($request, 'Roles consultados.', $roles);
    }

    public function store(CreateRoleRequest $request): JsonResponse
    {
        $actorUserId = $this->actorUserId($request);
        $role = DB::transaction(function () use ($actorUserId, $request): Role {
            $role = Role::query()->create($request->validated() + [
                'is_system' => false,
                'is_active' => true,
            ]);

            $this->audit(
                $request,
                $actorUserId,
                $role,
                'role.create',
                null,
                $role->only(['code', 'name', 'description', 'is_active']),
            );

            return $role;
        }, attempts: 3);

        return $this->success(
            $request,
            'Rol creado.',
            $this->roleData($role),
            201,
        );
    }

    public function update(UpdateRoleRequest $request, string $role): JsonResponse
    {
        $actorUserId = $this->actorUserId($request);
        $result = DB::transaction(function () use ($actorUserId, $request, $role): Role|array|null {
            $subject = Role::query()->lockForUpdate()->find($role);

            if ($subject === null) {
                return null;
            }

            if ($subject->is_system) {
                return ['conflict' => 'Los roles de sistema no se pueden modificar.'];
            }

            $oldValues = $subject->only(['name', 'description']);
            $subject->fill($request->validated());
            $newValues = $subject->only(['name', 'description']);

            if ($oldValues !== $newValues) {
                $subject->saveOrFail();
                $this->audit(
                    $request,
                    $actorUserId,
                    $subject,
                    'role.update',
                    $oldValues,
                    $newValues,
                );
            }

            return $subject;
        }, attempts: 3);

        if ($result === null) {
            return $this->failure($request, 404, 'No se encontró el rol.', [
                'role' => ['El rol solicitado no existe.'],
            ]);
        }

        if (is_array($result)) {
            return $this->failure($request, 409, $result['conflict'], [
                'role' => [$result['conflict']],
            ]);
        }

        return $this->success($request, 'Rol actualizado.', $this->roleData($result));
    }

    public function replacePermissions(
        ReplaceRolePermissionsRequest $request,
        string $role,
    ): JsonResponse {
        $actorUserId = $this->actorUserId($request);
        $permissionIds = array_values(array_unique(array_map(
            'intval',
            $request->validated('permission_ids'),
        )));
        sort($permissionIds);

        $result = DB::transaction(function () use (
            $actorUserId,
            $permissionIds,
            $request,
            $role,
        ): Role|array|null {
            $subject = Role::query()->lockForUpdate()->find($role);

            if ($subject === null) {
                return null;
            }

            if ($subject->is_system) {
                return ['conflict' => 'Los roles de sistema no se pueden modificar.'];
            }

            $oldPermissionIds = $subject->permissions()
                ->orderBy('permissions.id')
                ->pluck('permissions.id')
                ->map(static fn ($id): int => (int) $id)
                ->all();
            sort($oldPermissionIds);

            if ($oldPermissionIds !== $permissionIds) {
                $subject->permissions()->sync($permissionIds);
                $this->audit(
                    $request,
                    $actorUserId,
                    $subject,
                    'role.permissions.replace',
                    ['permission_ids' => $oldPermissionIds],
                    ['permission_ids' => $permissionIds],
                );
            }

            return $subject->load('permissions');
        }, attempts: 3);

        if ($result === null) {
            return $this->failure($request, 404, 'No se encontró el rol.', [
                'role' => ['El rol solicitado no existe.'],
            ]);
        }

        if (is_array($result)) {
            return $this->failure($request, 409, $result['conflict'], [
                'role' => [$result['conflict']],
            ]);
        }

        return $this->success($request, 'Permisos del rol reemplazados.', [
            'role_id' => $result->getKey(),
            'permission_ids' => $result->permissions
                ->pluck('id')
                ->map(static fn ($id): int => (int) $id)
                ->sort()
                ->values()
                ->all(),
        ]);
    }

    private function roleData(Role $role): array
    {
        return [
            ...$role->only(['id', 'code', 'name', 'description', 'is_system', 'is_active']),
            'permissions' => $role->permissions()
                ->where('permissions.is_active', true)
                ->orderBy('permissions.code')
                ->get(['permissions.id', 'permissions.code', 'permissions.name'])
                ->map(fn (Permission $permission): array => $permission->only(['id', 'code', 'name']))
                ->values()
                ->all(),
        ];
    }

    private function actorUserId(Request $request): int
    {
        $actorUserId = $request->attributes->get('auth_user_id');

        if (! is_int($actorUserId)) {
            throw new LogicException('The Auth token middleware did not attach an authenticated user.');
        }

        return $actorUserId;
    }

    private function audit(
        Request $request,
        int $actorUserId,
        Role $role,
        string $action,
        ?array $oldValues,
        array $newValues,
    ): void {
        AuthAuditLog::query()->create([
            'event_uuid' => (string) Str::uuid(),
            'actor_user_id' => $actorUserId,
            'subject_type' => 'role',
            'subject_id' => (string) $role->getKey(),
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

    private function success(Request $request, string $message, mixed $data, int $status = 200): JsonResponse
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
