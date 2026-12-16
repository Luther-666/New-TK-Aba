<?php

namespace App\Services\Support;

use App\Exceptions\ApiException;
use Illuminate\Http\UploadedFile;

class FileSignatureVerifier
{
    public const MAX_FILE_BYTES = 2 * 1024 * 1024; // 2 MB (2097152 bytes)

    private const PNG_SIGNATURE = "\x89\x50\x4e\x47\x0d\x0a\x1a\x0a";

    private const IMAGE_EXTENSION_MIME_MAP = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
    ];

    private const PPDB_EXTENSION_MIME_MAP = [
        'pdf' => 'application/pdf',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
    ];

    /**
     * @return array{binary: string, mimeType: string, sizeBytes: int, originalName: string}
     */
    public function verifyImage(?UploadedFile $file): array
    {
        if ($file === null) {
            throw new ApiException(400, 'Berkas foto wajib diunggah dan tidak boleh kosong.', [
                ['field' => 'file', 'message' => 'Berkas foto wajib diunggah.'],
            ]);
        }

        $errorCode = $file->getError();
        if (in_array($errorCode, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            throw new ApiException(413, 'Ukuran foto melebihi batas maksimal 2 MB.', [
                ['field' => 'file', 'message' => 'Ukuran foto maksimal 2 MB.'],
            ]);
        }

        if (!$file->isValid() || $errorCode === UPLOAD_ERR_NO_FILE) {
            throw new ApiException(400, 'Berkas foto wajib diunggah dan tidak boleh kosong.', [
                ['field' => 'file', 'message' => 'Berkas foto wajib diunggah.'],
            ]);
        }

        $binary = $this->readUploadedBytes($file);
        $sizeBytes = strlen($binary);

        if ($sizeBytes <= 0) {
            throw new ApiException(400, 'Berkas foto wajib diunggah dan tidak boleh kosong.', [
                ['field' => 'file', 'message' => 'Berkas foto wajib diunggah.'],
            ]);
        }

        if ($sizeBytes > self::MAX_FILE_BYTES) {
            throw new ApiException(413, 'Ukuran foto melebihi batas maksimal 2 MB.', [
                ['field' => 'file', 'message' => 'Ukuran foto maksimal 2 MB.'],
            ]);
        }

        $ext = strtolower(pathinfo((string) $file->getClientOriginalName(), PATHINFO_EXTENSION));
        $expectedMimeFromExt = self::IMAGE_EXTENSION_MIME_MAP[$ext] ?? null;
        $clientMime = strtolower(trim((string) $file->getClientMimeType()));
        $detectedMime = $this->detectImageMimeFromMagicBytes($binary);

        if (
            $expectedMimeFromExt === null
            || $detectedMime === null
            || $clientMime !== $expectedMimeFromExt
            || $detectedMime !== $expectedMimeFromExt
        ) {
            throw new ApiException(415, 'Format foto harus JPG, PNG, atau WebP yang valid.', [
                ['field' => 'file', 'message' => 'Format foto harus JPG, PNG, atau WebP yang valid.'],
            ]);
        }

        return [
            'binary' => $binary,
            'mimeType' => $detectedMime,
            'sizeBytes' => $sizeBytes,
            'originalName' => $this->sanitizeOriginalName((string) $file->getClientOriginalName()),
        ];
    }

    /**
     * @return array{binary: string, mimeType: string, sizeBytes: int, originalName: string}
     */
    public function verifyPpdbFile(?UploadedFile $file, string $docType): array
    {
        if ($file === null) {
            throw new ApiException(400, 'Berkas persyaratan wajib diunggah dan tidak boleh kosong.', [
                ['field' => 'file', 'message' => 'Berkas persyaratan wajib diunggah.'],
            ]);
        }

        $errorCode = $file->getError();
        if (in_array($errorCode, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            throw new ApiException(413, 'Ukuran berkas melebihi batas maksimal 2 MB.', [
                ['field' => 'file', 'message' => 'Ukuran berkas maksimal 2 MB.'],
            ]);
        }

        if (!$file->isValid() || $errorCode === UPLOAD_ERR_NO_FILE) {
            throw new ApiException(400, 'Berkas persyaratan wajib diunggah dan tidak boleh kosong.', [
                ['field' => 'file', 'message' => 'Berkas persyaratan wajib diunggah.'],
            ]);
        }

        $binary = $this->readUploadedBytes($file);
        $sizeBytes = strlen($binary);

        if ($sizeBytes <= 0) {
            throw new ApiException(400, 'Berkas persyaratan wajib diunggah dan tidak boleh kosong.', [
                ['field' => 'file', 'message' => 'Berkas persyaratan wajib diunggah.'],
            ]);
        }

        if ($sizeBytes > self::MAX_FILE_BYTES) {
            throw new ApiException(413, 'Ukuran berkas melebihi batas maksimal 2 MB.', [
                ['field' => 'file', 'message' => 'Ukuran berkas maksimal 2 MB.'],
            ]);
        }

        $isPaymentProof = ($docType === 'bukti_bayar');
        $allowedMimes = $isPaymentProof
            ? ['image/jpeg', 'image/png', 'image/webp']
            : ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'];

        $ext = strtolower(pathinfo((string) $file->getClientOriginalName(), PATHINFO_EXTENSION));
        $expectedMimeFromExt = self::PPDB_EXTENSION_MIME_MAP[$ext] ?? null;
        $clientMime = strtolower(trim((string) $file->getClientMimeType()));
        $detectedMime = $this->detectPpdbMimeFromMagicBytes($binary);

        if (
            $expectedMimeFromExt === null
            || !in_array($clientMime, $allowedMimes, true)
            || $detectedMime === null
            || $clientMime !== $expectedMimeFromExt
            || $detectedMime !== $expectedMimeFromExt
        ) {
            $errMsg = $isPaymentProof
                ? 'Bukti pembayaran harus berupa foto atau gambar berformat JPG, PNG, atau WebP.'
                : 'Isi berkas tidak cocok dengan format PDF, JPG, PNG, atau WebP yang diizinkan.';

            throw new ApiException(415, $errMsg, [
                ['field' => 'file', 'message' => $errMsg],
            ]);
        }

        return [
            'binary' => $binary,
            'mimeType' => $detectedMime,
            'sizeBytes' => $sizeBytes,
            'originalName' => $this->sanitizeOriginalName((string) $file->getClientOriginalName()),
        ];
    }

    public function sanitizeOriginalName(string $rawName): string
    {
        $normalizedSlashes = str_replace('\\', '/', $rawName);
        $baseName = basename($normalizedSlashes);

        $cleaned = preg_replace('/[\x{0000}-\x{001f}\x{007f}-\x{009f}]/u', '', $baseName);
        if ($cleaned === null) {
            $cleaned = preg_replace('/[\x00-\x1f\x7f]/', '', $baseName) ?? $baseName;
        }

        $cleaned = preg_replace('/[\/"\\\\<>|:*?]/', '_', $cleaned) ?? $cleaned;
        $cleaned = trim(preg_replace('/\s+/', ' ', $cleaned) ?? $cleaned);

        if ($cleaned === '') {
            return 'dokumen';
        }

        if (mb_strlen($cleaned, 'UTF-8') <= 255) {
            return $cleaned;
        }

        $dotPos = strrpos($cleaned, '.');
        $ext = $dotPos !== false ? substr($cleaned, $dotPos) : '';
        if ($ext !== '' && mb_strlen($ext, 'UTF-8') < 255) {
            $maxStem = 255 - mb_strlen($ext, 'UTF-8');

            return mb_substr($cleaned, 0, $maxStem, 'UTF-8') . $ext;
        }

        return mb_substr($cleaned, 0, 255, 'UTF-8');
    }

    private function readUploadedBytes(UploadedFile $file): string
    {
        $realPath = $file->getRealPath();
        if ($realPath === false || !is_file($realPath)) {
            return '';
        }

        $bytes = file_get_contents($realPath);

        return $bytes !== false ? $bytes : '';
    }

    private function detectImageMimeFromMagicBytes(string $binary): ?string
    {
        $len = strlen($binary);
        if ($len < 3) {
            return null;
        }

        if (ord($binary[0]) === 0xff && ord($binary[1]) === 0xd8 && ord($binary[2]) === 0xff) {
            return 'image/jpeg';
        }

        if ($len >= 8 && substr($binary, 0, 8) === self::PNG_SIGNATURE) {
            return 'image/png';
        }

        if ($len >= 12 && substr($binary, 0, 4) === 'RIFF' && substr($binary, 8, 4) === 'WEBP') {
            return 'image/webp';
        }

        return null;
    }

    private function detectPpdbMimeFromMagicBytes(string $binary): ?string
    {
        if (strlen($binary) >= 5 && substr($binary, 0, 5) === '%PDF-') {
            return 'application/pdf';
        }

        return $this->detectImageMimeFromMagicBytes($binary);
    }
}
