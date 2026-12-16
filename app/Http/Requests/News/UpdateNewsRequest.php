<?php

namespace App\Http\Requests\News;

use App\Http\Requests\BaseApiRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateNewsRequest extends BaseApiRequest
{
    private const UPDATABLE_FIELDS = [
        'title',
        'slug',
        'category',
        'chipClass',
        'excerpt',
        'paragraphs',
        'imageUrl',
        'imageAlt',
        'placeholderLabel',
        'isFeatured',
        'isPublished',
        'publishedDate',
        'authorName',
    ];

    protected function prepareForValidation(): void
    {
        $updates = [];

        foreach (['title', 'excerpt'] as $key) {
            if ($this->exists($key) && is_string($this->input($key))) {
                $updates[$key] = trim($this->input($key));
            }
        }

        foreach (['slug', 'chipClass', 'publishedDate', 'authorName'] as $key) {
            if ($this->exists($key)) {
                $val = $this->input($key);
                if (NewsRules::isEmptyStringOrNull($val)) {
                    $this->request->remove($key);
                } elseif (is_string($val)) {
                    $updates[$key] = trim($val);
                }
            }
        }

        foreach (['imageUrl', 'placeholderLabel'] as $key) {
            if ($this->exists($key)) {
                $updates[$key] = NewsRules::emptyStringToNull($this->input($key));
            }
        }

        if ($this->exists('imageAlt')) {
            $alt = $this->input('imageAlt');
            $updates['imageAlt'] = $alt === null ? '' : (is_string($alt) ? trim($alt) : $alt);
        }

        if ($this->exists('paragraphs') && is_array($this->input('paragraphs'))) {
            $updates['paragraphs'] = array_map(
                static fn (mixed $p): mixed => is_string($p) ? trim($p) : $p,
                $this->input('paragraphs')
            );
        }

        if ($updates !== []) {
            $this->merge($updates);
        }
    }

    public function rules(): array
    {
        return [
            'id' => ['required', 'integer', 'min:1'],
            'title' => ['sometimes', 'string', 'min:5', 'max:220'],
            'slug' => NewsRules::slugRules(required: false),
            'category' => ['sometimes', 'string', Rule::in(NewsRules::CATEGORIES)],
            'chipClass' => ['sometimes', 'string', Rule::in(NewsRules::CHIP_CLASSES)],
            'excerpt' => ['sometimes', 'string', 'min:10', 'max:600'],
            'paragraphs' => ['sometimes', 'array', 'min:1', 'max:30'],
            'paragraphs.*' => ['required', 'string', 'min:1', 'max:5000'],
            'imageUrl' => array_merge(['sometimes'], NewsRules::nullableImageUrlRules()),
            'imageAlt' => ['sometimes', 'string', 'max:250'],
            'placeholderLabel' => ['sometimes', 'nullable', 'string', 'max:100'],
            'isFeatured' => ['sometimes', NewsRules::strictBooleanRule('Status artikel pilihan harus berupa boolean.')],
            'isPublished' => ['sometimes', NewsRules::strictBooleanRule('Status publikasi harus berupa boolean.')],
            'publishedDate' => NewsRules::publishedDateRules(),
            'authorName' => ['sometimes', 'string', 'min:2', 'max:120'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            foreach (self::UPDATABLE_FIELDS as $field) {
                if ($this->exists($field)) {
                    return;
                }
            }

            $validator->errors()->add('body', 'Minimal satu data artikel harus dikirim untuk diperbarui.');
        });
    }

    public function messages(): array
    {
        return [
            'id.required' => 'ID artikel harus diisi.',
            'id.integer' => 'ID artikel harus berupa bilangan bulat.',
            'id.min' => 'ID artikel harus lebih dari 0.',
            'title.string' => 'Judul artikel harus berupa teks.',
            'title.min' => 'Judul artikel minimal 5 karakter.',
            'title.max' => 'Judul artikel maksimal 220 karakter.',
            'slug.max' => 'Slug artikel maksimal 180 karakter.',
            'category.in' => "Kategori harus salah satu dari 'Kegiatan', 'Pengumuman', 'Parenting', atau 'Prestasi'.",
            'chipClass.in' => "Chip class harus salah satu dari 'chip-sage', 'chip-sun', 'chip-peach', atau 'chip-sky'.",
            'excerpt.string' => 'Ringkasan artikel harus berupa teks.',
            'excerpt.min' => 'Ringkasan artikel minimal 10 karakter.',
            'excerpt.max' => 'Ringkasan artikel maksimal 600 karakter.',
            'paragraphs.array' => 'Paragraf artikel harus berupa daftar teks.',
            'paragraphs.min' => 'Artikel minimal memiliki 1 paragraf.',
            'paragraphs.max' => 'Artikel maksimal memiliki 30 paragraf.',
            'paragraphs.*.required' => 'Paragraf tidak boleh kosong.',
            'paragraphs.*.string' => 'Setiap paragraf harus berupa teks.',
            'paragraphs.*.min' => 'Paragraf tidak boleh kosong.',
            'paragraphs.*.max' => 'Setiap paragraf maksimal 5000 karakter.',
            'imageUrl.max' => 'URL gambar maksimal 500 karakter.',
            'imageAlt.string' => 'Teks alternatif gambar harus berupa teks.',
            'imageAlt.max' => 'Teks alternatif gambar maksimal 250 karakter.',
            'placeholderLabel.max' => 'Label placeholder maksimal 100 karakter.',
            'authorName.min' => 'Nama penulis minimal 2 karakter.',
            'authorName.max' => 'Nama penulis maksimal 120 karakter.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        $data = $this->validated();
        unset($data['id']);

        if (array_key_exists('paragraphs', $data)) {
            $data['paragraphs'] = array_values($data['paragraphs']);
        }

        return $data;
    }
}
