<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Services\Support\CsvExporter;
use App\Services\Support\DateHelper;
use App\Services\Support\FileSignatureVerifier;
use App\Services\Support\LikeEscapeHelper;
use App\Services\Support\PgArrayHelper;
use App\Services\Support\PgByteaHelper;
use App\Services\Support\PpdbCryptoHelper;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use PDO;

class PpdbService
{
    private const MAX_UNCLAIMED_UPLOAD_COUNT = 50;
    private const MAX_UNCLAIMED_UPLOAD_BYTES = 50 * 1024 * 1024;

    private const SORT_COLUMN_MAP = [
        'created_at' => 'r.created_at',
        'nama_anak' => 'r.nama_anak',
        'reg_code' => 'r.reg_code',
        'status' => 'r.status',
    ];

    private const FAMILY_HEALTH_FIELDS = [
        ['key' => 'statusRumah', 'column' => 'status_rumah', 'type' => 'string'],
        ['key' => 'penghuniTotal', 'column' => 'penghuni_total', 'type' => 'int'],
        ['key' => 'penghuniDewasa', 'column' => 'penghuni_dewasa', 'type' => 'int'],
        ['key' => 'penghuniAnak', 'column' => 'penghuni_anak', 'type' => 'int'],
        ['key' => 'tempatBermain', 'column' => 'tempat_bermain', 'type' => 'string'],
        ['key' => 'pergaulanSebaya', 'column' => 'pergaulan_sebaya', 'type' => 'string'],
        ['key' => 'makanPagi', 'column' => 'makan_pagi', 'type' => 'string'],
        ['key' => 'makanSiang', 'column' => 'makan_siang', 'type' => 'string'],
        ['key' => 'makanSore', 'column' => 'makan_sore', 'type' => 'string'],
        ['key' => 'makanSela', 'column' => 'makan_sela', 'type' => 'string'],
        ['key' => 'hubunganAyah', 'column' => 'hubungan_ayah', 'type' => 'string'],
        ['key' => 'hubunganIbu', 'column' => 'hubungan_ibu', 'type' => 'string'],
        ['key' => 'hubunganSaudara', 'column' => 'hubungan_saudara', 'type' => 'string'],
        ['key' => 'bakMandiri', 'column' => 'bak_mandiri', 'type' => 'string'],
        ['key' => 'babMandiri', 'column' => 'bab_mandiri', 'type' => 'string'],
        ['key' => 'tidurMalamJam', 'column' => 'tidur_malam_jam', 'type' => 'string'],
        ['key' => 'bangunPagiJam', 'column' => 'bangun_pagi_jam', 'type' => 'string'],
        ['key' => 'tidurSiangMulai', 'column' => 'tidur_siang_mulai', 'type' => 'string'],
        ['key' => 'tidurSiangSelesai', 'column' => 'tidur_siang_selesai', 'type' => 'string'],
        ['key' => 'kualitasTidurMalam', 'column' => 'kualitas_tidur_malam', 'type' => 'string'],
        ['key' => 'frekuensiTidurSiang', 'column' => 'frekuensi_tidur_siang', 'type' => 'string'],
        ['key' => 'kencingTidur', 'column' => 'kencing_tidur', 'type' => 'string'],
        ['key' => 'mulutTidur', 'column' => 'mulut_tidur', 'type' => 'string'],
        ['key' => 'catatanTidur', 'column' => 'catatan_tidur', 'type' => 'string'],
        ['key' => 'kondisiKandungan', 'column' => 'kondisi_kandungan', 'type' => 'string'],
        ['key' => 'ketKandungan', 'column' => 'ket_kandungan', 'type' => 'string'],
        ['key' => 'perkembangan12bln', 'column' => 'perkembangan_12bln', 'type' => 'string'],
        ['key' => 'ketPerkembangan', 'column' => 'ket_perkembangan', 'type' => 'string'],
        ['key' => 'disusuiOleh', 'column' => 'disusui_oleh', 'type' => 'string'],
        ['key' => 'lamaAsi', 'column' => 'lama_asi', 'type' => 'int'],
        ['key' => 'jenisSusu', 'column' => 'jenis_susu', 'type' => 'string'],
        ['key' => 'makananTambahan', 'column' => 'makanan_tambahan', 'type' => 'string'],
        ['key' => 'kelainanTubuh', 'column' => 'kelainan_tubuh', 'type' => 'string'],
        ['key' => 'bakatAnak', 'column' => 'bakat_anak', 'type' => 'string'],
        ['key' => 'penyakitKeras', 'column' => 'penyakit_keras', 'type' => 'string'],
        ['key' => 'imunisasi', 'column' => 'imunisasi', 'type' => 'array', 'cast' => '::text[]'],
        ['key' => 'imunisasiLainnya', 'column' => 'imunisasi_lainnya', 'type' => 'string'],
    ];

    private const CSV_EXPORT_HEADERS = [
        'Kode Pendaftaran',
        'Tahun Ajaran',
        'Status',
        'Tanggal Daftar',
        'Kelompok Belajar',
        'Program Layanan',
        'Nama Lengkap Anak',
        'Nama Orang Tua',
        'Nama Panggilan',
        'NIK Anak',
        'Jenis Kelamin',
        'Agama',
        'Tempat Lahir',
        'Tanggal Lahir',
        'Alamat Jalan',
        'RT',
        'RW',
        'Desa/Kelurahan',
        'Kecamatan',
        'Kabupaten',
        'Kode Pos',
        'No. WhatsApp',
        'Jumlah Saudara',
        'Status Anak',
        'Asal Sekolah',
        'Ukuran Seragam Hijau',
        'Ukuran Seragam Batik',
        'Ukuran Seragam Olahraga',
        'Nama Ayah',
        'NIK Ayah',
        'Pekerjaan Ayah',
        'Telepon Ayah',
        'Nama Ibu',
        'NIK Ibu',
        'Pekerjaan Ibu',
        'Telepon Ibu',
        'Nama Wali',
        'Hubungan Wali',
        'Telepon Wali',
        'Penghasilan Sebulan',
        'Email Orang Tua',
        'Skema Pembayaran',
        'Saluran Pembayaran',
        'Penanda Tangan Pernyataan',
        'Kondisi Kandungan',
        'Perkembangan 12 Bulan',
        'Imunisasi',
        'Jumlah Berkas',
        'Bukti Pembayaran',
        'Catatan Admin',
        'Waktu Verifikasi',
    ];

