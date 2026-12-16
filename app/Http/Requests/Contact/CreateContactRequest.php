<?php

namespace App\Http\Requests\Contact;

use App\Http\Requests\BaseApiRequest;

class CreateContactRequest extends BaseApiRequest
{
    protected function prepareForValidation(): void
    {
        $updates = [];

        foreach (['senderName', 'senderContact', 'message'] as $field) {
            if ($this->has($field) && is_string($this->input($field))) {
                $updates[$field] = trim($this->input($field));
            }
        }

        if ($this->has('topic')) {
            $topic = $this->input('topic');
            if ($topic === null || (is_string($topic) && trim($topic) === '')) {
                $this->request->remove('topic');
            } elseif (is_string($topic)) {
                $updates['topic'] = trim($topic);
            }
        }

        if ($updates !== []) {
            $this->merge($updates);
        }
    }

    public function rules(): array
    {
        return [
            'senderName' => ['required', 'string', 'min:2', 'max:120'],
            'senderContact' => ['required', 'string', 'min:5', 'max:120'],
            'topic' => ['sometimes', 'string', 'min:2', 'max:80'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'senderName.required' => 'Nama lengkap wajib diisi.',
            'senderName.string' => 'Nama lengkap harus berupa teks.',
            'senderName.min' => 'Nama lengkap minimal 2 karakter.',
            'senderName.max' => 'Nama lengkap maksimal 120 karakter.',
            'senderContact.required' => 'Nomor WhatsApp atau email wajib diisi.',
            'senderContact.string' => 'Nomor WhatsApp atau email harus berupa teks.',
            'senderContact.min' => 'Nomor WhatsApp atau email minimal 5 karakter.',
            'senderContact.max' => 'Nomor WhatsApp atau email maksimal 120 karakter.',
            'topic.string' => 'Topik pertanyaan harus berupa teks.',
            'topic.min' => 'Topik pertanyaan minimal 2 karakter.',
            'topic.max' => 'Topik pertanyaan maksimal 80 karakter.',
            'message.required' => 'Isi pesan wajib diisi.',
            'message.string' => 'Isi pesan harus berupa teks.',
            'message.min' => 'Isi pesan minimal 10 karakter.',
            'message.max' => 'Isi pesan maksimal 2000 karakter.',
        ];
    }

    /**
     * @return array{senderName: string, senderContact: string, topic: string, message: string}
     */
    public function payload(): array
    {
        $validated = $this->validated();

        return [
            'senderName' => (string) $validated['senderName'],
            'senderContact' => (string) $validated['senderContact'],
            'topic' => isset($validated['topic']) && $validated['topic'] !== ''
                ? (string) $validated['topic']
                : 'Lainnya',
            'message' => (string) $validated['message'],
        ];
    }
}
