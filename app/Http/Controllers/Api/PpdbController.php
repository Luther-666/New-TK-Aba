<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Ppdb\AttachPaymentProofRequest;
use App\Http\Requests\Ppdb\CheckPaymentStatusRequest;
use App\Http\Requests\Ppdb\CreatePaymentSubmissionRequest;
use App\Http\Requests\Ppdb\CreatePpdbRegistrationRequest;
use App\Http\Requests\Ppdb\ExportPpdbRequest;
use App\Http\Requests\Ppdb\ListAdminPaymentsRequest;
use App\Http\Requests\Ppdb\ListAdminPpdbRequest;
use App\Http\Requests\Ppdb\ReviewPaymentSubmissionRequest;
use App\Http\Requests\Ppdb\UpdatePpdbStatusRequest;
use App\Http\Requests\Ppdb\UploadPpdbRequest;
use App\Http\Requests\Ppdb\UuidParamRequest;
use App\Services\PpdbService;
use App\Services\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class PpdbController extends Controller
{
    public function __construct(
        private readonly PpdbService $ppdbService
    ) {}

    public function uploadDocument(UploadPpdbRequest $request): JsonResponse
    {
        $uploaded = $this->ppdbService->uploadDocument(
            $request->file('file'),
            (string) $request->validated('docType')
        );

        return ApiResponse::success('Berkas persyaratan berhasil diunggah.', $uploaded, ApiResponse::OMIT, 201);
    }

    public function createRegistration(CreatePpdbRegistrationRequest $request): JsonResponse
    {
        $created = $this->ppdbService->createRegistration($request->normalizedPayload());
        $msg = !empty($created['hasPaymentProof'])
            ? 'Pendaftaran siswa dan bukti pembayaran berhasil dikirim.'
            : 'Formulir pendaftaran PPDB berhasil disimpan.';

        return ApiResponse::success($msg, $created, ApiResponse::OMIT, 201);
    }

    public function attachPaymentProof(AttachPaymentProofRequest $request): JsonResponse
    {
        $linked = $this->ppdbService->attachPaymentProof($request->validated());

        return ApiResponse::success(
            'Bukti pembayaran berhasil dikirim dan terhubung dengan data pendaftaran siswa.',
            $linked
        );
    }

    public function createPaymentSubmission(CreatePaymentSubmissionRequest $request): JsonResponse
    {
        $created = $this->ppdbService->createPaymentSubmission($request->validated());

        return ApiResponse::success(
            'Bukti pembayaran berhasil dikirim ke dashboard admin. Silakan tunggu verifikasi (ACC) admin untuk membuka formulir Tahap 2.',
            $created,
            ApiResponse::OMIT,
            201
        );
    }

    public function checkPaymentSubmissionStatus(CheckPaymentStatusRequest $request): JsonResponse
    {
        $result = $this->ppdbService->checkPaymentSubmissionStatus($request->validated());

        $msg = 'Bukti pembayaran sedang menunggu verifikasi admin sekolah.';
        if (!empty($result['isRegistrationCompleted'])) {
            $msg = 'Pembayaran sudah disetujui dan formulir pendaftaran telah selesai dikirim.';
        } elseif ($result['status'] === 'disetujui') {
            $msg = 'Bukti pembayaran telah disetujui (ACC) admin! Formulir pendaftaran Tahap 2 kini terbuka.';
        } elseif ($result['status'] === 'ditolak') {
            $msg = 'Bukti pembayaran ditolak oleh admin. Silakan periksa catatan admin dan unggah ulang bukti transfer yang valid.';
        }

        return ApiResponse::success($msg, $result);
    }

    public function listAdminPaymentSubmissions(ListAdminPaymentsRequest $request): JsonResponse
    {
        $result = $this->ppdbService->listAdminPaymentSubmissions($request->filters());

        return ApiResponse::success(
            'Daftar verifikasi pembayaran PPDB berhasil dimuat.',
            $result['items'],
            $result['meta']
        );
    }

    public function reviewAdminPaymentSubmission(ReviewPaymentSubmissionRequest $request, string $id): JsonResponse
    {
        /** @var array{id: string} $admin */
        $admin = $request->attributes->get('admin');

        $updated = $this->ppdbService->reviewAdminPaymentSubmission(
            strtolower(trim($id)),
            (string) $request->validated('status'),
            $request->hasAdminNotes(),
            $request->normalizedAdminNotes(),
            (string) $admin['id']
        );

        $msg = 'Status verifikasi pembayaran berhasil diperbarui.';
        if ($updated['status'] === 'disetujui') {
            $msg = 'Bukti pembayaran disetujui (ACC). Formulir pendaftaran Tahap 2 kini terbuka untuk orang tua.';
        } elseif ($updated['status'] === 'ditolak') {
            $msg = 'Bukti pembayaran ditandai ditolak.';
        }

        return ApiResponse::success($msg, $updated);
    }

    public function deleteAdminPaymentSubmission(UuidParamRequest $request, string $id): JsonResponse
    {
        $deleted = $this->ppdbService->deleteAdminPaymentSubmission(strtolower(trim($id)));

        return ApiResponse::success('Data verifikasi pembayaran berhasil dihapus.', $deleted);
    }

    public function listAdminRegistrations(ListAdminPpdbRequest $request): JsonResponse
    {
        $result = $this->ppdbService->listAdminRegistrations($request->filters());

        return ApiResponse::success(
            'Daftar pendaftaran PPDB berhasil dimuat.',
            $result['items'],
            $result['meta']
        );
    }

    public function exportAdminRegistrationsCsv(ExportPpdbRequest $request): Response
    {
        $csvContent = $this->ppdbService->exportAdminRegistrationsCsv($request->filters());

        return response($csvContent, 200, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="rekap-ppdb-2026-2027.csv"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function getAdminRegistrationDetail(UuidParamRequest $request, string $id): JsonResponse
    {
        $detail = $this->ppdbService->getAdminRegistrationDetail(strtolower(trim($id)));

        return ApiResponse::success('Detail pendaftaran PPDB berhasil dimuat.', $detail);
    }

    public function updateAdminRegistrationStatus(UpdatePpdbStatusRequest $request, string $id): JsonResponse
    {
        /** @var array{id: string} $admin */
        $admin = $request->attributes->get('admin');

        $updated = $this->ppdbService->updateAdminRegistrationStatus(
            strtolower(trim($id)),
            (string) $request->validated('status'),
            $request->hasAdminNotes(),
            $request->normalizedAdminNotes(),
            (string) $admin['id']
        );

        return ApiResponse::success('Status pendaftaran PPDB berhasil diperbarui.', $updated);
    }

    public function deleteAdminRegistration(UuidParamRequest $request, string $id): JsonResponse
    {
        $deleted = $this->ppdbService->deleteAdminRegistration(strtolower(trim($id)));

        return ApiResponse::success('Data pendaftaran PPDB berhasil dihapus.', $deleted);
    }

    public function getAdminDocumentBinary(UuidParamRequest $request, string $docId): Response
    {
        $doc = $this->ppdbService->getAdminDocumentBinary(strtolower(trim($docId)));
        $dispositionType = $request->query('download') === '0' ? 'inline' : 'attachment';
        $contentDisposition = $this->buildContentDisposition($dispositionType, $doc['originalName']);

        return response($doc['fileData'], 200, [
            'Content-Type' => $doc['mimeType'],
            'Content-Length' => (string) $doc['sizeBytes'],
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
            'Content-Disposition' => $contentDisposition,
        ]);
    }

    private function buildContentDisposition(string $dispositionType, string $rawName): string
    {
        $disposition = $dispositionType === 'inline' ? 'inline' : 'attachment';
        $normalizedSlashes = str_replace('\\', '/', $rawName);
        $baseName = basename($normalizedSlashes);

        $utf8Name = preg_replace('/[\x{0000}-\x{001f}\x{007f}-\x{009f}]/u', '', $baseName);
        if ($utf8Name === null) {
            $utf8Name = preg_replace('/[\x00-\x1f\x7f]/', '', $baseName) ?? $baseName;
        }
        $utf8Name = preg_replace('/["\\\\\/;]/', '_', $utf8Name) ?? $utf8Name;
        $utf8Name = trim(preg_replace('/\s+/', ' ', $utf8Name) ?? $utf8Name);
        if ($utf8Name === '') {
            $utf8Name = 'dokumen';
        }

        $asciiFallback = preg_replace('/[^\x20-\x7e]/', '_', $utf8Name) ?? $utf8Name;
        $asciiFallback = preg_replace('/["\\\\\/;]/', '_', $asciiFallback) ?? $asciiFallback;
        $asciiFallback = trim(preg_replace('/\s+/', ' ', $asciiFallback) ?? $asciiFallback);
        if ($asciiFallback === '') {
            $asciiFallback = 'dokumen';
        }

        if ($utf8Name === $asciiFallback) {
            return "{$disposition}; filename=\"{$asciiFallback}\"";
        }

        return "{$disposition}; filename=\"{$asciiFallback}\"; filename*=UTF-8''" . rawurlencode($utf8Name);
    }
}
