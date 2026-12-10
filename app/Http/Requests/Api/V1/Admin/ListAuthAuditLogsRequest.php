<?php

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class ListAuthAuditLogsRequest extends FormRequest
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
            'actor_user_id' => ['sometimes', 'integer', 'min:1'],
            'subject_user_id' => ['sometimes', 'integer', 'min:1'],
            'subject_type' => ['sometimes', 'string', 'max:50'],
            'subject_id' => ['sometimes', 'string', 'max:64'],
            'action' => ['sometimes', 'string', 'max:100'],
            'from' => ['sometimes', 'date'],
            'to' => ['sometimes', 'date'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    protected function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $from = $this->input('from');
            $to = $this->input('to');

            $fromTimestamp = is_string($from) ? strtotime($from) : false;
            $toTimestamp = is_string($to) ? strtotime($to) : false;

            if ($fromTimestamp !== false && $toTimestamp !== false && $fromTimestamp > $toTimestamp) {
                $validator->errors()->add('to', 'La fecha final debe ser igual o posterior a la fecha inicial.');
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
