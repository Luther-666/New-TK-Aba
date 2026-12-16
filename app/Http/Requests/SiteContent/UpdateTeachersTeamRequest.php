<?php

namespace App\Http\Requests\SiteContent;

use App\Http\Requests\BaseApiRequest;

class UpdateTeachersTeamRequest extends BaseApiRequest
{
    protected function prepareForValidation(): void
    {
        $teachers = $this->input('teachers');
        if (is_array($teachers)) {
            $normalized = array_map(static function ($item) {
                if (is_array($item) && array_key_exists('photoUrl', $item)) {
                    $item['photoUrl'] = SiteContentRules::normalizeNullableString($item['photoUrl']);
                }
                return $item;
            }, $teachers);

            $this->merge(['teachers' => $normalized]);
        }
    }

    public function rules(): array
    {
        return [
            'heading' => ['required', 'string', 'min:3', 'max:160'],
            'subtitle' => ['required', 'string', 'min:10', 'max:600'],
            'teachers' => ['required', 'array', 'min:1', 'max:16'],
            'teachers.*.name' => ['required', 'string', 'min:2', 'max:120'],
            'teachers.*.role' => ['required', 'string', 'min:2', 'max:120'],
            'teachers.*.description' => ['required', 'string', 'min:5', 'max:400'],
            'teachers.*.photoUrl' => array_merge(['sometimes'], SiteContentRules::nullableImageUrlRules()),
            'teachers.*.photoAlt' => ['sometimes', 'string', 'max:250'],
        ];
    }

    public function messages(): array
    {
        return [
            'heading.required' => 'Judul bagian Tim Tenaga Pendidik wajib diisi.',
            'heading.min' => 'Judul bagian minimal 3 karakter.',
            'heading.max' => 'Judul bagian maksimal 160 karakter.',
            'subtitle.required' => 'Deskripsi bagian Tim Tenaga Pendidik wajib diisi.',
            'subtitle.min' => 'Deskripsi bagian minimal 10 karakter.',
            'subtitle.max' => 'Deskripsi bagian maksimal 600 karakter.',
            'teachers.required' => 'Daftar tenaga pendidik wajib diisi.',
            'teachers.array' => 'Daftar tenaga pendidik harus berupa array.',
            'teachers.min' => 'Minimal 1 tenaga pendidik harus dicantumkan.',
            'teachers.max' => 'Maksimal 16 tenaga pendidik.',
            'teachers.*.name.required' => 'Nama guru wajib diisi.',
            'teachers.*.name.min' => 'Nama guru minimal 2 karakter.',
            'teachers.*.name.max' => 'Nama guru maksimal 120 karakter.',
            'teachers.*.role.required' => 'Jabatan / kelas guru wajib diisi.',
            'teachers.*.role.min' => 'Jabatan / kelas minimal 2 karakter.',
            'teachers.*.role.max' => 'Jabatan / kelas maksimal 120 karakter.',
            'teachers.*.description.required' => 'Deskripsi singkat guru wajib diisi.',
            'teachers.*.description.min' => 'Deskripsi singkat guru minimal 5 karakter.',
            'teachers.*.description.max' => 'Deskripsi singkat guru maksimal 400 karakter.',
            'teachers.*.photoAlt.max' => 'Teks alt foto guru maksimal 250 karakter.',
        ];
    }

    public function payload(): array
    {
        $data = $this->validated();

        $teachers = array_map(static fn (array $teacher): array => [
            'name' => $teacher['name'],
            'role' => $teacher['role'],
            'description' => $teacher['description'],
            'photoUrl' => $teacher['photoUrl'] ?? null,
            'photoAlt' => $teacher['photoAlt'] ?? '',
        ], $data['teachers']);

        return [
            'heading' => $data['heading'],
            'subtitle' => $data['subtitle'],
            'teachers' => array_values($teachers),
        ];
    }
}
