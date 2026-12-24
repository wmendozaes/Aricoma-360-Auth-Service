<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use LogicException;

class CurrentUserController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $userId = $request->attributes->get('auth_user_id');
        if (! is_int($userId)) {
            throw new LogicException('The Auth token middleware did not attach the authenticated user.');
        }

        $user = User::query()->findOrFail($userId, ['id', 'name', 'email']);

        return response()->json([
            'success' => true,
            'message' => 'Usuario autenticado consultado.',
            'data' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email],
            'meta' => ['request_id' => $request->attributes->get('request_id')],
        ]);
    }
}
