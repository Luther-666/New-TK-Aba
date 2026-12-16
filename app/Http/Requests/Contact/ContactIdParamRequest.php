<?php

namespace App\Http\Requests\Contact;

use App\Http\Requests\BaseApiRequest;

class ContactIdParamRequest extends BaseApiRequest
{
    public function rules(): array
    {
        return [
            'id' => ['required', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'id.required' => 'ID pesan kontak wajib diisi.',
            'id.integer' => 'ID pesan kontak harus berupa bilangan bulat.',
            'id.min' => 'ID pesan kontak harus lebih dari 0.',
        ];
    }
}
