<?php

namespace App\Services\Support;

use PDO;
use PDOStatement;

class PgByteaHelper
{
    public static function read(mixed $value): string
    {
        if (is_resource($value)) {
            $meta = stream_get_meta_data($value);
            if (!empty($meta['seekable'])) {
                rewind($value);
            }
            $data = stream_get_contents($value);

            return $data !== false ? $data : '';
        }

        if (is_string($value)) {
            if (str_starts_with($value, '\x') || str_starts_with($value, '\X')) {
                $decoded = hex2bin(substr($value, 2));

                return $decoded !== false ? $decoded : '';
            }

            return $value;
        }

        return '';
    }

    public static function bindLob(PDOStatement $stmt, int|string $param, string $binary): void
    {
        $stream = fopen('php://temp', 'r+b');
        if ($stream === false) {
            $stmt->bindValue($param, $binary, PDO::PARAM_LOB);

            return;
        }

        fwrite($stream, $binary);
        rewind($stream);
        $stmt->bindValue($param, $stream, PDO::PARAM_LOB);
    }
}
