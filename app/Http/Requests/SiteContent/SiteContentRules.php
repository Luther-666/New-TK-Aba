<?php

namespace App\Http\Requests\SiteContent;

use Closure;
use Normalizer;

final class SiteContentRules
{
    public const SAFE_IMAGE_URL_REGEX = '/^(https?:\/\/|assets\/images\/|\/assets\/images\/|\/api\/media\/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$)/i';

    public const CATEGORY_SLUG_REGEX = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    public const ALLOWED_PLACEHOLDER_ICONS = ['trees', 'school', 'book-open', 'sparkles', 'building-2', 'sun', 'heart'];

    public const FEATURED_PROGRAM_THEMES = ['sage', 'peach', 'sun'];

    public static function normalizeNullableString(mixed $val): mixed
    {
        if (!is_string($val)) {
            return $val;
        }

        $trimmed = trim($val);

        return $trimmed === '' ? null : $trimmed;
    }

    public static function normalizeCategorySlug(mixed $val): mixed
    {
        if (!is_string($val)) {
            return $val;
        }

        $normalized = $val;
        if (class_exists(Normalizer::class)) {
            $decomposed = Normalizer::normalize($normalized, Normalizer::FORM_D);
            if (is_string($decomposed)) {
                $normalized = $decomposed;
            }
        }

        $normalized = preg_replace('/\p{Mn}/u', '', $normalized) ?? $normalized;
        $normalized = strtolower(trim($normalized));
        $normalized = preg_replace('/[^a-z0-9]+/', '-', $normalized) ?? $normalized;
        $normalized = trim($normalized, '-');
        $normalized = preg_replace('/-{2,}/', '-', $normalized) ?? $normalized;

        return $normalized;
    }

    /**
     * @return array<int, mixed>
     */
    public static function requiredImageUrlRules(): array
    {
        return [
            'required',
            'string',
            'min:1',
            'max:500',
            function (string $attribute, mixed $value, Closure $fail): void {
                if (!is_string($value)) {
                    return;
                }
                if (str_contains($value, '..')) {
                    $fail('Path foto tidak valid.');
                    return;
                }
                if (preg_match(self::SAFE_IMAGE_URL_REGEX, $value) !== 1) {
                    $fail('URL foto hanya boleh menggunakan hasil unggahan (/api/media/...), assets/images/..., atau https://...');
                }
            },
        ];
    }

    /**
     * @return array<int, mixed>
     */
    public static function nullableImageUrlRules(): array
    {
        return [
            'nullable',
            'string',
            'max:500',
            function (string $attribute, mixed $value, Closure $fail): void {
                if ($value === null || $value === '') {
                    return;
                }
                if (!is_string($value)) {
                    return;
                }
                if (str_contains($value, '..')) {
                    $fail('Path foto tidak valid.');
                    return;
                }
                if (preg_match(self::SAFE_IMAGE_URL_REGEX, $value) !== 1) {
                    $fail('URL foto hanya boleh menggunakan hasil unggahan (/api/media/...), assets/images/..., atau https://...');
                }
            },
        ];
    }

    /**
     * @return array<int, mixed>
     */
    public static function galleryCategoryRules(bool $allowReserved = false): array
    {
        return [
            'string',
            'min:2',
            'max:50',
            'regex:' . self::CATEGORY_SLUG_REGEX,
            function (string $attribute, mixed $value, Closure $fail) use ($allowReserved): void {
                if (!$allowReserved && is_string($value) && in_array($value, ['semua', 'home'], true)) {
                    $fail('Nama kategori tersebut dicadangkan oleh sistem.');
                }
            },
        ];
    }
}
