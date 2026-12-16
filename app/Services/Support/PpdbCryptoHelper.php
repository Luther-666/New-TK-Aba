<?php

namespace App\Services\Support;

class PpdbCryptoHelper
{
    public static function generateHexToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    public static function sha256Hex(string $raw): string
    {
        return hash('sha256', $raw);
    }

    public static function verifyTokenHash(?string $raw, ?string $expectedHash): bool
    {
        if (!is_string($raw) || !is_string($expectedHash)) {
            return false;
        }

        $computed = self::sha256Hex($raw);
        $stored = strtolower(trim($expectedHash));

        if ($stored === '' || strlen($computed) !== strlen($stored)) {
            return false;
        }

        return hash_equals($stored, $computed);
    }

    public static function computeApprovalToken(
        string $id,
        string $paymentCode,
        string $proofDocumentId,
        string $secret
    ): string {
        $payload = "ppdb-pay-acc:{$id}:" . strtoupper($paymentCode) . ":{$proofDocumentId}";

        return hash_hmac('sha256', $payload, $secret);
    }

    public static function verifyApprovalToken(
        string $token,
        string $id,
        string $paymentCode,
        string $proofDocumentId,
        string $secret
    ): bool {
        $trimmed = trim($token);
        if (strlen($trimmed) < 32) {
            return false;
        }

        $expected = strtolower(self::computeApprovalToken($id, $paymentCode, $proofDocumentId, $secret));
        $provided = strtolower($trimmed);

        if (strlen($provided) !== strlen($expected)) {
            return false;
        }

        return hash_equals($expected, $provided);
    }

    public static function normalizePhoneForMatch(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone) ?? '';
        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }

        return $digits;
    }

    public static function phonesMatchTimingSafe(?string $a, ?string $b): bool
    {
        if (!is_string($a) || !is_string($b)) {
            return false;
        }

        $normA = self::normalizePhoneForMatch($a);
        $normB = self::normalizePhoneForMatch($b);

        if ($normA === '' || $normB === '' || strlen($normA) !== strlen($normB)) {
            return false;
        }

        return hash_equals($normA, $normB);
    }

    public static function normalizeNameForMatch(string $name): string
    {
        $collapsed = preg_replace('/\s+/', ' ', trim($name)) ?? trim($name);

        return mb_strtolower($collapsed, 'UTF-8');
    }
}
