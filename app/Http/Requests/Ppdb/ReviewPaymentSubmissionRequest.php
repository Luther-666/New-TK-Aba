<?php

namespace App\Http\Requests\Ppdb;

use App\Http\Requests\BaseApiRequest;

class ReviewPaymentSubmissionRequest extends BaseApiRequest
{
    public function rules(): array
    {
        return [
            'id' => ['required', 'string', 'regex:/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i'],
            'status' => ['required', 'string', 'in:menunggu,disetujui,ditolak'],
            'adminNotes' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ];
    }

    public function hasAdminNotes(): bool
    {
        return $this->exists('adminNotes');
    }

    public function normalizedAdminNotes(): ?string
    {
        $val = $this->input('adminNotes');
        if ($val === null) {
            return null;
        }
        $trimmed = trim((string) $val);

        return $trimmed === '' ? null : $trimmed;
    }
}
