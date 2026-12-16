<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Contact\ContactIdParamRequest;
use App\Http\Requests\Contact\CreateContactRequest;
use App\Http\Requests\Contact\ListContactRequest;
use App\Http\Requests\Contact\ReplyContactRequest;
use App\Http\Requests\Contact\UpdateContactStatusRequest;
use App\Services\ContactService;
use App\Services\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class ContactController extends Controller
{
    public function __construct(
        private readonly ContactService $contactService
    ) {}

    public function createPublicContact(CreateContactRequest $request): JsonResponse
    {
        $created = $this->contactService->submitContact($request->payload());

        return ApiResponse::success(
            'Pesan Anda berhasil dikirim dan tersimpan.',
            $created,
            ApiResponse::OMIT,
            201
        );
    }

    public function listAdminContacts(ListContactRequest $request): JsonResponse
    {
        $result = $this->contactService->listAdminContacts($request->filters());

        return ApiResponse::success(
            'Daftar pesan kontak berhasil dimuat.',
            $result['items'],
            $result['meta']
        );
    }

    public function updateContactStatus(UpdateContactStatusRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $updated = $this->contactService->updateContactStatus(
            (int) $validated['id'],
            (string) $validated['status']
        );

        return ApiResponse::success(
            'Status pesan kontak berhasil diperbarui.',
            $updated
        );
    }

    public function replyContactByEmail(ReplyContactRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $result = $this->contactService->replyContactByEmail(
            (int) $validated['id'],
            [
                'subject' => (string) $validated['subject'],
                'replyMessage' => (string) $validated['replyMessage'],
            ]
        );

        return ApiResponse::success(
            "Balasan email berhasil dikirim ke {$result['emailSentTo']}.",
            $result
        );
    }

    public function deleteContact(ContactIdParamRequest $request): JsonResponse
    {
        $id = (int) $request->validated()['id'];
        $deleted = $this->contactService->deleteContact($id);

        return ApiResponse::success(
            'Pesan kontak berhasil dihapus.',
            $deleted
        );
    }
}
