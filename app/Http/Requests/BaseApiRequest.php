<?php

namespace App\Http\Requests;

use App\Exceptions\ApiException;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

abstract class BaseApiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function validationData(): array
    {
        return array_merge(
            parent::validationData(),
            $this->route()?->parameters() ?? []
        );
    }

    protected function failedValidation(Validator $validator): void
    {
        $errors = [];
        foreach ($validator->errors()->messages() as $field => $messages) {
            $errors[] = [
                'field' => (string) $field,
                'message' => (string) ($messages[0] ?? 'Nilai tidak valid.'),
            ];
        }

        throw new ApiException(400, 'Data yang dikirim tidak valid.', $errors);
    }
}