    public function __construct(
        private readonly FileSignatureVerifier $verifier
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function uploadDocument(?UploadedFile $file, string $docType): array
    {
        $validated = $this->verifier->verifyPpdbFile($file, $docType);
        $uploadToken = PpdbCryptoHelper::generateHexToken();
        $uploadTokenHash = PpdbCryptoHelper::sha256Hex($uploadToken);
        $sha256Checksum = PpdbCryptoHelper::sha256Hex($validated['binary']);

        $saved = DB::transaction(function () use ($docType, $validated, $sha256Checksum, $uploadTokenHash) {
            DB::statement("SELECT pg_advisory_xact_lock(hashtext('ppdb_orphan_upload_quota'))");

            DB::delete(
                "DELETE FROM ppdb_documents
                 WHERE registration_id IS NULL
                   AND created_at < NOW() - INTERVAL '2 hours'
                   AND NOT EXISTS (
                       SELECT 1 FROM ppdb_payment_submissions ps
                       WHERE ps.proof_document_id = ppdb_documents.id
                   )"
            );

            $quotaSql = "SELECT COUNT(*)::int AS cnt, COALESCE(SUM(size_bytes), 0)::bigint AS bytes
                         FROM ppdb_documents
                         WHERE registration_id IS NULL
                           AND NOT EXISTS (
                               SELECT 1 FROM ppdb_payment_submissions ps
                               WHERE ps.proof_document_id = ppdb_documents.id
                           )";

            $quota = DB::selectOne($quotaSql);
            $cnt = (int) ($quota->cnt ?? 0);
            $bytes = (int) ($quota->bytes ?? 0);

            if ($cnt >= self::MAX_UNCLAIMED_UPLOAD_COUNT || ($bytes + $validated['sizeBytes']) > self::MAX_UNCLAIMED_UPLOAD_BYTES) {
                DB::delete(
                    "DELETE FROM ppdb_documents
                     WHERE registration_id IS NULL
                       AND created_at < NOW() - INTERVAL '15 minutes'
                       AND NOT EXISTS (
                           SELECT 1 FROM ppdb_payment_submissions ps
                           WHERE ps.proof_document_id = ppdb_documents.id
                       )"
                );

                $quota = DB::selectOne($quotaSql);
                $cnt = (int) ($quota->cnt ?? 0);
                $bytes = (int) ($quota->bytes ?? 0);

                if ($cnt >= self::MAX_UNCLAIMED_UPLOAD_COUNT || ($bytes + $validated['sizeBytes']) > self::MAX_UNCLAIMED_UPLOAD_BYTES) {
                    throw new ApiException(
                        503,
                        'Antrean unggah berkas sedang penuh. Silakan coba beberapa saat lagi.'
                    );
                }
            }

            $pdo = DB::connection()->getPdo();
            $stmt = $pdo->prepare(
                <<<'SQL'
                INSERT INTO ppdb_documents (
                    doc_type,
                    original_name,
                    mime_type,
                    size_bytes,
                    sha256_checksum,
                    upload_token_hash,
                    file_data
                )
                VALUES (:doc_type, :original_name, :mime_type, :size_bytes, :sha256_checksum, :upload_token_hash, :file_data)
                RETURNING id, doc_type, original_name, mime_type, size_bytes, created_at
                SQL
            );

            $stmt->bindValue(':doc_type', $docType, PDO::PARAM_STR);
            $stmt->bindValue(':original_name', $validated['originalName'], PDO::PARAM_STR);
            $stmt->bindValue(':mime_type', $validated['mimeType'], PDO::PARAM_STR);
            $stmt->bindValue(':size_bytes', $validated['sizeBytes'], PDO::PARAM_INT);
            $stmt->bindValue(':sha256_checksum', $sha256Checksum, PDO::PARAM_STR);
            $stmt->bindValue(':upload_token_hash', $uploadTokenHash, PDO::PARAM_STR);
            PgByteaHelper::bindLob($stmt, ':file_data', $validated['binary']);
            $stmt->execute();

            return $stmt->fetch(PDO::FETCH_ASSOC);
        });

        return [
            'id' => (string) $saved['id'],
            'uploadToken' => $uploadToken,
            'docType' => (string) $saved['doc_type'],
            'originalName' => (string) $saved['original_name'],
            'mimeType' => (string) $saved['mime_type'],
            'sizeBytes' => (int) $saved['size_bytes'],
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function createPaymentSubmission(array $payload): array
    {
        $accessToken = PpdbCryptoHelper::generateHexToken();
        $accessTokenHash = PpdbCryptoHelper::sha256Hex($accessToken);

        $saved = DB::transaction(function () use ($payload, $accessTokenHash) {
            $bukti = $payload['buktiBayar'];
            $docRow = DB::selectOne(
                'SELECT id, registration_id, doc_type, original_name, mime_type, size_bytes, upload_token_hash
                 FROM ppdb_documents
                 WHERE id = ?
                 FOR UPDATE',
                [$bukti['id']]
            );

            if ($docRow === null) {
                throw new ApiException(400, 'Bukti pembayaran tidak ditemukan atau sudah kedaluwarsa. Silakan unggah ulang.');
            }
            if ($docRow->registration_id !== null) {
                throw new ApiException(409, 'Bukti pembayaran tersebut sudah digunakan pada pendaftaran lain.');
            }
            if ($docRow->doc_type !== 'bukti_bayar') {
                throw new ApiException(400, 'Jenis berkas tidak sesuai untuk bukti pembayaran.');
            }
            if (!PpdbCryptoHelper::verifyTokenHash((string) $bukti['uploadToken'], (string) $docRow->upload_token_hash)) {
                throw new ApiException(403, 'Token verifikasi berkas tidak valid.');
            }

            $existingSub = DB::selectOne(
                'SELECT id FROM ppdb_payment_submissions WHERE proof_document_id = ? LIMIT 1',
                [$docRow->id]
            );
            if ($existingSub !== null) {
                throw new ApiException(409, 'Bukti pembayaran tersebut sudah dikirim sebelumnya.');
            }

            $seqRow = DB::selectOne("SELECT 'PAY-2026-' || LPAD(nextval('ppdb_pay_seq')::text, 4, '0') AS payment_code");
            $paymentCode = (string) $seqRow->payment_code;

            $created = DB::selectOne(
                "INSERT INTO ppdb_payment_submissions (
                    payment_code, academic_year, nama_anak, nama_orang_tua, no_whatsapp,
                    rencana_bayar, saluran_bayar, status, access_token_hash, proof_document_id
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, 'menunggu', ?, ?)
                RETURNING *",
                [
                    $paymentCode,
                    $payload['academicYear'],
                    $payload['namaAnak'],
                    $payload['namaOrangTua'],
                    $payload['noWhatsapp'],
                    $payload['rencanaBayar'],
                    $payload['saluranBayar'],
                    $accessTokenHash,
                    $docRow->id,
                ]
            );

            $created->reg_code = null;
            $created->proof_original_name = $docRow->original_name;
            $created->proof_mime_type = $docRow->mime_type;
            $created->proof_size_bytes = $docRow->size_bytes;

            return $this->mapPaymentSubmissionPublic($created, false);
        });

        $saved['accessToken'] = $accessToken;

        return $saved;
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function checkPaymentSubmissionStatus(array $payload): array
    {
        $notFoundMessage = 'Data verifikasi pembayaran tidak ditemukan. Pastikan data yang dimasukkan sesuai dengan saat mengirim bukti pembayaran.';

        $paymentCode = $payload['paymentCode'] ?? null;
        $noWhatsapp = $payload['noWhatsapp'] ?? null;
        $namaAnak = $payload['namaAnak'] ?? null;
        $accessToken = $payload['accessToken'] ?? null;

        if (!empty($paymentCode)) {
            $row = DB::selectOne(
                'SELECT ps.*, d.original_name AS proof_original_name, d.mime_type AS proof_mime_type,
                        d.size_bytes AS proof_size_bytes, r.reg_code AS reg_code
                 FROM ppdb_payment_submissions ps
                 JOIN ppdb_documents d ON d.id = ps.proof_document_id
                 LEFT JOIN ppdb_registrations r ON r.id = ps.registration_id
                 WHERE UPPER(ps.payment_code) = UPPER(?)
                 LIMIT 1',
                [$paymentCode]
            );

            if ($row === null) {
                throw new ApiException(404, $notFoundMessage);
            }

            $tokenOk = !empty($accessToken) && PpdbCryptoHelper::verifyTokenHash((string) $accessToken, (string) $row->access_token_hash);
            $phoneOk = !empty($noWhatsapp) && PpdbCryptoHelper::phonesMatchTimingSafe((string) $noWhatsapp, (string) $row->no_whatsapp);

            if (!$tokenOk && !$phoneOk) {
                throw new ApiException(404, $notFoundMessage);
            }

            return $this->mapPaymentSubmissionPublic($row, true);
        }

        $normalizedPhone = PpdbCryptoHelper::normalizePhoneForMatch((string) $noWhatsapp);
        $normalizedInputName = PpdbCryptoHelper::normalizeNameForMatch((string) $namaAnak);

        if ($normalizedPhone === '' || mb_strlen($normalizedInputName, 'UTF-8') < 2) {
            throw new ApiException(404, $notFoundMessage);
        }

        $candidates = DB::select(
            "SELECT ps.*, d.original_name AS proof_original_name, d.mime_type AS proof_mime_type,
                    d.size_bytes AS proof_size_bytes, r.reg_code AS reg_code
             FROM ppdb_payment_submissions ps
             JOIN ppdb_documents d ON d.id = ps.proof_document_id
             LEFT JOIN ppdb_registrations r ON r.id = ps.registration_id
             WHERE (
                 CASE
                     WHEN REGEXP_REPLACE(ps.no_whatsapp, '[^0-9]', '', 'g') LIKE '0%'
                         THEN '62' || SUBSTRING(REGEXP_REPLACE(ps.no_whatsapp, '[^0-9]', '', 'g') FROM 2)
                     ELSE REGEXP_REPLACE(ps.no_whatsapp, '[^0-9]', '', 'g')
                 END
             ) = ?
             ORDER BY ps.created_at DESC, ps.id DESC
             LIMIT 20",
            [$normalizedPhone]
        );

        if ($candidates === []) {
            throw new ApiException(404, $notFoundMessage);
        }

        $matchedRow = null;
        foreach ($candidates as $candidate) {
            if (
                PpdbCryptoHelper::phonesMatchTimingSafe((string) $noWhatsapp, (string) $candidate->no_whatsapp)
                && PpdbCryptoHelper::normalizeNameForMatch((string) $candidate->nama_anak) === $normalizedInputName
            ) {
                $matchedRow = $candidate;
                break;
            }
        }

        if ($matchedRow === null && mb_strlen($normalizedInputName, 'UTF-8') >= 3) {
            foreach ($candidates as $candidate) {
                if (
                    PpdbCryptoHelper::phonesMatchTimingSafe((string) $noWhatsapp, (string) $candidate->no_whatsapp)
                    && str_contains(PpdbCryptoHelper::normalizeNameForMatch((string) $candidate->nama_anak), $normalizedInputName)
                ) {
                    $matchedRow = $candidate;
                    break;
                }
            }
        }

        if ($matchedRow === null) {
            throw new ApiException(404, $notFoundMessage);
        }

        return $this->mapPaymentSubmissionPublic($matchedRow, true);
    }

    /**
     * @param array{page: int, limit: int, search: ?string, status: ?string} $filters
     * @return array{items: array<int, array<string, mixed>>, meta: array<string, mixed>}
     */
    public function listAdminPaymentSubmissions(array $filters): array
    {
        $whereClauses = [];
        $params = [];

        if (!empty($filters['status'])) {
            $whereClauses[] = 'ps.status = ?';
            $params[] = $filters['status'];
        }

        if (!empty($filters['search'])) {
            $like = '%' . LikeEscapeHelper::escape($filters['search']) . '%';
            $whereClauses[] = "(ps.payment_code ILIKE ? ESCAPE '!' OR ps.nama_anak ILIKE ? ESCAPE '!' OR ps.nama_orang_tua ILIKE ? ESCAPE '!' OR ps.no_whatsapp ILIKE ? ESCAPE '!' OR ps.saluran_bayar ILIKE ? ESCAPE '!' OR COALESCE(r.reg_code, '') ILIKE ? ESCAPE '!')";
            array_push($params, $like, $like, $like, $like, $like, $like);
        }

        $whereSql = $whereClauses !== [] ? 'WHERE ' . implode(' AND ', $whereClauses) : '';
        $joinSql = 'FROM ppdb_payment_submissions ps
                    JOIN ppdb_documents d ON d.id = ps.proof_document_id
                    LEFT JOIN admins ra ON ra.id = ps.reviewed_by
                    LEFT JOIN ppdb_registrations r ON r.id = ps.registration_id';

        $countRow = DB::selectOne("SELECT COUNT(*)::int AS total {$joinSql} {$whereSql}", $params);
        $total = (int) ($countRow->total ?? 0);

        $summaryRow = DB::selectOne(
            "SELECT
                COUNT(*)::int AS total,
                COUNT(*) FILTER (WHERE status = 'menunggu')::int AS menunggu,
                COUNT(*) FILTER (WHERE status = 'disetujui')::int AS disetujui,
                COUNT(*) FILTER (WHERE status = 'ditolak')::int AS ditolak
             FROM ppdb_payment_submissions"
        );

        $offset = ($filters['page'] - 1) * $filters['limit'];
        $rows = DB::select(
            "SELECT ps.*, d.original_name AS proof_original_name, d.mime_type AS proof_mime_type,
                    d.size_bytes AS proof_size_bytes, ra.full_name AS reviewed_by_name, r.reg_code AS reg_code
             {$joinSql}
             {$whereSql}
             ORDER BY CASE ps.status WHEN 'menunggu' THEN 0 WHEN 'disetujui' THEN 1 ELSE 2 END ASC,
                      ps.created_at DESC, ps.id DESC
             LIMIT ? OFFSET ?",
            [...$params, $filters['limit'], $offset]
        );

        $items = array_map(fn (object $r) => $this->mapPaymentSubmissionAdmin($r), $rows);

        return [
            'items' => $items,
            'meta' => [
                'page' => $filters['page'],
                'limit' => $filters['limit'],
                'total' => $total,
                'totalPages' => $total === 0 ? 0 : (int) ceil($total / $filters['limit']),
                'summary' => [
                    'total' => (int) ($summaryRow->total ?? 0),
                    'menunggu' => (int) ($summaryRow->menunggu ?? 0),
                    'disetujui' => (int) ($summaryRow->disetujui ?? 0),
                    'ditolak' => (int) ($summaryRow->ditolak ?? 0),
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function reviewAdminPaymentSubmission(
        string $id,
        string $status,
        bool $hasAdminNotes,
        ?string $adminNotes,
        string $adminId
    ): array {
        $updated = DB::transaction(function () use ($id, $status, $hasAdminNotes, $adminNotes, $adminId) {
            $existing = DB::selectOne(
                'SELECT id, registration_id FROM ppdb_payment_submissions WHERE id = ? FOR UPDATE',
                [$id]
            );

            if ($existing === null) {
                return null;
            }

            if ($existing->registration_id !== null && $status !== 'disetujui') {
                throw new ApiException(
                    409,
                    'Pembayaran ini sudah digunakan untuk menyelesaikan formulir pendaftaran sehingga status tidak dapat diubah menjadi menunggu atau ditolak.'
                );
            }

            $setClauses = ['status = ?', 'reviewed_by = ?', 'reviewed_at = NOW()', 'updated_at = NOW()'];
            $params = [$status, $adminId];

            if ($hasAdminNotes) {
                $setClauses[] = 'admin_notes = ?';
                $params[] = $adminNotes;
            }

            $params[] = $id;
            DB::update(
                'UPDATE ppdb_payment_submissions SET ' . implode(', ', $setClauses) . ' WHERE id = ?',
                $params
            );

            $row = DB::selectOne(
                'SELECT ps.*, d.original_name AS proof_original_name, d.mime_type AS proof_mime_type,
                        d.size_bytes AS proof_size_bytes, ra.full_name AS reviewed_by_name, r.reg_code AS reg_code
                 FROM ppdb_payment_submissions ps
                 JOIN ppdb_documents d ON d.id = ps.proof_document_id
                 LEFT JOIN admins ra ON ra.id = ps.reviewed_by
                 LEFT JOIN ppdb_registrations r ON r.id = ps.registration_id
                 WHERE ps.id = ?
                 LIMIT 1',
                [$id]
            );

            return $this->mapPaymentSubmissionAdmin($row);
        });

        if ($updated === null) {
            throw new ApiException(404, 'Data verifikasi pembayaran tidak ditemukan.');
        }

        return $updated;
    }

    /**
     * @return array{id: string, paymentCode: string}
     */
    public function deleteAdminPaymentSubmission(string $id): array
    {
        $deleted = DB::transaction(function () use ($id) {
            $existing = DB::selectOne(
                'SELECT id, payment_code, proof_document_id, registration_id
                 FROM ppdb_payment_submissions
                 WHERE id = ?
                 FOR UPDATE',
                [$id]
            );

            if ($existing === null) {
                return null;
            }

            if ($existing->registration_id !== null) {
                throw new ApiException(
                    409,
                    'Data verifikasi pembayaran yang sudah terhubung dengan pendaftaran siswa tidak dapat dihapus.'
                );
            }

            DB::delete('DELETE FROM ppdb_payment_submissions WHERE id = ?', [$id]);
            DB::delete(
                'DELETE FROM ppdb_documents WHERE id = ? AND registration_id IS NULL',
                [$existing->proof_document_id]
            );

            return [
                'id' => (string) $existing->id,
                'paymentCode' => (string) $existing->payment_code,
            ];
        });

        if ($deleted === null) {
            throw new ApiException(404, 'Data verifikasi pembayaran tidak ditemukan.');
        }

        return $deleted;
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function createRegistration(array $payload): array
    {
        if (($payload['registrationMode'] ?? 'lengkap') === 'ringkas') {
            return $this->createSimpleRegistration($payload);
        }

        return DB::transaction(function () use ($payload) {
            $payClaim = $payload['paymentSubmission'];
            $subRow = DB::selectOne(
                'SELECT id, payment_code, status, proof_document_id, registration_id
                 FROM ppdb_payment_submissions
                 WHERE id = ?
                 FOR UPDATE',
                [$payClaim['id']]
            );

            if ($subRow === null || strtoupper((string) $subRow->payment_code) !== strtoupper((string) $payClaim['paymentCode'])) {
                throw new ApiException(404, 'Data verifikasi pembayaran tidak ditemukan. Silakan cek kembali status pembayaran Anda.');
            }
            if ($subRow->status === 'ditolak') {
                throw new ApiException(403, 'Bukti pembayaran Anda ditolak oleh admin. Silakan unggah ulang bukti pembayaran yang valid terlebih dahulu.');
            }
            if ($subRow->status !== 'disetujui') {
                throw new ApiException(403, 'Bukti pembayaran belum disetujui (ACC) oleh admin. Formulir Tahap 2 baru dapat dikirim setelah ACC admin.');
            }
            if ($subRow->registration_id !== null) {
                throw new ApiException(409, 'Kode pembayaran yang telah disetujui ini sudah digunakan untuk pendaftaran sebelumnya.');
            }

            $secret = (string) config('aba.jwt_secret');
            if (!PpdbCryptoHelper::verifyApprovalToken(
                (string) $payClaim['approvalToken'],
                (string) $subRow->id,
                (string) $subRow->payment_code,
                (string) $subRow->proof_document_id,
                $secret
            )) {
                throw new ApiException(403, 'Token persetujuan pembayaran tidak valid. Silakan muat ulang status verifikasi pembayaran Anda.');
            }

            $docs = $payload['documents'];
            $claims = [
                array_merge(['slot' => 'akta'], $docs['akta']),
                array_merge(['slot' => 'kk'], $docs['kk']),
            ];
            if (!empty($docs['foto'])) {
                $claims[] = array_merge(['slot' => 'foto'], $docs['foto']);
            }

            $claimIds = array_map(fn (array $c) => strtolower((string) $c['id']), $claims);
            $proofDocId = strtolower((string) $subRow->proof_document_id);

            if (in_array($proofDocId, $claimIds, true)) {
                throw new ApiException(400, 'Berkas Akta atau KK tidak boleh sama dengan file bukti pembayaran.');
            }
            if (count($claimIds) !== count(array_unique($claimIds))) {
                throw new ApiException(400, 'Berkas yang dilampirkan tidak boleh sama antar kolom unggahan.');
            }

            $anak = $payload['anak'];
            DB::statement(
                "SELECT pg_advisory_xact_lock(hashtext('ppdb_nik:' || ? || ':' || ?))",
                [$anak['nikAnak'], $payload['academicYear']]
            );

            $dupAccepted = DB::selectOne(
                "SELECT id FROM ppdb_registrations WHERE nik_anak = ? AND academic_year = ? AND status = 'diterima' LIMIT 1",
                [$anak['nikAnak'], $payload['academicYear']]
            );
            if ($dupAccepted !== null) {
                throw new ApiException(409, 'NIK anak tersebut sudah tercatat diterima pada tahun ajaran ini.');
            }

            $allDocIdsToLock = array_merge($claimIds, [$proofDocId]);
            sort($allDocIdsToLock, SORT_STRING);

            $lockedDocs = [];
            foreach ($allDocIdsToLock as $docId) {
                $docRow = DB::selectOne(
                    'SELECT id, registration_id, doc_type, upload_token_hash
                     FROM ppdb_documents
                     WHERE id = ?
                     FOR UPDATE',
                    [$docId]
                );
                $lockedDocs[$docId] = $docRow;
            }

            $proofDocRow = $lockedDocs[$proofDocId] ?? null;
            if ($proofDocRow === null || $proofDocRow->doc_type !== 'bukti_bayar') {
                throw new ApiException(400, 'Berkas bukti pembayaran yang diverifikasi tidak ditemukan.');
            }
            if ($proofDocRow->registration_id !== null) {
                throw new ApiException(409, 'Berkas bukti pembayaran tersebut sudah terhubung dengan pendaftaran lain.');
            }

            foreach ($claims as $claim) {
                $docRow = $lockedDocs[strtolower((string) $claim['id'])] ?? null;
                if ($docRow === null) {
                    throw new ApiException(400, 'Berkas yang dilampirkan tidak ditemukan atau sudah kedaluwarsa. Silakan unggah ulang.');
                }
                if ($docRow->registration_id !== null) {
                    throw new ApiException(409, 'Berkas tersebut sudah digunakan pada pendaftaran lain.');
                }
                if ($docRow->doc_type !== $claim['slot']) {
                    throw new ApiException(400, 'Jenis berkas tidak sesuai dengan kolom unggahan.');
                }
                if (!PpdbCryptoHelper::verifyTokenHash((string) $claim['uploadToken'], (string) $docRow->upload_token_hash)) {
                    throw new ApiException(403, 'Token verifikasi berkas tidak valid.');
                }
            }

            $seqRow = DB::selectOne("SELECT 'ABA-2026-' || LPAD(nextval('ppdb_reg_seq')::text, 4, '0') AS reg_code");
            $regCode = (string) $seqRow->reg_code;

            $createdReg = DB::selectOne(
                "INSERT INTO ppdb_registrations (
                    reg_code, academic_year, status, kelompok_belajar, program_kelas,
                    ukuran_hijau, ukuran_batik, ukuran_olga, penghasilan_sebulan, email_ortu,
                    rencana_bayar, saluran_bayar, penandatangan_pernyataan, persetujuan,
                    nama_anak, nama_panggilan, nik_anak, jenis_kelamin, agama_anak,
                    tempat_lahir, tanggal_lahir, alamat_jalan, alamat_rt, alamat_rw,
                    desa_kelurahan, kecamatan, kabupaten, kode_pos, no_whatsapp,
                    jumlah_saudara, status_anak, asal_sekolah, payment_submission_id
                )
                VALUES (
                    ?, ?, 'baru', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?, ?, ?::date, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
                )
                RETURNING id, reg_code, academic_year, status, created_at",
                [
                    $regCode,
                    $payload['academicYear'],
                    $payload['kelompokBelajar'],
                    $payload['programKelas'],
                    $payload['ukuranHijau'],
                    $payload['ukuranBatik'],
                    $payload['ukuranOlga'],
                    $payload['penghasilanSebulan'],
                    $payload['emailOrtu'] ?? null,
                    $payload['rencanaBayar'],
                    $payload['saluranBayar'],
                    $payload['penandatanganPernyataan'] ?? null,
                    $payload['persetujuan'] ? 'true' : 'false',
                    $anak['namaAnak'],
                    $anak['namaPanggilan'] ?? null,
                    $anak['nikAnak'],
                    $anak['jenisKelamin'],
                    $anak['agamaAnak'],
                    $anak['tempatLahir'],
                    $anak['tanggalLahir'],
                    $anak['alamatJalan'],
                    $anak['alamatRt'],
                    $anak['alamatRw'],
                    $anak['desaKelurahan'],
                    $anak['kecamatan'],
                    $anak['kabupaten'],
                    $anak['kodePos'] ?? null,
                    $anak['noWhatsapp'],
                    $anak['jumlahSaudara'] ?? null,
                    $anak['statusAnak'],
                    $anak['asalSekolah'] ?? null,
                    $subRow->id,
                ]
            );

            $registrationId = (string) $createdReg->id;

            $this->insertParentRow($registrationId, 'ayah', $payload['ayah']);
            $this->insertParentRow($registrationId, 'ibu', $payload['ibu']);
            if (!empty($payload['wali'])) {
                $this->insertParentRow($registrationId, 'wali', $payload['wali']);
            }

            $this->insertFamilyHealthRow($registrationId, $payload['keluargaKesehatan'] ?? []);

            foreach (($payload['riwayatPenyakit'] ?? []) as $index => $disease) {
                DB::insert(
                    'INSERT INTO ppdb_disease_histories (registration_id, jenis_penyakit, waktu_menderita, lama_menderita, sort_order)
                     VALUES (?, ?, ?, ?, ?)',
                    [
                        $registrationId,
                        $disease['jenisPenyakit'],
                        $disease['waktuMenderita'] ?? null,
                        $disease['lamaMenderita'] ?? null,
                        $index,
                    ]
                );
            }

            $placeholders = implode(', ', array_fill(0, count($allDocIdsToLock), '?'));
            DB::update(
                "UPDATE ppdb_documents SET registration_id = ? WHERE id IN ({$placeholders})",
                [$registrationId, ...$allDocIdsToLock]
            );

            DB::update(
                'UPDATE ppdb_payment_submissions SET registration_id = ?, updated_at = NOW() WHERE id = ?',
                [$registrationId, $subRow->id]
            );

            return [
                'id' => $registrationId,
                'regCode' => (string) $createdReg->reg_code,
                'paymentCode' => (string) $subRow->payment_code,
                'academicYear' => (string) $createdReg->academic_year,
                'status' => (string) $createdReg->status,
                'hasPaymentProof' => true,
                'submittedAt' => DateHelper::toIsoString($createdReg->created_at),
            ];
        });
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function attachPaymentProof(array $payload): array
    {
        return DB::transaction(function () use ($payload) {
            $reg = DB::selectOne(
                'SELECT id, reg_code, nama_anak, nama_orang_tua, no_whatsapp, status
                 FROM ppdb_registrations
                 WHERE UPPER(reg_code) = UPPER(?)
                 FOR UPDATE',
                [$payload['regCode']]
            );

            $notFoundMsg = 'Data pendaftaran tidak ditemukan. Pastikan kode pendaftaran dan nomor telepon sudah benar.';
            if ($reg === null || !PpdbCryptoHelper::phonesMatchTimingSafe((string) $payload['noTelepon'], (string) $reg->no_whatsapp)) {
                throw new ApiException(404, $notFoundMsg);
            }

            $bukti = $payload['buktiBayar'];
            $docRow = DB::selectOne(
                'SELECT id, registration_id, doc_type, original_name, mime_type, size_bytes, upload_token_hash, created_at
                 FROM ppdb_documents
                 WHERE id = ?
                 FOR UPDATE',
                [$bukti['id']]
            );

            if ($docRow === null) {
                throw new ApiException(400, 'Bukti pembayaran tidak ditemukan atau sudah kedaluwarsa. Silakan unggah ulang.');
            }
            if ($docRow->registration_id !== null) {
                throw new ApiException(409, 'Bukti pembayaran tersebut sudah digunakan pada pendaftaran lain.');
            }
            if ($docRow->doc_type !== 'bukti_bayar') {
                throw new ApiException(400, 'Jenis berkas tidak sesuai untuk bukti pembayaran.');
            }
            if (!PpdbCryptoHelper::verifyTokenHash((string) $bukti['uploadToken'], (string) $docRow->upload_token_hash)) {
                throw new ApiException(403, 'Token verifikasi berkas tidak valid.');
            }

            $claimedBySub = DB::selectOne(
                'SELECT id FROM ppdb_payment_submissions WHERE proof_document_id = ? LIMIT 1',
                [$bukti['id']]
            );
            if ($claimedBySub !== null) {
                throw new ApiException(409, 'Bukti pembayaran tersebut sudah digunakan pada pengajuan verifikasi lain.');
            }

            DB::update('UPDATE ppdb_documents SET registration_id = ? WHERE id = ?', [$reg->id, $docRow->id]);
            DB::update('UPDATE ppdb_registrations SET updated_at = NOW() WHERE id = ?', [$reg->id]);

            return [
                'registrationId' => (string) $reg->id,
                'regCode' => (string) $reg->reg_code,
                'namaAnak' => (string) $reg->nama_anak,
                'document' => [
                    'id' => (string) $docRow->id,
                    'docType' => (string) $docRow->doc_type,
                    'originalName' => (string) $docRow->original_name,
                    'mimeType' => (string) $docRow->mime_type,
                    'sizeBytes' => (int) $docRow->size_bytes,
                ],
            ];
        });
    }

    /**
     * @param array<string, mixed> $filters
     * @return array{items: array<int, array<string, mixed>>, meta: array<string, mixed>}
     */
    public function listAdminRegistrations(array $filters): array
    {
        [$whereSql, $params] = $this->buildListFilters($filters);

        $sortColumn = self::SORT_COLUMN_MAP[$filters['sortBy']] ?? 'r.created_at';
        $sortDirection = strtolower((string) $filters['sortOrder']) === 'asc' ? 'ASC' : 'DESC';

        $joinSql = "FROM ppdb_registrations r
                    LEFT JOIN ppdb_parents ayah ON ayah.registration_id = r.id AND ayah.parent_role = 'ayah'
                    LEFT JOIN ppdb_parents ibu ON ibu.registration_id = r.id AND ibu.parent_role = 'ibu'";

        $countRow = DB::selectOne("SELECT COUNT(*)::int AS total {$joinSql} {$whereSql}", $params);
        $total = (int) ($countRow->total ?? 0);

        $summaryRow = DB::selectOne(
            "SELECT
                COUNT(*)::int AS total,
                COUNT(*) FILTER (WHERE status = 'baru')::int AS baru,
                COUNT(*) FILTER (WHERE status = 'verifikasi')::int AS verifikasi,
                COUNT(*) FILTER (WHERE status = 'diterima')::int AS diterima,
                COUNT(*) FILTER (WHERE status = 'ditolak')::int AS ditolak
             FROM ppdb_registrations"
        );

        $offset = ($filters['page'] - 1) * $filters['limit'];
        $rows = DB::select(
            "SELECT
                r.id, r.reg_code, r.registration_mode, r.academic_year, r.status,
                r.kelompok_belajar, r.program_kelas, r.nama_anak, r.nama_orang_tua,
                r.nik_anak, r.jenis_kelamin, TO_CHAR(r.tanggal_lahir, 'YYYY-MM-DD') AS tanggal_lahir,
                r.alamat_jalan, r.no_whatsapp,
                ayah.full_name AS ayah_name, ibu.full_name AS ibu_name,
                (SELECT COUNT(*)::int FROM ppdb_documents d WHERE d.registration_id = r.id) AS document_count,
                EXISTS (
                    SELECT 1 FROM ppdb_documents d WHERE d.registration_id = r.id AND d.doc_type = 'bukti_bayar'
                ) AS has_payment_proof,
                EXISTS (
                    SELECT 1 FROM ppdb_registrations dup
                    WHERE r.nik_anak IS NOT NULL AND dup.nik_anak = r.nik_anak
                      AND dup.academic_year = r.academic_year AND dup.id <> r.id
                ) AS has_duplicate_nik,
                r.admin_notes, r.verified_by, r.verified_at, r.created_at, r.updated_at
             {$joinSql}
             {$whereSql}
             ORDER BY {$sortColumn} {$sortDirection}, r.created_at DESC, r.id DESC
             LIMIT ? OFFSET ?",
            [...$params, $filters['limit'], $offset]
        );

        $items = array_map(fn (object $r) => $this->mapRegistrationListItem($r), $rows);

        return [
            'items' => $items,
            'meta' => [
                'page' => $filters['page'],
                'limit' => $filters['limit'],
                'total' => $total,
                'totalPages' => $total === 0 ? 0 : (int) ceil($total / $filters['limit']),
                'summary' => [
                    'total' => (int) ($summaryRow->total ?? 0),
                    'baru' => (int) ($summaryRow->baru ?? 0),
                    'verifikasi' => (int) ($summaryRow->verifikasi ?? 0),
                    'diterima' => (int) ($summaryRow->diterima ?? 0),
                    'ditolak' => (int) ($summaryRow->ditolak ?? 0),
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getAdminRegistrationDetail(string $id): array
    {
        $row = DB::selectOne(
            "SELECT
                r.id, r.reg_code, r.registration_mode, r.academic_year, r.status,
                r.admin_notes, r.verified_by, va.full_name AS verified_by_name, r.verified_at,
                EXISTS (
                    SELECT 1 FROM ppdb_registrations dup
                    WHERE r.nik_anak IS NOT NULL AND dup.nik_anak = r.nik_anak
                      AND dup.academic_year = r.academic_year AND dup.id <> r.id
                ) AS has_duplicate_nik,
                r.kelompok_belajar, r.program_kelas, r.ukuran_hijau, r.ukuran_batik, r.ukuran_olga,
                r.penghasilan_sebulan, r.email_ortu, r.rencana_bayar, r.saluran_bayar,
                r.payment_submission_id, ps.payment_code AS payment_code,
                r.penandatangan_pernyataan, r.persetujuan,
                r.nama_anak, r.nama_orang_tua, r.nama_panggilan, r.nik_anak, r.jenis_kelamin,
                r.agama_anak, r.tempat_lahir, TO_CHAR(r.tanggal_lahir, 'YYYY-MM-DD') AS tanggal_lahir,
                r.alamat_jalan, r.alamat_rt, r.alamat_rw, r.desa_kelurahan, r.kecamatan,
                r.kabupaten, r.kode_pos, r.no_whatsapp, r.jumlah_saudara, r.status_anak,
                r.asal_sekolah, r.created_at, r.updated_at
             FROM ppdb_registrations r
             LEFT JOIN admins va ON va.id = r.verified_by
             LEFT JOIN ppdb_payment_submissions ps ON ps.id = r.payment_submission_id
             WHERE r.id = ?
             LIMIT 1",
            [$id]
        );

        if ($row === null) {
            throw new ApiException(404, 'Data pendaftaran PPDB tidak ditemukan.');
        }

        $parentRows = DB::select(
            "SELECT id, parent_role, relation_status, full_name, birth_place,
                    TO_CHAR(birth_date, 'YYYY-MM-DD') AS birth_date, nik, education, occupation, phone
             FROM ppdb_parents
             WHERE registration_id = ?
             ORDER BY id ASC",
            [$id]
        );

        $healthRow = DB::selectOne('SELECT * FROM ppdb_family_health WHERE registration_id = ? LIMIT 1', [$id]);
        $diseaseRows = DB::select(
            'SELECT id, jenis_penyakit, waktu_menderita, lama_menderita, sort_order
             FROM ppdb_disease_histories
             WHERE registration_id = ?
             ORDER BY sort_order ASC, id ASC',
            [$id]
        );
        $docRows = DB::select(
            'SELECT id, doc_type, original_name, mime_type, size_bytes, sha256_checksum, created_at
             FROM ppdb_documents
             WHERE registration_id = ?
             ORDER BY created_at ASC',
            [$id]
        );

        $parents = ['ayah' => null, 'ibu' => null, 'wali' => null];
        foreach ($parentRows as $p) {
            $parents[$p->parent_role] = [
                'id' => (int) $p->id,
                'parentRole' => (string) $p->parent_role,
                'relationStatus' => (string) $p->relation_status,
                'fullName' => (string) $p->full_name,
                'birthPlace' => $p->birth_place,
                'birthDate' => $p->birth_date,
                'nik' => $p->nik,
                'education' => $p->education,
                'occupation' => (string) $p->occupation,
                'phone' => (string) $p->phone,
            ];
        }

        return [
            'registration' => $this->mapRegistrationDetail($row),
            'parents' => $parents,
            'familyHealth' => $this->mapFamilyHealth($healthRow),
            'diseaseHistories' => array_map(fn (object $d) => [
                'id' => (int) $d->id,
                'jenisPenyakit' => (string) $d->jenis_penyakit,
                'waktuMenderita' => $d->waktu_menderita,
                'lamaMenderita' => $d->lama_menderita,
                'sortOrder' => (int) $d->sort_order,
            ], $diseaseRows),
            'documents' => array_map(fn (object $doc) => [
                'id' => (string) $doc->id,
                'docType' => (string) $doc->doc_type,
                'originalName' => (string) $doc->original_name,
                'mimeType' => (string) $doc->mime_type,
                'sizeBytes' => (int) $doc->size_bytes,
                'sha256Checksum' => (string) $doc->sha256_checksum,
                'createdAt' => DateHelper::toIsoString($doc->created_at),
            ], $docRows),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function updateAdminRegistrationStatus(
        string $id,
        string $status,
        bool $hasAdminNotes,
        ?string $adminNotes,
        string $adminId
    ): array {
        $updated = DB::transaction(function () use ($id, $status, $hasAdminNotes, $adminNotes, $adminId) {
            $existing = DB::selectOne(
                'SELECT id, nik_anak, academic_year FROM ppdb_registrations WHERE id = ? FOR UPDATE',
                [$id]
            );

            if ($existing === null) {
                return null;
            }

            if ($status === 'diterima' && !empty($existing->nik_anak)) {
                DB::statement(
                    "SELECT pg_advisory_xact_lock(hashtext('ppdb_nik:' || ? || ':' || ?))",
                    [$existing->nik_anak, $existing->academic_year]
                );

                $dup = DB::selectOne(
                    "SELECT id FROM ppdb_registrations
                     WHERE nik_anak = ? AND academic_year = ? AND status = 'diterima' AND id <> ?
                     LIMIT 1",
                    [$existing->nik_anak, $existing->academic_year, $id]
                );
                if ($dup !== null) {
                    throw new ApiException(409, 'NIK anak tersebut sudah tercatat diterima pada tahun ajaran ini.');
                }
            }

            $setClauses = ['status = ?', 'verified_by = ?', 'verified_at = NOW()', 'updated_at = NOW()'];
            $params = [$status, $adminId];

            if ($hasAdminNotes) {
                $setClauses[] = 'admin_notes = ?';
                $params[] = $adminNotes;
            }

            $params[] = $id;
            $row = DB::selectOne(
                'UPDATE ppdb_registrations
                 SET ' . implode(', ', $setClauses) . "
                 WHERE id = ?
                 RETURNING id, reg_code, academic_year, status, admin_notes, verified_by, verified_at,
                           kelompok_belajar, program_kelas, nama_anak, nik_anak,
                           TO_CHAR(tanggal_lahir, 'YYYY-MM-DD') AS tanggal_lahir,
                           created_at, updated_at",
                $params
            );

            return [
                'id' => (string) $row->id,
                'regCode' => (string) $row->reg_code,
                'academicYear' => (string) $row->academic_year,
                'status' => (string) $row->status,
                'adminNotes' => $row->admin_notes,
                'verifiedBy' => $row->verified_by,
                'verifiedAt' => DateHelper::toIsoString($row->verified_at),
                'kelompokBelajar' => $row->kelompok_belajar,
                'programKelas' => $row->program_kelas,
                'namaAnak' => (string) $row->nama_anak,
                'nikAnak' => $row->nik_anak,
                'tanggalLahir' => $row->tanggal_lahir,
                'createdAt' => DateHelper::toIsoString($row->created_at),
                'updatedAt' => DateHelper::toIsoString($row->updated_at),
            ];
        });

        if ($updated === null) {
            throw new ApiException(404, 'Data pendaftaran PPDB tidak ditemukan.');
        }

        return $updated;
    }

    /**
     * @return array{id: string}
     */
    public function deleteAdminRegistration(string $id): array
    {
        $deleted = DB::transaction(function () use ($id) {
            $existing = DB::selectOne(
                'SELECT id, payment_submission_id FROM ppdb_registrations WHERE id = ? FOR UPDATE',
                [$id]
            );

            if ($existing === null) {
                return null;
            }

            if ($existing->payment_submission_id !== null) {
                DB::update('UPDATE ppdb_registrations SET payment_submission_id = NULL WHERE id = ?', [$id]);
                DB::delete('DELETE FROM ppdb_payment_submissions WHERE id = ?', [$existing->payment_submission_id]);
            }

            $row = DB::selectOne('DELETE FROM ppdb_registrations WHERE id = ? RETURNING id', [$id]);

            return ['id' => (string) $row->id];
        });

        if ($deleted === null) {
            throw new ApiException(404, 'Data pendaftaran PPDB tidak ditemukan.');
        }

        return $deleted;
    }

    /**
     * @return array{id: string, registrationId: ?string, docType: string, originalName: string, mimeType: string, sizeBytes: int, sha256Checksum: string, fileData: string, createdAt: ?string}
     */
    public function getAdminDocumentBinary(string $docId): array
    {
        $pdo = DB::connection()->getPdo();
        $stmt = $pdo->prepare(
            'SELECT id, registration_id, doc_type, original_name, mime_type, size_bytes, sha256_checksum, file_data, created_at
             FROM ppdb_documents
             WHERE id = :id::uuid
             LIMIT 1'
        );
        $stmt->bindValue(':id', strtolower(trim($docId)), PDO::PARAM_STR);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            throw new ApiException(404, 'Berkas dokumen tidak ditemukan.');
        }

        return [
            'id' => (string) $row['id'],
            'registrationId' => $row['registration_id'] !== null ? (string) $row['registration_id'] : null,
            'docType' => (string) $row['doc_type'],
            'originalName' => (string) $row['original_name'],
            'mimeType' => (string) $row['mime_type'],
            'sizeBytes' => (int) $row['size_bytes'],
            'sha256Checksum' => (string) $row['sha256_checksum'],
            'fileData' => PgByteaHelper::read($row['file_data']),
            'createdAt' => DateHelper::toIsoString($row['created_at'] ?? null),
        ];
    }

    /**
     * @param array<string, mixed> $filters
     */
    public function exportAdminRegistrationsCsv(array $filters): string
    {
        [$whereSql, $params] = $this->buildListFilters($filters);

        $rows = DB::select(
            "SELECT
                r.id, r.reg_code, r.registration_mode, r.academic_year, r.status,
                r.kelompok_belajar, r.program_kelas, r.nama_anak, r.nama_orang_tua,
                r.nama_panggilan, r.nik_anak, r.jenis_kelamin, r.agama_anak, r.tempat_lahir,
                TO_CHAR(r.tanggal_lahir, 'YYYY-MM-DD') AS tanggal_lahir,
                r.alamat_jalan, r.alamat_rt, r.alamat_rw, r.desa_kelurahan, r.kecamatan,
                r.kabupaten, r.kode_pos, r.no_whatsapp, r.jumlah_saudara, r.status_anak,
                r.asal_sekolah, r.ukuran_hijau, r.ukuran_batik, r.ukuran_olga,
                r.penghasilan_sebulan, r.email_ortu, r.rencana_bayar, r.saluran_bayar,
                r.penandatangan_pernyataan, r.admin_notes, r.verified_at, r.created_at,
                ayah.relation_status AS ayah_relation_status, ayah.full_name AS ayah_name,
                ayah.nik AS ayah_nik, ayah.occupation AS ayah_occupation, ayah.phone AS ayah_phone,
                ibu.relation_status AS ibu_relation_status, ibu.full_name AS ibu_name,
                ibu.nik AS ibu_nik, ibu.occupation AS ibu_occupation, ibu.phone AS ibu_phone,
                wali.relation_status AS wali_relation_status, wali.full_name AS wali_name,
                wali.occupation AS wali_occupation, wali.phone AS wali_phone,
                fh.kondisi_kandungan, fh.perkembangan_12bln, fh.imunisasi,
                (SELECT COUNT(*)::int FROM ppdb_documents d WHERE d.registration_id = r.id) AS document_count,
                EXISTS (
                    SELECT 1 FROM ppdb_documents d WHERE d.registration_id = r.id AND d.doc_type = 'bukti_bayar'
                ) AS has_payment_proof
             FROM ppdb_registrations r
             LEFT JOIN ppdb_parents ayah ON ayah.registration_id = r.id AND ayah.parent_role = 'ayah'
             LEFT JOIN ppdb_parents ibu ON ibu.registration_id = r.id AND ibu.parent_role = 'ibu'
             LEFT JOIN ppdb_parents wali ON wali.registration_id = r.id AND wali.parent_role = 'wali'
             LEFT JOIN ppdb_family_health fh ON fh.registration_id = r.id
             {$whereSql}
             ORDER BY r.created_at DESC, r.id DESC",
            $params
        );

        $csvRows = [];
        foreach ($rows as $r) {
            $parentCombined = $r->nama_orang_tua;
            if (empty($parentCombined)) {
                $parts = array_filter([$r->ayah_name ?? null, $r->ibu_name ?? null]);
                $parentCombined = implode(' & ', $parts);
            }
            $imunisasiList = PgArrayHelper::decode($r->imunisasi ?? null);

            $csvRows[] = [
                $r->reg_code,
                $r->academic_year,
                $r->status,
                DateHelper::toIsoString($r->created_at) ?? '',
                $r->kelompok_belajar ?? '',
                $r->program_kelas ?? '',
                $r->nama_anak ?? '',
                $parentCombined,
                $r->nama_panggilan ?? '',
                $r->nik_anak ?? '',
                $r->jenis_kelamin ?? '',
                $r->agama_anak ?? '',
                $r->tempat_lahir ?? '',
                $r->tanggal_lahir ?? '',
                $r->alamat_jalan ?? '',
                $r->alamat_rt ?? '',
                $r->alamat_rw ?? '',
                $r->desa_kelurahan ?? '',
                $r->kecamatan ?? '',
                $r->kabupaten ?? '',
                $r->kode_pos ?? '',
                $r->no_whatsapp ?? '',
                $r->jumlah_saudara !== null ? (int) $r->jumlah_saudara : '',
                $r->status_anak ?? '',
                $r->asal_sekolah ?? '',
                $r->ukuran_hijau ?? '',
                $r->ukuran_batik ?? '',
                $r->ukuran_olga ?? '',
                $r->ayah_name ?? '',
                $r->ayah_nik ?? '',
                $r->ayah_occupation ?? '',
                $r->ayah_phone ?? '',
                $r->ibu_name ?? '',
                $r->ibu_nik ?? '',
                $r->ibu_occupation ?? '',
                $r->ibu_phone ?? '',
                $r->wali_name ?? '',
                $r->wali_relation_status ?? '',
                $r->wali_phone ?? '',
                $r->penghasilan_sebulan ?? '',
                $r->email_ortu ?? '',
                $r->rencana_bayar ?? '',
                $r->saluran_bayar ?? '',
                $r->penandatangan_pernyataan ?? '',
                $r->kondisi_kandungan ?? '',
                $r->perkembangan_12bln ?? '',
                implode(', ', $imunisasiList),
                (int) ($r->document_count ?? 0),
                !empty($r->has_payment_proof) ? 'Sudah Unggah' : 'Belum Unggah',
                $r->admin_notes ?? '',
                DateHelper::toIsoString($r->verified_at) ?? '',
            ];
        }

        return CsvExporter::build(self::CSV_EXPORT_HEADERS, $csvRows);
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private function createSimpleRegistration(array $payload): array
    {
        return DB::transaction(function () use ($payload) {
            $claim = !empty($payload['buktiBayar']) ? $payload['buktiBayar'] : null;

            if ($claim !== null) {
                $docRow = DB::selectOne(
                    'SELECT id, registration_id, doc_type, upload_token_hash
                     FROM ppdb_documents
                     WHERE id = ?
                     FOR UPDATE',
                    [$claim['id']]
                );

                if ($docRow === null) {
                    throw new ApiException(400, 'Bukti pembayaran yang dilampirkan tidak ditemukan atau sudah kedaluwarsa. Silakan unggah ulang.');
                }
                if ($docRow->registration_id !== null) {
                    throw new ApiException(409, 'Bukti pembayaran tersebut sudah digunakan pada pendaftaran lain.');
                }
                if ($docRow->doc_type !== 'bukti_bayar') {
                    throw new ApiException(400, 'Jenis berkas tidak sesuai untuk bukti pembayaran.');
                }
                if (!PpdbCryptoHelper::verifyTokenHash((string) $claim['uploadToken'], (string) $docRow->upload_token_hash)) {
                    throw new ApiException(403, 'Token verifikasi berkas tidak valid.');
                }

                $claimedBySub = DB::selectOne(
                    'SELECT id FROM ppdb_payment_submissions WHERE proof_document_id = ? LIMIT 1',
                    [$claim['id']]
                );
                if ($claimedBySub !== null) {
                    throw new ApiException(409, 'Bukti pembayaran tersebut sudah digunakan pada pengajuan verifikasi lain.');
                }
            }

            $seqRow = DB::selectOne("SELECT 'ABA-2026-' || LPAD(nextval('ppdb_reg_seq')::text, 4, '0') AS reg_code");
            $regCode = (string) $seqRow->reg_code;

            $createdReg = DB::selectOne(
                "INSERT INTO ppdb_registrations (
                    reg_code, registration_mode, academic_year, status, persetujuan,
                    nama_anak, nama_orang_tua, no_whatsapp, alamat_jalan
                )
                VALUES (?, 'ringkas', ?, 'baru', true, ?, ?, ?, ?)
                RETURNING id, reg_code, registration_mode, academic_year, status,
                          nama_anak, nama_orang_tua, no_whatsapp, alamat_jalan, created_at",
                [
                    $regCode,
                    $payload['academicYear'],
                    $payload['namaAnak'],
                    $payload['namaOrangTua'],
                    $payload['noTelepon'],
                    $payload['alamat'],
                ]
            );

            if ($claim !== null) {
                DB::update(
                    'UPDATE ppdb_documents SET registration_id = ? WHERE id = ?',
                    [$createdReg->id, $claim['id']]
                );
            }

            return [
                'id' => (string) $createdReg->id,
                'regCode' => (string) $createdReg->reg_code,
                'registrationMode' => (string) $createdReg->registration_mode,
                'academicYear' => (string) $createdReg->academic_year,
                'status' => (string) $createdReg->status,
                'namaAnak' => (string) $createdReg->nama_anak,
                'namaOrangTua' => (string) $createdReg->nama_orang_tua,
                'noTelepon' => (string) $createdReg->no_whatsapp,
                'alamat' => (string) $createdReg->alamat_jalan,
                'hasPaymentProof' => $claim !== null,
                'submittedAt' => DateHelper::toIsoString($createdReg->created_at),
            ];
        });
    }

    /**
     * @param array<string, mixed> $parentData
     */
    private function insertParentRow(string $registrationId, string $role, array $parentData): void
    {
        DB::insert(
            'INSERT INTO ppdb_parents (
                registration_id, parent_role, relation_status, full_name,
                birth_place, birth_date, nik, education, occupation, phone
            )
            VALUES (?, ?, ?, ?, ?, ?::date, ?, ?, ?, ?)',
            [
                $registrationId,
                $role,
                $parentData['relationStatus'],
                $parentData['fullName'],
                $parentData['birthPlace'] ?? null,
                $parentData['birthDate'] ?? null,
                $parentData['nik'] ?? null,
                $parentData['education'] ?? null,
                $parentData['occupation'],
                $parentData['phone'],
            ]
        );
    }

    /**
     * @param array<string, mixed> $familyHealth
     */
    private function insertFamilyHealthRow(string $registrationId, array $familyHealth): void
    {
        $columns = ['registration_id'];
        $placeholders = ['?'];
        $values = [$registrationId];

        foreach (self::FAMILY_HEALTH_FIELDS as $field) {
            $columns[] = $field['column'];
            $raw = $familyHealth[$field['key']] ?? null;

            if ($field['type'] === 'array') {
                $arr = is_array($raw) ? $raw : [];
                $values[] = PgArrayHelper::encode($arr);
                $placeholders[] = '?::text[]';
            } else {
                $values[] = $raw;
                $placeholders[] = '?';
            }
        }

        DB::insert(
            'INSERT INTO ppdb_family_health (' . implode(', ', $columns) . ') VALUES (' . implode(', ', $placeholders) . ')',
            $values
        );
    }

    /**
     * @param array<string, mixed> $filters
     * @return array{0: string, 1: array<int, mixed>}
     */
    private function buildListFilters(array $filters): array
    {
        $whereClauses = [];
        $params = [];

        if (!empty($filters['status'])) {
            $whereClauses[] = 'r.status = ?';
            $params[] = $filters['status'];
        }

        if (!empty($filters['kelompok'])) {
            $whereClauses[] = 'r.kelompok_belajar = ?';
            $params[] = $filters['kelompok'];
        }

        if (!empty($filters['program'])) {
            $whereClauses[] = "r.program_kelas ILIKE ? ESCAPE '!'";
            $params[] = '%' . LikeEscapeHelper::escape((string) $filters['program']) . '%';
        }

        if (!empty($filters['search'])) {
            $like = '%' . LikeEscapeHelper::escape((string) $filters['search']) . '%';
            $whereClauses[] = "(r.reg_code ILIKE ? ESCAPE '!' OR r.nama_anak ILIKE ? ESCAPE '!' OR COALESCE(r.nama_orang_tua, '') ILIKE ? ESCAPE '!' OR COALESCE(r.nik_anak, '') ILIKE ? ESCAPE '!' OR r.no_whatsapp ILIKE ? ESCAPE '!' OR r.alamat_jalan ILIKE ? ESCAPE '!' OR COALESCE(ayah.full_name, '') ILIKE ? ESCAPE '!' OR COALESCE(ibu.full_name, '') ILIKE ? ESCAPE '!')";
            array_push($params, $like, $like, $like, $like, $like, $like, $like, $like);
        }

        return [
            $whereClauses !== [] ? 'WHERE ' . implode(' AND ', $whereClauses) : '',
            $params,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mapPaymentSubmissionPublic(object $row, bool $includeApprovalToken): array
    {
        $isApproved = $row->status === 'disetujui';
        $isCompleted = $row->registration_id !== null;

        $mapped = [
            'id' => (string) $row->id,
            'paymentCode' => (string) $row->payment_code,
            'academicYear' => (string) $row->academic_year,
            'namaAnak' => (string) $row->nama_anak,
            'namaOrangTua' => (string) $row->nama_orang_tua,
            'noWhatsapp' => (string) $row->no_whatsapp,
            'rencanaBayar' => (string) $row->rencana_bayar,
            'saluranBayar' => (string) $row->saluran_bayar,
            'status' => (string) $row->status,
            'adminNotes' => $row->admin_notes,
            'reviewedAt' => DateHelper::toIsoString($row->reviewed_at ?? null),
            'registrationId' => $row->registration_id !== null ? (string) $row->registration_id : null,
            'regCode' => $row->reg_code ?? null,
            'isRegistrationCompleted' => $isCompleted,
            'proofDocument' => [
                'id' => (string) $row->proof_document_id,
                'originalName' => $row->proof_original_name ?? null,
                'mimeType' => $row->proof_mime_type ?? null,
                'sizeBytes' => isset($row->proof_size_bytes) ? (int) $row->proof_size_bytes : null,
            ],
            'createdAt' => DateHelper::toIsoString($row->created_at ?? null),
            'updatedAt' => DateHelper::toIsoString($row->updated_at ?? null),
        ];

        if ($includeApprovalToken && $isApproved && !$isCompleted) {
            $mapped['approvalToken'] = PpdbCryptoHelper::computeApprovalToken(
                (string) $row->id,
                (string) $row->payment_code,
                (string) $row->proof_document_id,
                (string) config('aba.jwt_secret')
            );
        }

        return $mapped;
    }

    /**
     * @return array<string, mixed>
     */
    private function mapPaymentSubmissionAdmin(object $row): array
    {
        $mapped = $this->mapPaymentSubmissionPublic($row, false);
        $mapped['reviewedBy'] = $row->reviewed_by ?? null;
        $mapped['reviewedByName'] = $row->reviewed_by_name ?? null;

        return $mapped;
    }

    /**
     * @return array<string, mixed>
     */
    private function mapRegistrationListItem(object $row): array
    {
        return [
            'id' => (string) $row->id,
            'regCode' => (string) $row->reg_code,
            'registrationMode' => (string) ($row->registration_mode ?: 'lengkap'),
            'academicYear' => (string) $row->academic_year,
            'status' => (string) $row->status,
            'kelompokBelajar' => $row->kelompok_belajar,
            'programKelas' => $row->program_kelas,
            'namaAnak' => (string) $row->nama_anak,
            'namaOrangTua' => $row->nama_orang_tua,
            'nikAnak' => $row->nik_anak,
            'jenisKelamin' => $row->jenis_kelamin,
            'tanggalLahir' => $row->tanggal_lahir,
            'alamatJalan' => $row->alamat_jalan,
            'noWhatsapp' => (string) $row->no_whatsapp,
            'ayahName' => $row->ayah_name,
            'ibuName' => $row->ibu_name,
            'documentCount' => (int) ($row->document_count ?? 0),
            'hasPaymentProof' => (bool) $row->has_payment_proof,
            'hasDuplicateNik' => (bool) $row->has_duplicate_nik,
            'adminNotes' => $row->admin_notes,
            'verifiedBy' => $row->verified_by,
            'verifiedAt' => DateHelper::toIsoString($row->verified_at),
            'createdAt' => DateHelper::toIsoString($row->created_at),
            'updatedAt' => DateHelper::toIsoString($row->updated_at),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mapRegistrationDetail(object $row): array
    {
        return [
            'id' => (string) $row->id,
            'regCode' => (string) $row->reg_code,
            'registrationMode' => (string) ($row->registration_mode ?: 'lengkap'),
            'academicYear' => (string) $row->academic_year,
            'status' => (string) $row->status,
            'adminNotes' => $row->admin_notes,
            'verifiedBy' => $row->verified_by,
            'verifiedByName' => $row->verified_by_name,
            'verifiedAt' => DateHelper::toIsoString($row->verified_at),
            'hasDuplicateNik' => (bool) $row->has_duplicate_nik,
            'kelompokBelajar' => $row->kelompok_belajar,
            'programKelas' => $row->program_kelas,
            'ukuranHijau' => $row->ukuran_hijau,
            'ukuranBatik' => $row->ukuran_batik,
            'ukuranOlga' => $row->ukuran_olga,
            'penghasilanSebulan' => $row->penghasilan_sebulan,
            'emailOrtu' => $row->email_ortu,
            'rencanaBayar' => $row->rencana_bayar,
            'saluranBayar' => $row->saluran_bayar,
            'paymentSubmissionId' => $row->payment_submission_id,
            'paymentCode' => $row->payment_code,
            'penandatanganPernyataan' => $row->penandatangan_pernyataan,
            'persetujuan' => (bool) $row->persetujuan,
            'namaAnak' => (string) $row->nama_anak,
            'namaOrangTua' => $row->nama_orang_tua,
            'namaPanggilan' => $row->nama_panggilan,
            'nikAnak' => $row->nik_anak,
            'jenisKelamin' => $row->jenis_kelamin,
            'agamaAnak' => $row->agama_anak,
            'tempatLahir' => $row->tempat_lahir,
            'tanggalLahir' => $row->tanggal_lahir,
            'alamatJalan' => (string) $row->alamat_jalan,
            'alamatRt' => $row->alamat_rt,
            'alamatRw' => $row->alamat_rw,
            'desaKelurahan' => $row->desa_kelurahan,
            'kecamatan' => $row->kecamatan,
            'kabupaten' => $row->kabupaten,
            'kodePos' => $row->kode_pos,
            'noWhatsapp' => (string) $row->no_whatsapp,
            'jumlahSaudara' => $row->jumlah_saudara !== null ? (int) $row->jumlah_saudara : null,
            'statusAnak' => $row->status_anak,
            'asalSekolah' => $row->asal_sekolah,
            'createdAt' => DateHelper::toIsoString($row->created_at),
            'updatedAt' => DateHelper::toIsoString($row->updated_at),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mapFamilyHealth(?object $row): array
    {
        $mapped = [];
        foreach (self::FAMILY_HEALTH_FIELDS as $field) {
            $col = $field['column'];
            $raw = $row ? ($row->{$col} ?? null) : null;

            if ($field['type'] === 'array') {
                $mapped[$field['key']] = PgArrayHelper::decode($raw);
            } elseif ($field['type'] === 'int') {
                $mapped[$field['key']] = $raw !== null ? (int) $raw : null;
            } else {
                $mapped[$field['key']] = $raw;
            }
        }

        return $mapped;
    }
}
