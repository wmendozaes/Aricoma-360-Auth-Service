<?php

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ReplaceUserRolesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'assignments' => ['present', 'array', 'list'],
            'assignments.*.role_id' => [
                'required',
                'integer',
                'min:1',
                Rule::exists('roles', 'id')->where('is_active', true),
            ],
            'assignments.*.scope_type' => ['required', Rule::in(['global', 'branch', 'warehouse', 'cash'])],
            'assignments.*.scope_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
        ];
    }

    protected function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $assignments = $this->input('assignments');

            if (! is_array($assignments)) {
                return;
            }

            $seen = [];

            foreach ($assignments as $index => $assignment) {
                if (! is_array($assignment)) {
                    continue;
                }

                $scopeType = $assignment['scope_type'] ?? null;
                $scopeId = $assignment['scope_id'] ?? null;

                if ($scopeType === 'branch' && $scopeId === null) {
                    $validator->errors()->add(
                        "assignments.{$index}.scope_id",
                        'El alcance branch requiere un identificador de sucursal.',
                    );
                }

                if (in_array($scopeType, ['warehouse', 'cash'], true) && $scopeId === null) {
                    $validator->errors()->add(
                        "assignments.{$index}.scope_id",
                        "El alcance {$scopeType} requiere un identificador.",
                    );
                }

                if ($scopeType === 'global' && $scopeId !== null) {
                    $validator->errors()->add(
                        "assignments.{$index}.scope_id",
                        'El alcance global no admite un identificador.',
                    );
                }

                if (! isset($assignment['role_id']) || ! is_string($scopeType)) {
                    continue;
                }

                $roleCode = DB::table('roles')->where('id', $assignment['role_id'])->value('code');
                if (in_array($roleCode, ['SUPER_ADMIN', 'super_admin'], true)) {
                    if ($scopeType !== 'global' || ! $this->actorIsSuperAdmin()) {
                        $validator->errors()->add(
                            "assignments.{$index}.role_id",
                            'Solo super_admin puede asignar este rol con alcance global.',
                        );
                    }
                }

                $key = implode(':', [
                    (string) $assignment['role_id'],
                    $scopeType,
                    $scopeType === 'global' ? '0' : (string) $scopeId,
                ]);

                if (isset($seen[$key])) {
                    $validator->errors()->add(
                        "assignments.{$index}.role_id",
                        'La misma asignación de rol no puede repetirse.',
                    );
                }

                $seen[$key] = true;
            }
        });
    }

    private function actorIsSuperAdmin(): bool
    {
        $actorId = $this->attributes->get('auth_user_id');

        return is_int($actorId) && DB::table('user_roles')
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('user_roles.user_id', $actorId)
            ->where('user_roles.scope_type', 'global')
            ->whereIn('roles.code', ['SUPER_ADMIN', 'super_admin'])
            ->where('roles.is_active', true)
            ->exists();
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => 'La solicitud no es válida.',
            'errors' => $validator->errors(),
            'meta' => [
                'request_id' => $this->attributes->get('request_id'),
            ],
        ], 422));
    }
}
