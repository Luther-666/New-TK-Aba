<?php

namespace App\Services\Support;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Throwable;

class DateHelper
{
    public static function todayJakarta(): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d');
    }

    public static function isValidIsoDate(string $val): bool
    {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $val, $matches)) {
            return false;
        }

        return checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1]);
    }

    public static function toIsoString(mixed $val): ?string
    {
        if ($val === null || $val === '') {
            return null;
        }

        try {
            if ($val instanceof DateTimeInterface) {
                $dt = DateTimeImmutable::createFromInterface($val);
            } elseif (is_string($val)) {
                $dt = new DateTimeImmutable($val);
            } else {
                return null;
            }

            return $dt->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s.v\Z');
        } catch (Throwable) {
            return null;
        }
    }
}
