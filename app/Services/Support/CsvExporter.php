<?php

namespace App\Services\Support;

class CsvExporter
{
    private const FORMULA_PREFIX_REGEX = '/^[=+\-@\t\r]/';

    public static function sanitizeCell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        $str = (string) $value;
        if (
            preg_match(self::FORMULA_PREFIX_REGEX, $str) === 1
            || preg_match(self::FORMULA_PREFIX_REGEX, ltrim($str)) === 1
        ) {
            return "'" . $str;
        }

        return $str;
    }

    public static function escapeCell(mixed $value): string
    {
        $safe = self::sanitizeCell($value);

        return '"' . str_replace('"', '""', $safe) . '"';
    }

    /**
     * @param array<int, string> $headers
     * @param array<int, array<int, mixed>> $rows
     */
    public static function build(array $headers, array $rows): string
    {
        $lines = [];

        if (!empty($headers)) {
            $lines[] = implode(',', array_map([self::class, 'escapeCell'], $headers));
        }

        foreach ($rows as $row) {
            $lines[] = implode(',', array_map([self::class, 'escapeCell'], $row));
        }

        return "\xEF\xBB\xBF" . implode("\r\n", $lines);
    }
}
