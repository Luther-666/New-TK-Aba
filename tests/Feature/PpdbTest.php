<?php

namespace Tests\Feature;

use App\Services\Support\PgByteaHelper;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use PDO;
use Tests\Concerns\UsesPostgresTestDatabase;
use Tests\TestCase;

class PpdbTest extends TestCase
{
    use UsesPostgresTestDatabase;

    private const VALID_JPEG = "\xff\xd8\xff\xe0\x00\x10JFIF\x00\x01\xff\xd9";

    private const VALID_PNG = "\x89PNG\r\n\x1a\n"
        . "\x00\x00\x00\rIHDR"
        . "\x00\x00\x00\x01\x00\x00\x00\x01\x08\x02\x00\x00\x00"
        . "\x90wS\xde"
        . "\x00\x00\x00\x00IEND\xaeB`\x82";

    private const VALID_WEBP = "RIFF\x18\x00\x00\x00WEBPVP8 \x0c\x00\x00\x000123456789ab";

    private const VALID_PDF = "%PDF-1.4\n% Test PDF\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<<>>\n%%EOF\n";

    private string $adminToken = '';

    protected function setUp(): void
    {
        parent::setUp();
        $this->truncateAllTables();
        $admin = $this->createTestAdmin();
        $this->adminToken = $this->signTestToken($admin);
    }

    private function makeUploadedFile(string $bytes, string $name, string $mime): UploadedFile
    {
        $tmpPath = tempnam(sys_get_temp_dir(), 'aba_ppdb_');
        file_put_contents($tmpPath, $bytes);

        return new UploadedFile($tmpPath, $name, $mime, UPLOAD_ERR_OK, true);
    }

    private function uploadDoc(string $docType, string $bytes, string $name, string $mime, array $headers = [])
    {
        return $this->withHeaders($headers)->post('/api/ppdb/uploads', [
            'docType' => $docType,
            'file' => $this->makeUploadedFile($bytes, $name, $mime),
        ]);
    }

    private function createApprovedPaymentSubmission(array $overrides = []): array
    {
        $buktiRes = $this->uploadDoc('bukti_bayar', self::VALID_PNG, 'bukti-transfer.png', 'image/png');
        $buktiRes->assertStatus(201);

        $subRes = $this->postJson('/api/ppdb/payment-submissions', [
            'academicYear' => '2026/2027',
            'namaAnak' => $overrides['namaAnak'] ?? 'Muhammad Zaidan Alfarizi',
            'namaOrangTua' => $overrides['namaOrangTua'] ?? 'Ahmad Fauzan',
            'noWhatsapp' => $overrides['noWhatsapp'] ?? '0812-3456-7890',
            'rencanaBayar' => $overrides['rencanaBayar'] ?? 'Transfer Lunas',
            'saluranBayar' => $overrides['saluranBayar'] ?? 'Transfer Bank BSI',
            'buktiBayar' => [
                'id' => $buktiRes->json('data.id'),
                'uploadToken' => $buktiRes->json('data.uploadToken'),
            ],
        ]);
        $subRes->assertStatus(201);

        $subId = $subRes->json('data.id');
        $paymentCode = $subRes->json('data.paymentCode');
        $accessToken = $subRes->json('data.accessToken');

        $accRes = $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->patchJson("/api/admin/ppdb/payments/{$subId}", [
                'status' => 'disetujui',
                'adminNotes' => 'Transfer masuk terverifikasi',
            ]);
        $accRes->assertStatus(200);

        $statusRes = $this->postJson('/api/ppdb/payment-submissions/status', [
            'paymentCode' => $paymentCode,
            'accessToken' => $accessToken,
        ]);
        $statusRes->assertStatus(200);

        return [
            'paymentSubmission' => [
                'id' => $subId,
                'paymentCode' => $paymentCode,
                'approvalToken' => $statusRes->json('data.approvalToken'),
            ],
            'accessToken' => $accessToken,
            'proofDocumentId' => $buktiRes->json('data.id'),
        ];
    }

