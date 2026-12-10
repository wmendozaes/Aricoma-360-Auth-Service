<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Services\Auth\JwtTokenService;
use App\Services\Auth\RefreshTokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class RefreshController extends Controller
{
    public function __invoke(
        Request $request,
        JwtTokenService $tokens,
        RefreshTokenService $refreshTokens,
    ): JsonResponse {
        try {
            $result = $refreshTokens->rotate($request, $tokens);
        } catch (RuntimeException) {
            $response = response()->json([
                'success' => false,
                'message' => 'No fue posible renovar la sesión.',
                'errors' => [
                    'refresh_token' => ['Refresh token inválido, expirado o reutilizado.'],
                ],
                'meta' => [
                    'request_id' => $request->attributes->get('request_id'),
                ],
            ], 401);

            foreach ($refreshTokens->clearCookies() as $cookie) {
                $response->withCookie($cookie);
            }

            return $response;
        }

        $response = response()->json([
            'success' => true,
            'message' => 'Sesión renovada',
            'data' => [
                'access_token' => $result['access_token'],
                'token_type' => 'Bearer',
                'expires_in' => $result['expires_in'],
                'session' => [
                    'id' => $result['session']->getKey(),
                    'expires_at' => $result['session']->access_expires_at->toISOString(),
                ],
            ],
            'meta' => [
                'request_id' => $request->attributes->get('request_id'),
            ],
        ]);

        foreach ($result['cookies'] as $cookie) {
            $response->withCookie($cookie);
        }

        return $response;
    }
}
