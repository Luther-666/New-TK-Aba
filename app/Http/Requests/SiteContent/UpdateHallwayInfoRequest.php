<?php

namespace App\Http\Requests\SiteContent;

use App\Http\Requests\BaseApiRequest;

class UpdateHallwayInfoRequest extends BaseApiRequest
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
            'title' => ['required', 'string', 'min:3', 'max:160'],
            'subtitle' => ['required', 'string', 'min:10', 'max:600'],
            'photoUrl' => array_merge(['sometimes'], SiteContentRules::nullableImageUrlRules()),
            'photoAlt' => ['sometimes', 'string', 'max:250'],
            'rooms' => ['required', 'array', 'min:1', 'max:12'],
            'rooms.*.name' => ['required', 'string', 'min:2', 'max:120'],
            'rooms.*.tag' => ['sometimes', 'string', 'max:60'],
            'rooms.*.description' => ['required', 'string', 'min:5', 'max:400'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul bagian lorong wajib diisi.',
            'title.min' => 'Judul minimal 3 karakter.',
            'title.max' => 'Judul maksimal 160 karakter.',
            'subtitle.required' => 'Deskripsi lingkungan sekolah wajib diisi.',
            'subtitle.min' => 'Deskripsi lingkungan sekolah minimal 10 karakter.',
            'subtitle.max' => 'Deskripsi lingkungan sekolah maksimal 600 karakter.',
            'photoAlt.max' => 'Teks alt foto maksimal 250 karakter.',
            'rooms.required' => 'Daftar ruangan kelas wajib diisi.',
            'rooms.array' => 'Daftar ruangan kelas harus berupa array.',
            'rooms.min' => 'Minimal 1 ruangan kelas harus dicantumkan.',
            'rooms.max' => 'Maksimal 12 ruangan kelas.',
            'rooms.*.name.required' => 'Nama ruangan wajib diisi.',
            'rooms.*.name.min' => 'Nama ruangan minimal 2 karakter.',
            'rooms.*.name.max' => 'Nama ruangan maksimal 120 karakter.',
            'rooms.*.tag.max' => 'Label ruangan maksimal 60 karakter.',
            'rooms.*.description.required' => 'Deskripsi ruangan wajib diisi.',
            'rooms.*.description.min' => 'Deskripsi ruangan minimal 5 karakter.',
            'rooms.*.description.max' => 'Deskripsi ruangan maksimal 400 karakter.',
        ];
    }

    public function payload(): array
    {
        $data = $this->validated();

        $rooms = array_map(static fn (array $room): array => [
            'name' => $room['name'],
            'tag' => $room['tag'] ?? '',
            'description' => $room['description'],
        ], $data['rooms']);

        return [
            'title' => $data['title'],
            'subtitle' => $data['subtitle'],
            'photoUrl' => $data['photoUrl'] ?? null,
            'photoAlt' => $data['photoAlt'] ?? 'Foto lorong dan lingkungan sekolah Bustanul Athfal Aisyiyah Pacitan',
            'rooms' => array_values($rooms),
        ];
    }
}
