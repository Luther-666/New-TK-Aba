<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\News\AdminListNewsRequest;
use App\Http\Requests\News\CreateNewsRequest;
use App\Http\Requests\News\NewsIdParamRequest;
use App\Http\Requests\News\NewsSlugParamRequest;
use App\Http\Requests\News\PublicListNewsRequest;
use App\Http\Requests\News\UpdateNewsRequest;
use App\Services\NewsService;
use App\Services\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class NewsController extends Controller
{
    public function __construct(
        private readonly NewsService $newsService
    ) {}

    public function listPublicNews(PublicListNewsRequest $request): JsonResponse
    {
        $result = $this->newsService->listPublicNews($request->filters());

        return ApiResponse::success(
            'Daftar artikel berita berhasil dimuat.',
            $result['items'],
            $result['meta']
        );
    }

    public function getPublicNewsBySlug(NewsSlugParamRequest $request): JsonResponse
    {
        $slug = (string) $request->validated()['slug'];
        $result = $this->newsService->getPublicNewsBySlug($slug);

        return ApiResponse::success(
            'Detail artikel berita berhasil dimuat.',
            $result
        );
    }

    public function listAdminNews(AdminListNewsRequest $request): JsonResponse
    {
        $result = $this->newsService->listAdminNews($request->filters());

        return ApiResponse::success(
            'Daftar artikel berita admin berhasil dimuat.',
            $result['items'],
            $result['meta']
        );
    }

    public function createArticle(CreateNewsRequest $request): JsonResponse
    {
        $created = $this->newsService->createArticle(
            $request->payload(),
            $request->attributes->get('admin')
        );

        return ApiResponse::success(
            'Artikel berita berhasil ditambahkan.',
            $created,
            ApiResponse::OMIT,
            201
        );
    }

    public function updateArticle(UpdateNewsRequest $request): JsonResponse
    {
        $id = (int) $request->validated()['id'];
        $updated = $this->newsService->updateArticle($id, $request->payload());

        return ApiResponse::success(
            'Artikel berita berhasil diperbarui.',
            $updated
        );
    }

    public function deleteArticle(NewsIdParamRequest $request): JsonResponse
    {
        $id = (int) $request->validated()['id'];
        $deleted = $this->newsService->deleteArticle($id);

        return ApiResponse::success(
            'Artikel berita berhasil dihapus.',
            $deleted
        );
    }
}
