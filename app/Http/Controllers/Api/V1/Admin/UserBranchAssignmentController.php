<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\ReplaceUserBranchesRequest;
use App\Models\User;
use App\Services\Auth\UserBranchAssignmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use LogicException;

class UserBranchAssignmentController extends Controller
{
    public function show(
        Request $request,
        string $user,
        UserBranchAssignmentService $assignments,
    ): JsonResponse {
        $subject = User::query()->find($user);

        if ($subject === null) {
            return $this->failure($request, 404, 'No se encontró el usuario.', [
                'user' => ['El usuario solicitado no existe.'],
            ]);
        }

        return $this->success(
            $request,
            'Asignaciones de sucursal consultadas.',
            $subject->getKey(),
            $assignments->activeBranchIds($subject),
        );
    }

    public function replace(
        ReplaceUserBranchesRequest $request,
        string $user,
        UserBranchAssignmentService $assignments,
    ): JsonResponse {
        $subject = User::query()->find($user);

        if ($subject === null) {
            return $this->failure($request, 404, 'No se encontró el usuario.', [
                'user' => ['El usuario solicitado no existe.'],
            ]);
        }

        $actorUserId = $request->attributes->get('auth_user_id');

        if (! is_int($actorUserId)) {
            throw new LogicException('The Auth token middleware did not attach an authenticated user.');
        }

        $branchIds = $assignments->replace(
            $subject,
            $request->validated('branch_ids'),
            $actorUserId,
            $request,
        );

        return $this->success(
            $request,
            'Asignaciones de sucursal actualizadas.',
            $subject->getKey(),
            $branchIds,
        );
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

    /**
     * @param  list<int>  $branchIds
     */
    private function success(Request $request, string $message, int $userId, array $branchIds): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => [
                'user_id' => $userId,
                'branch_ids' => $branchIds,
            ],
            'meta' => [
                'request_id' => $request->attributes->get('request_id'),
            ],
        ]);
    }
}
