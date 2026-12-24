<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\CreateRoleRequest;
use App\Http\Requests\Api\V1\Admin\ListRolesRequest;
use App\Http\Requests\Api\V1\Admin\ReplaceRolePermissionsRequest;
use App\Http\Requests\Api\V1\Admin\UpdateRoleRequest;
use App\Models\AuthAuditLog;
use App\Models\Permission;
use App\Models\RefreshToken;
use App\Models\Role;
use App\Models\UserSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;
use stdClass;

class RoleController extends Controller
{
    public function index(ListRolesRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $query = Role::query()
            ->select(['id', 'code', 'name', 'description', 'is_system', 'is_active'])
            ->withCount(['permissions' => fn ($permissions) => $permissions->where('permissions.is_active', true)]);

        foreach (['code', 'name'] as $field) {
            $value = trim((string) ($validated[$field] ?? ''));
            if ($value !== '') {
                $query->where($field, 'like', '%'.$value.'%');
            }
        }

        foreach (['is_system', 'is_active'] as $field) {
            if (array_key_exists($field, $validated) && $validated[$field] !== null) {
                $query->where($field, $validated[$field]);
            }
        }

        $sortFields = [
            'code' => 'code',
            'name' => 'name',
            'is_system' => 'is_system',
            'is_active' => 'is_active',
            'permissions_count' => 'permissions_count',
        ];
        foreach ($validated['sort'] ?? ['code:asc'] as $sort) {
            [$field, $direction] = array_pad(explode(':', $sort, 2), 2, 'asc');
            if (isset($sortFields[$field])) {
                $query->orderBy($sortFields[$field], $direction);
            }
        }
        $query->orderBy('id');

        $roles = $query->paginate($request->integer('per_page', 10));

        return $this->success($request, 'Roles consultados.', [
            'items' => $roles->items(),
            'pagination' => [
                'current_page' => $roles->currentPage(),
                'last_page' => $roles->lastPage(),
                'per_page' => $roles->perPage(),
                'total' => $roles->total(),
            ],
        ]);
    }

    public function activate(Request $request, string $role): JsonResponse
    {
        return $this->changeStatus($request, $role, true);
    }

    public function deactivate(Request $request, string $role): JsonResponse
    {
        return $this->changeStatus($request, $role, false);
    }

    public function permissions(Request $request, string $role): JsonResponse
    {
        $subject = Role::query()
            ->with(['permissions' => fn ($query) => $query
                ->where('permissions.is_active', true)
                ->orderBy('permissions.module')
                ->orderBy('permissions.code')
                ->select(['permissions.id', 'permissions.module', 'permissions.code', 'permissions.name', 'permissions.description'])])
            ->find($role);

        if ($subject === null) {
            return $this->failure($request, 404, 'No se encontró el rol.', ['role' => ['El rol solicitado no existe.']]);
        }

        $permissions = $subject->permissions
            ->map(fn (Permission $permission): array => $permission->only(['id', 'module', 'code', 'name', 'description']))
            ->values();

        return $this->success($request, 'Permisos del rol consultados.', [
            'role_id' => $subject->getKey(),
            'permissions' => $permissions->all(),
            'permission_ids' => $permissions->pluck('id')->map(static fn ($id): int => (int) $id)->all(),
        ]);
    }

