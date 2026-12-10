<?php

namespace App\Services\Auth;

use App\Models\AuthAuditLog;
use App\Models\User;
use App\Models\UserBranch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UserBranchAssignmentService
{
    /**
     * @return list<int>
     */
    public function activeBranchIds(User $user): array
    {
        return $user->branchAssignments()
            ->where('is_active', true)
            ->orderBy('branch_id')
            ->pluck('branch_id')
            ->map(static fn (int|string $branchId): int => (int) $branchId)
            ->all();
    }

    /**
     * @param  list<int|string>  $branchIds
     * @return list<int>
     */
    public function replace(
        User $user,
        array $branchIds,
        int $actorUserId,
        Request $request,
    ): array {
        $branchIds = array_values(array_unique(array_map(
            static fn (int|string $branchId): int => (int) $branchId,
            $branchIds,
        )));
        sort($branchIds, SORT_NUMERIC);

        return DB::transaction(function () use ($actorUserId, $branchIds, $request, $user): array {
            $user = User::query()->lockForUpdate()->findOrFail($user->getKey());
            $currentBranchIds = $this->activeBranchIds($user);

            if ($currentBranchIds === $branchIds) {
                return $currentBranchIds;
            }

            foreach ($branchIds as $branchId) {
                $assignment = UserBranch::query()
                    ->where('user_id', $user->getKey())
                    ->where('branch_id', $branchId)
                    ->lockForUpdate()
                    ->first();

                if ($assignment === null) {
                    UserBranch::query()->create([
                        'user_id' => $user->getKey(),
                        'branch_id' => $branchId,
                        'is_active' => true,
                        'assigned_by' => $actorUserId,
                    ]);

                    continue;
                }

                if (! $assignment->is_active) {
                    $assignment->forceFill([
                        'is_active' => true,
                        'assigned_by' => $actorUserId,
                    ])->saveOrFail();
                }
            }

            $removedBranchIds = array_values(array_diff($currentBranchIds, $branchIds));

            if ($removedBranchIds !== []) {
                UserBranch::query()
                    ->where('user_id', $user->getKey())
                    ->whereIn('branch_id', $removedBranchIds)
                    ->where('is_active', true)
                    ->update([
                        'is_active' => false,
                        'updated_at' => now(),
                    ]);
            }

            $updatedBranchIds = $this->activeBranchIds($user);
            $requestId = $request->attributes->get('request_id');

            AuthAuditLog::query()->create([
                'event_uuid' => (string) Str::uuid(),
                'actor_user_id' => $actorUserId,
                'subject_user_id' => $user->getKey(),
                'subject_type' => 'user',
                'subject_id' => (string) $user->getKey(),
                'action' => 'user.branches.replace',
                'old_values' => ['branch_ids' => $currentBranchIds],
                'new_values' => ['branch_ids' => $updatedBranchIds],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'request_id' => is_string($requestId) && Str::isUuid($requestId) ? $requestId : null,
            ]);

            return $updatedBranchIds;
        }, attempts: 3);
    }
}
