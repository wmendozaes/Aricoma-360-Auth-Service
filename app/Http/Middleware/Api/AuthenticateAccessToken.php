<?php

namespace App\Http\Middleware\Api;

use App\Services\Auth\AccessTokenConfigurationException;
use App\Services\Auth\AccessTokenVerifier;
use App\Services\Auth\InvalidAccessTokenException;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateAccessToken
{
    public function __construct(private AccessTokenVerifier $tokens) {}

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (! is_string($token) || trim($token) === '') {
            return $this->unauthorized($request);
        }

        try {
            $claims = $this->tokens->verify($token);
        } catch (InvalidAccessTokenException) {
            return $this->unauthorized($request);
        } catch (AccessTokenConfigurationException $exception) {
            Log::warning('Auth access-token verification is unavailable.', [
                'request_id' => $request->attributes->get('request_id'),
                'exception' => $exception,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Servicio de identidad no disponible.',
                'errors' => [
                    'authentication' => ['No fue posible validar las credenciales en este momento.'],
                ],
                'meta' => [
                    'request_id' => $request->attributes->get('request_id'),
                ],
            ], 503);
        }

        $request->attributes->set('auth_claims', $claims);
        $request->attributes->set('auth_user_id', (int) $claims->sub);

        return $next($request);
    }

    private function unauthorized(Request $request): Response
    {
        return response()->json([
            'success' => false,
            'message' => 'Autenticación requerida.',
            'errors' => [
                'authentication' => ['El token de acceso es inválido, está vencido o no fue proporcionado.'],
            ],
            'meta' => [
                'request_id' => $request->attributes->get('request_id'),
            ],
        ], 401)->header('WWW-Authenticate', 'Bearer error="invalid_token"');
    }
}
