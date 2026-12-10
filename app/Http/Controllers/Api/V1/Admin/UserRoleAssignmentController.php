<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\ReplaceUserRolesRequest;
use App\Models\User;
use App\Services\Auth\RoleAssignmentConflictException;
use App\Services\Auth\UserRoleAssignmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use LogicException;

class UserRoleAssignmentController extends Controller
{
    public function show(
        Request $request,
        string $user,
        UserRoleAssignmentService $assignments,
    ): JsonResponse {
        $subject = User::query()->find($user);

        if ($subject === null) {
            return $this->failure($request, 404, 'No se encontró el usuario.', [
                'user' => ['El usuario solicitado no existe.'],
            ]);
        }

        return $this->success($request, 'Roles del usuario consultados.', [
            'user_id' => $subject->getKey(),
            'assignments' => $assignments->assignments($subject),
        ]);
    }

    public function replace(
        ReplaceUserRolesRequest $request,
        string $user,
        UserRoleAssignmentService $assignments,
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

        try {
            $updatedAssignments = $assignments->replace(
                $subject,
                $request->validated('assignments'),
                $actorUserId,
                $request,
            );
        } catch (RoleAssignmentConflictException $exception) {
            return $this->failure($request, 409, 'El rol cambió durante la operación.', [
                'assignments' => [$exception->getMessage()],
            ]);
        }

        return $this->success($request, 'Roles del usuario reemplazados.', [
            'user_id' => $subject->getKey(),
            'assignments' => $updatedAssignments,
        ]);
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

    private function success(Request $request, string $message, array $data): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'meta' => [
                'request_id' => $request->attributes->get('request_id'),
            ],
        ]);
    }
}