    private function buildValidRegistrationPayload(array $documents, array $overrides = []): array
    {
        $base = [
            'academicYear' => '2026/2027',
            'kelompokBelajar' => 'kelompok-a',
            'programKelas' => 'Full Day + MBG (s.d. 12.30 WIB)',
            'ukuranHijau' => 'M',
            'ukuranBatik' => 'M',
            'ukuranOlga' => 'L',
            'penghasilanSebulan' => 'Rp 1.500.000 - Rp 3.000.000',
            'emailOrtu' => 'ortu.pacitan@example.com',
            'rencanaBayar' => 'Transfer Lunas',
            'saluranBayar' => 'Transfer Bank BSI',
            'penandatanganPernyataan' => 'Ayah',
            'persetujuan' => true,
            'anak' => [
                'namaAnak' => 'Muhammad Zaidan Alfarizi',
                'namaPanggilan' => 'Zaidan',
                'nikAnak' => '3501012205210001',
                'jenisKelamin' => 'Laki-laki',
                'agamaAnak' => 'Islam',
                'tempatLahir' => 'Pacitan',
                'tanggalLahir' => '2021-05-22',
                'alamatJalan' => 'Jl. Cut Nyak Dien No. 14',
                'alamatRt' => '002',
                'alamatRw' => '004',
                'desaKelurahan' => 'Baleharjo',
                'kecamatan' => 'Pacitan',
                'kabupaten' => 'Pacitan',
                'kodePos' => '63511',
                'noWhatsapp' => '0812-3456-7890',
                'jumlahSaudara' => 1,
                'statusAnak' => 'Orang Tua Lengkap',
                'asalSekolah' => 'KB Tunas Harapan',
            ],
            'ayah' => [
                'relationStatus' => 'Ayah Kandung',
                'fullName' => 'Ahmad Fauzan',
                'birthPlace' => 'Pacitan',
                'birthDate' => '1990-03-14',
                'nik' => '3501011403900002',
                'education' => 'Sarjana (S1/D4)',
                'occupation' => 'Wiraswasta',
                'phone' => '081234567891',
            ],
            'ibu' => [
                'relationStatus' => 'Ibu Kandung',
                'fullName' => 'Siti Rahmawati',
                'birthPlace' => 'Ponorogo',
                'birthDate' => '1992-08-19',
                'nik' => '3501015908920003',
                'education' => 'SMA / SMK / MA',
                'occupation' => 'Ibu Rumah Tangga',
                'phone' => '081234567892',
            ],
            'wali' => null,
            'keluargaKesehatan' => [
                'statusRumah' => 'Rumah keluarga sendiri',
                'penghuniTotal' => 4,
                'penghuniDewasa' => 2,
                'penghuniAnak' => 2,
                'tempatBermain' => 'Ada',
                'pergaulanSebaya' => 'Cukup',
                'makanPagi' => 'Baik',
                'makanSiang' => 'Baik',
                'makanSore' => 'Cukup',
                'makanSela' => 'Sedikit',
                'hubunganAyah' => 'Erat sekali',
                'hubunganIbu' => 'Erat sekali',
                'hubunganSaudara' => 'Erat sekali',
                'bakMandiri' => 'Tidak (sudah mandiri)',
                'babMandiri' => 'Tidak (sudah mandiri)',
                'tidurMalamJam' => '20:30',
                'bangunPagiJam' => '05:30',
                'tidurSiangMulai' => '13:00',
                'tidurSiangSelesai' => '14:30',
                'kualitasTidurMalam' => 'Nyenyak sekali',
                'frekuensiTidurSiang' => 'Setiap hari',
                'kencingTidur' => 'Tidak',
                'mulutTidur' => 'Tidak',
                'catatanTidur' => 'Tidur nyenyak tanpa lampu terang',
                'kondisiKandungan' => 'Normal',
                'ketKandungan' => '',
                'perkembangan12bln' => 'Normal',
                'ketPerkembangan' => '',
                'disusuiOleh' => 'Ibunya',
                'lamaAsi' => 24,
                'jenisSusu' => 'ASI saja',
                'makananTambahan' => 'Bubur tim dan buah',
                'kelainanTubuh' => 'Tidak ada',
                'bakatAnak' => 'Mewarnai dan menghafal doa',
                'penyakitKeras' => 'Tidak ada',
                'imunisasi' => ['BCG', 'Polio', 'DPT-HB-Hib'],
                'imunisasiLainnya' => 'PCV',
            ],
            'riwayatPenyakit' => [
                [
                    'jenisPenyakit' => 'Demam Berdarah',
                    'waktuMenderita' => 'Usia 3 tahun',
                    'lamaMenderita' => '5 hari',
                ],
                [
                    'jenisPenyakit' => '',
                    'waktuMenderita' => '',
                    'lamaMenderita' => '',
                ],
            ],
            'documents' => $documents,
        ];

        foreach ($overrides as $k => $v) {
            if (in_array($k, ['anak', 'ayah', 'ibu', 'keluargaKesehatan'], true) && is_array($v)) {
                $base[$k] = array_merge($base[$k], $v);
            } else {
                $base[$k] = $v;
            }
        }

        return $base;
    }

    private function insertRawDocument(string $docType, string $name, string $mime, string $binary, string $intervalOffset = '0 seconds'): string
    {
        $pdo = DB::connection()->getPdo();
        $stmt = $pdo->prepare(
            "INSERT INTO ppdb_documents (
                registration_id, doc_type, original_name, mime_type, size_bytes,
                sha256_checksum, upload_token_hash, file_data, created_at
            ) VALUES (
                NULL, :doc_type, :original_name, :mime_type, :size_bytes,
                :sha256, :token_hash, :file_data, NOW() - CAST(:offset AS INTERVAL)
            ) RETURNING id"
        );
        $stmt->bindValue(':doc_type', $docType, PDO::PARAM_STR);
        $stmt->bindValue(':original_name', $name, PDO::PARAM_STR);
        $stmt->bindValue(':mime_type', $mime, PDO::PARAM_STR);
        $stmt->bindValue(':size_bytes', strlen($binary), PDO::PARAM_INT);
        $stmt->bindValue(':sha256', hash('sha256', $binary), PDO::PARAM_STR);
        $stmt->bindValue(':token_hash', str_repeat('b', 64), PDO::PARAM_STR);
        PgByteaHelper::bindLob($stmt, ':file_data', $binary);
        $stmt->bindValue(':offset', $intervalOffset, PDO::PARAM_STR);
        $stmt->execute();

