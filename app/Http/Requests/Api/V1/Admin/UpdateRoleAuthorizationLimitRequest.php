<?php

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateRoleAuthorizationLimitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'branch_id' => ['required', 'integer', 'min:0'],
            'action' => ['required', 'in:discount,cancel_sale,inventory_adjustment,cash_difference'],
            'maximum_percent' => ['nullable', 'numeric', 'between:0,100', 'regex:/^\d{1,3}(?:\.\d{1,4})?$/D'],
            'maximum_amount' => ['nullable', 'numeric', 'min:0', 'regex:/^\d{1,13}(?:\.\d{1,6})?$/D'],
            'maximum_quantity' => ['nullable', 'numeric', 'min:0', 'regex:/^\d{1,13}(?:\.\d{1,6})?$/D'],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json(['success' => false, 'message' => 'La solicitud no es válida.', 'errors' => $validator->errors(), 'meta' => ['request_id' => $this->attributes->get('request_id')]], 422));
    }
}
