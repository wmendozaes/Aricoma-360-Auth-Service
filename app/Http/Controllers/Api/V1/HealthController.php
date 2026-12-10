<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PDOException;

class HealthController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $requestId = $request->attributes->get('request_id');

        try {
            DB::connection()->select('select 1');
        } catch (PDOException $exception) {
            Log::warning('Readiness database check failed.', [
                'exception' => $exception,
                'request_id' => $requestId,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Servicio no disponible',
                'errors' => [
                    'database' => ['No disponible'],
                ],
                'meta' => [
                    'request_id' => $requestId,
                ],
            ], 503);
        }

        return response()->json([
            'success' => true,
            'message' => 'Servicio disponible',
            'data' => [
                'service' => 'aricoma-auth-service',
                'status' => 'available',
                'checks' => [
                    'database' => 'available',
                ],
            ],
            'meta' => [
                'request_id' => $requestId,
            ],
        ]);
    }
}
