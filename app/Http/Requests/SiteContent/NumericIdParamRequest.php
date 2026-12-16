<?php

namespace App\Http\Requests\SiteContent;

use App\Http\Requests\BaseApiRequest;

class NumericIdParamRequest extends BaseApiRequest
{
    public function rules(): array
    {
        return [
            'id' => ['required', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'id.required' => 'ID harus diisi.',
            'id.integer' => 'ID harus berupa bilangan bulat.',
            'id.min' => 'ID harus lebih dari 0.',
        ];
    }
}
