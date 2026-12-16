<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Services\MediaService;
use App\Services\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class MediaController extends Controller
{
    private const UUID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';

    public function __construct(
        private readonly MediaService $mediaService
    ) {}

    public function show(Request $request, string $id): Response
    {
        $mediaId = $this->validateMediaId($id);
        $media = $this->mediaService->getPublicMedia($mediaId);
        $etag = '"' . $media['sha256Checksum'] . '"';

        $headers = [
            'Content-Type' => $media['mimeType'],
            'Content-Length' => (string) $media['sizeBytes'],
            'ETag' => $etag,
            'Cache-Control' => 'public, max-age=31536000, s-maxage=31536000, immutable',
            'CDN-Cache-Control' => 'public, max-age=31536000, immutable',
            'Vercel-CDN-Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
            'Cross-Origin-Resource-Policy' => 'same-origin',
        ];

        $ifNoneMatch = $request->headers->get('If-None-Match');
        if (is_string($ifNoneMatch) && $ifNoneMatch !== '') {
            $candidates = array_map('trim', explode(',', $ifNoneMatch));
            if (in_array($etag, $candidates, true)) {
                return response('', 304, $headers);
            }
        }

        return response($media['fileData'], 200, $headers);
    }

    public function store(Request $request): JsonResponse
    {
        /** @var array{id?: string}|null $admin */
        $admin = $request->attributes->get('admin');
        $uploadedBy = is_array($admin) && isset($admin['id']) ? (string) $admin['id'] : null;

        $media = $this->mediaService->uploadImageAsset($request->file('file'), $uploadedBy);

        return ApiResponse::success('Foto berhasil diunggah.', $media, ApiResponse::OMIT, 201);
    }

    public function destroy(string $id): JsonResponse
    {
        $mediaId = $this->validateMediaId($id);
        $result = $this->mediaService->deleteUnusedMedia($mediaId);

        return ApiResponse::success('Berkas foto yang tidak terpakai berhasil dihapus.', $result);
    }

    private function validateMediaId(string $id): string
    {
        $trimmed = trim($id);
        if (preg_match(self::UUID_PATTERN, $trimmed) !== 1) {
            throw new ApiException(400, 'Data yang dikirim tidak valid.', [
                ['field' => 'id', 'message' => 'Format ID media tidak valid.'],
            ]);
        }

        return strtolower($trimmed);
    }
}
