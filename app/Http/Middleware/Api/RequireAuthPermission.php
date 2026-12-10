<?php

namespace App\Http\Middleware\Api;

use Closure;
use Illuminate\Http\Request;
use LogicException;
use stdClass;
use Symfony\Component\HttpFoundation\Response;

class RequireAuthPermission
{
    public function handle(Request $request, Closure $next, string $permissionCode): Response
    {
        $claims = $request->attributes->get('auth_claims');

        if (! $claims instanceof stdClass) {
            throw new LogicException('The Auth token middleware did not attach verified claims.');
        }

        foreach ($claims->permissions as $permission) {
            if ($permission instanceof stdClass
                && ($permission->code ?? null) === $permissionCode
                && ($permission->scope_type ?? null) === 'global'
                && ($permission->scope_id ?? null) === null) {
                return $next($request);
            }
        }

        return response()->json([
            'success' => false,
            'message' => 'No tienes permiso para realizar esta acción.',
            'errors' => [
                'authorization' => ['No tienes permiso para realizar esta acción.'],
            ],
            'meta' => [
                'request_id' => $request->attributes->get('request_id'),
            ],
        ], 403);
    }
}
