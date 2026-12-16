<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Services\Support\DateHelper;
use App\Services\Support\InitialSiteContent;
use App\Services\Support\MediaReferenceService;
use Illuminate\Support\Facades\DB;

class SiteContentService
{
    public const MAX_HOME_GALLERY_ITEMS = 5;

    public function __construct(
        private readonly MediaReferenceService $mediaReferenceService
    ) {}

    public function getPublicSiteContent(): array
    {
        return [
            'hero' => $this->getMergedSetting('hero_content', InitialSiteContent::heroContent()),
            'heroSlides' => $this->listHeroSlides(activeOnly: true),
            'principalGreeting' => $this->getMergedSetting('principal_greeting', InitialSiteContent::principalGreeting()),
            'hallwayInfo' => $this->getMergedSetting('hallway_info', InitialSiteContent::hallwayInfo()),
            'aboutSchool' => $this->getMergedSetting('about_school', InitialSiteContent::aboutSchool()),
            'featuredPrograms' => $this->getMergedSetting('featured_programs', InitialSiteContent::featuredPrograms()),
            'teachersTeam' => $this->getMergedSetting('teachers_team', InitialSiteContent::teachersTeam()),
            'facilities' => $this->listFacilities(activeOnly: true),
            'homeActivities' => $this->listGalleryItems(activeOnly: true, homeOnly: true),
            'achievements' => $this->listAchievements(activeOnly: true),
        ];
    }

    public function getPublicGallery(?string $category = null): array
    {
        return $this->listGalleryItems(
            activeOnly: true,
            category: $category ?: 'semua'
        );
    }

    public function getPublicAchievements(): array
    {
        return $this->listAchievements(activeOnly: true);
    }

    public function getAdminSiteContent(): array
    {
        $galleryItems = $this->listGalleryItems(activeOnly: false);
        $homeActivitiesCount = count(array_filter(
            $galleryItems,
            static fn (array $item): bool => $item['isActive'] && $item['showOnHome']
        ));

        return [
            'hero' => $this->getMergedSetting('hero_content', InitialSiteContent::heroContent()),
            'heroSlides' => $this->listHeroSlides(activeOnly: false),
            'principalGreeting' => $this->getMergedSetting('principal_greeting', InitialSiteContent::principalGreeting()),
            'hallwayInfo' => $this->getMergedSetting('hallway_info', InitialSiteContent::hallwayInfo()),
            'aboutSchool' => $this->getMergedSetting('about_school', InitialSiteContent::aboutSchool()),
            'featuredPrograms' => $this->getMergedSetting('featured_programs', InitialSiteContent::featuredPrograms()),
            'teachersTeam' => $this->getMergedSetting('teachers_team', InitialSiteContent::teachersTeam()),
            'facilities' => $this->listFacilities(activeOnly: false),
            'galleryItems' => $galleryItems,
            'achievements' => $this->listAchievements(activeOnly: false),
            'meta' => [
                'homeActivitiesCount' => $homeActivitiesCount,
                'maxHomeActivities' => self::MAX_HOME_GALLERY_ITEMS,
            ],
        ];
    }

    public function updateHeroContent(array $payload, ?array $admin = null): array
    {
        return $this->upsertSetting('hero_content', $payload, $admin['id'] ?? null);
    }

    public function updatePrincipalGreeting(array $payload, ?array $admin = null): array
    {
        return $this->upsertSetting('principal_greeting', $payload, $admin['id'] ?? null);
    }

    public function updateHallwayInfo(array $payload, ?array $admin = null): array
    {
        return $this->upsertSetting('hallway_info', $payload, $admin['id'] ?? null);
    }

    public function updateAboutSchool(array $payload, ?array $admin = null): array
    {
        return $this->upsertSetting('about_school', $payload, $admin['id'] ?? null);
    }

    public function updateFeaturedPrograms(array $payload, ?array $admin = null): array
    {
        return $this->upsertSetting('featured_programs', $payload, $admin['id'] ?? null);
    }

    public function updateTeachersTeam(array $payload, ?array $admin = null): array
    {
        return $this->upsertSetting('teachers_team', $payload, $admin['id'] ?? null);
    }

    public function createHeroSlide(array $payload): array
    {
        return DB::transaction(function () use ($payload): array {
            $mediaId = $this->mediaReferenceService->resolveVerifiedMediaId($payload['imageUrl']);

            $row = DB::selectOne(
                <<<'SQL'
                INSERT INTO hero_slides (image_url, media_id, alt_text, sort_order, is_active)
                VALUES (?, ?::uuid, ?, ?, ?)
                RETURNING id, image_url, media_id, alt_text, sort_order, is_active, created_at, updated_at
                SQL,
                [
                    $payload['imageUrl'],
                    $mediaId,
                    $payload['altText'],
                    $payload['sortOrder'],
                    $payload['isActive'],
                ]
            );

            return $this->mapHeroSlide($row);
        });
    }

