<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Services\Auth\RefreshTokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LogoutAllController extends Controller
{
    public function __invoke(Request $request, RefreshTokenService $refreshTokens): JsonResponse
    {
        $revoked = $refreshTokens->revokeAll($request);

        $response = response()->json([
            'success' => $revoked,
            'message' => $revoked ? 'Todas las sesiones fueron cerradas.' : 'No fue posible cerrar las sesiones.',
            'errors' => $revoked ? [] : [
                'session' => ['Credenciales de renovación inválidas.'],
            ],
            'meta' => [
                'request_id' => $request->attributes->get('request_id'),
            ],
        ], $revoked ? 200 : 401);

        foreach ($refreshTokens->clearCookies() as $cookie) {
            $response->withCookie($cookie);
        }

        return $response;
    }
}
