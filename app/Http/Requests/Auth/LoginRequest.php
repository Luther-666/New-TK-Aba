<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\BaseApiRequest;

class LoginRequest extends BaseApiRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('identifier') && is_string($this->input('identifier'))) {
            $this->merge([
                'identifier' => trim($this->input('identifier')),
            ]);
        }
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'identifier' => ['required', 'string', 'min:3', 'max:120'],
            'password' => ['required', 'string', 'min:1', 'max:128'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'identifier.required' => 'Masukkan username atau email minimal 3 karakter.',
            'identifier.string' => 'Username atau email harus berupa teks.',
            'identifier.min' => 'Masukkan username atau email minimal 3 karakter.',
            'identifier.max' => 'Username atau email maksimal 120 karakter.',
            'password.required' => 'Password wajib diisi.',
            'password.string' => 'Password harus berupa teks.',
            'password.min' => 'Password wajib diisi.',
            'password.max' => 'Password maksimal 128 karakter.',
        ];
    }
}
