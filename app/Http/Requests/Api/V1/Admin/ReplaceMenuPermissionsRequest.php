<?php

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class ReplaceMenuPermissionsRequest extends FormRequest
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
            'permission_ids' => ['present', 'array', 'list', 'max:250'],
            'permission_ids.*' => [
                'required',
                'integer',
                'min:1',
                'distinct',
                Rule::exists('permissions', 'id')->where('is_active', true),
            ],
        ];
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
