<?php

namespace App\Http\Requests\SiteContent;

use App\Http\Requests\BaseApiRequest;

class UpdateAboutSchoolRequest extends BaseApiRequest
{
    public function rules(): array
    {
        return [
            'heading' => ['required', 'string', 'min:5', 'max:180'],
            'description' => ['required', 'string', 'min:10', 'max:1200'],
            'primaryPhotoUrl' => SiteContentRules::requiredImageUrlRules(),
            'primaryPhotoAlt' => ['sometimes', 'string', 'max:250'],
            'secondaryPhotoUrl' => SiteContentRules::requiredImageUrlRules(),
            'secondaryPhotoAlt' => ['sometimes', 'string', 'max:250'],
            'highlights' => ['required', 'array', 'min:1', 'max:5'],
            'highlights.*.title' => ['required', 'string', 'min:2', 'max:80'],
            'highlights.*.description' => ['required', 'string', 'min:5', 'max:400'],
            'ctaLabel' => ['sometimes', 'string', 'min:2', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'heading.required' => 'Judul Tentang Sekolah wajib diisi.',
            'heading.min' => 'Judul Tentang Sekolah minimal 5 karakter.',
            'heading.max' => 'Judul Tentang Sekolah maksimal 180 karakter.',
            'description.required' => 'Deskripsi Tentang Sekolah wajib diisi.',
            'description.min' => 'Deskripsi Tentang Sekolah minimal 10 karakter.',
            'description.max' => 'Deskripsi Tentang Sekolah maksimal 1200 karakter.',
            'primaryPhotoUrl.required' => 'Foto wajib diunggah atau diisi URL-nya.',
            'secondaryPhotoUrl.required' => 'Foto wajib diunggah atau diisi URL-nya.',
            'primaryPhotoAlt.max' => 'Teks alt foto utama maksimal 250 karakter.',
            'secondaryPhotoAlt.max' => 'Teks alt foto kedua maksimal 250 karakter.',
            'highlights.required' => 'Poin nilai Tentang Sekolah wajib diisi.',
            'highlights.array' => 'Poin nilai harus berupa daftar.',
            'highlights.min' => 'Minimal 1 poin nilai harus dicantumkan.',
            'highlights.max' => 'Maksimal 5 poin nilai.',
            'highlights.*.title.required' => 'Judul poin nilai wajib diisi.',
            'highlights.*.title.min' => 'Judul poin nilai minimal 2 karakter.',
            'highlights.*.title.max' => 'Judul poin nilai maksimal 80 karakter.',
            'highlights.*.description.required' => 'Deskripsi poin nilai wajib diisi.',
            'highlights.*.description.min' => 'Deskripsi poin nilai minimal 5 karakter.',
            'highlights.*.description.max' => 'Deskripsi poin nilai maksimal 400 karakter.',
            'ctaLabel.min' => 'Teks tombol minimal 2 karakter.',
            'ctaLabel.max' => 'Teks tombol maksimal 100 karakter.',
        ];
    }

    public function payload(): array
    {
        $data = $this->validated();

        return [
            'heading' => $data['heading'],
            'description' => $data['description'],
            'primaryPhotoUrl' => $data['primaryPhotoUrl'],
            'primaryPhotoAlt' => $data['primaryPhotoAlt'] ?? 'Foto utama kegiatan Bustanul Athfal Aisyiyah Pacitan',
            'secondaryPhotoUrl' => $data['secondaryPhotoUrl'],
            'secondaryPhotoAlt' => $data['secondaryPhotoAlt'] ?? 'Foto kedua kegiatan Bustanul Athfal Aisyiyah Pacitan',
            'highlights' => array_values($data['highlights']),
            'ctaLabel' => $data['ctaLabel'] ?? 'Baca profil Bustanul Athfal Aisyiyah Pacitan',
        ];
    }
}
