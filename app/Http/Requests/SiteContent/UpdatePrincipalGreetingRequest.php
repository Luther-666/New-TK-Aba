<?php

namespace App\Http\Requests\SiteContent;

use App\Http\Requests\BaseApiRequest;

class UpdatePrincipalGreetingRequest extends BaseApiRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->exists('photoUrl')) {
            $this->merge([
                'photoUrl' => SiteContentRules::normalizeNullableString($this->input('photoUrl')),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'photoUrl' => array_merge(['sometimes'], SiteContentRules::nullableImageUrlRules()),
            'photoAlt' => ['sometimes', 'string', 'max:250'],
            'name' => ['required', 'string', 'min:3', 'max:150'],
            'role' => ['required', 'string', 'min:3', 'max:120'],
            'heading' => ['required', 'string', 'min:5', 'max:180'],
            'salutation' => ['required', 'string', 'min:3', 'max:140'],
            'paragraphs' => ['required', 'array', 'min:1', 'max:10'],
            'paragraphs.*' => ['required', 'string', 'min:1', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'photoAlt.max' => 'Teks alt foto maksimal 250 karakter.',
            'name.required' => 'Nama kepala sekolah wajib diisi.',
            'name.min' => 'Nama kepala sekolah minimal 3 karakter.',
            'name.max' => 'Nama kepala sekolah maksimal 150 karakter.',
            'role.required' => 'Jabatan wajib diisi.',
            'role.min' => 'Jabatan minimal 3 karakter.',
            'role.max' => 'Jabatan maksimal 120 karakter.',
            'heading.required' => 'Judul sambutan wajib diisi.',
            'heading.min' => 'Judul sambutan minimal 5 karakter.',
            'heading.max' => 'Judul sambutan maksimal 180 karakter.',
            'salutation.required' => 'Salam pembuka wajib diisi.',
            'salutation.min' => 'Salam pembuka minimal 3 karakter.',
            'salutation.max' => 'Salam pembuka maksimal 140 karakter.',
            'paragraphs.required' => 'Isi paragraf sambutan wajib diisi.',
            'paragraphs.array' => 'Paragraf sambutan harus berupa daftar teks.',
            'paragraphs.min' => 'Minimal 1 paragraf sambutan.',
            'paragraphs.max' => 'Maksimal 10 paragraf sambutan.',
            'paragraphs.*.required' => 'Paragraf tidak boleh kosong.',
            'paragraphs.*.min' => 'Paragraf tidak boleh kosong.',
            'paragraphs.*.max' => 'Setiap paragraf maksimal 2000 karakter.',
        ];
    }

    public function payload(): array
    {
        $data = $this->validated();

        return [
            'photoUrl' => $data['photoUrl'] ?? null,
            'photoAlt' => $data['photoAlt'] ?? 'Foto Kepala Bustanul Athfal Aisyiyah Pacitan',
            'name' => $data['name'],
            'role' => $data['role'],
            'heading' => $data['heading'],
            'salutation' => $data['salutation'],
            'paragraphs' => array_values($data['paragraphs']),
        ];
    }
}
