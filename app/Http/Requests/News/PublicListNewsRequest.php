<?php

namespace App\Http\Requests\News;

use App\Http\Requests\BaseApiRequest;
use Illuminate\Validation\Rule;

class PublicListNewsRequest extends BaseApiRequest
{
    protected function prepareForValidation(): void
    {
        $updates = [];

        foreach (['category', 'search'] as $key) {
            if ($this->has($key)) {
                $val = $this->input($key);
                if (NewsRules::isEmptyStringOrNull($val)) {
                    $this->request->remove($key);
                    $this->query->remove($key);
                } elseif (is_string($val)) {
                    $updates[$key] = trim($val);
                }
            }
        }

        if (!$this->has('includeFeatured')) {
            $updates['includeFeatured'] = false;
        } else {
            $raw = $this->input('includeFeatured');
            if ($raw === '' || $raw === null || $raw === false || $raw === 'false') {
                $updates['includeFeatured'] = false;
            } elseif ($raw === true || $raw === 'true') {
                $updates['includeFeatured'] = true;
            }
        }

        if ($updates !== []) {
            $this->merge($updates);
        }
    }

    public function rules(): array
    {
        return [
            'category' => ['sometimes', 'string', Rule::in(NewsRules::PUBLIC_CATEGORIES)],
            'search' => ['sometimes', 'string', 'max:120'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:50'],
            'includeFeatured' => [NewsRules::strictBooleanRule("Parameter includeFeatured harus bernilai 'true' atau 'false'.")],
        ];
    }

    public function messages(): array
    {
        return [
            'category.in' => "Filter kategori harus salah satu dari 'Semua', 'Kegiatan', 'Pengumuman', 'Parenting', atau 'Prestasi'.",
            'search.max' => 'Kata kunci pencarian maksimal 120 karakter.',
            'page.integer' => 'Nomor halaman harus berupa bilangan bulat.',
            'page.min' => 'Nomor halaman minimal 1.',
            'limit.integer' => 'Batas data per halaman harus berupa bilangan bulat.',
            'limit.min' => 'Batas data per halaman minimal 1.',
            'limit.max' => 'Batas data per halaman maksimal 50.',
        ];
    }

    /**
     * @return array{category: ?string, search: ?string, page: int, limit: int, includeFeatured: bool}
     */
    public function filters(): array
    {
        $validated = $this->validated();

        return [
            'category' => $validated['category'] ?? null,
            'search' => $validated['search'] ?? null,
            'page' => (int) ($validated['page'] ?? 1),
            'limit' => (int) ($validated['limit'] ?? 4),
            'includeFeatured' => (bool) ($validated['includeFeatured'] ?? false),
        ];
    }
}
