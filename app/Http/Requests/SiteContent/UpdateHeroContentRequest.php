<?php

namespace App\Http\Requests\SiteContent;

use App\Http\Requests\BaseApiRequest;

class UpdateHeroContentRequest extends BaseApiRequest
{
    public function rules(): array
    {
        return [
            'heading' => ['required', 'string', 'min:5', 'max:180'],
            'subtitle' => ['required', 'string', 'min:10', 'max:500'],
            'primaryCtaLabel' => ['required', 'string', 'min:2', 'max:80'],
            'secondaryCtaLabel' => ['required', 'string', 'min:2', 'max:80'],
            'infoLine' => ['required', 'string', 'min:2', 'max:120'],
        ];
    }

    public function messages(): array
    {
        return [
            'heading.required' => 'Judul utama hero wajib diisi.',
            'heading.min' => 'Judul utama minimal 5 karakter.',
            'heading.max' => 'Judul utama maksimal 180 karakter.',
            'subtitle.required' => 'Subjudul hero wajib diisi.',
            'subtitle.min' => 'Subjudul minimal 10 karakter.',
            'subtitle.max' => 'Subjudul maksimal 500 karakter.',
            'primaryCtaLabel.required' => 'Teks tombol utama wajib diisi.',
            'primaryCtaLabel.min' => 'Teks tombol utama minimal 2 karakter.',
            'primaryCtaLabel.max' => 'Teks tombol utama maksimal 80 karakter.',
            'secondaryCtaLabel.required' => 'Teks tombol kedua wajib diisi.',
            'secondaryCtaLabel.min' => 'Teks tombol kedua minimal 2 karakter.',
            'secondaryCtaLabel.max' => 'Teks tombol kedua maksimal 80 karakter.',
            'infoLine.required' => 'Baris info usia wajib diisi.',
            'infoLine.min' => 'Baris info minimal 2 karakter.',
            'infoLine.max' => 'Baris info maksimal 120 karakter.',
        ];
    }
}
