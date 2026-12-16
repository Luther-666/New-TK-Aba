<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Services\Support\DateHelper;
use App\Services\Support\LikeEscapeHelper;
use App\Services\Support\MediaReferenceService;
use App\Services\Support\PgArrayHelper;
use Illuminate\Support\Facades\DB;
use Normalizer;

class NewsService
{
    public const CATEGORY_CHIP_MAP = [
        'Kegiatan' => 'chip-sage',
        'Pengumuman' => 'chip-sun',
        'Parenting' => 'chip-peach',
        'Prestasi' => 'chip-sun',
    ];

    private const PUBLIC_SELECT_COLUMNS = <<<'SQL'
        id,
        slug,
        title,
        category,
        chip_class,
        excerpt,
        paragraphs,
        image_url,
        image_alt,
        placeholder_label,
        is_featured,
        is_published,
        TO_CHAR(published_date, 'YYYY-MM-DD') AS published_date,
        author_name,
        created_at,
        updated_at
    SQL;

    private const ADMIN_SELECT_COLUMNS = <<<'SQL'
        id,
        slug,
        title,
        category,
        chip_class,
        excerpt,
        paragraphs,
        image_url,
        image_alt,
        placeholder_label,
        is_featured,
        is_published,
        TO_CHAR(published_date, 'YYYY-MM-DD') AS published_date,
        author_name,
        created_at,
        updated_at,
        author_id
    SQL;

    private const UPDATABLE_COLUMN_MAP = [
        ['key' => 'slug', 'column' => 'slug', 'cast' => ''],
        ['key' => 'title', 'column' => 'title', 'cast' => ''],
        ['key' => 'category', 'column' => 'category', 'cast' => ''],
        ['key' => 'chipClass', 'column' => 'chip_class', 'cast' => ''],
        ['key' => 'excerpt', 'column' => 'excerpt', 'cast' => ''],
        ['key' => 'paragraphs', 'column' => 'paragraphs', 'cast' => '::text[]'],
        ['key' => 'imageUrl', 'column' => 'image_url', 'cast' => ''],
        ['key' => 'imageAlt', 'column' => 'image_alt', 'cast' => ''],
        ['key' => 'placeholderLabel', 'column' => 'placeholder_label', 'cast' => ''],
        ['key' => 'isFeatured', 'column' => 'is_featured', 'cast' => ''],
        ['key' => 'isPublished', 'column' => 'is_published', 'cast' => ''],
        ['key' => 'publishedDate', 'column' => 'published_date', 'cast' => '::date'],
        ['key' => 'authorName', 'column' => 'author_name', 'cast' => ''],
    ];

    public function __construct(
        private readonly MediaReferenceService $mediaReferenceService
    ) {}

    /**
     * @param array{category: ?string, search: ?string, page: int, limit: int, includeFeatured: bool} $filters
     * @return array{items: array<int, array<string, mixed>>, meta: array<string, mixed>}
     */
    public function listPublicNews(array $filters): array
    {
        $whereClauses = ['is_published = true'];
        $params = [];

        if ($filters['category'] !== null && $filters['category'] !== 'Semua') {
            $whereClauses[] = 'category = ?';
            $params[] = $filters['category'];
        }

        if ($filters['search'] !== null) {
            $pattern = '%' . LikeEscapeHelper::escape($filters['search']) . '%';
            $whereClauses[] = "(title ILIKE ? ESCAPE '!' OR excerpt ILIKE ? ESCAPE '!' OR category ILIKE ? ESCAPE '!')";
            $params[] = $pattern;
            $params[] = $pattern;
            $params[] = $pattern;
        }

        $result = $this->executePaginatedQuery(
            $whereClauses,
            $params,
            $filters['page'],
            $filters['limit'],
            isAdmin: false
        );

        $total = $result['total'];
        $totalPages = $total === 0 ? 0 : (int) ceil($total / $filters['limit']);
        $meta = [
            'page' => $filters['page'],
            'limit' => $filters['limit'],
            'total' => $total,
            'totalPages' => $totalPages,
        ];

        if ($filters['includeFeatured']) {
            $meta['featured'] = $this->findFeaturedPublicArticle();
        }

        return [
            'items' => $result['items'],
            'meta' => $meta,
        ];
    }