    public function updateHeroSlide(int $id, array $updates): array
    {
        return DB::transaction(function () use ($id, $updates): array {
            $rows = DB::select('SELECT id, image_url, media_id, is_active FROM hero_slides FOR UPDATE');
            $target = null;
            $activeCount = 0;

            foreach ($rows as $row) {
                if ((bool) $row->is_active) {
                    $activeCount++;
                }
                if ((int) $row->id === $id) {
                    $target = $row;
                }
            }

            if ($target === null) {
                throw new ApiException(404, 'Slide banner tidak ditemukan.');
            }

            if ((bool) $target->is_active && array_key_exists('isActive', $updates) && $updates['isActive'] === false) {
                if ($activeCount <= 1) {
                    throw new ApiException(400, 'Minimal harus ada 1 slide banner utama yang aktif.');
                }
            }

            $setClauses = [];
            $params = [];
            $nextMediaId = $target->media_id ?: $this->mediaReferenceService->extractMediaIdFromUrl($target->image_url);

            if (array_key_exists('imageUrl', $updates)) {
                $nextMediaId = $this->mediaReferenceService->resolveVerifiedMediaId($updates['imageUrl']);
                $setClauses[] = 'image_url = ?';
                $params[] = $updates['imageUrl'];
                $setClauses[] = 'media_id = ?::uuid';
                $params[] = $nextMediaId;
            }
            if (array_key_exists('altText', $updates)) {
                $setClauses[] = 'alt_text = ?';
                $params[] = $updates['altText'];
            }
            if (array_key_exists('sortOrder', $updates)) {
                $setClauses[] = 'sort_order = ?';
                $params[] = $updates['sortOrder'];
            }
            if (array_key_exists('isActive', $updates)) {
                $setClauses[] = 'is_active = ?';
                $params[] = $updates['isActive'];
            }

            $setClauses[] = 'updated_at = NOW()';
            $params[] = $id;

            $sql = 'UPDATE hero_slides SET ' . implode(', ', $setClauses) . ' WHERE id = ? RETURNING id, image_url, media_id, alt_text, sort_order, is_active, created_at, updated_at';
            $updated = DB::selectOne($sql, $params);

            $oldMediaId = $target->media_id ?: $this->mediaReferenceService->extractMediaIdFromUrl($target->image_url);
            if ($oldMediaId && $oldMediaId !== $nextMediaId) {
                $this->mediaReferenceService->deleteIfUnreferenced($oldMediaId);
            }

            return $this->mapHeroSlide($updated);
        });
    }

    public function deleteHeroSlide(int $id): array
    {
        return DB::transaction(function () use ($id): array {
            $rows = DB::select('SELECT id, image_url, media_id, is_active FROM hero_slides FOR UPDATE');
            $target = null;
            $activeCount = 0;

            foreach ($rows as $row) {
                if ((bool) $row->is_active) {
                    $activeCount++;
                }
                if ((int) $row->id === $id) {
                    $target = $row;
                }
            }

            if ($target === null) {
                throw new ApiException(404, 'Slide banner tidak ditemukan.');
            }

            if ((bool) $target->is_active && $activeCount <= 1) {
                throw new ApiException(400, 'Slide banner aktif terakhir tidak dapat dihapus agar tampilan utama tidak kosong.');
            }

            DB::delete('DELETE FROM hero_slides WHERE id = ?', [$id]);

            $oldMediaId = $target->media_id ?: $this->mediaReferenceService->extractMediaIdFromUrl($target->image_url);
            if ($oldMediaId) {
                $this->mediaReferenceService->deleteIfUnreferenced($oldMediaId);
            }

            return ['id' => $id];
        });
    }

    public function createFacility(array $payload): array
    {
        return DB::transaction(function () use ($payload): array {
            $mediaId = $this->mediaReferenceService->resolveVerifiedMediaId($payload['imageUrl']);
            $imageAlt = ($payload['imageAlt'] ?? '') !== '' ? $payload['imageAlt'] : $payload['title'];

            $row = DB::selectOne(
                <<<'SQL'
                INSERT INTO school_facilities (
                    title, description, image_url, media_id, image_alt, placeholder_icon, sort_order, is_active
                )
                VALUES (?, ?, ?, ?::uuid, ?, ?, ?, ?)
                RETURNING id, title, description, image_url, media_id, image_alt, placeholder_icon, sort_order, is_active, created_at, updated_at
                SQL,
                [
                    $payload['title'],
                    $payload['description'],
                    $payload['imageUrl'],
                    $mediaId,
                    $imageAlt,
                    $payload['placeholderIcon'],
                    $payload['sortOrder'],
                    $payload['isActive'],
                ]
            );

            return $this->mapFacility($row);
        });
    }

