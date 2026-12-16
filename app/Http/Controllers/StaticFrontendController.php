<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class StaticFrontendController extends Controller
{
    public const ALLOWED_HTML_PAGES = [
        'index.html',
        'profil.html',
        'akademik.html',
        'prestasi.html',
        'ppdb.html',
        'galeri.html',
        'berita.html',
        'detail-berita.html',
        'faq.html',
        'design-system.html',
        'admin.html',
    ];

    private const MIME_TYPES = [
        'js' => 'application/javascript; charset=utf-8',
        'mjs' => 'application/javascript; charset=utf-8',
        'css' => 'text/css; charset=utf-8',
        'svg' => 'image/svg+xml',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'webp' => 'image/webp',
        'gif' => 'image/gif',
        'ico' => 'image/x-icon',
        'woff2' => 'font/woff2',
        'woff' => 'font/woff',
        'ttf' => 'font/ttf',
        'json' => 'application/json; charset=utf-8',
        'txt' => 'text/plain; charset=utf-8',
    ];

    public function servePage(string $filename): Response
    {
        if (!in_array($filename, self::ALLOWED_HTML_PAGES, true)) {
            return response('Halaman tidak ditemukan.', 404, [
                'Content-Type' => 'text/plain; charset=utf-8',
            ]);
        }

        $frontendRoot = (string) config('aba.frontend_root');
        $filePath = $frontendRoot . DIRECTORY_SEPARATOR . $filename;

        if (!is_file($filePath)) {
            return response('Halaman belum tersedia.', 404, [
                'Content-Type' => 'text/plain; charset=utf-8',
            ]);
        }

        $headers = [
            'Content-Type' => 'text/html; charset=utf-8',
        ];

        if ($filename === 'admin.html') {
            $headers['X-Robots-Tag'] = 'noindex, nofollow';
        }

        return response((string) file_get_contents($filePath), 200, $headers);
    }

    public function serveAsset(Request $request, string $path): Response|BinaryFileResponse
    {
        $rawUri = (string) $request->server('REQUEST_URI', '');

        if (
            $path === '' ||
            str_contains($path, '..') ||
            str_contains($path, '\\') ||
            str_contains($path, "\0") ||
            preg_match('/(?:^|\/)\./', $path) === 1 ||
            preg_match('/%2e%2e/i', $rawUri) === 1
        ) {
            return response('Halaman tidak ditemukan.', 404, [
                'Content-Type' => 'text/plain; charset=utf-8',
            ]);
        }

        $frontendRoot = (string) config('aba.frontend_root');
        $assetsRoot = realpath($frontendRoot . DIRECTORY_SEPARATOR . 'assets');

        if ($assetsRoot === false) {
            return response('Halaman tidak ditemukan.', 404, [
                'Content-Type' => 'text/plain; charset=utf-8',
            ]);
        }

        $candidate = realpath($assetsRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path));

        if (
            $candidate === false ||
            !is_file($candidate) ||
            !str_starts_with($candidate, $assetsRoot . DIRECTORY_SEPARATOR)
        ) {
            return response('Halaman tidak ditemukan.', 404, [
                'Content-Type' => 'text/plain; charset=utf-8',
            ]);
        }

        $ext = strtolower(pathinfo($candidate, PATHINFO_EXTENSION));
        $mimeType = self::MIME_TYPES[$ext] ?? (mime_content_type($candidate) ?: 'application/octet-stream');

        return response()->file($candidate, [
            'Content-Type' => $mimeType,
            'Cache-Control' => 'public, max-age=86400, s-maxage=86400, stale-while-revalidate=604800',
            'CDN-Cache-Control' => 'public, max-age=86400, stale-while-revalidate=604800',
            'Vercel-CDN-Cache-Control' => 'public, max-age=86400, stale-while-revalidate=604800',
        ]);
    }
}
