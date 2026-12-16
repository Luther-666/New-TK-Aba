<?php

namespace App\Services\Support;

use App\Exceptions\ApiException;
use Illuminate\Support\Facades\DB;

class MediaReferenceService
{
    private const MEDIA_URL_UUID_REGEX = '/^\/api\/media\/([0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12})$/i';

    public function extractMediaIdFromUrl(?string $url): ?string
    {
        if (!is_string($url)) {
            return null;
        }

        if (preg_match(self::MEDIA_URL_UUID_REGEX, trim($url), $matches) === 1) {
            return strtolower($matches[1]);
        }

        return null;
    }

    public function buildMediaUrl(string $id): string
    {
        return '/api/media/' . $id;
    }

    public function mediaExists(string $id): bool
    {
        $row = DB::selectOne('SELECT 1 FROM media_assets WHERE id = ?::uuid LIMIT 1', [$id]);

        return $row !== null;
    }

    public function resolveVerifiedMediaId(?string $url): ?string
    {
        $id = $this->extractMediaIdFromUrl($url);
        if ($id === null) {
            return null;
        }

        if (!$this->mediaExists($id)) {
            throw new ApiException(400, 'Foto yang dipilih tidak ditemukan di penyimpanan media.');
        }

        return $id;
    }

    public function countReferences(string $id): int
    {
        $normalizedId = strtolower(trim($id));
        $mediaUrl = $this->buildMediaUrl($normalizedId);

        $row = DB::selectOne(
            <<<'SQL'
            SELECT (
                (SELECT COUNT(*)::int FROM hero_slides WHERE media_id = ?::uuid OR image_url = ?) +
                (SELECT COUNT(*)::int FROM school_facilities WHERE media_id = ?::uuid OR image_url = ?) +
                (SELECT COUNT(*)::int FROM gallery_items WHERE media_id = ?::uuid OR image_url = ?) +
                (SELECT COUNT(*)::int FROM school_achievements WHERE media_id = ?::uuid OR image_url = ?) +
                (SELECT COUNT(*)::int FROM site_settings WHERE value->>'photoMediaId' = ?::text OR value->>'photoUrl' = ? OR value::text LIKE '%' || ?::text || '%') +
                (SELECT COUNT(*)::int FROM news_articles WHERE image_url = ?)
            ) AS ref_count
            SQL,
            [
                $normalizedId, $mediaUrl,
                $normalizedId, $mediaUrl,
                $normalizedId, $mediaUrl,
                $normalizedId, $mediaUrl,
                $normalizedId, $mediaUrl, $normalizedId,
                $mediaUrl,
            ]
        );

        return (int) ($row->ref_count ?? 0);
    }

    /**
     * @return array{referenced: bool, deleted: bool}
     */
    public function deleteIfUnreferenced(string $id): array
    {
        $normalizedId = strtolower(trim($id));
        if ($normalizedId === '') {
            return ['referenced' => false, 'deleted' => false];
        }

        if ($this->countReferences($normalizedId) > 0) {
            return ['referenced' => true, 'deleted' => false];
        }

        $deleted = DB::delete('DELETE FROM media_assets WHERE id = ?::uuid', [$normalizedId]);

        return [
            'referenced' => false,
            'deleted' => $deleted > 0,
        ];
    }
}
