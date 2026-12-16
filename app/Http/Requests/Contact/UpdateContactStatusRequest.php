<?php

namespace App\Http\Requests\Contact;

use App\Http\Requests\BaseApiRequest;
use Illuminate\Validation\Rule;

class UpdateContactStatusRequest extends BaseApiRequest
{
    public function rules(): array
    {
        return [
            'id' => ['required', 'integer', 'min:1'],
            'status' => ['required', 'string', Rule::in(ListContactRequest::STATUSES)],
        ];
    }

    public function messages(): array
    {
        return [
            'id.required' => 'ID pesan kontak wajib diisi.',
            'id.integer' => 'ID pesan kontak harus berupa bilangan bulat.',
            'id.min' => 'ID pesan kontak harus lebih dari 0.',
            'status.required' => 'Status pesan wajib diisi.',
            'status.in' => "Status harus salah satu dari 'belum_dibaca', 'sudah_dibaca', atau 'ditindaklanjuti'.",
        ];
    }
}
