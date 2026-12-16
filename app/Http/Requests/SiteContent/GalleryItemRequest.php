<?php

namespace App\Http\Requests\SiteContent;

use App\Http\Requests\BaseApiRequest;
use Illuminate\Validation\Validator;

class GalleryItemRequest extends BaseApiRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->exists('category')) {
            $this->merge([
                'category' => SiteContentRules::normalizeCategorySlug($this->input('category')),
            ]);
        }
    }

    public function rules(): array
    {
        if ($this->isMethod('POST')) {
            return [
                'title' => ['required', 'string', 'min:3', 'max:150'],
                'shortDescription' => ['sometimes', 'string', 'max:220'],
                'caption' => ['required', 'string', 'min:5', 'max:600'],
                'category' => array_merge(['required'], SiteContentRules::galleryCategoryRules(false)),
                'imageUrl' => SiteContentRules::requiredImageUrlRules(),
                'imageAlt' => ['sometimes', 'string', 'max:250'],
                'showOnHome' => ['sometimes', 'boolean'],
                'isHomeFeatured' => ['sometimes', 'boolean'],
                'homeBadge' => ['sometimes', 'string', 'max:60'],
                'sortOrder' => ['sometimes', 'integer', 'min:0', 'max:9999'],
                'isActive' => ['sometimes', 'boolean'],
            ];
        }

        return [
            'id' => ['required', 'integer', 'min:1'],
            'title' => ['sometimes', 'string', 'min:3', 'max:150'],
            'shortDescription' => ['sometimes', 'string', 'max:220'],
            'caption' => ['sometimes', 'string', 'min:5', 'max:600'],
            'category' => array_merge(['sometimes'], SiteContentRules::galleryCategoryRules(false)),
            'imageUrl' => array_merge(['sometimes'], SiteContentRules::requiredImageUrlRules()),
            'imageAlt' => ['sometimes', 'string', 'max:250'],
            'showOnHome' => ['sometimes', 'boolean'],
            'isHomeFeatured' => ['sometimes', 'boolean'],
            'homeBadge' => ['sometimes', 'string', 'max:60'],
            'sortOrder' => ['sometimes', 'integer', 'min:0', 'max:9999'],
            'isActive' => ['sometimes', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        if ($this->isMethod('POST')) {
            return;
        }

        $validator->after(function (Validator $validator): void {
            $keys = [
                'title',
                'shortDescription',
                'caption',
                'category',
                'imageUrl',
                'imageAlt',
                'showOnHome',
                'isHomeFeatured',
                'homeBadge',
                'sortOrder',
                'isActive',
            ];
            foreach ($keys as $key) {
                if ($this->exists($key)) {
                    return;
                }
            }
            $validator->errors()->add('body', 'Minimal satu kolom galeri harus dikirim untuk diperbarui.');
        });
    }

    public function messages(): array
    {
        return [
            'id.required' => 'ID harus diisi.',
            'id.integer' => 'ID harus berupa bilangan bulat.',
            'id.min' => 'ID harus lebih dari 0.',
            'title.required' => 'Judul foto galeri wajib diisi.',
            'title.min' => 'Judul foto minimal 3 karakter.',
            'title.max' => 'Judul foto maksimal 150 karakter.',
            'shortDescription.max' => 'Ringkasan singkat maksimal 220 karakter.',
            'caption.required' => 'Keterangan foto wajib diisi.',
            'caption.min' => 'Keterangan foto minimal 5 karakter.',
            'caption.max' => 'Keterangan foto maksimal 600 karakter.',
            'category.required' => 'Kategori foto wajib diisi.',
            'category.min' => 'Kategori foto minimal 2 karakter.',
            'category.max' => 'Kategori foto maksimal 50 karakter.',
            'category.regex' => 'Kategori hanya boleh berisi huruf, angka, spasi, atau tanda hubung.',
            'imageUrl.required' => 'Foto wajib diunggah atau diisi URL-nya.',
            'imageAlt.max' => 'Teks alt foto maksimal 250 karakter.',
            'homeBadge.max' => 'Badge beranda maksimal 60 karakter.',
            'sortOrder.integer' => 'Urutan harus berupa bilangan bulat.',
            'sortOrder.min' => 'Urutan minimal 0.',
            'sortOrder.max' => 'Urutan maksimal 9999.',
        ];
    }

    public function payload(): array
    {
        $data = $this->validated();
        unset($data['id']);

        if ($this->isMethod('POST')) {
            $data['shortDescription'] = $data['shortDescription'] ?? '';
            $data['imageAlt'] = $data['imageAlt'] ?? '';
            $data['showOnHome'] = array_key_exists('showOnHome', $data) ? (bool) $data['showOnHome'] : false;
            $data['isHomeFeatured'] = array_key_exists('isHomeFeatured', $data) ? (bool) $data['isHomeFeatured'] : false;
            $data['homeBadge'] = $data['homeBadge'] ?? '';
            $data['sortOrder'] = (int) ($data['sortOrder'] ?? 0);
            $data['isActive'] = array_key_exists('isActive', $data) ? (bool) $data['isActive'] : true;
        } else {
            foreach (['showOnHome', 'isHomeFeatured', 'isActive'] as $boolKey) {
                if (array_key_exists($boolKey, $data)) {
                    $data[$boolKey] = (bool) $data[$boolKey];
                }
            }
            if (array_key_exists('sortOrder', $data)) {
                $data['sortOrder'] = (int) $data['sortOrder'];
            }
        }

        return $data;
    }
}
