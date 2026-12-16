<?php

namespace App\Services\Support;

class PgArrayHelper
{
    /**
     * Encode a PHP string array into a PostgreSQL TEXT[] literal.
     *
     * @param array<int, mixed> $items
     */
    public static function encode(array $items): string
    {
        if ($items === []) {
            return '{}';
        }

        $encoded = [];
        foreach ($items as $item) {
            $str = (string) $item;
            $escaped = str_replace(['\\', '"'], ['\\\\', '\\"'], $str);
            $encoded[] = '"' . $escaped . '"';
        }

        return '{' . implode(',', $encoded) . '}';
    }

    /**
     * Decode a PostgreSQL TEXT[] literal (or already-decoded array) into string[].
     *
     * @return array<int, string>
     */
    public static function decode(mixed $pgArray): array
    {
        if (is_array($pgArray)) {
            return array_values(array_map('strval', $pgArray));
        }

        if (!is_string($pgArray)) {
            return [];
        }

        $trimmed = trim($pgArray);
        if ($trimmed === '' || $trimmed === '{}') {
            return [];
        }

        $len = strlen($trimmed);
        if ($trimmed[0] !== '{' || $trimmed[$len - 1] !== '}') {
            return [];
        }

        $items = [];
        $i = 1;
        $end = $len - 1;

        while ($i < $end) {
            while ($i < $end && ($trimmed[$i] === ' ' || $trimmed[$i] === "\t")) {
                $i++;
            }

            if ($i >= $end) {
                break;
            }

            if ($trimmed[$i] === '"') {
                $i++; // skip opening quote
                $buf = '';
                while ($i < $end) {
                    $ch = $trimmed[$i];
                    if ($ch === '\\' && ($i + 1) < $end) {
                        $buf .= $trimmed[$i + 1];
                        $i += 2;
                        continue;
                    }
                    if ($ch === '"') {
                        $i++; // skip closing quote
                        break;
                    }
                    $buf .= $ch;
                    $i++;
                }
                $items[] = $buf;

                while ($i < $end && $trimmed[$i] !== ',') {
                    $i++;
                }
                if ($i < $end && $trimmed[$i] === ',') {
                    $i++;
                }
            } else {
                $start = $i;
                while ($i < $end && $trimmed[$i] !== ',') {
                    $i++;
                }
                $token = substr($trimmed, $start, $i - $start);
                $items[] = strtoupper($token) === 'NULL' ? '' : $token;
                if ($i < $end && $trimmed[$i] === ',') {
                    $i++;
                }
            }
        }

        return $items;
    }
}