    public function updateFacility(int $id, array $updates): array
    {
        return DB::transaction(function () use ($id, $updates): array {
            $target = DB::selectOne(
                'SELECT id, image_url, media_id FROM school_facilities WHERE id = ? FOR UPDATE',
                [$id]
            );

            if ($target === null) {
                throw new ApiException(404, 'Data fasilitas sekolah tidak ditemukan.');
            }

            $setClauses = [];
            $params = [];
            $nextMediaId = $target->media_id ?: $this->mediaReferenceService->extractMediaIdFromUrl($target->image_url);

            if (array_key_exists('title', $updates)) {
                $setClauses[] = 'title = ?';
                $params[] = $updates['title'];
            }
            if (array_key_exists('description', $updates)) {
                $setClauses[] = 'description = ?';
                $params[] = $updates['description'];
            }
            if (array_key_exists('imageUrl', $updates)) {
                $nextMediaId = $this->mediaReferenceService->resolveVerifiedMediaId($updates['imageUrl']);
                $setClauses[] = 'image_url = ?';
                $params[] = $updates['imageUrl'];
                $setClauses[] = 'media_id = ?::uuid';
                $params[] = $nextMediaId;
            }
            if (array_key_exists('imageAlt', $updates)) {
                $setClauses[] = 'image_alt = ?';
                $params[] = $updates['imageAlt'];
            }
            if (array_key_exists('placeholderIcon', $updates)) {
                $setClauses[] = 'placeholder_icon = ?';
                $params[] = $updates['placeholderIcon'];
            }
            if (array_key_exists('sortOrder', $updates)) {
                $setClauses[] = 'sort_order = ?';
                $params[] = $updates['sortOrder'];
            }
            if (array_key_exists('isActive', $updates)) {
                $setClauses[] = 'is_active = ?';
                $params[] = $updates['isActive'];
            }

            $setClauses[] = 'updated_at = NOW()';
            $params[] = $id;

            $sql = 'UPDATE school_facilities SET ' . implode(', ', $setClauses) . ' WHERE id = ? RETURNING id, title, description, image_url, media_id, image_alt, placeholder_icon, sort_order, is_active, created_at, updated_at';
            $updated = DB::selectOne($sql, $params);

            $oldMediaId = $target->media_id ?: $this->mediaReferenceService->extractMediaIdFromUrl($target->image_url);
            if ($oldMediaId && $oldMediaId !== $nextMediaId) {
                $this->mediaReferenceService->deleteIfUnreferenced($oldMediaId);
            }

            return $this->mapFacility($updated);
        });
    }

    public function deleteFacility(int $id): array
    {
        return DB::transaction(function () use ($id): array {
            $deleted = DB::selectOne(
                'DELETE FROM school_facilities WHERE id = ? RETURNING id, image_url, media_id',
                [$id]
            );

            if ($deleted === null) {
                throw new ApiException(404, 'Data fasilitas sekolah tidak ditemukan.');
            }

            $oldMediaId = $deleted->media_id ?: $this->mediaReferenceService->extractMediaIdFromUrl($deleted->image_url);
            if ($oldMediaId) {
                $this->mediaReferenceService->deleteIfUnreferenced($oldMediaId);
            }

            return ['id' => (int) $deleted->id];
        });
    }

