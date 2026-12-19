<?php

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class ReplaceUserPermissionsRequest extends FormRequest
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
            'assignments.*.permission_id' => [
                'required',
                'integer',
                'min:1',
                Rule::exists('permissions', 'id')->where('is_active', true),
            ],
            'assignments.*.scope_type' => ['required', Rule::in(['global', 'branch', 'warehouse', 'cash'])],
            'assignments.*.scope_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'assignments.*.effect' => ['required', Rule::in(['allow', 'deny'])],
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

                if (! isset($assignment['permission_id']) || ! is_string($scopeType)) {
                    continue;
                }

                $key = implode(':', [
                    (string) $assignment['permission_id'],
                    $scopeType,
                    $scopeType === 'global' ? '0' : (string) $scopeId,
                ]);

                if (isset($seen[$key])) {
                    $validator->errors()->add(
                        "assignments.{$index}.permission_id",
                        'La misma asignación de permiso no puede repetirse en un alcance.',
                    );
                }

                $seen[$key] = true;
            }
        });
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
