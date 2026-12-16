<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Services\Support\DateHelper;
use App\Services\Support\FileSignatureVerifier;
use App\Services\Support\MediaReferenceService;
use App\Services\Support\PgByteaHelper;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use PDO;

class MediaService
{
    public function __construct(
        private readonly FileSignatureVerifier $verifier,
        private readonly MediaReferenceService $referenceService
    ) {}

    /**
     * @return array{id: string, url: string, originalName: string, mimeType: string, sizeBytes: int, sha256Checksum: string, createdAt: ?string}
     */
    public function uploadImageAsset(?UploadedFile $file, ?string $uploadedBy): array
    {
        $validated = $this->verifier->verifyImage($file);
        $sha256Checksum = hash('sha256', $validated['binary']);

        $pdo = DB::connection()->getPdo();
        $stmt = $pdo->prepare(
            <<<'SQL'
            INSERT INTO media_assets (
                original_name,
                mime_type,
                size_bytes,
                sha256_checksum,
                file_data,
                uploaded_by
            )
            VALUES (:original_name, :mime_type, :size_bytes, :sha256_checksum, :file_data, :uploaded_by)
            RETURNING id, original_name, mime_type, size_bytes, sha256_checksum, created_at
            SQL
        );

        $stmt->bindValue(':original_name', $validated['originalName'], PDO::PARAM_STR);
        $stmt->bindValue(':mime_type', $validated['mimeType'], PDO::PARAM_STR);
        $stmt->bindValue(':size_bytes', $validated['sizeBytes'], PDO::PARAM_INT);
        $stmt->bindValue(':sha256_checksum', $sha256Checksum, PDO::PARAM_STR);
        PgByteaHelper::bindLob($stmt, ':file_data', $validated['binary']);

        if ($uploadedBy !== null && $uploadedBy !== '') {
            $stmt->bindValue(':uploaded_by', $uploadedBy, PDO::PARAM_STR);
        } else {
            $stmt->bindValue(':uploaded_by', null, PDO::PARAM_NULL);
        }

        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        $id = (string) $row['id'];

        return [
            'id' => $id,
            'url' => $this->referenceService->buildMediaUrl($id),
            'originalName' => (string) $row['original_name'],
            'mimeType' => (string) $row['mime_type'],
            'sizeBytes' => (int) $row['size_bytes'],
            'sha256Checksum' => (string) $row['sha256_checksum'],
            'createdAt' => DateHelper::toIsoString($row['created_at'] ?? null),
        ];
    }

    /**
     * @return array{id: string, originalName: string, mimeType: string, sizeBytes: int, sha256Checksum: string, fileData: string, createdAt: ?string}
     */
    public function getPublicMedia(string $id): array
    {
        $pdo = DB::connection()->getPdo();
        $stmt = $pdo->prepare(
            <<<'SQL'
            SELECT id, original_name, mime_type, size_bytes, sha256_checksum, file_data, created_at
            FROM media_assets
            WHERE id = :id::uuid
            LIMIT 1
            SQL
        );
        $stmt->bindValue(':id', strtolower(trim($id)), PDO::PARAM_STR);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            throw new ApiException(404, 'Berkas gambar tidak ditemukan.');
        }

        return [
            'id' => (string) $row['id'],
            'originalName' => (string) $row['original_name'],
            'mimeType' => (string) $row['mime_type'],
            'sizeBytes' => (int) $row['size_bytes'],
            'sha256Checksum' => (string) $row['sha256_checksum'],
            'fileData' => PgByteaHelper::read($row['file_data']),
            'createdAt' => DateHelper::toIsoString($row['created_at'] ?? null),
        ];
    }

    /**
     * @return array{id: string, deleted: bool}
     */
    public function deleteUnusedMedia(string $id): array
    {
        $normalizedId = strtolower(trim($id));
        if (!$this->referenceService->mediaExists($normalizedId)) {
            throw new ApiException(404, 'Berkas gambar tidak ditemukan.');
        }

        $result = $this->referenceService->deleteIfUnreferenced($normalizedId);
        if ($result['referenced']) {
            throw new ApiException(409, 'Gambar ini masih digunakan pada konten website sehingga tidak dapat dihapus.');
        }

        return [
            'id' => $normalizedId,
            'deleted' => $result['deleted'],
        ];
    }
}
