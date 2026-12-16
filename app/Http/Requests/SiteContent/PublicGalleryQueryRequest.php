<?php

namespace App\Http\Requests\SiteContent;

use App\Http\Requests\BaseApiRequest;

class PublicGalleryQueryRequest extends BaseApiRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('category')) {
            $raw = $this->input('category');
            if (is_string($raw) && trim($raw) === '') {
                $this->merge(['category' => null]);
            } elseif (is_string($raw)) {
                $this->merge(['category' => SiteContentRules::normalizeCategorySlug($raw)]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'category' => array_merge(
                ['nullable'],
                SiteContentRules::galleryCategoryRules(allowReserved: true)
            ),
        ];
    }

    public function messages(): array
    {
        return [
            'category.string' => 'Filter kategori harus berupa teks.',
            'category.min' => 'Filter kategori tidak valid.',
            'category.max' => 'Filter kategori maksimal 50 karakter.',
            'category.regex' => 'Format filter kategori galeri tidak valid.',
        ];
    }
}