    private function changeStatus(Request $request, string $role, bool $isActive): JsonResponse
    {
        $actorUserId = $this->actorUserId($request);
        $result = DB::transaction(function () use ($actorUserId, $isActive, $request, $role): Role|array|null {
            $subject = Role::query()->lockForUpdate()->find($role);
            if ($subject === null) {
                return null;
            }

            if ($subject->is_system) {
                return ['conflict' => 'Los roles de sistema no se pueden activar ni bloquear desde este módulo.'];
            }

            if ($subject->is_active !== $isActive) {
                $oldValues = ['is_active' => $subject->is_active];
                $subject->is_active = $isActive;
                $subject->saveOrFail();
                if (! $isActive) {
                    $userIds = DB::table('user_roles')->where('role_id', $subject->getKey())->distinct()->pluck('user_id');
                    $now = now();
                    RefreshToken::query()->whereIn('user_id', $userIds)->whereNull('revoked_at')->update(['revoked_at' => $now]);
                    UserSession::query()->whereIn('user_id', $userIds)->whereNull('revoked_at')->update(['revoked_at' => $now]);
                }
                $this->audit(
                    $request,
                    $actorUserId,
                    $subject,
                    $isActive ? 'role.activate' : 'role.deactivate',
                    $oldValues,
                    ['is_active' => $isActive],
                );
            }

            return $subject;
        }, attempts: 3);

        if ($result === null) {
            return $this->failure($request, 404, 'No se encontró el rol.', ['role' => ['El rol solicitado no existe.']]);
        }
        if (is_array($result)) {
            return $this->failure($request, 409, $result['conflict'], ['role' => [$result['conflict']]]);
        }

        return $this->success($request, $isActive ? 'Rol activado.' : 'Rol bloqueado.', $result->only([
            'id', 'code', 'name', 'description', 'is_system', 'is_active',
        ]));
    }

    public function options(Request $request): JsonResponse
    {
        $roles = Role::query()
            ->select(['id', 'code', 'name', 'is_system', 'is_active'])
            ->orderBy('code')
            ->get()
            ->toArray();

        return $this->success($request, 'Opciones de roles consultadas.', $roles);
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

            if ($this->isSuperAdminRole($subject) && ! $this->canManageSuperAdmin($request, $actorUserId)) {
                return ['conflict' => 'Solo super_admin puede modificar este rol.'];
            }

            if ($subject->is_system && ! $this->isSuperAdminRole($subject)) {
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

            if ($this->isSuperAdminRole($subject) && ! $this->canManageSuperAdmin($request, $actorUserId)) {
                return ['conflict' => 'Solo super_admin puede modificar este rol.'];
            }

            if ($subject->code === 'auditor') {
                $requestedCodes = Permission::query()
                    ->whereIn('id', $permissionIds)
                    ->pluck('code');

                if ($requestedCodes->contains(fn (string $code): bool => ! $this->isReadOnlyPermission($code))) {
                    return ['conflict' => 'El rol auditor solo puede recibir permisos de consulta.'];
                }
            }

            if ($subject->is_system && ! $this->isSuperAdminRole($subject)) {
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
                $userIds = DB::table('user_roles')->where('role_id', $subject->getKey())->distinct()->pluck('user_id');
                $now = now();
                RefreshToken::query()->whereIn('user_id', $userIds)->whereNull('revoked_at')->update(['revoked_at' => $now]);
                UserSession::query()->whereIn('user_id', $userIds)->whereNull('revoked_at')->update(['revoked_at' => $now]);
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

    private function isSuperAdminRole(Role $role): bool
    {
        return in_array($role->code, ['SUPER_ADMIN', 'super_admin'], true);
    }

    private function canManageSuperAdmin(Request $request, int $actorUserId): bool
    {
        $isRootActor = DB::table('user_roles')
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('user_roles.user_id', $actorUserId)
            ->where('user_roles.scope_type', 'global')
            ->whereIn('roles.code', ['SUPER_ADMIN', 'super_admin'])
            ->where('roles.is_active', true)
            ->exists();
        $claims = $request->attributes->get('auth_claims');

        if (! $isRootActor || ! $claims instanceof stdClass || ! is_array($claims->permissions ?? null)) {
            return false;
        }

        foreach ($claims->permissions as $permission) {
            if ($permission instanceof stdClass
                && ($permission->code ?? null) === 'roles.super_admin.manage'
                && ($permission->scope_type ?? null) === 'global'
                && ($permission->scope_id ?? null) === null) {
                return true;
            }
        }

        return false;
    }

    private function isReadOnlyPermission(string $code): bool
    {
        $action = substr($code, strrpos($code, '.') + 1);

        return in_array($action, ['view', 'read', 'list', 'show', 'index', 'export'], true)
            || in_array($code, ['customers.view', 'products.prices.view', 'products.costs.view'], true);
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