        return (string) $stmt->fetchColumn();
    }

    public function test_1_uploads_validation_orphan_purge_quota_and_rate_limit(): void
    {
        // Stale orphan >2h (must be purged)
        $staleId = $this->insertRawDocument('akta', 'yatim-lama.pdf', 'application/pdf', "%PDF-1.4\nstale", '3 hours');

        // Fresh orphan <2h (must be preserved)
        $recentId = $this->insertRawDocument('kk', 'yatim-baru.pdf', 'application/pdf', "%PDF-1.4\nfresh", '10 minutes');

        // Payment submission proof document >2h (MUST be preserved even though registration_id IS NULL)
        $payProofId = $this->insertRawDocument('bukti_bayar', 'bukti-protected.png', 'image/png', 'png', '4 hours');
        DB::insert(
            "INSERT INTO ppdb_payment_submissions (
                payment_code, academic_year, nama_anak, nama_orang_tua, no_whatsapp,
                rencana_bayar, saluran_bayar, status, access_token_hash, proof_document_id
            ) VALUES ('PAY-2026-9999', '2026/2027', 'Anak', 'Ortu', '081234567890', 'Lunas', 'BSI', 'menunggu', ?, ?)",
            [str_repeat('1', 64), $payProofId]
        );

        $aktaRes = $this->uploadDoc('akta', self::VALID_PDF, 'akta-anak.pdf', 'application/pdf');
        $aktaRes->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.docType', 'akta')
            ->assertJsonPath('data.mimeType', 'application/pdf');
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', (string) $aktaRes->json('data.uploadToken'));

        $kkRes = $this->uploadDoc('kk', self::VALID_PNG, 'kk.png', 'image/png');
        $kkRes->assertStatus(201)->assertJsonPath('data.docType', 'kk');

        $fotoRes = $this->uploadDoc('foto', self::VALID_JPEG, 'foto.jpg', 'image/jpeg');
        $fotoRes->assertStatus(201)->assertJsonPath('data.docType', 'foto');

        $webpRes = $this->uploadDoc('bukti_bayar', self::VALID_WEBP, 'bukti.webp', 'image/webp');
        $webpRes->assertStatus(201)->assertJsonPath('data.docType', 'bukti_bayar');

        $this->assertDatabaseMissing('ppdb_documents', ['id' => $staleId]);
        $this->assertDatabaseHas('ppdb_documents', ['id' => $recentId]);
        $this->assertDatabaseHas('ppdb_documents', ['id' => $payProofId]);

        // Reject PDF for bukti_bayar with 415
        $pdfForPayment = $this->uploadDoc('bukti_bayar', self::VALID_PDF, 'bukti.pdf', 'application/pdf');
        $pdfForPayment->assertStatus(415)->assertJsonPath('success', false);

        // Reject spoofed magic bytes with 415
        $spoofed = $this->uploadDoc('akta', 'not a real pdf', 'akta.pdf', 'application/pdf');
        $spoofed->assertStatus(415)->assertJsonPath('success', false);

        // Reject >2MB with 413
        $oversized = $this->uploadDoc('akta', "%PDF-1.4\n" . str_repeat('A', 2 * 1024 * 1024 + 16), 'big.pdf', 'application/pdf');
        $oversized->assertStatus(413)->assertJsonPath('success', false);

        // Reject invalid docType with 400
        $badDocType = $this->uploadDoc('ijazah', self::VALID_PDF, 'akta.pdf', 'application/pdf');
        $badDocType->assertStatus(400)->assertJsonPath('success', false);

        // Reject missing & empty file with 400
        $missingFile = $this->post('/api/ppdb/uploads', ['docType' => 'akta']);
        $missingFile->assertStatus(400)->assertJsonPath('success', false);

        $emptyFile = $this->uploadDoc('akta', '', 'empty.pdf', 'application/pdf');
        $emptyFile->assertStatus(400)->assertJsonPath('success', false);

        // Test 50-file unclaimed orphan quota -> 503
        for ($i = 0; $i < 46; $i++) {
            $this->insertRawDocument('akta', "q-{$i}.pdf", 'application/pdf', '%PDF-1.4');
        }
        // Currently 50 unclaimed (1 recentRow + 4 from above + 45? wait: 1+4+46 = 51 >= 50)
        $quotaFull = $this->uploadDoc('akta', self::VALID_PDF, 'overflow.pdf', 'application/pdf');
        $quotaFull->assertStatus(503)->assertJsonPath('success', false);

        // Rate limit check (clear orphans first so upload can succeed 3 times)
        DB::table('ppdb_payment_submissions')->delete();
        DB::table('ppdb_documents')->whereNull('registration_id')->delete();
        for ($i = 0; $i < 3; $i++) {
            $ok = $this->uploadDoc('akta', self::VALID_PDF, "rl-{$i}.pdf", 'application/pdf', [
                'X-Forwarded-For' => '198.51.100.205',
                'x-test-enforce-rate-limit' => '1',
            ]);
            $ok->assertStatus(201);
        }
        $blocked = $this->uploadDoc('akta', self::VALID_PDF, 'rl-4.pdf', 'application/pdf', [
            'X-Forwarded-For' => '198.51.100.205',
            'x-test-enforce-rate-limit' => '1',
        ]);
        $blocked->assertStatus(429)->assertJsonPath('success', false);
    }

    public function test_2_stage_1_payment_submission_validation_and_creation(): void
    {
        $aktaRes = $this->uploadDoc('akta', self::VALID_PDF, 'akta.pdf', 'application/pdf');
        $buktiRes = $this->uploadDoc('bukti_bayar', self::VALID_PNG, 'bukti.png', 'image/png');

        $akta = $aktaRes->json('data');
        $bukti = $buktiRes->json('data');

        // Wrong docType -> 400
        $wrongType = $this->postJson('/api/ppdb/payment-submissions', [
            'namaAnak' => 'Budi Santoso',
            'namaOrangTua' => 'Slamet',
            'noWhatsapp' => '081234567890',
            'rencanaBayar' => 'Transfer Lunas',
            'saluranBayar' => 'Transfer Bank BSI',
            'buktiBayar' => ['id' => $akta['id'], 'uploadToken' => $akta['uploadToken']],
        ]);
        $wrongType->assertStatus(400)->assertJsonPath('success', false);

        // Wrong uploadToken -> 403
        $wrongToken = $this->postJson('/api/ppdb/payment-submissions', [
            'namaAnak' => 'Budi Santoso',
            'namaOrangTua' => 'Slamet',
            'noWhatsapp' => '081234567890',
            'rencanaBayar' => 'Transfer Lunas',
            'saluranBayar' => 'Transfer Bank BSI',
            'buktiBayar' => ['id' => $bukti['id'], 'uploadToken' => str_repeat('0', 64)],
        ]);
        $wrongToken->assertStatus(403)->assertJsonPath('success', false);

        // Valid submission -> 201
        $valid = $this->postJson('/api/ppdb/payment-submissions', [
            'namaAnak' => 'Budi Santoso',
            'namaOrangTua' => 'Slamet',
            'noWhatsapp' => '081234567890',
            'rencanaBayar' => 'Transfer Lunas',
            'saluranBayar' => 'Transfer Bank BSI',
            'buktiBayar' => ['id' => $bukti['id'], 'uploadToken' => $bukti['uploadToken']],
        ]);
        $valid->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.paymentCode', 'PAY-2026-0001')
            ->assertJsonPath('data.status', 'menunggu')
            ->assertJsonPath('data.isRegistrationCompleted', false);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', (string) $valid->json('data.accessToken'));
        $this->assertArrayNotHasKey('approvalToken', $valid->json('data'));

        // Reusing same proof document -> 409
        $reused = $this->postJson('/api/ppdb/payment-submissions', [
            'namaAnak' => 'Budi Santoso 2',
            'namaOrangTua' => 'Slamet',
            'noWhatsapp' => '081234567890',
            'rencanaBayar' => 'Transfer Lunas',
            'saluranBayar' => 'Transfer Bank BSI',
            'buktiBayar' => ['id' => $bukti['id'], 'uploadToken' => $bukti['uploadToken']],
        ]);
        $reused->assertStatus(409)->assertJsonPath('success', false);
    }

    public function test_3_payment_status_lookup_approval_hmac_and_rate_limit(): void
    {
        $buktiRes = $this->uploadDoc('bukti_bayar', self::VALID_PNG, 'bukti.png', 'image/png');
        $bukti = $buktiRes->json('data');

        $subRes = $this->postJson('/api/ppdb/payment-submissions', [
            'namaAnak' => 'Aisyah   Putri  Ramadhani',
            'namaOrangTua' => 'Ahmad',
            'noWhatsapp' => '+62812-3456-7890',
            'rencanaBayar' => 'Transfer Lunas',
            'saluranBayar' => 'Transfer Bank BSI',
            'buktiBayar' => ['id' => $bukti['id'], 'uploadToken' => $bukti['uploadToken']],
        ]);
        $subId = $subRes->json('data.id');
        $paymentCode = $subRes->json('data.paymentCode');
        $accessToken = $subRes->json('data.accessToken');

        // Pending: omits approvalToken
        $pending = $this->postJson('/api/ppdb/payment-submissions/status', [
            'paymentCode' => $paymentCode,
            'accessToken' => $accessToken,
        ]);
        $pending->assertStatus(200)->assertJsonPath('data.status', 'menunggu');
        $this->assertArrayNotHasKey('approvalToken', $pending->json('data'));

        // Mismatched phone/token -> uniform 404
        $mismatch = $this->postJson('/api/ppdb/payment-submissions/status', [
            'paymentCode' => $paymentCode,
            'noWhatsapp' => '089999999999',
        ]);
        $mismatch->assertStatus(404)->assertJsonPath('success', false);

        // Approve by admin
        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->patchJson("/api/admin/ppdb/payments/{$subId}", ['status' => 'disetujui'])
            ->assertStatus(200);

        // Lookup by paymentCode + normalized phone (081234567890 matches +62812-3456-7890)
        $byCodePhone = $this->postJson('/api/ppdb/payment-submissions/status', [
            'paymentCode' => strtolower($paymentCode),
            'noWhatsapp' => '081234567890',
        ]);
        $byCodePhone->assertStatus(200)->assertJsonPath('data.status', 'disetujui');

        $expectedHmac = hash_hmac(
            'sha256',
            "ppdb-pay-acc:{$subId}:" . strtoupper($paymentCode) . ":{$bukti['id']}",
            (string) config('aba.jwt_secret')
        );
        $this->assertSame($expectedHmac, $byCodePhone->json('data.approvalToken'));

        // Lookup by phone + exact normalized name
        $byPhoneExact = $this->postJson('/api/ppdb/payment-submissions/status', [
            'noWhatsapp' => '6281234567890',
            'namaAnak' => 'aisyah putri ramadhani',
        ]);
        $byPhoneExact->assertStatus(200)->assertJsonPath('data.approvalToken', $expectedHmac);

        // Lookup by phone + substring >= 3 chars
        $byPhoneSub = $this->postJson('/api/ppdb/payment-submissions/status', [
            'noWhatsapp' => '081234567890',
            'namaAnak' => 'putri',
        ]);
        $byPhoneSub->assertStatus(200)->assertJsonPath('data.approvalToken', $expectedHmac);

        // Rate limit check
        for ($i = 0; $i < 3; $i++) {
            $this->withHeaders([
                'X-Forwarded-For' => '198.51.100.210',
                'x-test-enforce-rate-limit' => '1',
            ])->postJson('/api/ppdb/payment-submissions/status', [
                'paymentCode' => $paymentCode,
                'accessToken' => $accessToken,
            ])->assertStatus(200);
        }
        $this->withHeaders([
            'X-Forwarded-For' => '198.51.100.210',
            'x-test-enforce-rate-limit' => '1',
        ])->postJson('/api/ppdb/payment-submissions/status', [
            'paymentCode' => $paymentCode,
            'accessToken' => $accessToken,
        ])->assertStatus(429);
    }

    public function test_4_admin_payment_list_review_delete_and_linked_guards(): void
    {
        $b1 = $this->uploadDoc('bukti_bayar', self::VALID_PNG, 'b1.png', 'image/png')->json('data');
        $b2 = $this->uploadDoc('bukti_bayar', self::VALID_PNG, 'b2.png', 'image/png')->json('data');
        $b3 = $this->uploadDoc('bukti_bayar', self::VALID_PNG, 'b3.png', 'image/png')->json('data');

        $s1 = $this->postJson('/api/ppdb/payment-submissions', [
            'namaAnak' => 'Anak Satu', 'namaOrangTua' => 'Ortu 1', 'noWhatsapp' => '081200000001',
            'rencanaBayar' => 'Lunas', 'saluranBayar' => 'BSI', 'buktiBayar' => ['id' => $b1['id'], 'uploadToken' => $b1['uploadToken']],
        ])->json('data');
        $s2 = $this->postJson('/api/ppdb/payment-submissions', [
            'namaAnak' => 'Anak Dua', 'namaOrangTua' => 'Ortu 2', 'noWhatsapp' => '081200000002',
            'rencanaBayar' => 'Lunas', 'saluranBayar' => 'BSI', 'buktiBayar' => ['id' => $b2['id'], 'uploadToken' => $b2['uploadToken']],
        ])->json('data');
        $s3 = $this->postJson('/api/ppdb/payment-submissions', [
            'namaAnak' => 'Anak Tiga', 'namaOrangTua' => 'Ortu 3', 'noWhatsapp' => '081200000003',
            'rencanaBayar' => 'Lunas', 'saluranBayar' => 'BSI', 'buktiBayar' => ['id' => $b3['id'], 'uploadToken' => $b3['uploadToken']],
        ])->json('data');

        // Review s1 -> ditolak, s2 -> disetujui, s3 stays menunggu
        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->patchJson("/api/admin/ppdb/payments/{$s1['id']}", ['status' => 'ditolak', 'adminNotes' => 'Buram'])
            ->assertStatus(200);
        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->patchJson("/api/admin/ppdb/payments/{$s2['id']}", ['status' => 'disetujui'])
            ->assertStatus(200);

        // List ordering: menunggu -> disetujui -> ditolak
        $listRes = $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->getJson('/api/admin/ppdb/payments');
        $listRes->assertStatus(200)
            ->assertJsonPath('data.0.id', $s3['id'])
            ->assertJsonPath('data.1.id', $s2['id'])
            ->assertJsonPath('data.2.id', $s1['id'])
            ->assertJsonPath('meta.summary', [
                'total' => 3,
                'menunggu' => 1,
                'disetujui' => 1,
                'ditolak' => 1,
            ]);

        // Delete unlinked payment submission -> deletes submission & orphan proof doc
        $delRes = $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->deleteJson("/api/admin/ppdb/payments/{$s1['id']}");
        $delRes->assertStatus(200)->assertJsonPath('data.id', $s1['id']);
        $this->assertDatabaseMissing('ppdb_payment_submissions', ['id' => $s1['id']]);
        $this->assertDatabaseMissing('ppdb_documents', ['id' => $b1['id']]);

        // Link s2 to a registration
        $statusS2 = $this->postJson('/api/ppdb/payment-submissions/status', [
            'paymentCode' => $s2['paymentCode'],
            'accessToken' => $s2['accessToken'],
        ])->json('data');
        $akta = $this->uploadDoc('akta', self::VALID_PDF, 'a.pdf', 'application/pdf')->json('data');
        $kk = $this->uploadDoc('kk', self::VALID_PNG, 'k.png', 'image/png')->json('data');

        $this->postJson('/api/ppdb/registrations', $this->buildValidRegistrationPayload([
            'akta' => ['id' => $akta['id'], 'uploadToken' => $akta['uploadToken']],
            'kk' => ['id' => $kk['id'], 'uploadToken' => $kk['uploadToken']],
        ], [
            'paymentSubmission' => [
                'id' => $s2['id'],
                'paymentCode' => $s2['paymentCode'],
                'approvalToken' => $statusS2['approvalToken'],
            ],
        ]))->assertStatus(201);

        // Linked payment cannot be reverted to menunggu/ditolak or deleted -> 409
        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->patchJson("/api/admin/ppdb/payments/{$s2['id']}", ['status' => 'ditolak'])
            ->assertStatus(409);

        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->deleteJson("/api/admin/ppdb/payments/{$s2['id']}")
            ->assertStatus(409);

        // Invalid UUID -> 400
        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->patchJson('/api/admin/ppdb/payments/bukan-uuid', ['status' => 'disetujui'])
            ->assertStatus(400);
    }

    public function test_5_stage_2_lengkap_registration_gates_atomicity_arrays_and_nik_conflict(): void
    {
        $akta = $this->uploadDoc('akta', self::VALID_PDF, 'akta.pdf', 'application/pdf')->json('data');
        $kk = $this->uploadDoc('kk', self::VALID_PNG, 'kk.png', 'image/png')->json('data');
        $foto = $this->uploadDoc('foto', self::VALID_JPEG, 'foto.jpg', 'image/jpeg')->json('data');
        $docs = [
            'akta' => ['id' => $akta['id'], 'uploadToken' => $akta['uploadToken']],
            'kk' => ['id' => $kk['id'], 'uploadToken' => $kk['uploadToken']],
            'foto' => ['id' => $foto['id'], 'uploadToken' => $foto['uploadToken']],
        ];

        // Missing paymentSubmission -> 400
        $missingPay = $this->buildValidRegistrationPayload($docs);
        $this->postJson('/api/ppdb/registrations', $missingPay)->assertStatus(400);

        // Pending paymentSubmission -> 403
        $bPend = $this->uploadDoc('bukti_bayar', self::VALID_PNG, 'bp.png', 'image/png')->json('data');
        $sPend = $this->postJson('/api/ppdb/payment-submissions', [
            'namaAnak' => 'Zaidan', 'namaOrangTua' => 'Fauzan', 'noWhatsapp' => '081234567890',
            'rencanaBayar' => 'Lunas', 'saluranBayar' => 'BSI', 'buktiBayar' => ['id' => $bPend['id'], 'uploadToken' => $bPend['uploadToken']],
        ])->json('data');
        $this->postJson('/api/ppdb/registrations', $this->buildValidRegistrationPayload($docs, [
            'paymentSubmission' => [
                'id' => $sPend['id'],
                'paymentCode' => $sPend['paymentCode'],
                'approvalToken' => str_repeat('a', 64),
            ],
        ]))->assertStatus(403);

        // Approved payment with invalid HMAC -> 403
        $approved = $this->createApprovedPaymentSubmission();
        $this->postJson('/api/ppdb/registrations', $this->buildValidRegistrationPayload($docs, [
            'paymentSubmission' => [
                'id' => $approved['paymentSubmission']['id'],
                'paymentCode' => $approved['paymentSubmission']['paymentCode'],
                'approvalToken' => str_repeat('b', 64),
            ],
        ]))->assertStatus(403);

        // Invalid calendar date 2026-02-30 -> 400
        $this->postJson('/api/ppdb/registrations', $this->buildValidRegistrationPayload($docs, [
            'paymentSubmission' => $approved['paymentSubmission'],
            'anak' => ['tanggalLahir' => '2026-02-30'],
        ]))->assertStatus(400);

        // Missing wali when Wali Lainnya -> 400
        $this->postJson('/api/ppdb/registrations', $this->buildValidRegistrationPayload($docs, [
            'paymentSubmission' => $approved['paymentSubmission'],
            'penandatanganPernyataan' => 'Wali Lainnya',
            'wali' => null,
        ]))->assertStatus(400)->assertJsonPath('errors.0.field', 'wali');

        // Wrong uploadToken -> 403 & atomic rollback
        $this->postJson('/api/ppdb/registrations', $this->buildValidRegistrationPayload([
            'akta' => ['id' => $akta['id'], 'uploadToken' => str_repeat('0', 64)],
            'kk' => $docs['kk'],
        ], ['paymentSubmission' => $approved['paymentSubmission']]))->assertStatus(403);

        $this->assertSame(0, DB::table('ppdb_registrations')->count());

        // Valid submission with special chars in imunisasi TEXT[] & wali
        $res = $this->postJson('/api/ppdb/registrations', $this->buildValidRegistrationPayload($docs, [
            'paymentSubmission' => $approved['paymentSubmission'],
            'penandatanganPernyataan' => 'Wali Lainnya',
            'wali' => [
                'relationStatus' => 'Kakek',
                'fullName' => 'H. Sulaiman',
                'occupation' => 'Pensiunan',
                'phone' => '081234567899',
            ],
            'keluargaKesehatan' => [
                'imunisasi' => ['BCG, Tahap 1', 'DPT "Lengkap" \\ Booster'],
            ],
        ]));

        $res->assertStatus(201)
            ->assertJsonPath('data.regCode', 'ABA-2026-0001')
            ->assertJsonPath('data.paymentCode', $approved['paymentSubmission']['paymentCode'])
            ->assertJsonPath('data.hasPaymentProof', true);

        $regId = $res->json('data.id');
        $this->assertSame(4, DB::table('ppdb_documents')->where('registration_id', $regId)->count());
        $this->assertSame(1, DB::table('ppdb_disease_histories')->where('registration_id', $regId)->count());

        // Verify TEXT[] round-trip via detail endpoint
        $detail = $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->getJson("/api/admin/ppdb/{$regId}");
        $detail->assertStatus(200)
            ->assertJsonPath('data.familyHealth.imunisasi', ['BCG, Tahap 1', 'DPT "Lengkap" \\ Booster']);

        // Reuse approved paymentSubmission -> 409
        $this->postJson('/api/ppdb/registrations', $this->buildValidRegistrationPayload($docs, [
            'paymentSubmission' => $approved['paymentSubmission'],
            'anak' => ['nikAnak' => '3501012205210099'],
        ]))->assertStatus(409);

        // Mark first registration as diterima -> duplicate NIK with new payment/docs returns 409
        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->patchJson("/api/admin/ppdb/{$regId}", ['status' => 'diterima'])
            ->assertStatus(200);

        $approved2 = $this->createApprovedPaymentSubmission();
        $a2 = $this->uploadDoc('akta', self::VALID_PDF, 'a2.pdf', 'application/pdf')->json('data');
        $k2 = $this->uploadDoc('kk', self::VALID_PNG, 'k2.png', 'image/png')->json('data');
        $this->postJson('/api/ppdb/registrations', $this->buildValidRegistrationPayload([
            'akta' => ['id' => $a2['id'], 'uploadToken' => $a2['uploadToken']],
            'kk' => ['id' => $k2['id'], 'uploadToken' => $k2['uploadToken']],
        ], [
            'paymentSubmission' => $approved2['paymentSubmission'],
        ]))->assertStatus(409);
    }

    public function test_6_ringkas_mode_and_attach_payment_proof(): void
    {
        $ringkasRes = $this->postJson('/api/ppdb/registrations', [
            'namaAnak' => 'Raka Pratama',
            'namaOrangTua' => 'Budi Pratama',
            'noTelepon' => '0812-9988-7766',
            'alamat' => 'Jl. Sudirman No. 5 Pacitan',
        ]);
        $ringkasRes->assertStatus(201)
            ->assertJsonPath('data.registrationMode', 'ringkas')
            ->assertJsonPath('data.regCode', 'ABA-2026-0001')
            ->assertJsonPath('data.hasPaymentProof', false);

        $bukti = $this->uploadDoc('bukti_bayar', self::VALID_JPEG, 'bukti.jpg', 'image/jpeg')->json('data');

        // Mismatched phone -> 404
        $this->postJson('/api/ppdb/payment-proof', [
            'regCode' => 'ABA-2026-0001',
            'noTelepon' => '081111111111',
            'buktiBayar' => ['id' => $bukti['id'], 'uploadToken' => $bukti['uploadToken']],
        ])->assertStatus(404);

        // Normalized phone +6281299887766 matches 0812-9988-7766 -> 200
        $attachRes = $this->postJson('/api/ppdb/payment-proof', [
            'regCode' => 'aba-2026-0001',
            'noTelepon' => '+6281299887766',
            'buktiBayar' => ['id' => $bukti['id'], 'uploadToken' => $bukti['uploadToken']],
        ]);
        $attachRes->assertStatus(200)
            ->assertJsonPath('data.regCode', 'ABA-2026-0001')
            ->assertJsonPath('data.document.id', $bukti['id']);
    }

    public function test_7_admin_ppdb_list_detail_status_and_circular_fk_delete(): void
    {
        $makeReg = function (string $name, string $nik, string $kelompok, string $program) {
            $pay = $this->createApprovedPaymentSubmission(['namaAnak' => $name]);
            $a = $this->uploadDoc('akta', self::VALID_PDF, 'a.pdf', 'application/pdf')->json('data');
            $k = $this->uploadDoc('kk', self::VALID_PNG, 'k.png', 'image/png')->json('data');

            return $this->postJson('/api/ppdb/registrations', $this->buildValidRegistrationPayload([
                'akta' => ['id' => $a['id'], 'uploadToken' => $a['uploadToken']],
                'kk' => ['id' => $k['id'], 'uploadToken' => $k['uploadToken']],
            ], [
                'paymentSubmission' => $pay['paymentSubmission'],
                'kelompokBelajar' => $kelompok,
                'programKelas' => $program,
                'anak' => ['namaAnak' => $name, 'nikAnak' => $nik],
            ]));
        };

        $r1 = $makeReg('Aisyah Putri 100%', '3501012205210010', 'kelompok-a', 'Reguler (07.00-10.30 WIB)');
        $r2 = $makeReg('Bilal Hakim', '3501012205210010', 'kelompok-b', 'Full Day + MBG');
        $r3 = $makeReg('Citra Kirana', '3501012205210020', 'kelompok-b', 'Full Day Non MBG');
        $r1->assertStatus(201);
        $r2->assertStatus(201);
        $r3->assertStatus(201);

        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->patchJson('/api/admin/ppdb/' . $r2->json('data.id'), ['status' => 'diterima'])
            ->assertStatus(200);

        // Cannot accept r1 because r2 has same NIK & already diterima -> 409
        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->patchJson('/api/admin/ppdb/' . $r1->json('data.id'), ['status' => 'diterima'])
            ->assertStatus(409);

        // List with sort & pagination
        $list = $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->getJson('/api/admin/ppdb?page=1&limit=2&sortBy=nama_anak&sortOrder=asc');
        $list->assertStatus(200)
            ->assertJsonPath('data.0.namaAnak', 'Aisyah Putri 100%')
            ->assertJsonPath('data.0.hasDuplicateNik', true)
            ->assertJsonPath('data.0.documentCount', 3)
            ->assertJsonPath('data.0.hasPaymentProof', true)
            ->assertJsonPath('meta.summary', [
                'total' => 3,
                'baru' => 2,
                'verifikasi' => 0,
                'diterima' => 1,
                'ditolak' => 0,
            ]);

        // Literal % search & SQLi safety & invalid sortBy -> 400
        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->getJson('/api/admin/ppdb?search=' . urlencode('100%'))
            ->assertStatus(200)
            ->assertJsonCount(1, 'data');

        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->getJson('/api/admin/ppdb?search=' . urlencode("' OR '1'='1"))
            ->assertStatus(200)
            ->assertJsonCount(0, 'data');

        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->getJson('/api/admin/ppdb?sortBy=invalid_col')
            ->assertStatus(400);

        // Invalid UUID -> 400, missing UUID -> 404
        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->getJson('/api/admin/ppdb/bukan-uuid')
            ->assertStatus(400);
        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->getJson('/api/admin/ppdb/11111111-1111-4111-8111-111111111111')
            ->assertStatus(404);

        // Circular FK delete on r1: must clear payment_submission_id, delete payment submission, and cascade docs
        $r1Id = $r1->json('data.id');
        $del = $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->deleteJson("/api/admin/ppdb/{$r1Id}");
        $del->assertStatus(200)->assertJsonPath('data.id', $r1Id);

        $this->assertDatabaseMissing('ppdb_registrations', ['id' => $r1Id]);
        $this->assertDatabaseMissing('ppdb_documents', ['registration_id' => $r1Id]);
        $this->assertSame(2, DB::table('ppdb_payment_submissions')->count());
    }

    public function test_8_admin_document_binary_streaming_and_content_disposition(): void
    {
        $pngRes = $this->uploadDoc('kk', self::VALID_PNG, 'kartu keluarga (ä).png', 'image/png');
        $docId = $pngRes->json('data.id');

        // Default attachment with RFC 5987
        $att = $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->get("/api/admin/ppdb/documents/{$docId}");
        $att->assertStatus(200);
        $this->assertSame(self::VALID_PNG, $att->getContent());
        $this->assertSame('image/png', $att->headers->get('Content-Type'));
        $this->assertSame('nosniff', $att->headers->get('X-Content-Type-Options'));
        $this->assertStringContainsString('no-store', (string) $att->headers->get('Cache-Control'));
        $this->assertStringStartsWith('attachment;', (string) $att->headers->get('Content-Disposition'));
        $this->assertStringContainsString("filename*=UTF-8''", (string) $att->headers->get('Content-Disposition'));

        // ?download=0 -> inline
        $inline = $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->get("/api/admin/ppdb/documents/{$docId}?download=0");
        $inline->assertStatus(200);
        $this->assertStringStartsWith('inline;', (string) $inline->headers->get('Content-Disposition'));

        // Invalid UUID -> 400, missing UUID -> 404
        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->getJson('/api/admin/ppdb/documents/bukan-uuid')
            ->assertStatus(400);
        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->getJson('/api/admin/ppdb/documents/11111111-1111-4111-8111-111111111111')
            ->assertStatus(404);
    }

    public function test_9_admin_csv_export_51_columns_bom_crlf_and_formula_neutralization(): void
    {
        $this->postJson('/api/ppdb/registrations', [
            'namaAnak' => '=CMD("calc")',
            'namaOrangTua' => '  +1234',
            'noTelepon' => '081234567890',
            'alamat' => '@SUM(A1:A2) Pacitan',
        ])->assertStatus(201);

        $res = $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->get('/api/admin/ppdb/export');

        $res->assertStatus(200);
        $this->assertSame('text/csv; charset=utf-8', strtolower((string) $res->headers->get('Content-Type')));
        $this->assertSame('attachment; filename="rekap-ppdb-2026-2027.csv"', $res->headers->get('Content-Disposition'));
        $this->assertStringContainsString('no-store', (string) $res->headers->get('Cache-Control'));
        $this->assertSame('nosniff', $res->headers->get('X-Content-Type-Options'));

        $body = $res->getContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $body);
        $this->assertStringContainsString("\r\n", $body);

        $withoutBom = substr($body, 3);
        $lines = explode("\r\n", $withoutBom);
        $this->assertCount(2, $lines);

        $headers = str_getcsv($lines[0]);
        $this->assertCount(51, $headers);
        $this->assertSame('Kode Pendaftaran', $headers[0]);
        $this->assertSame('Waktu Verifikasi', $headers[50]);

        $row = str_getcsv($lines[1]);
        $this->assertCount(51, $row);
        $this->assertSame("'=CMD(\"calc\")", $row[6]);
        $this->assertSame("'+1234", $row[7]);
        $this->assertSame("'@SUM(A1:A2) Pacitan", $row[14]);
        $this->assertSame("'  +1234", \App\Services\Support\CsvExporter::sanitizeCell('  +1234'));
        $this->assertSame("'-2", \App\Services\Support\CsvExporter::sanitizeCell('-2'));
    }
}
