<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Services\Support\DateHelper;
use App\Services\Support\LikeEscapeHelper;
use Illuminate\Support\Facades\DB;

class ContactService
{
    private const CONTACT_COLUMNS = 'id, sender_name, sender_contact, topic, message, status, created_at, updated_at';

    public function __construct(
        private readonly ContactMailService $mailService
    ) {}

    /**
     * @param array{senderName: string, senderContact: string, topic: string, message: string} $payload
     */
    public function submitContact(array $payload): array
    {
        $row = DB::selectOne(
            'INSERT INTO contact_messages (sender_name, sender_contact, topic, message)
             VALUES (?, ?, ?, ?)
             RETURNING ' . self::CONTACT_COLUMNS,
            [
                $payload['senderName'],
                $payload['senderContact'],
                $payload['topic'],
                $payload['message'],
            ]
        );

        return $this->mapContact($row);
    }

    /**
     * @param array{status: ?string, search: ?string, page: int, limit: int} $filters
     * @return array{items: array<int, array<string, mixed>>, meta: array<string, mixed>}
     */
    public function listAdminContacts(array $filters): array
    {
        $whereClauses = [];
        $params = [];

        if (!empty($filters['status'])) {
            $whereClauses[] = 'status = ?';
            $params[] = $filters['status'];
        }

        if (!empty($filters['search'])) {
            $escaped = '%' . LikeEscapeHelper::escape($filters['search']) . '%';
            $whereClauses[] = "(sender_name ILIKE ? ESCAPE '!' OR sender_contact ILIKE ? ESCAPE '!' OR topic ILIKE ? ESCAPE '!' OR message ILIKE ? ESCAPE '!')";
            array_push($params, $escaped, $escaped, $escaped, $escaped);
        }

        $whereSql = $whereClauses !== [] ? 'WHERE ' . implode(' AND ', $whereClauses) : '';
        $page = max(1, (int) ($filters['page'] ?? 1));
        $limit = max(1, min(100, (int) ($filters['limit'] ?? 10)));
        $offset = ($page - 1) * $limit;

        $countRow = DB::selectOne(
            "SELECT COUNT(*)::int AS total FROM contact_messages {$whereSql}",
            $params
        );
        $total = (int) ($countRow->total ?? 0);

        $summaryRow = DB::selectOne(
            "SELECT
                COUNT(*)::int AS total,
                COUNT(*) FILTER (WHERE status = 'belum_dibaca')::int AS belum_dibaca,
                COUNT(*) FILTER (WHERE status = 'sudah_dibaca')::int AS sudah_dibaca,
                COUNT(*) FILTER (WHERE status = 'ditindaklanjuti')::int AS ditindaklanjuti
             FROM contact_messages"
        );

        $rows = DB::select(
            'SELECT ' . self::CONTACT_COLUMNS . "
             FROM contact_messages
             {$whereSql}
             ORDER BY created_at DESC, id DESC
             LIMIT ? OFFSET ?",
            [...$params, $limit, $offset]
        );

        $items = array_map(fn (object $row): array => $this->mapContact($row), $rows);
        $totalPages = $total === 0 ? 0 : (int) ceil($total / $limit);

        return [
            'items' => $items,
            'meta' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'totalPages' => $totalPages,
                'summary' => [
                    'total' => (int) ($summaryRow->total ?? 0),
                    'belum_dibaca' => (int) ($summaryRow->belum_dibaca ?? 0),
                    'sudah_dibaca' => (int) ($summaryRow->sudah_dibaca ?? 0),
                    'ditindaklanjuti' => (int) ($summaryRow->ditindaklanjuti ?? 0),
                ],
            ],
        ];
    }

    public function updateContactStatus(int $id, string $status): array
    {
        $row = DB::selectOne(
            'UPDATE contact_messages
             SET status = ?, updated_at = NOW()
             WHERE id = ?
             RETURNING ' . self::CONTACT_COLUMNS,
            [$status, $id]
        );

        if ($row === null) {
            throw new ApiException(404, 'Pesan kontak tidak ditemukan.');
        }

        return $this->mapContact($row);
    }

    /**
     * @param array{subject: string, replyMessage: string} $payload
     */
    public function replyContactByEmail(int $id, array $payload): array
    {
        $row = DB::selectOne(
            'SELECT ' . self::CONTACT_COLUMNS . '
             FROM contact_messages
             WHERE id = ?
             LIMIT 1',
            [$id]
        );

        if ($row === null) {
            throw new ApiException(404, 'Pesan kontak tidak ditemukan.');
        }

        $contact = $this->mapContact($row);
        $recipientEmail = trim((string) $contact['senderContact']);

        if (!preg_match('/^\S+@\S+\.\S+$/', $recipientEmail)) {
            throw new ApiException(
                400,
                'Pengirim tidak mencantumkan alamat email yang valid. Gunakan tombol WhatsApp untuk membalas.'
            );
        }

        $subject = $payload['subject'];
        $replyMessage = $payload['replyMessage'];

        $textBody = implode("\n", [
            "Assalamu'alaikum Bapak/Ibu {$contact['senderName']},",
            '',
            $replyMessage,
            '',
            '---',
            'Pesan asli Anda:',
            "Topik: {$contact['topic']}",
            $contact['message'],
            '',
            'Salam hangat,',
            "Tata Usaha Bustanul Athfal 'Aisyiyah Pacitan",
            'https://aba-pacitan.vercel.app',
        ]);

        $htmlReply = preg_replace('/\r?\n/', '<br>', $this->escapeHtml($replyMessage)) ?? '';
        $htmlOriginal = preg_replace('/\r?\n/', '<br>', $this->escapeHtml($contact['message'])) ?? '';
        $htmlSenderName = $this->escapeHtml($contact['senderName']);
        $htmlTopic = $this->escapeHtml($contact['topic']);

        $htmlBody = trim(<<<HTML
<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; color: #1f2937; line-height: 1.6;">
  <div style="background: #15803d; color: #ffffff; padding: 16px 20px; border-radius: 10px 10px 0 0;">
    <h2 style="margin: 0; font-size: 18px;">Bustanul Athfal 'Aisyiyah Pacitan</h2>
    <p style="margin: 4px 0 0; font-size: 12px; opacity: 0.9;">Balasan Pesan Kontak Resmi Sekolah</p>
  </div>
  <div style="border: 1px solid #e5e7eb; border-top: none; padding: 20px; border-radius: 0 0 10px 10px; background: #ffffff;">
    <p style="margin-top: 0;">Assalamu'alaikum Bapak/Ibu <strong>{$htmlSenderName}</strong>,</p>
    <div style="margin: 14px 0; font-size: 14px;">{$htmlReply}</div>
    <hr style="border: none; border-top: 1px solid #e5e7eb; margin: 20px 0;">
    <div style="background: #f9fafb; border-left: 3px solid #15803d; padding: 12px 14px; font-size: 13px; color: #4b5563;">
      <p style="margin: 0 0 6px;"><strong>Pesan asli Anda ({$htmlTopic}):</strong></p>
      <p style="margin: 0;">{$htmlOriginal}</p>
    </div>
    <p style="margin: 20px 0 0; font-size: 13px; color: #4b5563;">
      Salam hangat,<br>
      <strong>Tata Usaha Bustanul Athfal 'Aisyiyah Pacitan</strong><br>
      <a href="https://aba-pacitan.vercel.app" style="color: #15803d;">aba-pacitan.vercel.app</a>
    </p>
  </div>
</div>
HTML);

        $mailResult = $this->mailService->send(
            $recipientEmail,
            $subject,
            $textBody,
            $htmlBody
        );

        $updatedRow = DB::selectOne(
            'UPDATE contact_messages
             SET status = ?, updated_at = NOW()
             WHERE id = ?
             RETURNING ' . self::CONTACT_COLUMNS,
            ['ditindaklanjuti', $id]
        );

        return [
            'contact' => $updatedRow !== null ? $this->mapContact($updatedRow) : $contact,
            'emailSentTo' => $recipientEmail,
            'subject' => $subject,
            'messageId' => $mailResult['messageId'],
        ];
    }

    /**
     * @return array{id: int}
     */
    public function deleteContact(int $id): array
    {
        $row = DB::selectOne(
            'DELETE FROM contact_messages
             WHERE id = ?
             RETURNING id',
            [$id]
        );

        if ($row === null) {
            throw new ApiException(404, 'Pesan kontak tidak ditemukan.');
        }

        return ['id' => (int) $row->id];
    }

    private function escapeHtml(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private function mapContact(object $row): array
    {
        return [
            'id' => (int) $row->id,
            'senderName' => (string) $row->sender_name,
            'senderContact' => (string) $row->sender_contact,
            'topic' => (string) $row->topic,
            'message' => (string) $row->message,
            'status' => (string) $row->status,
            'createdAt' => DateHelper::toIsoString($row->created_at),
            'updatedAt' => DateHelper::toIsoString($row->updated_at),
        ];
    }
}
