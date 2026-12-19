<?php

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class ListRolesRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $active = $this->input('is_active');
        if (is_string($active)) {
            $normalized = strtolower(trim($active));
            if (in_array($normalized, ['active', 'true', '1'], true)) $this->merge(['is_active' => true]);
            elseif (in_array($normalized, ['inactive', 'false', '0'], true)) $this->merge(['is_active' => false]);
        }

        $system = $this->input('is_system');
        if (is_string($system)) {
            $normalized = strtolower(trim($system));
            if (in_array($normalized, ['system', 'true', '1'], true)) $this->merge(['is_system' => true]);
            elseif (in_array($normalized, ['custom', 'false', '0'], true)) $this->merge(['is_system' => false]);
        }
    }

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
            'code' => ['sometimes', 'nullable', 'string', 'max:64'],
            'name' => ['sometimes', 'nullable', 'string', 'max:120'],
            'is_active' => ['sometimes', 'nullable', 'boolean'],
            'is_system' => ['sometimes', 'nullable', 'boolean'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'sort' => ['sometimes', 'array', 'max:5'],
            'sort.*' => ['string', 'regex:/^(code|name|is_system|is_active|permissions_count):(asc|desc)$/'],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => 'La solicitud no es válida.',
            'errors' => $validator->errors(),
            'meta' => ['request_id' => $this->attributes->get('request_id')],
        ], 422));
    }
}
