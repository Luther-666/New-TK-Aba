<?php

namespace App\Http\Requests\News;

use App\Services\Support\DateHelper;
use Closure;

final class NewsRules
{
    public const CATEGORIES = ['Kegiatan', 'Pengumuman', 'Parenting', 'Prestasi'];

    public const PUBLIC_CATEGORIES = ['Semua', 'Kegiatan', 'Pengumuman', 'Parenting', 'Prestasi'];

    public const CHIP_CLASSES = ['chip-sage', 'chip-sun', 'chip-peach', 'chip-sky'];

    public const ADMIN_STATUSES = ['published', 'draft'];

    public const SLUG_REGEX = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    public const IMAGE_URL_REGEX = '/^(https?:\/\/|assets\/images\/|\/assets\/images\/|\/api\/media\/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$)/i';

    /**
     * @return array<int, mixed>
     */
    public static function slugRules(bool $required = false): array
    {
        return array_merge(
            [$required ? 'required' : 'sometimes', 'string', 'min:1', 'max:180'],
            [
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (!is_string($value)) {
                        return;
                    }
                    if (preg_match(self::SLUG_REGEX, trim($value)) !== 1) {
                        $fail('Slug hanya boleh menggunakan huruf kecil, angka, dan tanda hubung.');
                    }
                },
            ]
        );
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
                    $fail('Path gambar tidak boleh mengandung urutan direktori tidak valid.');
                    return;
                }
                if (preg_match(self::IMAGE_URL_REGEX, $value) !== 1) {
                    $fail('URL gambar hanya boleh diawali http://, https://, assets/images/, atau /api/media/.');
                }
            },
        ];
    }

    /**
     * @return array<int, mixed>
     */
    public static function publishedDateRules(): array
    {
        return [
            'sometimes',
            'string',
            function (string $attribute, mixed $value, Closure $fail): void {
                if (!is_string($value) || !DateHelper::isValidIsoDate(trim($value))) {
                    $fail('Tanggal terbit harus berformat YYYY-MM-DD yang valid.');
                }
            },
        ];
    }

    public static function strictBooleanRule(string $message): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail) use ($message): void {
            if (!is_bool($value)) {
                $fail($message);
            }
        };
    }

    public static function trimIfString(mixed $val): mixed
    {
        return is_string($val) ? trim($val) : $val;
    }

    public static function emptyStringToNull(mixed $val): mixed
    {
        if ($val === null) {
            return null;
        }
        if (is_string($val)) {
            $trimmed = trim($val);
            return $trimmed === '' ? null : $trimmed;
        }

        return $val;
    }

    public static function isEmptyStringOrNull(mixed $val): bool
    {
        return $val === null || (is_string($val) && trim($val) === '');
    }
}
