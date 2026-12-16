<?php

namespace App\Http\Requests\News;

use App\Http\Requests\BaseApiRequest;
use App\Services\Support\DateHelper;
use Illuminate\Validation\Rule;

class CreateNewsRequest extends BaseApiRequest
{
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
            'title' => ['required', 'string', 'min:5', 'max:220'],
            'slug' => NewsRules::slugRules(required: false),
            'category' => ['required', 'string', Rule::in(NewsRules::CATEGORIES)],
            'chipClass' => ['sometimes', 'string', Rule::in(NewsRules::CHIP_CLASSES)],
            'excerpt' => ['required', 'string', 'min:10', 'max:600'],
            'paragraphs' => ['required', 'array', 'min:1', 'max:30'],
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

    public function messages(): array
    {
        return [
            'title.required' => 'Judul artikel wajib diisi.',
            'title.string' => 'Judul artikel harus berupa teks.',
            'title.min' => 'Judul artikel minimal 5 karakter.',
            'title.max' => 'Judul artikel maksimal 220 karakter.',
            'slug.max' => 'Slug artikel maksimal 180 karakter.',
            'category.required' => 'Kategori artikel wajib dipilih.',
            'category.in' => "Kategori harus salah satu dari 'Kegiatan', 'Pengumuman', 'Parenting', atau 'Prestasi'.",
            'chipClass.in' => "Chip class harus salah satu dari 'chip-sage', 'chip-sun', 'chip-peach', atau 'chip-sky'.",
            'excerpt.required' => 'Ringkasan artikel wajib diisi.',
            'excerpt.string' => 'Ringkasan artikel harus berupa teks.',
            'excerpt.min' => 'Ringkasan artikel minimal 10 karakter.',
            'excerpt.max' => 'Ringkasan artikel maksimal 600 karakter.',
            'paragraphs.required' => 'Isi paragraf artikel wajib diisi.',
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

        return [
            'title' => $data['title'],
            'slug' => $data['slug'] ?? null,
            'category' => $data['category'],
            'chipClass' => $data['chipClass'] ?? null,
            'excerpt' => $data['excerpt'],
            'paragraphs' => array_values($data['paragraphs']),
            'imageUrl' => $data['imageUrl'] ?? null,
            'imageAlt' => $data['imageAlt'] ?? '',
            'placeholderLabel' => $data['placeholderLabel'] ?? null,
            'isFeatured' => (bool) ($data['isFeatured'] ?? false),
            'isPublished' => (bool) ($data['isPublished'] ?? true),
            'publishedDate' => $data['publishedDate'] ?? DateHelper::todayJakarta(),
            'authorName' => $data['authorName'] ?? null,
        ];
    }
}
