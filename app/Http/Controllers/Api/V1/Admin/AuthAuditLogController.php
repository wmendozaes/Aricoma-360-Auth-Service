<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\ListAuthAuditLogsRequest;
use App\Models\AuthAuditLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthAuditLogController extends Controller
{
    public function actors(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'max:100'],
            'ids.*' => ['required', 'integer', 'min:1'],
        ]);

        $actors = User::query()
            ->whereIn('id', array_unique($validated['ids']))
            ->get(['id', 'name'])
            ->map(fn (User $user): array => ['id' => $user->id, 'name' => $user->name])
            ->values();

        return response()->json([
            'success' => true,
            'message' => 'Actores de auditoría consultados.',
            'data' => ['items' => $actors],
            'meta' => ['request_id' => $request->attributes->get('request_id')],
        ]);
    }

    public function index(ListAuthAuditLogsRequest $request): JsonResponse
    {
        $filters = $request->validated();
        $query = AuthAuditLog::query()
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        foreach ([
            'actor_user_id',
            'subject_user_id',
            'subject_type',
            'subject_id',
            'action',
        ] as $filter) {
            if (array_key_exists($filter, $filters)) {
                $query->where($filter, $filters[$filter]);
            }
        }

        if (isset($filters['from'])) {
            $query->whereDate('created_at', '>=', $filters['from']);
        }

        if (isset($filters['to'])) {
            $query->whereDate('created_at', '<=', $filters['to']);
        }

        $logs = $query->paginate($request->integer('per_page', 25));

        return response()->json([
            'success' => true,
            'message' => 'Eventos de auditoría consultados.',
            'data' => [
                'items' => $logs->getCollection()
                    ->map(fn (AuthAuditLog $log): array => $log->only([
                        'id',
                        'event_uuid',
                        'actor_user_id',
                        'subject_user_id',
                        'subject_type',
                        'subject_id',
                        'action',
                        'old_values',
                        'new_values',
                        'ip_address',
                        'user_agent',
                        'request_id',
                        'created_at',
                    ]))
                    ->all(),
                'pagination' => [
                    'current_page' => $logs->currentPage(),
                    'last_page' => $logs->lastPage(),
                    'per_page' => $logs->perPage(),
                    'total' => $logs->total(),
                ],
            ],
            'meta' => [
                'request_id' => $request->attributes->get('request_id'),
            ],
        ]);
    }
}
