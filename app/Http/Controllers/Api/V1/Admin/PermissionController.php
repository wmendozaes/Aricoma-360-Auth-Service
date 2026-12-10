<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PermissionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $permissions = Permission::query()
            ->where('is_active', true)
            ->orderBy('module')
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'description', 'module'])
            ->map(fn (Permission $permission): array => $permission->only([
                'id',
                'code',
                'name',
                'description',
                'module',
            ]))
            ->all();

        return response()->json([
            'success' => true,
            'message' => 'Permisos activos consultados.',
            'data' => $permissions,
            'meta' => [
                'request_id' => $request->attributes->get('request_id'),
            ],
        ]);
    }
}
