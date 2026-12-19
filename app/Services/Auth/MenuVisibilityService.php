<?php

namespace App\Services\Auth;

use App\Models\Menu;
use Illuminate\Support\Collection;
use stdClass;

class MenuVisibilityService
{
    /**
     * @return list<array{id: int, code: string, label: string, route: string|null, icon: string|null, sort_order: int, children: array}>
     */
    public function visibleTree(stdClass $claims): array
    {
        $menus = Menu::query()
            ->where('is_active', true)
            ->with(['permissions' => fn ($query) => $query->select([
                'permissions.id',
                'permissions.code',
                'permissions.is_active',
            ])])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
        $byParent = $menus->groupBy(
            static fn (Menu $menu): string => $menu->parent_id === null
                ? 'root'
                : (string) $menu->parent_id,
        );

        return $this->buildChildren(null, $byParent, $claims);
    }

    /**
     * @param  Collection<string, Collection<int, Menu>>  $byParent
     * @return list<array{id: int, code: string, label: string, route: string|null, icon: string|null, sort_order: int, children: array}>
     */
    private function buildChildren(?int $parentId, Collection $byParent, stdClass $claims): array
    {
        $parentKey = $parentId === null ? 'root' : (string) $parentId;
        $children = [];

        foreach ($byParent->get($parentKey, collect()) as $menu) {
            $visibleChildren = $this->buildChildren($menu->getKey(), $byParent, $claims);
            $hasRequirements = $menu->permissions->isNotEmpty();
            $permissionCodes = $menu->permissions
                ->where('is_active', true)
                ->pluck('code')
                ->all();
            $hasMenuAccess = ! $hasRequirements || $this->hasAnyPermission($claims, $permissionCodes);

            if (! $hasMenuAccess && $visibleChildren === []) {
                continue;
            }

            $children[] = [
                'id' => $menu->getKey(),
                'code' => $menu->code,
                'label' => $menu->label,
                'route' => $hasMenuAccess ? $menu->route : null,
                'icon' => $menu->icon,
                'sort_order' => $menu->sort_order,
                'children' => $visibleChildren,
            ];
        }

        return $children;
    }

    /**
     * @param  list<string>  $permissionCodes
     */
    private function hasAnyPermission(stdClass $claims, array $permissionCodes): bool
    {
        $permissions = $claims->permissions ?? null;
        $branchIds = $claims->branch_ids ?? null;

        if (! is_array($permissions)) {
            return false;
        }

        foreach ($permissions as $permission) {
            if (! $permission instanceof stdClass
                || ! is_string($permission->code ?? null)
                || ! in_array($permission->code, $permissionCodes, true)) {
                continue;
            }

            if (($permission->scope_type ?? null) === 'global'
                && ($permission->scope_id ?? null) === null) {
                return true;
            }

            if (($permission->scope_type ?? null) === 'branch'
                && is_int($permission->scope_id ?? null)
                && is_array($branchIds)
                && in_array($permission->scope_id, $branchIds, true)) {
                return true;
            }

            if (in_array($permission->scope_type ?? null, ['warehouse', 'cash'], true)
                && is_int($permission->scope_id ?? null)
                && $permission->scope_id > 0) {
                return true;
            }
        }

        return false;
    }
}
