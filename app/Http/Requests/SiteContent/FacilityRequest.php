<?php

namespace App\Http\Requests\SiteContent;

use App\Http\Requests\BaseApiRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class FacilityRequest extends BaseApiRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->exists('imageUrl')) {
            $this->merge([
                'imageUrl' => SiteContentRules::normalizeNullableString($this->input('imageUrl')),
            ]);
        }
    }

    public function rules(): array
    {
        if ($this->isMethod('POST')) {
            return [
                'title' => ['required', 'string', 'min:3', 'max:150'],
                'description' => ['required', 'string', 'min:10', 'max:600'],
                'imageUrl' => array_merge(['sometimes'], SiteContentRules::nullableImageUrlRules()),
                'imageAlt' => ['sometimes', 'string', 'max:250'],
                'placeholderIcon' => ['sometimes', 'string', Rule::in(SiteContentRules::ALLOWED_PLACEHOLDER_ICONS)],
                'sortOrder' => ['sometimes', 'integer', 'min:0', 'max:9999'],
                'isActive' => ['sometimes', 'boolean'],
            ];
        }

        return [
            'id' => ['required', 'integer', 'min:1'],
            'title' => ['sometimes', 'string', 'min:3', 'max:150'],
            'description' => ['sometimes', 'string', 'min:10', 'max:600'],
            'imageUrl' => array_merge(['sometimes'], SiteContentRules::nullableImageUrlRules()),
            'imageAlt' => ['sometimes', 'string', 'max:250'],
            'placeholderIcon' => ['sometimes', 'string', Rule::in(SiteContentRules::ALLOWED_PLACEHOLDER_ICONS)],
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
            $keys = ['title', 'description', 'imageUrl', 'imageAlt', 'placeholderIcon', 'sortOrder', 'isActive'];
            foreach ($keys as $key) {
                if ($this->exists($key)) {
                    return;
                }
            }
            $validator->errors()->add('body', 'Minimal satu kolom fasilitas harus dikirim untuk diperbarui.');
        });
    }

    public function messages(): array
    {
        return [
            'id.required' => 'ID harus diisi.',
            'id.integer' => 'ID harus berupa bilangan bulat.',
            'id.min' => 'ID harus lebih dari 0.',
            'title.required' => 'Nama fasilitas wajib diisi.',
            'title.min' => 'Nama fasilitas minimal 3 karakter.',
            'title.max' => 'Nama fasilitas maksimal 150 karakter.',
            'description.required' => 'Deskripsi fasilitas wajib diisi.',
            'description.min' => 'Deskripsi fasilitas minimal 10 karakter.',
            'description.max' => 'Deskripsi fasilitas maksimal 600 karakter.',
            'imageAlt.max' => 'Teks alternatif foto maksimal 250 karakter.',
            'placeholderIcon.in' => 'Ikon placeholder tidak valid.',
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
            $data['imageUrl'] = $data['imageUrl'] ?? null;
            $data['imageAlt'] = $data['imageAlt'] ?? '';
            $data['placeholderIcon'] = $data['placeholderIcon'] ?? 'trees';
            $data['sortOrder'] = (int) ($data['sortOrder'] ?? 0);
            $data['isActive'] = array_key_exists('isActive', $data) ? (bool) $data['isActive'] : true;
        } else {
            if (array_key_exists('sortOrder', $data)) {
                $data['sortOrder'] = (int) $data['sortOrder'];
            }
            if (array_key_exists('isActive', $data)) {
                $data['isActive'] = (bool) $data['isActive'];
            }
        }

        return $data;
    }
}
