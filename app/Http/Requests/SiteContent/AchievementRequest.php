<?php

namespace App\Http\Requests\SiteContent;

use App\Http\Requests\BaseApiRequest;
use Illuminate\Validation\Validator;

class AchievementRequest extends BaseApiRequest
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
                'title' => ['required', 'string', 'min:3', 'max:180'],
                'description' => ['required', 'string', 'min:5', 'max:1000'],
                'achievementYear' => ['required', 'string', 'regex:/^\d{4}(?:\/\d{4})?$/'],
                'category' => ['sometimes', 'string', 'max:60'],
                'imageUrl' => array_merge(['sometimes'], SiteContentRules::nullableImageUrlRules()),
                'imageAlt' => ['sometimes', 'string', 'max:250'],
                'sortOrder' => ['sometimes', 'integer', 'min:0', 'max:9999'],
                'isActive' => ['sometimes', 'boolean'],
            ];
        }

        return [
            'id' => ['required', 'integer', 'min:1'],
            'title' => ['sometimes', 'string', 'min:3', 'max:180'],
            'description' => ['sometimes', 'string', 'min:5', 'max:1000'],
            'achievementYear' => ['sometimes', 'string', 'regex:/^\d{4}(?:\/\d{4})?$/'],
            'category' => ['sometimes', 'string', 'max:60'],
            'imageUrl' => array_merge(['sometimes'], SiteContentRules::nullableImageUrlRules()),
            'imageAlt' => ['sometimes', 'string', 'max:250'],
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
            $keys = ['title', 'description', 'achievementYear', 'category', 'imageUrl', 'imageAlt', 'sortOrder', 'isActive'];
            foreach ($keys as $key) {
                if ($this->exists($key)) {
                    return;
                }
            }
            $validator->errors()->add('body', 'Minimal satu kolom prestasi harus dikirim untuk diperbarui.');
        });
    }

    public function messages(): array
    {
        return [
            'id.required' => 'ID harus diisi.',
            'id.integer' => 'ID harus berupa bilangan bulat.',
            'id.min' => 'ID harus lebih dari 0.',
            'title.required' => 'Nama kegiatan atau penghargaan wajib diisi.',
            'title.min' => 'Nama kegiatan atau penghargaan minimal 3 karakter.',
            'title.max' => 'Nama kegiatan atau penghargaan maksimal 180 karakter.',
            'description.required' => 'Keterangan prestasi wajib diisi.',
            'description.min' => 'Keterangan prestasi minimal 5 karakter.',
            'description.max' => 'Keterangan prestasi maksimal 1000 karakter.',
            'achievementYear.required' => 'Tahun pencapaian wajib diisi.',
            'achievementYear.regex' => 'Tahun pencapaian harus berupa 4 digit angka (contoh: 2026).',
            'category.max' => 'Kategori prestasi maksimal 60 karakter.',
            'imageAlt.max' => 'Teks alt foto maksimal 250 karakter.',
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
            $data['category'] = $data['category'] ?? 'Prestasi Sekolah';
            $data['imageUrl'] = $data['imageUrl'] ?? null;
            $data['imageAlt'] = $data['imageAlt'] ?? '';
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
