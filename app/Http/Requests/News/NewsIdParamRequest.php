<?php

namespace App\Http\Requests\News;

use App\Http\Requests\BaseApiRequest;

class NewsIdParamRequest extends BaseApiRequest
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
            'id.required' => 'ID artikel harus diisi.',
            'id.integer' => 'ID artikel harus berupa bilangan bulat.',
            'id.min' => 'ID artikel harus lebih dari 0.',
        ];
    }
}
