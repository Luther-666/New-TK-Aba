<?php

namespace App\Services;

use App\Exceptions\ApiException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mailer\Transport\Smtp\Stream\AbstractStream;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Throwable;

class ContactMailService
{
    /**
     * @return array{messageId: ?string, accepted: array<int, string>}
     */
    public function send(string $to, string $subject, string $text, string $html, ?string $replyTo = null): array
    {
        $cfg = config('aba.smtp', []);
        $user = trim((string) ($cfg['user'] ?? ''));
        $pass = preg_replace('/\s+/', '', (string) ($cfg['pass'] ?? '')) ?? '';
        $host = trim((string) ($cfg['host'] ?? 'smtp.gmail.com')) ?: 'smtp.gmail.com';
        $port = (int) ($cfg['port'] ?? 465);
        $secure = (bool) ($cfg['secure'] ?? ($port === 465));
        $fromName = trim((string) ($cfg['from_name'] ?? "Bustanul Athfal 'Aisyiyah Pacitan"));
        if ($fromName === '') {
            $fromName = "Bustanul Athfal 'Aisyiyah Pacitan";
        }

        if ($user === '' || $pass === '') {
            throw new ApiException(
                503,
                'Pengiriman email langsung belum aktif. Tambahkan SMTP_USER (alamat Gmail sekolah) dan SMTP_PASS (App Password 16 huruf) pada Environment Variables Vercel.'
            );
        }

        $transport = new EsmtpTransport($host, $port, $secure);
        $transport->setUsername($user);
        $transport->setPassword($pass);

        $stream = $transport->getStream();
        if ($stream instanceof AbstractStream) {
            $stream->setTimeout(15);
        }

        $cleanFromName = str_replace('"', '', $fromName);
        $email = (new Email())
            ->from(new Address($user, $cleanFromName))
            ->to($to)
            ->replyTo($replyTo ?: $user)
            ->subject($subject)
            ->text($text)
            ->html($html);

        try {
            $sent = $transport->send($email);

            return [
                'messageId' => $sent?->getMessageId(),
                'accepted' => [$to],
            ];
        } catch (TransportExceptionInterface|Throwable) {
            throw new ApiException(
                502,
                'Gagal mengirim email melalui server SMTP. Periksa kembali SMTP_USER dan App Password (SMTP_PASS) di Vercel.'
            );
        }
    }
}