    public function createGalleryItem(array $payload): array
    {
        return DB::transaction(function () use ($payload): array {
            $mediaId = $this->mediaReferenceService->resolveVerifiedMediaId($payload['imageUrl']);
            $homeFlags = $this->enforceHomeGalleryInvariants(
                excludeId: null,
                isActive: (bool) $payload['isActive'],
                showOnHome: (bool) $payload['showOnHome'],
                isHomeFeatured: (bool) $payload['isHomeFeatured']
            );

            $shortDescription = ($payload['shortDescription'] ?? '') !== ''
                ? $payload['shortDescription']
                : mb_substr($payload['caption'], 0, 140);
            $imageAlt = ($payload['imageAlt'] ?? '') !== '' ? $payload['imageAlt'] : $payload['title'];

            $row = DB::selectOne(
                <<<'SQL'
                INSERT INTO gallery_items (
                    title, short_description, caption, category, image_url, media_id, image_alt,
                    show_on_home, is_home_featured, home_badge, sort_order, is_active
                )
                VALUES (?, ?, ?, ?, ?, ?::uuid, ?, ?, ?, ?, ?, ?)
                RETURNING id, title, short_description, caption, category, image_url, media_id, image_alt,
                          show_on_home, is_home_featured, home_badge, sort_order, is_active, created_at, updated_at
                SQL,
                [
                    $payload['title'],
                    $shortDescription,
                    $payload['caption'],
                    $payload['category'],
                    $payload['imageUrl'],
                    $mediaId,
                    $imageAlt,
                    $homeFlags['showOnHome'],
                    $homeFlags['isHomeFeatured'],
                    $payload['homeBadge'] ?? '',
                    $payload['sortOrder'],
                    $payload['isActive'],
                ]
            );

            return $this->mapGalleryItem($row);
        });
    }

    public function updateGalleryItem(int $id, array $updates): array
    {
        return DB::transaction(function () use ($id, $updates): array {
            $current = DB::selectOne(
                <<<'SQL'
                SELECT id, image_url, media_id, is_active, show_on_home, is_home_featured
                FROM gallery_items
                WHERE id = ?
                FOR UPDATE
                SQL,
                [$id]
            );

            if ($current === null) {
                throw new ApiException(404, 'Foto galeri tidak ditemukan.');
            }

            $nextIsActive = array_key_exists('isActive', $updates)
                ? (bool) $updates['isActive']
                : (bool) $current->is_active;
            $requestedShowOnHome = array_key_exists('showOnHome', $updates)
                ? (bool) $updates['showOnHome']
                : (bool) $current->show_on_home;
            $requestedIsHomeFeatured = array_key_exists('isHomeFeatured', $updates)
                ? (bool) $updates['isHomeFeatured']
                : (bool) $current->is_home_featured;

            $homeFlags = $this->enforceHomeGalleryInvariants(
                excludeId: $id,
                isActive: $nextIsActive,
                showOnHome: $requestedShowOnHome,
                isHomeFeatured: $requestedIsHomeFeatured
            );

            $setClauses = [];
            $params = [];
            $nextMediaId = $current->media_id ?: $this->mediaReferenceService->extractMediaIdFromUrl($current->image_url);

            if (array_key_exists('title', $updates)) {
                $setClauses[] = 'title = ?';
                $params[] = $updates['title'];
            }
            if (array_key_exists('shortDescription', $updates)) {
                $setClauses[] = 'short_description = ?';
                $params[] = $updates['shortDescription'];
            }
            if (array_key_exists('caption', $updates)) {
                $setClauses[] = 'caption = ?';
                $params[] = $updates['caption'];
            }
            if (array_key_exists('category', $updates)) {
                $setClauses[] = 'category = ?';
                $params[] = $updates['category'];
            }
            if (array_key_exists('imageUrl', $updates)) {
                $nextMediaId = $this->mediaReferenceService->resolveVerifiedMediaId($updates['imageUrl']);
                $setClauses[] = 'image_url = ?';
                $params[] = $updates['imageUrl'];
                $setClauses[] = 'media_id = ?::uuid';
                $params[] = $nextMediaId;
            }
            if (array_key_exists('imageAlt', $updates)) {
                $setClauses[] = 'image_alt = ?';
                $params[] = $updates['imageAlt'];
            }
            if (array_key_exists('homeBadge', $updates)) {
                $setClauses[] = 'home_badge = ?';
                $params[] = $updates['homeBadge'];
            }
            if (array_key_exists('sortOrder', $updates)) {
                $setClauses[] = 'sort_order = ?';
                $params[] = $updates['sortOrder'];
            }

            $setClauses[] = 'is_active = ?';
            $params[] = $nextIsActive;
            $setClauses[] = 'show_on_home = ?';
            $params[] = $homeFlags['showOnHome'];
            $setClauses[] = 'is_home_featured = ?';
            $params[] = $homeFlags['isHomeFeatured'];
            $setClauses[] = 'updated_at = NOW()';
            $params[] = $id;

            $sql = 'UPDATE gallery_items SET ' . implode(', ', $setClauses) . ' WHERE id = ? RETURNING id, title, short_description, caption, category, image_url, media_id, image_alt, show_on_home, is_home_featured, home_badge, sort_order, is_active, created_at, updated_at';
            $updated = DB::selectOne($sql, $params);

            $oldMediaId = $current->media_id ?: $this->mediaReferenceService->extractMediaIdFromUrl($current->image_url);
            if ($oldMediaId && $oldMediaId !== $nextMediaId) {
                $this->mediaReferenceService->deleteIfUnreferenced($oldMediaId);
            }

            return $this->mapGalleryItem($updated);
        });
    }

