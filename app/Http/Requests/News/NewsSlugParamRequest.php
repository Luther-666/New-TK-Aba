<?php

namespace App\Http\Requests\News;

use App\Http\Requests\BaseApiRequest;

class NewsSlugParamRequest extends BaseApiRequest
{
    public function rules(): array
    {
        return [
            'slug' => NewsRules::slugRules(required: true),
        ];
    }

    public function messages(): array
    {
        return [
            'slug.required' => 'Slug artikel wajib diisi.',
            'slug.string' => 'Slug artikel harus berupa teks.',
            'slug.min' => 'Slug artikel wajib diisi.',
            'slug.max' => 'Slug artikel maksimal 180 karakter.',
        ];
    }
}
