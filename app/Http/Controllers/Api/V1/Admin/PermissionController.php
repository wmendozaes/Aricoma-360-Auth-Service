<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\ListPermissionsRequest;
use App\Models\Permission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PermissionController extends Controller
{
    public function index(ListPermissionsRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $sortFields = ['module' => 'module', 'code' => 'code', 'name' => 'name', 'description' => 'description'];
        $query = Permission::query()
            ->where('is_active', true)
            ->select(['id', 'code', 'name', 'description', 'module']);

        foreach (['module', 'code', 'name', 'description'] as $field) {
            $value = trim((string) ($validated[$field] ?? ''));
            if ($value !== '') {
                $query->where($field, 'like', '%'.$value.'%');
            }
        }

        foreach ($validated['sort'] ?? ['module:asc', 'code:asc'] as $sort) {
            [$field, $direction] = array_pad(explode(':', $sort, 2), 2, 'asc');
            if (isset($sortFields[$field])) {
                $query->orderBy($sortFields[$field], $direction);
            }
        }
        $query->orderBy('id');

        if (! $request->hasAny(['page', 'per_page', 'sort', 'module', 'code', 'name', 'description'])) {
            $permissions = $query->get()->map(fn (Permission $permission): array => $permission->only([
                'id', 'code', 'name', 'description', 'module',
            ]))->all();

            return response()->json([
                'success' => true,
                'message' => 'Permisos activos consultados.',
                'data' => $permissions,
                'meta' => ['request_id' => $request->attributes->get('request_id')],
            ]);
        }

        $permissions = $query->paginate($request->integer('per_page', 10));

        return response()->json([
            'success' => true,
            'message' => 'Permisos activos consultados.',
            'data' => [
                'items' => $permissions->items(),
                'pagination' => [
                    'current_page' => $permissions->currentPage(),
                    'last_page' => $permissions->lastPage(),
                    'per_page' => $permissions->perPage(),
                    'total' => $permissions->total(),
                ],
            ],
            'meta' => [
                'request_id' => $request->attributes->get('request_id'),
            ],
        ]);
    }
}
