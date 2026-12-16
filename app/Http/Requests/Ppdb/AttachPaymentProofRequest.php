<?php

namespace App\Http\Requests\Ppdb;

use App\Http\Requests\BaseApiRequest;

class AttachPaymentProofRequest extends BaseApiRequest
{
    protected function prepareForValidation(): void
    {
        $regCode = $this->input('regCode');
        if (is_string($regCode)) {
            $this->merge(['regCode' => strtoupper(trim($regCode))]);
        }
    }

    public function rules(): array
    {
        return [
            'regCode' => ['required', 'string', 'regex:/^ABA-\d{4}-\d{4,}$/'],
            'noTelepon' => [
                'required',
                'string',
                'max:25',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $stripped = preg_replace('/[\s\-()]/', '', (string) $value) ?? '';
                    if (preg_match('/^(0|\+?62)[0-9]{7,14}$/', $stripped) !== 1) {
                        $fail('Nomor telepon tidak valid. Gunakan nomor yang didaftarkan.');
                    }
                },
            ],
            'buktiBayar' => ['required', 'array'],
            'buktiBayar.id' => ['required', 'string', 'regex:/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i'],
            'buktiBayar.uploadToken' => ['required', 'string', 'min:1', 'max:128'],
        ];
    }
}
