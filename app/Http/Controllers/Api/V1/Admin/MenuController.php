<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\ListMenusRequest;
use App\Http\Requests\Api\V1\Admin\ReplaceMenuPermissionsRequest;
use App\Http\Requests\Api\V1\Admin\SaveMenuRequest;
use App\Models\Menu;
use App\Models\Permission;
use App\Services\Auth\MenuAdministrationService;
use App\Services\Auth\MenuHierarchyConflictException;
use App\Services\Auth\MenuVisibilityService;
use App\Services\Auth\PermissionAssignmentConflictException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use LogicException;
use stdClass;

class MenuController extends Controller
{
    public function index(Request $request, MenuVisibilityService $visibility): JsonResponse
    {
        $claims = $request->attributes->get('auth_claims');

        if (! $claims instanceof stdClass) {
            throw new LogicException('The Auth token middleware did not attach verified claims.');
        }

        return $this->success(
            $request,
            'Menú dinámico consultado.',
            $visibility->visibleTree($claims),
        );
    }

    public function adminIndex(ListMenusRequest $request): JsonResponse
    {
        $validated = $request->validated();

        if (! $request->hasAny(['label', 'code', 'parent_id', 'route', 'icon', 'permissions_count', 'sort_order', 'is_active', 'page', 'per_page', 'sort'])) {
            $menus = Menu::query()
            ->with(['permissions' => fn ($query) => $query->orderBy('permissions.code')])
            ->orderBy('parent_id')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (Menu $menu): array => [
                ...$menu->only([
                    'id',
                    'code',
                    'label',
                    'parent_id',
                    'route',
                    'icon',
                    'sort_order',
                    'is_active',
                ]),
                'permissions' => $menu->permissions
                    ->map(fn (Permission $permission): array => $permission->only([
                        'id',
                        'code',
                        'name',
                        'module',
                        'is_active',
                    ]))
                    ->values()
                    ->all(),
            ])
            ->all();

            return $this->success($request, 'Menús administrables consultados.', $menus);
        }

        $sortFields = [
            'label' => 'label',
            'code' => 'code',
            'parent_id' => 'parent_id',
            'route' => 'route',
            'icon' => 'icon',
            'permissions_count' => 'permissions_count',
            'sort_order' => 'sort_order',
            'is_active' => 'is_active',
        ];
        $query = Menu::query()
            ->select(['id', 'code', 'label', 'parent_id', 'route', 'icon', 'sort_order', 'is_active'])
            ->withCount('permissions');

        foreach (['label', 'code', 'route', 'icon'] as $field) {
            $value = trim((string) ($validated[$field] ?? ''));
            if ($value !== '') $query->where($field, 'like', '%'.$value.'%');
        }
        foreach (['parent_id', 'sort_order', 'is_active'] as $field) {
            if (array_key_exists($field, $validated) && $validated[$field] !== null) {
                $query->where($field, $validated[$field]);
            }
        }
        if (array_key_exists('permissions_count', $validated) && $validated['permissions_count'] !== null) {
            $query->has('permissions', '=', $validated['permissions_count']);
        }

        foreach ($validated['sort'] ?? ['parent_id:asc', 'sort_order:asc'] as $sort) {
            [$field, $direction] = array_pad(explode(':', $sort, 2), 2, 'asc');
            if (isset($sortFields[$field])) $query->orderBy($sortFields[$field], $direction);
        }
        $query->orderBy('id');

        $menus = $query->paginate($request->integer('per_page', 10));

        return $this->success($request, 'Menús administrables consultados.', [
            'items' => $menus->items(),
            'pagination' => [
                'current_page' => $menus->currentPage(),
                'last_page' => $menus->lastPage(),
                'per_page' => $menus->perPage(),
                'total' => $menus->total(),
            ],
        ]);
    }

    public function store(SaveMenuRequest $request, MenuAdministrationService $menus): JsonResponse
    {
        $menu = $menus->create(
            $request->validated(),
            $this->actorUserId($request),
            $request,
        );

        return $this->success($request, 'Menú creado.', $this->menuData($menu), 201);
    }

    public function update(
        SaveMenuRequest $request,
        string $menu,
        MenuAdministrationService $menus,
    ): JsonResponse {
        $subject = Menu::query()->find($menu);

        if ($subject === null) {
            return $this->failure($request, 404, 'No se encontró el menú.', [
                'menu' => ['El menú solicitado no existe.'],
            ]);
        }

        try {
            $updatedMenu = $menus->update(
                $subject,
                $request->validated(),
                $this->actorUserId($request),
                $request,
            );
        } catch (MenuHierarchyConflictException $exception) {
            return $this->failure($request, 409, 'La jerarquía del menú no es válida.', [
                'parent_id' => [$exception->getMessage()],
            ]);
        }

        return $this->success($request, 'Menú actualizado.', $this->menuData($updatedMenu));
    }

    public function replacePermissions(
        ReplaceMenuPermissionsRequest $request,
        string $menu,
        MenuAdministrationService $menus,
    ): JsonResponse {
        $subject = Menu::query()->find($menu);

        if ($subject === null) {
            return $this->failure($request, 404, 'No se encontró el menú.', [
                'menu' => ['El menú solicitado no existe.'],
            ]);
        }

        try {
            $permissionIds = $menus->replacePermissions(
                $subject,
                $request->validated('permission_ids'),
                $this->actorUserId($request),
                $request,
            );
        } catch (PermissionAssignmentConflictException $exception) {
            return $this->failure($request, 409, 'Un permiso cambió durante la operación.', [
                'permission_ids' => [$exception->getMessage()],
            ]);
        }

        return $this->success($request, 'Permisos del menú reemplazados.', [
            'menu_id' => $subject->getKey(),
            'permission_ids' => $permissionIds,
        ]);
    }

    private function menuData(Menu $menu): array
    {
        return $menu->only([
            'id',
            'code',
            'label',
            'parent_id',
            'route',
            'icon',
            'sort_order',
            'is_active',
        ]);
    }

    private function actorUserId(Request $request): int
    {
        $actorUserId = $request->attributes->get('auth_user_id');

        if (! is_int($actorUserId)) {
            throw new LogicException('The Auth token middleware did not attach an authenticated user.');
        }

        return $actorUserId;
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
}
