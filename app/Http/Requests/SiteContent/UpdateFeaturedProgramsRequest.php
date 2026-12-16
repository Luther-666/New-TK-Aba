<?php

namespace App\Http\Requests\SiteContent;

use App\Http\Requests\BaseApiRequest;
use Illuminate\Validation\Rule;

class UpdateFeaturedProgramsRequest extends BaseApiRequest
{
    public function rules(): array
    {
        return [
            'heading' => ['required', 'string', 'min:5', 'max:180'],
            'subtitle' => ['required', 'string', 'min:10', 'max:600'],
            'programs' => ['required', 'array', 'min:1', 'max:4'],
            'programs.*.badge' => ['required', 'string', 'min:2', 'max:60'],
            'programs.*.title' => ['required', 'string', 'min:3', 'max:120'],
            'programs.*.tagline' => ['required', 'string', 'min:3', 'max:160'],
            'programs.*.imageUrl' => SiteContentRules::requiredImageUrlRules(),
            'programs.*.imageAlt' => ['sometimes', 'string', 'max:250'],
            'programs.*.points' => ['required', 'array', 'min:1', 'max:5'],
            'programs.*.points.*' => ['required', 'string', 'min:5', 'max:400'],
            'programs.*.footerTag' => ['sometimes', 'string', 'max:60'],
            'programs.*.theme' => ['sometimes', 'string', Rule::in(SiteContentRules::FEATURED_PROGRAM_THEMES)],
        ];
    }

    public function messages(): array
    {
        return [
            'heading.required' => 'Judul bagian Program Unggulan wajib diisi.',
            'heading.min' => 'Judul bagian minimal 5 karakter.',
            'heading.max' => 'Judul bagian maksimal 180 karakter.',
            'subtitle.required' => 'Deskripsi bagian Program Unggulan wajib diisi.',
            'subtitle.min' => 'Deskripsi bagian minimal 10 karakter.',
            'subtitle.max' => 'Deskripsi bagian maksimal 600 karakter.',
            'programs.required' => 'Daftar program unggulan wajib diisi.',
            'programs.array' => 'Daftar program unggulan harus berupa array.',
            'programs.min' => 'Minimal 1 program unggulan harus dicantumkan.',
            'programs.max' => 'Maksimal 4 program unggulan.',
            'programs.*.badge.required' => 'Label badge program wajib diisi.',
            'programs.*.badge.min' => 'Label badge program minimal 2 karakter.',
            'programs.*.badge.max' => 'Label badge program maksimal 60 karakter.',
            'programs.*.title.required' => 'Nama program unggulan wajib diisi.',
            'programs.*.title.min' => 'Nama program unggulan minimal 3 karakter.',
            'programs.*.title.max' => 'Nama program unggulan maksimal 120 karakter.',
            'programs.*.tagline.required' => 'Subjudul program unggulan wajib diisi.',
            'programs.*.tagline.min' => 'Subjudul program minimal 3 karakter.',
            'programs.*.tagline.max' => 'Subjudul program maksimal 160 karakter.',
            'programs.*.imageUrl.required' => 'Foto wajib diunggah atau diisi URL-nya.',
            'programs.*.imageAlt.max' => 'Teks alt foto program maksimal 250 karakter.',
            'programs.*.points.required' => 'Poin penjelasan program wajib diisi.',
            'programs.*.points.min' => 'Minimal 1 poin penjelasan per program.',
            'programs.*.points.max' => 'Maksimal 5 poin penjelasan per program.',
            'programs.*.points.*.min' => 'Setiap poin program minimal 5 karakter.',
            'programs.*.points.*.max' => 'Setiap poin program maksimal 400 karakter.',
            'programs.*.footerTag.max' => 'Label bawah kartu maksimal 60 karakter.',
            'programs.*.theme.in' => 'Tema program tidak valid.',
        ];
    }

    public function payload(): array
    {
        $data = $this->validated();

        $programs = array_map(static fn (array $prog): array => [
            'badge' => $prog['badge'],
            'title' => $prog['title'],
            'tagline' => $prog['tagline'],
            'imageUrl' => $prog['imageUrl'],
            'imageAlt' => $prog['imageAlt'] ?? '',
            'points' => array_values($prog['points']),
            'footerTag' => $prog['footerTag'] ?? 'Program Unggulan',
            'theme' => $prog['theme'] ?? 'sage',
        ], $data['programs']);

        return [
            'heading' => $data['heading'],
            'subtitle' => $data['subtitle'],
            'programs' => array_values($programs),
        ];
    }
}
