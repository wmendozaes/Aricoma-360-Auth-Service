<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Services\Auth\JwtTokenService;
use Illuminate\Http\JsonResponse;

class JwksController extends Controller
{
    public function __invoke(JwtTokenService $tokens): JsonResponse
    {
        return response()
            ->json($tokens->jwks())
            ->header('Cache-Control', 'public, max-age=300');
    }
}
