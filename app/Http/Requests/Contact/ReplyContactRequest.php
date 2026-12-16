<?php

namespace App\Http\Requests\Contact;

use App\Http\Requests\BaseApiRequest;

class ReplyContactRequest extends BaseApiRequest
{
    protected function prepareForValidation(): void
    {
        $updates = [];

        foreach (['subject', 'replyMessage'] as $field) {
            if ($this->has($field) && is_string($this->input($field))) {
                $updates[$field] = trim($this->input($field));
            }
        }

        if ($updates !== []) {
            $this->merge($updates);
        }
    }

    public function rules(): array
    {
        return [
            'id' => ['required', 'integer', 'min:1'],
            'subject' => ['required', 'string', 'min:3', 'max:180'],
            'replyMessage' => ['required', 'string', 'min:5', 'max:4000'],
        ];
    }

    public function messages(): array
    {
        return [
            'id.required' => 'ID pesan kontak wajib diisi.',
            'id.integer' => 'ID pesan kontak harus berupa bilangan bulat.',
            'id.min' => 'ID pesan kontak harus lebih dari 0.',
            'subject.required' => 'Subjek balasan email wajib diisi.',
            'subject.string' => 'Subjek balasan email harus berupa teks.',
            'subject.min' => 'Subjek balasan minimal 3 karakter.',
            'subject.max' => 'Subjek balasan maksimal 180 karakter.',
            'replyMessage.required' => 'Isi pesan balasan wajib diisi.',
            'replyMessage.string' => 'Isi pesan balasan harus berupa teks.',
            'replyMessage.min' => 'Isi pesan balasan minimal 5 karakter.',
            'replyMessage.max' => 'Isi pesan balasan maksimal 4000 karakter.',
        ];
    }
}
