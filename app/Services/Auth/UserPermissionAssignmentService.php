<?php

namespace App\Services\Auth;

use App\Models\AuthAuditLog;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UserPermissionAssignmentService
{
    /**
     * @return list<array{permission_id: int, scope_type: string, scope_id: int|null, effect: string}>
     */
    public function assignments(User $user): array
    {
        return DB::table('user_permissions')
            ->where('user_id', $user->getKey())
            ->orderBy('permission_id')
            ->orderBy('scope_type')
            ->orderBy('scope_id')
            ->get(['permission_id', 'scope_type', 'scope_id', 'effect'])
            ->map(fn (object $assignment): array => $this->normalize($assignment))
            ->all();
    }

    /**
     * @param  list<array{permission_id: int|string, scope_type: string, scope_id?: int|string|null, effect: string}>  $assignments
     * @return list<array{permission_id: int, scope_type: string, scope_id: int|null, effect: string}>
     */
    public function replace(
        User $user,
        array $assignments,
        int $actorUserId,
        Request $request,
    ): array {
        $assignments = array_map(fn (array $assignment): array => [
            'permission_id' => (int) $assignment['permission_id'],
            'scope_type' => $assignment['scope_type'],
            'scope_id' => $assignment['scope_type'] === 'global'
                ? null
                : (int) $assignment['scope_id'],
            'effect' => $assignment['effect'],
        ], $assignments);
        usort($assignments, $this->compare(...));

        return DB::transaction(function () use ($actorUserId, $assignments, $request, $user): array {
            $subject = User::query()->lockForUpdate()->findOrFail($user->getKey());
            $requestedPermissionIds = array_values(array_unique(array_column($assignments, 'permission_id')));
            $subjectIsAuditor = $subject->roles()->whereIn('roles.code', ['auditor', 'AUDITOR'])->exists();

            if ($requestedPermissionIds !== []) {
                $activePermissionCount = Permission::query()
                    ->whereIn('id', $requestedPermissionIds)
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->count();

                if ($activePermissionCount !== count($requestedPermissionIds)) {
                    throw new PermissionAssignmentConflictException('A permission became inactive during assignment.');
                }

                if ($subjectIsAuditor) {
                    $allowedPermissionIds = collect($assignments)
                        ->where('effect', 'allow')
                        ->pluck('permission_id')
                        ->unique()
                        ->values();
                    $hasWritablePermission = Permission::query()
                        ->whereIn('id', $allowedPermissionIds)
                        ->where('is_active', true)
                        ->get(['code'])
                        ->contains(fn (Permission $permission): bool => ! $this->isReadOnlyPermission($permission->code));

                    if ($hasWritablePermission) {
                        throw new PermissionAssignmentConflictException('El usuario auditor solo puede recibir permisos de consulta.');
                    }
                }
            }

            $currentAssignments = $this->assignments($subject);

            if ($currentAssignments === $assignments) {
                return $currentAssignments;
            }

            DB::table('user_permissions')
                ->where('user_id', $subject->getKey())
                ->delete();

            $now = now();
            foreach ($assignments as $assignment) {
                DB::table('user_permissions')->insert([
                    'user_id' => $subject->getKey(),
                    'permission_id' => $assignment['permission_id'],
                    'scope_type' => $assignment['scope_type'],
                    'scope_id' => $assignment['scope_id'] ?? 0,
                    'effect' => $assignment['effect'],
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
                'action' => 'user.permissions.replace',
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
     * @param  array{permission_id: int, scope_type: string, scope_id: int|null, effect: string}  $left
     * @param  array{permission_id: int, scope_type: string, scope_id: int|null, effect: string}  $right
     */
    private function compare(array $left, array $right): int
    {
        return [$left['permission_id'], $left['scope_type'], $left['scope_id'] ?? 0, $left['effect']]
            <=> [$right['permission_id'], $right['scope_type'], $right['scope_id'] ?? 0, $right['effect']];
    }

    /**
     * @return array{permission_id: int, scope_type: string, scope_id: int|null, effect: string}
     */
    private function normalize(object $assignment): array
    {
        $scopeType = (string) $assignment->scope_type;

        return [
            'permission_id' => (int) $assignment->permission_id,
            'scope_type' => $scopeType,
            'scope_id' => $scopeType === 'global' ? null : (int) $assignment->scope_id,
            'effect' => (string) $assignment->effect,
        ];
    }

    private function isReadOnlyPermission(string $code): bool
    {
        $action = substr($code, strrpos($code, '.') + 1);

        return in_array($action, ['view', 'read', 'list', 'show', 'index', 'export'], true)
            || in_array($code, ['customers.view', 'products.prices.view', 'products.costs.view'], true);
    }
}
