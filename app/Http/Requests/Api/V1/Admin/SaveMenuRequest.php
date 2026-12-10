<?php

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class SaveMenuRequest extends FormRequest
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
        $menuId = $this->route('menu');

        return [
            'code' => [
                'required',
                'string',
                'max:100',
                'regex:/^[a-z][a-z0-9._-]*$/',
                Rule::unique('menus', 'code')->ignore($menuId),
            ],
            'label' => ['required', 'string', 'max:120'],
            'parent_id' => ['sometimes', 'nullable', 'integer', 'min:1', 'exists:menus,id'],
            'route' => ['sometimes', 'nullable', 'string', 'max:255', 'regex:/^\/(?!\/)[A-Za-z0-9_{}:\/-]*$/'],
            'icon' => ['sometimes', 'nullable', 'string', 'max:100'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['sometimes', 'boolean'],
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
