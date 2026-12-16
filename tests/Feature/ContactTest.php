<?php

namespace Tests\Feature;

use App\Exceptions\ApiException;
use App\Services\ContactMailService;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\Concerns\UsesPostgresTestDatabase;
use Tests\TestCase;

class ContactTest extends TestCase
{
    use UsesPostgresTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->truncateAllTables();
    }

    public function test_public_post_contacts_persists_with_default_topic_and_status_belum_dibaca(): void
    {
        $res = $this->postJson('/api/contacts', [
            'senderName' => '  Siti Aminah  ',
            'senderContact' => '081234567890',
            'topic' => 'Informasi PPDB',
            'message' => 'Assalamualaikum, kapan jadwal kunjungan kelas kelompok A dibuka?',
        ]);

        $res->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Pesan Anda berhasil dikirim dan tersimpan.')
            ->assertJsonPath('data.senderName', 'Siti Aminah')
            ->assertJsonPath('data.senderContact', '081234567890')
            ->assertJsonPath('data.topic', 'Informasi PPDB')
            ->assertJsonPath('data.message', 'Assalamualaikum, kapan jadwal kunjungan kelas kelompok A dibuka?')
            ->assertJsonPath('data.status', 'belum_dibaca');

        $data = $res->json('data');
        $this->assertIsInt($data['id']);
        $this->assertNotEmpty($data['createdAt']);
        $this->assertNotEmpty($data['updatedAt']);

        $row = DB::table('contact_messages')->where('id', $data['id'])->first();
        $this->assertNotNull($row);
        $this->assertSame('belum_dibaca', $row->status);
        $this->assertSame('Siti Aminah', $row->sender_name);

        $defaultTopicRes = $this->postJson('/api/contacts', [
            'senderName' => 'Budi Santoso',
            'senderContact' => 'budi@example.com',
            'topic' => '   ',
            'message' => 'Ingin menanyakan rincian seragam sekolah untuk tahun ajaran baru.',
        ]);

        $defaultTopicRes->assertStatus(201)
            ->assertJsonPath('data.topic', 'Lainnya')
            ->assertJsonPath('data.status', 'belum_dibaca');
    }

    public function test_public_post_contacts_returns_400_with_field_errors_on_invalid_payload(): void
    {
        $res = $this->postJson('/api/contacts', [
            'senderContact' => '0812',
            'message' => 'Singkat',
        ]);

        $res->assertStatus(400)
            ->assertJsonPath('success', false);

        $errors = $res->json('errors');
        $this->assertIsArray($errors);
        $fields = array_column($errors, 'field');
        $this->assertContains('senderName', $fields);
        $this->assertContains('senderContact', $fields);
        $this->assertContains('message', $fields);
    }

    public function test_public_post_contacts_enforces_public_write_rate_limiter_with_429(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $okRes = $this->withHeaders([
                'X-Forwarded-For' => '198.51.100.91',
                'x-test-enforce-rate-limit' => '1',
            ])->postJson('/api/contacts', [
                'senderName' => 'Pengirim ' . ($i + 1),
                'senderContact' => '081234567890',
                'message' => 'Pesan pengujian pembatasan laju pengiriman publik.',
            ]);

            $okRes->assertStatus(201);
        }

        $blockedRes = $this->withHeaders([
            'X-Forwarded-For' => '198.51.100.91',
            'x-test-enforce-rate-limit' => '1',
        ])->postJson('/api/contacts', [
            'senderName' => 'Pengirim Keempat',
            'senderContact' => '081234567890',
            'message' => 'Pesan keempat ini seharusnya dibatasi oleh rate limiter.',
        ]);

        $blockedRes->assertStatus(429)
            ->assertJsonPath('success', false);
        $this->assertIsString($blockedRes->json('message'));
    }

    public function test_admin_contacts_list_requires_auth_and_supports_pagination_summary_filter_search_and_sqli_safety(): void
    {
        $this->getJson('/api/admin/contacts')
            ->assertStatus(401)
            ->assertJsonPath('success', false);

        $admin = $this->createTestAdmin();
        $token = $this->signTestToken($admin);

        DB::statement(
            <<<'SQL'
            INSERT INTO contact_messages (sender_name, sender_contact, topic, message, status, created_at)
            VALUES
                (?, ?, ?, ?, ?, NOW() - INTERVAL '3 hours'),
                (?, ?, ?, ?, ?, NOW() - INTERVAL '2 hours'),
                (?, ?, ?, ?, ?, NOW() - INTERVAL '1 hour'),
                (?, ?, ?, ?, ?, NOW())
            SQL,
            [
                'Ibu Rina', '081111111111', 'Informasi PPDB', 'Tanya biaya masuk gelombang pertama 100% resmi.', 'belum_dibaca',
                'Pak Hendra', 'hendra@example.com', 'Kunjungan Sekolah', 'Ingin menjadwalkan kunjungan kelas hari Jumat.', 'sudah_dibaca',
                'Ibu Dewi', '083333333333', 'Kurikulum & Program', 'Apakah ada program tahfidz anak usia 5 tahun?', 'ditindaklanjuti',
                'Ibu Maya', '084444444444', 'Lainnya', 'Mohon info jam operasional tata usaha sekolah.', 'belum_dibaca',
            ]
        );

        $page1Res = $this->withToken($token)
            ->getJson('/api/admin/contacts?page=1&limit=2');

        $page1Res->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.senderName', 'Ibu Maya')
            ->assertJsonPath('data.1.senderName', 'Ibu Dewi')
            ->assertJsonPath('meta', [
                'page' => 1,
                'limit' => 2,
                'total' => 4,
                'totalPages' => 2,
                'summary' => [
                    'total' => 4,
                    'belum_dibaca' => 2,
                    'sudah_dibaca' => 1,
                    'ditindaklanjuti' => 1,
                ],
            ]);

        $filteredStatusRes = $this->withToken($token)
            ->getJson('/api/admin/contacts?status=sudah_dibaca');

        $filteredStatusRes->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.senderName', 'Pak Hendra')
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('meta.totalPages', 1)
            ->assertJsonPath('meta.summary', [
                'total' => 4,
                'belum_dibaca' => 2,
                'sudah_dibaca' => 1,
                'ditindaklanjuti' => 1,
            ]);

        $searchRes = $this->withToken($token)
            ->getJson('/api/admin/contacts?search=' . urlencode('100%'));

        $searchRes->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.senderName', 'Ibu Rina');

        $sqliRes = $this->withToken($token)
            ->getJson('/api/admin/contacts?search=' . urlencode("' OR '1'='1"));

        $sqliRes->assertStatus(200)
            ->assertJsonPath('data', [])
            ->assertJsonPath('meta.total', 0)
            ->assertJsonPath('meta.summary.total', 4);
    }

    public function test_patch_admin_contact_status_validates_status_unknown_id_and_non_numeric_id(): void
    {
        $admin = $this->createTestAdmin();
        $token = $this->signTestToken($admin);

        $createRes = $this->postJson('/api/contacts', [
            'senderName' => 'Wali Murid',
            'senderContact' => '085555555555',
            'topic' => 'Kunjungan Sekolah',
            'message' => 'Kami ingin berkunjung bersama anak pada hari Senin pagi.',
        ]);
        $contactId = $createRes->json('data.id');

        $this->patchJson("/api/admin/contacts/{$contactId}", [
            'status' => 'sudah_dibaca',
        ])->assertStatus(401);

        $this->withToken($token)
            ->patchJson("/api/admin/contacts/{$contactId}", [
                'status' => 'sudah_dibaca',
            ])
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $contactId)
            ->assertJsonPath('data.status', 'sudah_dibaca');

        $invalidStatusRes = $this->withToken($token)
            ->patchJson("/api/admin/contacts/{$contactId}", [
                'status' => 'selesai_palsu',
            ]);
        $invalidStatusRes->assertStatus(400)
            ->assertJsonPath('success', false);
        $this->assertIsArray($invalidStatusRes->json('errors'));

        $this->withToken($token)
            ->patchJson('/api/admin/contacts/999999', [
                'status' => 'ditindaklanjuti',
            ])
            ->assertStatus(404)
            ->assertJsonPath('success', false);

        $this->withToken($token)
            ->patchJson('/api/admin/contacts/abc', [
                'status' => 'ditindaklanjuti',
            ])
            ->assertStatus(400)
            ->assertJsonPath('success', false);
    }

    public function test_delete_admin_contact_removes_message_and_subsequent_patch_or_delete_returns_404(): void
    {
        $admin = $this->createTestAdmin();
        $token = $this->signTestToken($admin);

        $createRes = $this->postJson('/api/contacts', [
            'senderName' => 'Calon Wali',
            'senderContact' => '087777777777',
            'topic' => 'Lainnya',
            'message' => 'Mohon konfirmasi batas akhir pendaftaran PPDB gelombang kedua.',
        ]);
        $contactId = $createRes->json('data.id');

        $this->deleteJson("/api/admin/contacts/{$contactId}")
            ->assertStatus(401);

        $this->withToken($token)
            ->deleteJson("/api/admin/contacts/{$contactId}")
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data', ['id' => $contactId]);

        $this->withToken($token)
            ->patchJson("/api/admin/contacts/{$contactId}", [
                'status' => 'ditindaklanjuti',
            ])
            ->assertStatus(404)
            ->assertJsonPath('success', false);

        $this->withToken($token)
            ->deleteJson("/api/admin/contacts/{$contactId}")
            ->assertStatus(404);
    }

    public function test_reply_contact_by_email_rejects_non_email_unknown_id_and_non_numeric_id(): void
    {
        $admin = $this->createTestAdmin();
        $token = $this->signTestToken($admin);

        $phoneContact = $this->postJson('/api/contacts', [
            'senderName' => 'Ibu Sari',
            'senderContact' => '081234567890',
            'topic' => 'Biaya Sekolah',
            'message' => 'Apakah bisa bayar biaya pendaftaran secara bertahap di sekolah?',
        ])->json('data');

        $this->withToken($token)
            ->postJson("/api/admin/contacts/{$phoneContact['id']}/reply", [
                'subject' => 'Re: Biaya Sekolah',
                'replyMessage' => 'Bisa Ibu, silakan hubungi tata usaha kami.',
            ])
            ->assertStatus(400)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Pengirim tidak mencantumkan alamat email yang valid. Gunakan tombol WhatsApp untuk membalas.');

        $this->withToken($token)
            ->postJson('/api/admin/contacts/abc/reply', [
                'subject' => 'Re: Informasi PPDB',
                'replyMessage' => 'Isi balasan minimal lima karakter.',
            ])
            ->assertStatus(400);

        $this->withToken($token)
            ->postJson('/api/admin/contacts/999999/reply', [
                'subject' => 'Re: Informasi PPDB',
                'replyMessage' => 'Isi balasan minimal lima karakter.',
            ])
            ->assertStatus(404);
    }

    public function test_reply_contact_by_email_returns_503_when_smtp_unconfigured(): void
    {
        $admin = $this->createTestAdmin();
        $token = $this->signTestToken($admin);

        $emailContact = $this->postJson('/api/contacts', [
            'senderName' => 'Bapak Nopal',
            'senderContact' => 'nopal.ortu@example.com',
            'topic' => 'Informasi PPDB',
            'message' => 'Mohon informasi jadwal pendaftaran untuk Kelompok A.',
        ])->json('data');

        config(['aba.smtp.user' => '', 'aba.smtp.pass' => '']);

        $this->withToken($token)
            ->postJson("/api/admin/contacts/{$emailContact['id']}/reply", [
                'subject' => 'Re: Informasi PPDB',
                'replyMessage' => 'Assalamu alaikum Bapak, pendaftaran sudah dibuka setiap hari kerja.',
            ])
            ->assertStatus(503)
            ->assertJsonPath('success', false);
    }

    public function test_reply_contact_by_email_maps_smtp_transport_failure_to_502(): void
    {
        $admin = $this->createTestAdmin();
        $token = $this->signTestToken($admin);

        $emailContact = $this->postJson('/api/contacts', [
            'senderName' => 'Bapak Nopal',
            'senderContact' => 'nopal.ortu@example.com',
            'topic' => 'Informasi PPDB',
            'message' => 'Mohon informasi jadwal pendaftaran untuk Kelompok A.',
        ])->json('data');

        $failMailer = Mockery::mock(ContactMailService::class);
        $failMailer->shouldReceive('send')
            ->once()
            ->andThrow(new ApiException(
                502,
                'Gagal mengirim email melalui server SMTP. Periksa kembali SMTP_USER dan App Password (SMTP_PASS) di Vercel.'
            ));
        $this->app->instance(ContactMailService::class, $failMailer);

        $this->withToken($token)
            ->postJson("/api/admin/contacts/{$emailContact['id']}/reply", [
                'subject' => 'Re: Informasi PPDB',
                'replyMessage' => 'Assalamu alaikum Bapak, pendaftaran sudah dibuka setiap hari kerja.',
            ])
            ->assertStatus(502)
            ->assertJsonPath('success', false);
    }

    public function test_reply_contact_by_email_sends_reply_via_mailer_and_updates_status_to_ditindaklanjuti(): void
    {
        $admin = $this->createTestAdmin();
        $token = $this->signTestToken($admin);

        $emailContact = $this->postJson('/api/contacts', [
            'senderName' => 'Bapak Nopal',
            'senderContact' => 'nopal.ortu@example.com',
            'topic' => 'Informasi PPDB',
            'message' => 'Mohon informasi jadwal <pendaftaran> & biaya untuk Kelompok A.',
        ])->json('data');

        $okMailer = Mockery::mock(ContactMailService::class);
        $okMailer->shouldReceive('send')
            ->once()
            ->withArgs(function (string $to, string $subject, string $text, string $html): bool {
                return $to === 'nopal.ortu@example.com'
                    && $subject === 'Re: Informasi PPDB'
                    && str_contains($text, "Assalamu'alaikum Bapak/Ibu Bapak Nopal,")
                    && str_contains($text, 'pendaftaran sudah dibuka')
                    && str_contains($html, '&lt;pendaftaran&gt; &amp; biaya')
                    && str_contains($html, "Bustanul Athfal 'Aisyiyah Pacitan");
            })
            ->andReturn([
                'messageId' => '<test-msg-001@aba-pacitan>',
                'accepted' => ['nopal.ortu@example.com'],
            ]);
        $this->app->instance(ContactMailService::class, $okMailer);

        $okRes = $this->withToken($token)
            ->postJson("/api/admin/contacts/{$emailContact['id']}/reply", [
                'subject' => 'Re: Informasi PPDB',
                'replyMessage' => "Assalamu alaikum Bapak,\npendaftaran sudah dibuka setiap hari kerja.",
            ]);

        $okRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Balasan email berhasil dikirim ke nopal.ortu@example.com.')
            ->assertJsonPath('data.emailSentTo', 'nopal.ortu@example.com')
            ->assertJsonPath('data.subject', 'Re: Informasi PPDB')
            ->assertJsonPath('data.messageId', '<test-msg-001@aba-pacitan>')
            ->assertJsonPath('data.contact.status', 'ditindaklanjuti');
    }
}