    /**
     * @return array{article: array<string, mixed>, related: array<int, array<string, mixed>>}
     */
    public function getPublicNewsBySlug(string $slug): array
    {
        $select = self::PUBLIC_SELECT_COLUMNS;
        $row = DB::selectOne(
            "SELECT {$select} FROM news_articles WHERE slug = ? AND is_published = true LIMIT 1",
            [$slug]
        );

        if ($row === null) {
            throw new ApiException(404, 'Artikel berita tidak ditemukan.');
        }

        $article = $this->mapPublicArticle($row);

        $relatedRows = DB::select(
            "SELECT {$select} FROM news_articles WHERE is_published = true AND id <> ? ORDER BY published_date DESC, id DESC LIMIT 3",
            [$article['id']]
        );

        return [
            'article' => $article,
            'related' => array_map($this->mapPublicArticle(...), $relatedRows),
        ];
    }

    /**
     * @param array{category: ?string, status: ?string, search: ?string, page: int, limit: int} $filters
     * @return array{items: array<int, array<string, mixed>>, meta: array<string, int>}
     */
    public function listAdminNews(array $filters): array
    {
        $whereClauses = [];
        $params = [];

        if ($filters['category'] !== null && $filters['category'] !== 'Semua') {
            $whereClauses[] = 'category = ?';
            $params[] = $filters['category'];
        }

        if ($filters['status'] === 'published') {
            $whereClauses[] = 'is_published = true';
        } elseif ($filters['status'] === 'draft') {
            $whereClauses[] = 'is_published = false';
        }

        if ($filters['search'] !== null) {
            $pattern = '%' . LikeEscapeHelper::escape($filters['search']) . '%';
            $whereClauses[] = "(title ILIKE ? ESCAPE '!' OR excerpt ILIKE ? ESCAPE '!' OR category ILIKE ? ESCAPE '!' OR author_name ILIKE ? ESCAPE '!' OR slug ILIKE ? ESCAPE '!')";
            array_push($params, $pattern, $pattern, $pattern, $pattern, $pattern);
        }

        $result = $this->executePaginatedQuery(
            $whereClauses,
            $params,
            $filters['page'],
            $filters['limit'],
            isAdmin: true
        );

        $total = $result['total'];
        $totalPages = $total === 0 ? 0 : (int) ceil($total / $filters['limit']);

        return [
            'items' => $result['items'],
            'meta' => [
                'page' => $filters['page'],
                'limit' => $filters['limit'],
                'total' => $total,
                'totalPages' => $totalPages,
            ],
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, mixed>|null $admin
     * @return array<string, mixed>
     */
    public function createArticle(array $payload, ?array $admin): array
    {
        $chipClass = $payload['chipClass'] ?? (self::CATEGORY_CHIP_MAP[$payload['category']] ?? 'chip-sage');
        $authorName = $payload['authorName'] ?? (($admin['fullName'] ?? null) ?: 'Admin Sekolah');
        $authorId = $admin['id'] ?? null;

        return DB::transaction(function () use ($payload, $chipClass, $authorName, $authorId): array {
            $resolvedSlug = $this->resolveSlugForCreate($payload['slug'] ?? null, $payload['title']);

            if ($payload['isFeatured'] === true) {
                DB::update('UPDATE news_articles SET is_featured = false, updated_at = NOW() WHERE is_featured = true');
            }

            $select = self::ADMIN_SELECT_COLUMNS;
            $row = DB::selectOne(
                <<<SQL
                INSERT INTO news_articles (
                    slug, title, category, chip_class, excerpt, paragraphs,
                    image_url, image_alt, placeholder_label, is_featured,
                    is_published, published_date, author_name, author_id
                )
                VALUES (?, ?, ?, ?, ?, ?::text[], ?, ?, ?, ?, ?, ?::date, ?, ?)
                RETURNING {$select}
                SQL,
                [
                    $resolvedSlug,
                    $payload['title'],
                    $payload['category'],
                    $chipClass,
                    $payload['excerpt'],
                    PgArrayHelper::encode($payload['paragraphs']),
                    $payload['imageUrl'],
                    $payload['imageAlt'],
                    $payload['placeholderLabel'],
                    $payload['isFeatured'],
                    $payload['isPublished'],
                    $payload['publishedDate'],
                    $authorName,
                    $authorId,
                ]
            );

            return $this->mapAdminArticle($row);
        });
    }

    /**
     * @param array<string, mixed> $updates
     * @return array<string, mixed>
     */
    public function updateArticle(int $id, array $updates): array
    {
        return DB::transaction(function () use ($id, $updates): array {
            $existing = DB::selectOne(
                'SELECT id, slug, image_url FROM news_articles WHERE id = ? FOR UPDATE',
                [$id]
            );

            if ($existing === null) {
                throw new ApiException(404, 'Artikel berita tidak ditemukan.');
            }

            if (array_key_exists('slug', $updates) && $updates['slug'] !== $existing->slug) {
                DB::select("SELECT pg_advisory_xact_lock(hashtext('news_slug:' || ?))", [$updates['slug']]);
                $duplicate = DB::selectOne(
                    'SELECT id FROM news_articles WHERE slug = ? AND id <> ? LIMIT 1',
                    [$updates['slug'], $id]
                );
                if ($duplicate !== null) {
                    throw new ApiException(409, 'Slug artikel sudah digunakan oleh artikel lain.');
                }
            }

            if (($updates['isFeatured'] ?? null) === true) {
                DB::update(
                    'UPDATE news_articles SET is_featured = false, updated_at = NOW() WHERE is_featured = true AND id <> ?',
                    [$id]
                );
            }

            $setClauses = [];
            $params = [];

            foreach (self::UPDATABLE_COLUMN_MAP as $spec) {
                $key = $spec['key'];
                if (!array_key_exists($key, $updates)) {
                    continue;
                }
                $value = $updates[$key];
                if ($key === 'paragraphs') {
                    $value = PgArrayHelper::encode($value);
                }
                $params[] = $value;
                $setClauses[] = "{$spec['column']} = ?{$spec['cast']}";
            }

            $setClauses[] = 'updated_at = NOW()';
            $params[] = $id;

            $setSql = implode(', ', $setClauses);
            $select = self::ADMIN_SELECT_COLUMNS;

            $row = DB::selectOne(
                "UPDATE news_articles SET {$setSql} WHERE id = ? RETURNING {$select}",
                $params
            );

            $updated = $this->mapAdminArticle($row);

            $oldMediaId = $this->mediaReferenceService->extractMediaIdFromUrl($existing->image_url);
            $newMediaId = $this->mediaReferenceService->extractMediaIdFromUrl($updated['imageUrl']);
            if ($oldMediaId !== null && $oldMediaId !== $newMediaId) {
                $this->mediaReferenceService->deleteIfUnreferenced($oldMediaId);
            }

            return $updated;
        });
    }

    /**
     * @return array{id: int}
     */
    public function deleteArticle(int $id): array
    {
        return DB::transaction(function () use ($id): array {
            $deleted = DB::selectOne(
                'DELETE FROM news_articles WHERE id = ? RETURNING id, image_url',
                [$id]
            );

            if ($deleted === null) {
                throw new ApiException(404, 'Artikel berita tidak ditemukan.');
            }

            $oldMediaId = $this->mediaReferenceService->extractMediaIdFromUrl($deleted->image_url);
            if ($oldMediaId !== null) {
                $this->mediaReferenceService->deleteIfUnreferenced($oldMediaId);
            }

            return ['id' => (int) $deleted->id];
        });
    }

    /**
     * @param array<int, string> $whereClauses
     * @param array<int, mixed> $params
     * @return array{items: array<int, array<string, mixed>>, total: int}
     */
    private function executePaginatedQuery(
        array $whereClauses,
        array $params,
        int $page,
        int $limit,
        bool $isAdmin
    ): array {
        $whereSql = $whereClauses !== [] ? 'WHERE ' . implode(' AND ', $whereClauses) : '';
        $offset = ($page - 1) * $limit;
        $selectColumns = $isAdmin ? self::ADMIN_SELECT_COLUMNS : self::PUBLIC_SELECT_COLUMNS;

        $countRow = DB::selectOne("SELECT COUNT(*)::int AS total FROM news_articles {$whereSql}", $params);
        $rows = DB::select(
            "SELECT {$selectColumns} FROM news_articles {$whereSql} ORDER BY published_date DESC, id DESC LIMIT ? OFFSET ?",
            [...$params, $limit, $offset]
        );

        $mapper = $isAdmin ? $this->mapAdminArticle(...) : $this->mapPublicArticle(...);

        return [
            'items' => array_map($mapper, $rows),
            'total' => (int) ($countRow->total ?? 0),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findFeaturedPublicArticle(): ?array
    {
        $select = self::PUBLIC_SELECT_COLUMNS;
        $row = DB::selectOne(
            "SELECT {$select} FROM news_articles WHERE is_published = true ORDER BY is_featured DESC, published_date DESC, id DESC LIMIT 1"
        );

        return $row !== null ? $this->mapPublicArticle($row) : null;
    }

    private function resolveSlugForCreate(?string $requestedSlug, string $title): string
    {
        if ($requestedSlug !== null && $requestedSlug !== '') {
            DB::select("SELECT pg_advisory_xact_lock(hashtext('news_slug:' || ?))", [$requestedSlug]);
            $existing = DB::selectOne('SELECT id FROM news_articles WHERE slug = ? LIMIT 1', [$requestedSlug]);
            if ($existing !== null) {
                throw new ApiException(409, 'Slug artikel sudah digunakan. Silakan gunakan slug lain.');
            }

            return $requestedSlug;
        }

        $baseSlug = $this->slugifyTitle($title);
        DB::select("SELECT pg_advisory_xact_lock(hashtext('news_slug:' || ?))", [$baseSlug]);

        $rows = DB::select(
            "SELECT slug FROM news_articles WHERE slug = ? OR slug LIKE ? ESCAPE '!'",
            [$baseSlug, LikeEscapeHelper::escape($baseSlug) . '-%']
        );

        $existingSlugs = [];
        foreach ($rows as $row) {
            $existingSlugs[$row->slug] = true;
        }

        if (!isset($existingSlugs[$baseSlug])) {
            return $baseSlug;
        }

        $suffix = 2;
        while (isset($existingSlugs["{$baseSlug}-{$suffix}"])) {
            $suffix++;
        }

        return "{$baseSlug}-{$suffix}";
    }

    private function slugifyTitle(string $title): string
    {
        $normalized = $title;
        if (class_exists(Normalizer::class)) {
            $decomposed = Normalizer::normalize($normalized, Normalizer::FORM_D);
            if (is_string($decomposed)) {
                $normalized = $decomposed;
            }
        }

        $normalized = preg_replace('/\p{Mn}/u', '', $normalized) ?? $normalized;
        $normalized = strtolower($normalized);
        $normalized = preg_replace('/[^a-z0-9]+/', '-', $normalized) ?? $normalized;
        $normalized = trim($normalized, '-');
        $normalized = preg_replace('/-{2,}/', '-', $normalized) ?? $normalized;

        $truncated = rtrim(substr($normalized, 0, 165), '-');

        return $truncated !== '' ? $truncated : 'artikel';
    }

    /**
     * @return array<string, mixed>
     */
    private function mapPublicArticle(object $row): array
    {
        return [
            'id' => (int) $row->id,
            'slug' => (string) $row->slug,
            'title' => (string) $row->title,
            'category' => (string) $row->category,
            'chipClass' => (string) $row->chip_class,
            'excerpt' => (string) $row->excerpt,
            'paragraphs' => PgArrayHelper::decode($row->paragraphs),
            'imageUrl' => $row->image_url !== null ? (string) $row->image_url : null,
            'imageAlt' => (string) ($row->image_alt ?? ''),
            'placeholderLabel' => $row->placeholder_label !== null ? (string) $row->placeholder_label : null,
            'isFeatured' => (bool) $row->is_featured,
            'isPublished' => (bool) $row->is_published,
            'publishedDate' => (string) $row->published_date,
            'authorName' => (string) $row->author_name,
            'createdAt' => DateHelper::toIsoString($row->created_at),
            'updatedAt' => DateHelper::toIsoString($row->updated_at),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mapAdminArticle(object $row): array
    {
        return array_merge(
            $this->mapPublicArticle($row),
            [
                'authorId' => $row->author_id !== null ? (string) $row->author_id : null,
            ]
        );
    }
}