    public function deleteGalleryItem(int $id): array
    {
        return DB::transaction(function () use ($id): array {
            $deleted = DB::selectOne(
                'DELETE FROM gallery_items WHERE id = ? RETURNING id, image_url, media_id',
                [$id]
            );

            if ($deleted === null) {
                throw new ApiException(404, 'Foto galeri tidak ditemukan.');
            }

            $oldMediaId = $deleted->media_id ?: $this->mediaReferenceService->extractMediaIdFromUrl($deleted->image_url);
            if ($oldMediaId) {
                $this->mediaReferenceService->deleteIfUnreferenced($oldMediaId);
            }

            return ['id' => (int) $deleted->id];
        });
    }

    public function createAchievement(array $payload): array
    {
        return DB::transaction(function () use ($payload): array {
            $mediaId = $this->mediaReferenceService->resolveVerifiedMediaId($payload['imageUrl']);
            $imageAlt = ($payload['imageAlt'] ?? '') !== '' ? $payload['imageAlt'] : $payload['title'];

            $row = DB::selectOne(
                <<<'SQL'
                INSERT INTO school_achievements (
                    title, description, achievement_year, category, image_url, media_id, image_alt, sort_order, is_active
                )
                VALUES (?, ?, ?, ?, ?, ?::uuid, ?, ?, ?)
                RETURNING id, title, description, achievement_year, category, image_url, media_id, image_alt,
                          sort_order, is_active, created_at, updated_at
                SQL,
                [
                    $payload['title'],
                    $payload['description'],
                    $payload['achievementYear'],
                    $payload['category'] ?? 'Prestasi Sekolah',
                    $payload['imageUrl'],
                    $mediaId,
                    $imageAlt,
                    $payload['sortOrder'],
                    $payload['isActive'],
                ]
            );

            return $this->mapAchievement($row);
        });
    }

    public function updateAchievement(int $id, array $updates): array
    {
        return DB::transaction(function () use ($id, $updates): array {
            $target = DB::selectOne(
                'SELECT id, image_url, media_id FROM school_achievements WHERE id = ? FOR UPDATE',
                [$id]
            );

            if ($target === null) {
                throw new ApiException(404, 'Data prestasi sekolah tidak ditemukan.');
            }

            $setClauses = [];
            $params = [];
            $nextMediaId = $target->media_id ?: $this->mediaReferenceService->extractMediaIdFromUrl($target->image_url);

            if (array_key_exists('title', $updates)) {
                $setClauses[] = 'title = ?';
                $params[] = $updates['title'];
            }
            if (array_key_exists('description', $updates)) {
                $setClauses[] = 'description = ?';
                $params[] = $updates['description'];
            }
            if (array_key_exists('achievementYear', $updates)) {
                $setClauses[] = 'achievement_year = ?';
                $params[] = $updates['achievementYear'];
            }
            if (array_key_exists('category', $updates)) {
                $setClauses[] = 'category = ?';
                $params[] = $updates['category'];
            }
            if (array_key_exists('imageUrl', $updates)) {
                $nextMediaId = $this->mediaReferenceService->resolveVerifiedMediaId($updates['imageUrl']);
                $setClauses[] = 'image_url = ?';
                $params[] = $updates['imageUrl'];
                $setClauses[] = 'media_id = ?::uuid';
                $params[] = $nextMediaId;
            }
            if (array_key_exists('imageAlt', $updates)) {
                $setClauses[] = 'image_alt = ?';
                $params[] = $updates['imageAlt'];
            }
            if (array_key_exists('sortOrder', $updates)) {
                $setClauses[] = 'sort_order = ?';
                $params[] = $updates['sortOrder'];
            }
            if (array_key_exists('isActive', $updates)) {
                $setClauses[] = 'is_active = ?';
                $params[] = $updates['isActive'];
            }

            $setClauses[] = 'updated_at = NOW()';
            $params[] = $id;

            $sql = 'UPDATE school_achievements SET ' . implode(', ', $setClauses) . ' WHERE id = ? RETURNING id, title, description, achievement_year, category, image_url, media_id, image_alt, sort_order, is_active, created_at, updated_at';
            $updated = DB::selectOne($sql, $params);

            $oldMediaId = $target->media_id ?: $this->mediaReferenceService->extractMediaIdFromUrl($target->image_url);
            if ($oldMediaId && $oldMediaId !== $nextMediaId) {
                $this->mediaReferenceService->deleteIfUnreferenced($oldMediaId);
            }

            return $this->mapAchievement($updated);
        });
    }

