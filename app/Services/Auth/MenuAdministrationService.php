<?php

namespace App\Services\Auth;

use App\Models\AuthAuditLog;
use App\Models\Menu;
use App\Models\Permission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MenuAdministrationService
{
    public function create(array $attributes, int $actorUserId, Request $request): Menu
    {
        return DB::transaction(function () use ($attributes, $actorUserId, $request): Menu {
            $menu = Menu::query()->create($attributes + [
                'parent_id' => null,
                'route' => null,
                'icon' => null,
                'sort_order' => 0,
                'is_active' => true,
            ]);

            $this->audit($request, $actorUserId, $menu, 'menu.create', null, $this->menuValues($menu));

            return $menu;
        }, attempts: 3);
    }

    public function update(
        Menu $menu,
        array $attributes,
        int $actorUserId,
        Request $request,
    ): Menu {
        return DB::transaction(function () use ($attributes, $actorUserId, $menu, $request): Menu {
            $subject = Menu::query()->lockForUpdate()->findOrFail($menu->getKey());
            $parentId = $attributes['parent_id'] ?? null;

            if ($parentId !== null && $this->wouldCreateCycle($subject, (int) $parentId)) {
                throw new MenuHierarchyConflictException('A menu cannot be nested beneath itself or one of its descendants.');
            }

            $oldValues = $this->menuValues($subject);
            $subject->fill($attributes);
            $newValues = $this->menuValues($subject);

            if ($oldValues !== $newValues) {
                $subject->saveOrFail();
                $this->audit($request, $actorUserId, $subject, 'menu.update', $oldValues, $newValues);
            }

            return $subject;
        }, attempts: 3);
    }

    /**
     * @param  list<int|string>  $permissionIds
     * @return list<int>
     */
    public function replacePermissions(
        Menu $menu,
        array $permissionIds,
        int $actorUserId,
        Request $request,
    ): array {
        $permissionIds = array_values(array_unique(array_map('intval', $permissionIds)));
        sort($permissionIds);

        return DB::transaction(function () use ($actorUserId, $menu, $permissionIds, $request): array {
            $subject = Menu::query()->lockForUpdate()->findOrFail($menu->getKey());

            if ($permissionIds !== []) {
                $activeCount = Permission::query()
                    ->whereIn('id', $permissionIds)
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->count();

                if ($activeCount !== count($permissionIds)) {
                    throw new PermissionAssignmentConflictException('A permission became inactive during menu assignment.');
                }
            }

            $oldPermissionIds = $subject->permissions()
                ->orderBy('permissions.id')
                ->pluck('permissions.id')
                ->map(static fn (int|string $id): int => (int) $id)
                ->all();

            if ($oldPermissionIds === $permissionIds) {
                return $oldPermissionIds;
            }

            $subject->permissions()->sync($permissionIds);
            $this->audit(
                $request,
                $actorUserId,
                $subject,
                'menu.permissions.replace',
                ['permission_ids' => $oldPermissionIds],
                ['permission_ids' => $permissionIds],
            );

            return $permissionIds;
        }, attempts: 3);
    }

    private function wouldCreateCycle(Menu $menu, int $newParentId): bool
    {
        if ($newParentId === $menu->getKey()) {
            return true;
        }

        $descendants = [];
        $frontier = [$menu->getKey()];

        while ($frontier !== []) {
            $children = Menu::query()
                ->whereIn('parent_id', $frontier)
                ->pluck('id')
                ->map(static fn (int|string $id): int => (int) $id)
                ->all();
            $frontier = array_values(array_diff($children, $descendants));
            $descendants = array_merge($descendants, $frontier);
        }

        return in_array($newParentId, $descendants, true);
    }

    private function menuValues(Menu $menu): array
    {
        return $menu->only([
            'code',
            'label',
            'parent_id',
            'route',
            'icon',
            'sort_order',
            'is_active',
        ]);
    }

    private function audit(
        Request $request,
        int $actorUserId,
        Menu $menu,
        string $action,
        ?array $oldValues,
        array $newValues,
    ): void {
        AuthAuditLog::query()->create([
            'event_uuid' => (string) Str::uuid(),
            'actor_user_id' => $actorUserId,
            'subject_type' => 'menu',
            'subject_id' => (string) $menu->getKey(),
            'action' => $action,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'request_id' => $request->attributes->get('request_id'),
        ]);
    }
}
