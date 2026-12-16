<?php

namespace App\Http\Requests\SiteContent;

use App\Http\Requests\BaseApiRequest;
use Illuminate\Validation\Validator;

class HeroSlideRequest extends BaseApiRequest
{
    public function rules(): array
    {
        if ($this->isMethod('POST')) {
            return [
                'imageUrl' => SiteContentRules::requiredImageUrlRules(),
                'altText' => ['required', 'string', 'min:3', 'max:250'],
                'sortOrder' => ['sometimes', 'integer', 'min:0', 'max:9999'],
                'isActive' => ['sometimes', 'boolean'],
            ];
        }

        return [
            'id' => ['required', 'integer', 'min:1'],
            'imageUrl' => array_merge(['sometimes'], SiteContentRules::requiredImageUrlRules()),
            'altText' => ['sometimes', 'string', 'min:3', 'max:250'],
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
            $keys = ['imageUrl', 'altText', 'sortOrder', 'isActive'];
            $hasAny = false;
            foreach ($keys as $key) {
                if ($this->exists($key)) {
                    $hasAny = true;
                    break;
                }
            }
            if (!$hasAny) {
                $validator->errors()->add('body', 'Minimal satu kolom slide harus dikirim untuk diperbarui.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'id.required' => 'ID harus diisi.',
            'id.integer' => 'ID harus berupa bilangan bulat.',
            'id.min' => 'ID harus lebih dari 0.',
            'imageUrl.required' => 'Foto wajib diunggah atau diisi URL-nya.',
            'imageUrl.max' => 'URL foto maksimal 500 karakter.',
            'altText.required' => 'Keterangan gambar (alt text) wajib diisi.',
            'altText.min' => 'Keterangan gambar minimal 3 karakter.',
            'altText.max' => 'Keterangan gambar maksimal 250 karakter.',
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