    public function deleteAchievement(int $id): array
    {
        return DB::transaction(function () use ($id): array {
            $deleted = DB::selectOne(
                'DELETE FROM school_achievements WHERE id = ? RETURNING id, image_url, media_id',
                [$id]
            );

            if ($deleted === null) {
                throw new ApiException(404, 'Data prestasi sekolah tidak ditemukan.');
            }

            $oldMediaId = $deleted->media_id ?: $this->mediaReferenceService->extractMediaIdFromUrl($deleted->image_url);
            if ($oldMediaId) {
                $this->mediaReferenceService->deleteIfUnreferenced($oldMediaId);
            }

            return ['id' => (int) $deleted->id];
        });
    }

    private function getMergedSetting(string $key, array $default): array
    {
        $row = DB::selectOne('SELECT value FROM site_settings WHERE key = ? LIMIT 1', [$key]);
        if ($row === null || $row->value === null) {
            return $default;
        }

        $decoded = is_string($row->value) ? json_decode($row->value, true) : (array) $row->value;
        if (!is_array($decoded)) {
            return $default;
        }

        return array_merge($default, $decoded);
    }

    private function upsertSetting(string $key, array $value, ?string $adminId): array
    {
        return DB::transaction(function () use ($key, $value, $adminId): array {
            $existing = DB::selectOne('SELECT value FROM site_settings WHERE key = ? FOR UPDATE', [$key]);
            $previousValue = null;
            if ($existing !== null && $existing->value !== null) {
                $decoded = is_string($existing->value) ? json_decode($existing->value, true) : (array) $existing->value;
                if (is_array($decoded)) {
                    $previousValue = $decoded;
                }
            }

            $nextValue = $value;
            $tracksPhoto = in_array($key, [
                'principal_greeting',
                'hallway_info',
                'about_school',
                'featured_programs',
                'teachers_team',
            ], true);

            if ($key === 'principal_greeting' || $key === 'hallway_info') {
                $nextValue['photoMediaId'] = $this->mediaReferenceService->resolveVerifiedMediaId($nextValue['photoUrl'] ?? null);
            } elseif ($key === 'about_school') {
                $nextValue['primaryPhotoMediaId'] = $this->mediaReferenceService->resolveVerifiedMediaId($nextValue['primaryPhotoUrl'] ?? null);
                $nextValue['secondaryPhotoMediaId'] = $this->mediaReferenceService->resolveVerifiedMediaId($nextValue['secondaryPhotoUrl'] ?? null);
            } elseif ($key === 'featured_programs' && isset($nextValue['programs']) && is_array($nextValue['programs'])) {
                $resolvedPrograms = [];
                foreach ($nextValue['programs'] as $prog) {
                    $prog['imageMediaId'] = $this->mediaReferenceService->resolveVerifiedMediaId($prog['imageUrl'] ?? null);
                    $resolvedPrograms[] = $prog;
                }
                $nextValue['programs'] = $resolvedPrograms;
            } elseif ($key === 'teachers_team' && isset($nextValue['teachers']) && is_array($nextValue['teachers'])) {
                $resolvedTeachers = [];
                foreach ($nextValue['teachers'] as $teacher) {
                    $teacher['photoMediaId'] = $this->mediaReferenceService->resolveVerifiedMediaId($teacher['photoUrl'] ?? null);
                    $resolvedTeachers[] = $teacher;
                }
                $nextValue['teachers'] = $resolvedTeachers;
            }

            $row = DB::selectOne(
                <<<'SQL'
                INSERT INTO site_settings (key, value, updated_by, updated_at)
                VALUES (?, ?::jsonb, ?::uuid, NOW())
                ON CONFLICT (key) DO UPDATE
                SET value = EXCLUDED.value,
                    updated_by = EXCLUDED.updated_by,
                    updated_at = NOW()
                RETURNING value
                SQL,
                [
                    $key,
                    json_encode($nextValue, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    $adminId,
                ]
            );

            if ($tracksPhoto && $previousValue !== null) {
                $oldIds = $this->collectSettingMediaIds($key, $previousValue);
                $newIds = $this->collectSettingMediaIds($key, $nextValue);
                foreach ($oldIds as $oldMediaId) {
                    if (!in_array($oldMediaId, $newIds, true)) {
                        $this->mediaReferenceService->deleteIfUnreferenced($oldMediaId);
                    }
                }
            }

            $stored = is_string($row->value) ? json_decode($row->value, true) : (array) $row->value;

            return is_array($stored) ? $stored : $nextValue;
        });
    }

    /**
     * @return array<int, string>
     */
    private function collectSettingMediaIds(string $key, array $obj): array
    {
        $ids = [];

        if ($key === 'principal_greeting' || $key === 'hallway_info') {
            $id = $obj['photoMediaId'] ?? $this->mediaReferenceService->extractMediaIdFromUrl($obj['photoUrl'] ?? null);
            if ($id) {
                $ids[] = $id;
            }
        } elseif ($key === 'about_school') {
            $id1 = $obj['primaryPhotoMediaId'] ?? $this->mediaReferenceService->extractMediaIdFromUrl($obj['primaryPhotoUrl'] ?? null);
            $id2 = $obj['secondaryPhotoMediaId'] ?? $this->mediaReferenceService->extractMediaIdFromUrl($obj['secondaryPhotoUrl'] ?? null);
            if ($id1) {
                $ids[] = $id1;
            }
            if ($id2) {
                $ids[] = $id2;
            }
        } elseif ($key === 'featured_programs' && isset($obj['programs']) && is_array($obj['programs'])) {
            foreach ($obj['programs'] as $prog) {
                if (!is_array($prog)) {
                    continue;
                }
                $id = $prog['imageMediaId'] ?? $this->mediaReferenceService->extractMediaIdFromUrl($prog['imageUrl'] ?? null);
                if ($id) {
                    $ids[] = $id;
                }
            }
        } elseif ($key === 'teachers_team' && isset($obj['teachers']) && is_array($obj['teachers'])) {
            foreach ($obj['teachers'] as $teacher) {
                if (!is_array($teacher)) {
                    continue;
                }
                $id = $teacher['photoMediaId'] ?? $this->mediaReferenceService->extractMediaIdFromUrl($teacher['photoUrl'] ?? null);
                if ($id) {
                    $ids[] = $id;
                }
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * @return array{showOnHome: bool, isHomeFeatured: bool}
     */
    private function enforceHomeGalleryInvariants(?int $excludeId, bool $isActive, bool $showOnHome, bool $isHomeFeatured): array
    {
        DB::selectOne("SELECT pg_advisory_xact_lock(hashtext('cms_gallery_home'))");

        $nextShowOnHome = $showOnHome;
        $nextIsHomeFeatured = $isHomeFeatured;

        if (!$isActive) {
            $nextShowOnHome = false;
            $nextIsHomeFeatured = false;
        } elseif ($nextIsHomeFeatured) {
            $nextShowOnHome = true;
        }

        if ($nextShowOnHome) {
            $params = [];
            $excludeClause = '';
            if ($excludeId !== null) {
                $excludeClause = 'AND id <> ?';
                $params[] = $excludeId;
            }

            $countRow = DB::selectOne(
                "SELECT COUNT(*)::int AS total FROM gallery_items WHERE is_active = true AND show_on_home = true {$excludeClause}",
                $params
            );

            if ((int) ($countRow->total ?? 0) >= self::MAX_HOME_GALLERY_ITEMS) {
                throw new ApiException(
                    400,
                    'Maksimal 5 foto galeri yang dapat ditampilkan di Beranda. Nonaktifkan opsi Tampil di Beranda pada salah satu foto lain terlebih dahulu.'
                );
            }
        }

        if ($nextIsHomeFeatured) {
            if ($excludeId !== null) {
                DB::update(
                    'UPDATE gallery_items SET is_home_featured = false, updated_at = NOW() WHERE is_home_featured = true AND id <> ?',
                    [$excludeId]
                );
            } else {
                DB::update(
                    'UPDATE gallery_items SET is_home_featured = false, updated_at = NOW() WHERE is_home_featured = true'
                );
            }
        }

        return [
            'showOnHome' => $nextShowOnHome,
            'isHomeFeatured' => $nextIsHomeFeatured,
        ];
    }

    private function listHeroSlides(bool $activeOnly = false): array
    {
        $where = $activeOnly ? 'WHERE is_active = true' : '';
        $rows = DB::select(
            "SELECT id, image_url, media_id, alt_text, sort_order, is_active, created_at, updated_at FROM hero_slides {$where} ORDER BY sort_order ASC, id ASC"
        );

        return array_map(fn (object $row): array => $this->mapHeroSlide($row), $rows);
    }

    private function listFacilities(bool $activeOnly = false): array
    {
        $where = $activeOnly ? 'WHERE is_active = true' : '';
        $rows = DB::select(
            "SELECT id, title, description, image_url, media_id, image_alt, placeholder_icon, sort_order, is_active, created_at, updated_at FROM school_facilities {$where} ORDER BY sort_order ASC, id ASC"
        );

        return array_map(fn (object $row): array => $this->mapFacility($row), $rows);
    }

    private function listGalleryItems(bool $activeOnly = false, ?string $category = null, bool $homeOnly = false): array
    {
        $whereClauses = [];
        $params = [];

        if ($activeOnly) {
            $whereClauses[] = 'is_active = true';
        }
        if ($homeOnly) {
            $whereClauses[] = 'show_on_home = true';
        }
        if ($category !== null && $category !== '' && $category !== 'semua') {
            $whereClauses[] = 'category = ?';
            $params[] = $category;
        }

        $whereSql = $whereClauses !== [] ? 'WHERE ' . implode(' AND ', $whereClauses) : '';
        $orderSql = $homeOnly
            ? 'ORDER BY is_home_featured DESC, sort_order ASC, id ASC LIMIT 5'
            : 'ORDER BY sort_order ASC, id ASC';

        $rows = DB::select(
            "SELECT id, title, short_description, caption, category, image_url, media_id, image_alt, show_on_home, is_home_featured, home_badge, sort_order, is_active, created_at, updated_at FROM gallery_items {$whereSql} {$orderSql}",
            $params
        );

        return array_map(fn (object $row): array => $this->mapGalleryItem($row), $rows);
    }

    private function listAchievements(bool $activeOnly = false): array
    {
        $where = $activeOnly ? 'WHERE is_active = true' : '';
        $rows = DB::select(
            "SELECT id, title, description, achievement_year, category, image_url, media_id, image_alt, sort_order, is_active, created_at, updated_at FROM school_achievements {$where} ORDER BY achievement_year DESC, sort_order ASC, id DESC"
        );

        return array_map(fn (object $row): array => $this->mapAchievement($row), $rows);
    }

    private function mapHeroSlide(object $row): array
    {
        return [
            'id' => (int) $row->id,
            'imageUrl' => $row->image_url,
            'mediaId' => $row->media_id ?: null,
            'altText' => $row->alt_text,
            'sortOrder' => (int) $row->sort_order,
            'isActive' => (bool) $row->is_active,
            'createdAt' => DateHelper::toIsoString($row->created_at),
            'updatedAt' => DateHelper::toIsoString($row->updated_at),
        ];
    }

    private function mapFacility(object $row): array
    {
        return [
            'id' => (int) $row->id,
            'title' => $row->title,
            'description' => $row->description,
            'imageUrl' => $row->image_url ?? null,
            'mediaId' => $row->media_id ?: null,
            'imageAlt' => $row->image_alt ?? '',
            'placeholderIcon' => $row->placeholder_icon ?: 'trees',
            'sortOrder' => (int) $row->sort_order,
            'isActive' => (bool) $row->is_active,
            'createdAt' => DateHelper::toIsoString($row->created_at),
            'updatedAt' => DateHelper::toIsoString($row->updated_at),
        ];
    }

    private function mapGalleryItem(object $row): array
    {
        return [
            'id' => (int) $row->id,
            'title' => $row->title,
            'shortDescription' => $row->short_description ?? '',
            'caption' => $row->caption,
            'category' => $row->category,
            'imageUrl' => $row->image_url,
            'mediaId' => $row->media_id ?: null,
            'imageAlt' => $row->image_alt ?? '',
            'showOnHome' => (bool) $row->show_on_home,
            'isHomeFeatured' => (bool) $row->is_home_featured,
            'homeBadge' => $row->home_badge ?? '',
            'sortOrder' => (int) $row->sort_order,
            'isActive' => (bool) $row->is_active,
            'createdAt' => DateHelper::toIsoString($row->created_at),
            'updatedAt' => DateHelper::toIsoString($row->updated_at),
        ];
    }

    private function mapAchievement(object $row): array
    {
        return [
            'id' => (int) $row->id,
            'title' => $row->title,
            'description' => $row->description,
            'achievementYear' => $row->achievement_year,
            'category' => $row->category ?: 'Prestasi Sekolah',
            'imageUrl' => $row->image_url ?? null,
            'mediaId' => $row->media_id ?: null,
            'imageAlt' => $row->image_alt ?? '',
            'sortOrder' => (int) $row->sort_order,
            'isActive' => (bool) $row->is_active,
            'createdAt' => DateHelper::toIsoString($row->created_at),
            'updatedAt' => DateHelper::toIsoString($row->updated_at),
        ];
    }
}
