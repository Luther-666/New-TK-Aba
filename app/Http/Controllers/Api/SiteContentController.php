<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SiteContent\AchievementRequest;
use App\Http\Requests\SiteContent\FacilityRequest;
use App\Http\Requests\SiteContent\GalleryItemRequest;
use App\Http\Requests\SiteContent\HeroSlideRequest;
use App\Http\Requests\SiteContent\NumericIdParamRequest;
use App\Http\Requests\SiteContent\PublicGalleryQueryRequest;
use App\Http\Requests\SiteContent\UpdateAboutSchoolRequest;
use App\Http\Requests\SiteContent\UpdateFeaturedProgramsRequest;
use App\Http\Requests\SiteContent\UpdateHallwayInfoRequest;
use App\Http\Requests\SiteContent\UpdateHeroContentRequest;
use App\Http\Requests\SiteContent\UpdatePrincipalGreetingRequest;
use App\Http\Requests\SiteContent\UpdateTeachersTeamRequest;
use App\Services\SiteContentService;
use App\Services\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class SiteContentController extends Controller
{
    public function __construct(
        private readonly SiteContentService $siteContentService
    ) {}

    public function getPublicSiteContent(): JsonResponse
    {
        return ApiResponse::success(
            'Konten tampilan utama berhasil dimuat.',
            $this->siteContentService->getPublicSiteContent()
        )->header('Cache-Control', 'no-cache');
    }

    public function getPublicGallery(PublicGalleryQueryRequest $request): JsonResponse
    {
        $validated = $request->validated();

        return ApiResponse::success(
            'Daftar foto galeri berhasil dimuat.',
            $this->siteContentService->getPublicGallery($validated['category'] ?? null)
        )->header('Cache-Control', 'no-cache');
    }

    public function getPublicAchievements(): JsonResponse
    {
        return ApiResponse::success(
            'Daftar prestasi sekolah berhasil dimuat.',
            $this->siteContentService->getPublicAchievements()
        )->header('Cache-Control', 'no-cache');
    }

    public function getAdminSiteContent(): JsonResponse
    {
        return ApiResponse::success(
            'Data pengaturan tampilan berhasil dimuat.',
            $this->siteContentService->getAdminSiteContent()
        );
    }

    public function updateHeroContent(UpdateHeroContentRequest $request): JsonResponse
    {
        $hero = $this->siteContentService->updateHeroContent(
            $request->validated(),
            $request->attributes->get('admin')
        );

        return ApiResponse::success('Teks banner utama berhasil diperbarui.', $hero);
    }

    public function createHeroSlide(HeroSlideRequest $request): JsonResponse
    {
        $slide = $this->siteContentService->createHeroSlide($request->payload());

        return ApiResponse::success('Slide banner utama berhasil ditambahkan.', $slide, ApiResponse::OMIT, 201);
    }

    public function updateHeroSlide(HeroSlideRequest $request): JsonResponse
    {
        $id = (int) $request->validated()['id'];
        $slide = $this->siteContentService->updateHeroSlide($id, $request->payload());

        return ApiResponse::success('Slide banner utama berhasil diperbarui.', $slide);
    }

    public function deleteHeroSlide(NumericIdParamRequest $request): JsonResponse
    {
        $id = (int) $request->validated()['id'];
        $deleted = $this->siteContentService->deleteHeroSlide($id);

        return ApiResponse::success('Slide banner utama berhasil dihapus.', $deleted);
    }

    public function updatePrincipalGreeting(UpdatePrincipalGreetingRequest $request): JsonResponse
    {
        $greeting = $this->siteContentService->updatePrincipalGreeting(
            $request->payload(),
            $request->attributes->get('admin')
        );

        return ApiResponse::success('Sambutan kepala sekolah berhasil diperbarui.', $greeting);
    }

    public function updateHallwayInfo(UpdateHallwayInfoRequest $request): JsonResponse
    {
        $hallway = $this->siteContentService->updateHallwayInfo(
            $request->payload(),
            $request->attributes->get('admin')
        );

        return ApiResponse::success('Informasi lorong dan ruangan kelas berhasil diperbarui.', $hallway);
    }

    public function updateAboutSchool(UpdateAboutSchoolRequest $request): JsonResponse
    {
        $about = $this->siteContentService->updateAboutSchool(
            $request->payload(),
            $request->attributes->get('admin')
        );

        return ApiResponse::success('Bagian Tentang Sekolah berhasil diperbarui.', $about);
    }

    public function updateFeaturedPrograms(UpdateFeaturedProgramsRequest $request): JsonResponse
    {
        $programs = $this->siteContentService->updateFeaturedPrograms(
            $request->payload(),
            $request->attributes->get('admin')
        );

        return ApiResponse::success('Bagian Program Unggulan berhasil diperbarui.', $programs);
    }

    public function updateTeachersTeam(UpdateTeachersTeamRequest $request): JsonResponse
    {
        $team = $this->siteContentService->updateTeachersTeam(
            $request->payload(),
            $request->attributes->get('admin')
        );

        return ApiResponse::success('Data Tim Tenaga Pendidik berhasil diperbarui.', $team);
    }

    public function createFacility(FacilityRequest $request): JsonResponse
    {
        $facility = $this->siteContentService->createFacility($request->payload());

        return ApiResponse::success('Fasilitas sekolah berhasil ditambahkan.', $facility, ApiResponse::OMIT, 201);
    }

    public function updateFacility(FacilityRequest $request): JsonResponse
    {
        $id = (int) $request->validated()['id'];
        $facility = $this->siteContentService->updateFacility($id, $request->payload());

        return ApiResponse::success('Fasilitas sekolah berhasil diperbarui.', $facility);
    }

    public function deleteFacility(NumericIdParamRequest $request): JsonResponse
    {
        $id = (int) $request->validated()['id'];
        $deleted = $this->siteContentService->deleteFacility($id);

        return ApiResponse::success('Fasilitas sekolah berhasil dihapus.', $deleted);
    }

    public function createGalleryItem(GalleryItemRequest $request): JsonResponse
    {
        $item = $this->siteContentService->createGalleryItem($request->payload());

        return ApiResponse::success('Foto galeri berhasil ditambahkan.', $item, ApiResponse::OMIT, 201);
    }

    public function updateGalleryItem(GalleryItemRequest $request): JsonResponse
    {
        $id = (int) $request->validated()['id'];
        $item = $this->siteContentService->updateGalleryItem($id, $request->payload());

        return ApiResponse::success('Foto galeri berhasil diperbarui.', $item);
    }

    public function deleteGalleryItem(NumericIdParamRequest $request): JsonResponse
    {
        $id = (int) $request->validated()['id'];
        $deleted = $this->siteContentService->deleteGalleryItem($id);

        return ApiResponse::success('Foto galeri berhasil dihapus.', $deleted);
    }

    public function createAchievement(AchievementRequest $request): JsonResponse
    {
        $item = $this->siteContentService->createAchievement($request->payload());

        return ApiResponse::success('Prestasi sekolah berhasil ditambahkan.', $item, ApiResponse::OMIT, 201);
    }

    public function updateAchievement(AchievementRequest $request): JsonResponse
    {
        $id = (int) $request->validated()['id'];
        $item = $this->siteContentService->updateAchievement($id, $request->payload());

        return ApiResponse::success('Prestasi sekolah berhasil diperbarui.', $item);
    }

    public function deleteAchievement(NumericIdParamRequest $request): JsonResponse
    {
        $id = (int) $request->validated()['id'];
        $deleted = $this->siteContentService->deleteAchievement($id);

        return ApiResponse::success('Prestasi sekolah berhasil dihapus.', $deleted);
    }
}
