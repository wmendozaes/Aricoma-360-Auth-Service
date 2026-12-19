<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\UpdateRoleAuthorizationLimitRequest;
use App\Models\AuthAuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RoleAuthorizationLimitController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Límites consultados.',
            'data' => DB::table('role_authorization_limits')
                ->where('branch_id', max(0, $request->integer('branch_id')))
                ->orderBy('role_id')
                ->orderBy('action')
                ->get(),
            'meta' => ['request_id' => $request->attributes->get('request_id')],
        ]);
    }

    public function upsert(UpdateRoleAuthorizationLimitRequest $request, int $role): JsonResponse
    {
        $actorId = $request->attributes->get('auth_user_id');

        return DB::transaction(function () use ($request, $role, $actorId): JsonResponse {
            $subject = DB::table('roles')->lockForUpdate()->find($role);

            if ($subject === null) {
                return $this->failure($request, 404, 'El rol solicitado no existe.');
            }

            if (in_array($subject->code, ['SUPER_ADMIN', 'super_admin'], true)) {
                return $this->failure($request, 409, 'El rol super_admin no admite topes de autorización.');
            }

            $key = [
                'role_id' => $role,
                'branch_id' => $request->validated('branch_id'),
                'action' => $request->validated('action'),
            ];
            $before = DB::table('role_authorization_limits')->where($key)->first();
            $limitColumns = ['maximum_percent', 'maximum_amount', 'maximum_quantity'];
            $submittedValues = array_intersect_key($request->validated(), array_flip($limitColumns));
            foreach ($submittedValues as $column => $value) {
                if ($value === null) {
                    continue;
                }

                $scale = $column === 'maximum_percent' ? 4 : 6;
                [$integer, $fraction] = array_pad(explode('.', (string) $value, 2), 2, '');
                $submittedValues[$column] = $integer.'.'.substr(str_pad($fraction, $scale, '0'), 0, $scale);
            }
            $oldValues = $before === null
                ? array_fill_keys($limitColumns, null)
                : array_intersect_key((array) $before, array_flip($limitColumns));
            $newValues = array_replace($oldValues, $submittedValues);

            if ($oldValues !== $newValues) {
                $now = now();
                DB::table('role_authorization_limits')->updateOrInsert(
                    $key,
                    $newValues + ['created_at' => $now, 'updated_at' => $now],
                );
                AuthAuditLog::query()->create([
                    'event_uuid' => (string) Str::uuid(),
                    'actor_user_id' => $actorId,
                    'subject_type' => 'role',
                    'subject_id' => (string) $role,
                    'action' => 'role.authorization_limit.update',
                    'old_values' => $before === null ? null : $key + $oldValues,
                    'new_values' => $key + $newValues,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'request_id' => $request->attributes->get('request_id'),
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Límite actualizado.',
                'data' => $key + $newValues,
                'meta' => ['request_id' => $request->attributes->get('request_id')],
            ]);
        }, 3);
    }

    private function failure(Request $request, int $status, string $message): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'errors' => ['role' => [$message]],
            'meta' => ['request_id' => $request->attributes->get('request_id')],
        ], $status);
    }
}
