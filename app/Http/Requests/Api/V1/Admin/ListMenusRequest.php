<?php

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class ListMenusRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $active = $this->input('is_active');
        if (is_string($active)) {
            $normalized = strtolower(trim($active));
            if (in_array($normalized, ['active', 'true', '1'], true)) $this->merge(['is_active' => true]);
            elseif (in_array($normalized, ['inactive', 'false', '0'], true)) $this->merge(['is_active' => false]);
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
            'label' => ['sometimes', 'nullable', 'string', 'max:120'],
            'code' => ['sometimes', 'nullable', 'string', 'max:120'],
            'parent_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'route' => ['sometimes', 'nullable', 'string', 'max:255'],
            'icon' => ['sometimes', 'nullable', 'string', 'max:120'],
            'permissions_count' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'sort_order' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'nullable', 'boolean'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'sort' => ['sometimes', 'array', 'max:8'],
            'sort.*' => ['string', 'regex:/^(label|code|parent_id|route|icon|permissions_count|sort_order|is_active):(asc|desc)$/'],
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
