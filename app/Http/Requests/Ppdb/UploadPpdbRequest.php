<?php

namespace App\Http\Requests\Ppdb;

use App\Http\Requests\BaseApiRequest;

class UploadPpdbRequest extends BaseApiRequest
{
    public function rules(): array
    {
        return [
            'docType' => ['required', 'string', 'in:akta,kk,foto,bukti_bayar'],
        ];
    }

    public function messages(): array
    {
        return [
            'docType.required' => 'Jenis berkas (docType) wajib diisi.',
            'docType.in' => "Jenis berkas harus bernilai 'akta', 'kk', 'foto', atau 'bukti_bayar'.",
        ];
    }
}
