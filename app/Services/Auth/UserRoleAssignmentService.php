<?php

namespace App\Services\Auth;

use App\Models\AuthAuditLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UserRoleAssignmentService
{
    /**
     * @return list<array{role_id: int, scope_type: string, scope_id: int|null}>
     */
    public function assignments(User $user): array
    {
        return DB::table('user_roles')
            ->where('user_id', $user->getKey())
            ->orderBy('role_id')
            ->orderBy('scope_type')
            ->orderBy('scope_id')
            ->get(['role_id', 'scope_type', 'scope_id'])
            ->map(fn (object $assignment): array => $this->normalize($assignment))
            ->all();
    }

    /**
     * @param  list<array{role_id: int|string, scope_type: string, scope_id?: int|string|null}>  $assignments
     * @return list<array{role_id: int, scope_type: string, scope_id: int|null}>
     */
    public function replace(
        User $user,
        array $assignments,
        int $actorUserId,
        Request $request,
    ): array {
        $assignments = array_map(fn (array $assignment): array => [
            'role_id' => (int) $assignment['role_id'],
            'scope_type' => $assignment['scope_type'],
            'scope_id' => $assignment['scope_type'] === 'global'
                ? null
                : (int) $assignment['scope_id'],
        ], $assignments);
        usort($assignments, $this->compare(...));

        return DB::transaction(function () use ($actorUserId, $assignments, $request, $user): array {
            $actorCanAssignRoot = DB::table('user_roles')
                ->join('roles', 'roles.id', '=', 'user_roles.role_id')
                ->where('user_roles.user_id', $actorUserId)
                ->where('user_roles.scope_type', 'global')
                ->whereIn('roles.code', ['SUPER_ADMIN', 'super_admin'])
                ->where('roles.is_active', true)
                ->exists();
            $subject = User::query()->lockForUpdate()->findOrFail($user->getKey());
            $currentAssignments = $this->assignments($subject);
            $requestedRoleIds = array_values(array_unique(array_column($assignments, 'role_id')));

            $requestedRoleCodes = Role::query()->whereIn('id', $requestedRoleIds)->pluck('code');
            if ($requestedRoleCodes->contains('auditor') && count($requestedRoleIds) > 1) {
                throw new RoleAssignmentConflictException('El rol auditor debe asignarse sin otros roles.');
            }

            if ($requestedRoleCodes->contains('auditor')) {
                $existingProtectedRole = ! $actorCanAssignRoot && Role::query()
                    ->whereIn('id', array_column($currentAssignments, 'role_id'))
                    ->where('is_system', true)
                    ->exists();
                $hasWritableDirectPermission = DB::table('user_permissions')
                    ->join('permissions', 'permissions.id', '=', 'user_permissions.permission_id')
                    ->where('user_permissions.user_id', $subject->getKey())
                    ->where('user_permissions.effect', 'allow')
                    ->where('permissions.is_active', true)
                    ->get(['permissions.code'])
                    ->contains(fn (object $permission): bool => ! $this->isReadOnlyPermission($permission->code));

                if ($existingProtectedRole || $hasWritableDirectPermission) {
                    throw new RoleAssignmentConflictException('El auditor no puede combinarse con roles protegidos ni permisos directos de escritura.');
                }
            }

            if ($requestedRoleIds !== []) {
                $assignableRoleCount = Role::query()
                    ->whereIn('id', $requestedRoleIds)
                    ->where('is_active', true)
                    ->where(function ($query) use ($actorCanAssignRoot): void {
                        $query->where('is_system', false)->orWhereNull('is_system');
                        if ($actorCanAssignRoot) {
                            $query->orWhereIn('code', ['SUPER_ADMIN', 'super_admin']);
                        }
                    })
                    ->lockForUpdate()
                    ->count();

                if ($assignableRoleCount !== count($requestedRoleIds)) {
                    throw new RoleAssignmentConflictException('A role became inactive or protected.');
                }
            }

            $systemRolesQuery = Role::query()->where('is_system', true);
            if ($actorCanAssignRoot) {
                $systemRolesQuery->whereNotIn('code', ['SUPER_ADMIN', 'super_admin']);
            }
            $systemRoleIds = $systemRolesQuery
                ->pluck('id')
                ->map(static fn (int|string $id): int => (int) $id)
                ->all();
            $preservedSystemAssignments = array_values(array_filter(
                $currentAssignments,
                static fn (array $assignment): bool => in_array($assignment['role_id'], $systemRoleIds, true),
            ));

            $newAssignments = array_merge($preservedSystemAssignments, $assignments);
            usort($newAssignments, $this->compare(...));

            $effectiveRoleCodes = Role::query()
                ->whereIn('id', array_unique(array_column($newAssignments, 'role_id')))
                ->pluck('code');
            if ($effectiveRoleCodes->contains('auditor') && $effectiveRoleCodes->count() > 1) {
                throw new RoleAssignmentConflictException('El rol auditor debe ser el único rol efectivo del usuario.');
            }

            if ($currentAssignments === $newAssignments) {
                return $currentAssignments;
            }

            $currentByKey = $this->keyed($currentAssignments);
            $newByKey = $this->keyed($newAssignments);
            $removed = array_diff_key($currentByKey, $newByKey);
            $added = array_diff_key($newByKey, $currentByKey);

            foreach ($removed as $assignment) {
                DB::table('user_roles')
                    ->where('user_id', $subject->getKey())
                    ->where('role_id', $assignment['role_id'])
                    ->where('scope_type', $assignment['scope_type'])
                    ->where('scope_id', $assignment['scope_id'] ?? 0)
                    ->delete();
            }

            $now = now();
            foreach ($added as $assignment) {
                DB::table('user_roles')->insert([
                    'user_id' => $subject->getKey(),
                    'role_id' => $assignment['role_id'],
                    'scope_type' => $assignment['scope_type'],
                    'scope_id' => $assignment['scope_id'] ?? 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $updatedAssignments = $this->assignments($subject);
            AuthAuditLog::query()->create([
                'event_uuid' => (string) Str::uuid(),
                'actor_user_id' => $actorUserId,
                'subject_user_id' => $subject->getKey(),
                'subject_type' => 'user',
                'subject_id' => (string) $subject->getKey(),
                'action' => 'user.roles.replace',
                'old_values' => ['assignments' => $currentAssignments],
                'new_values' => ['assignments' => $updatedAssignments],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'request_id' => $request->attributes->get('request_id'),
            ]);

            return $updatedAssignments;
        }, attempts: 3);
    }

    /**
     * @param  array{role_id: int, scope_type: string, scope_id: int|null}  $left
     * @param  array{role_id: int, scope_type: string, scope_id: int|null}  $right
     */
    private function compare(array $left, array $right): int
    {
        return [$left['role_id'], $left['scope_type'], $left['scope_id'] ?? 0]
            <=> [$right['role_id'], $right['scope_type'], $right['scope_id'] ?? 0];
    }

    /**
     * @param  array{role_id: int, scope_type: string, scope_id: int|null}  $assignment
     */
    private function key(array $assignment): string
    {
        return implode(':', [
            $assignment['role_id'],
            $assignment['scope_type'],
            $assignment['scope_id'] ?? 0,
        ]);
    }

    /**
     * @param  list<array{role_id: int, scope_type: string, scope_id: int|null}>  $assignments
     * @return array<string, array{role_id: int, scope_type: string, scope_id: int|null}>
     */
    private function keyed(array $assignments): array
    {
        $keyed = [];

        foreach ($assignments as $assignment) {
            $keyed[$this->key($assignment)] = $assignment;
        }

        return $keyed;
    }

    /**
     * @return array{role_id: int, scope_type: string, scope_id: int|null}
     */
    private function normalize(object $assignment): array
    {
        $scopeType = (string) $assignment->scope_type;

        return [
            'role_id' => (int) $assignment->role_id,
            'scope_type' => $scopeType,
            'scope_id' => $scopeType === 'global' ? null : (int) $assignment->scope_id,
        ];
    }

    private function isReadOnlyPermission(string $code): bool
    {
        $action = substr($code, strrpos($code, '.') + 1);

        return in_array($action, ['view', 'read', 'list', 'show', 'index', 'export'], true)
            || in_array($code, ['customers.view', 'products.prices.view', 'products.costs.view'], true);
    }
}
