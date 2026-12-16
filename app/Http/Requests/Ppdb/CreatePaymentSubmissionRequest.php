<?php

namespace App\Http\Requests\Ppdb;

use App\Http\Requests\BaseApiRequest;

class CreatePaymentSubmissionRequest extends BaseApiRequest
{
    protected function prepareForValidation(): void
    {
        $year = $this->input('academicYear');
        if ($year === null || (is_string($year) && trim($year) === '')) {
            $this->merge(['academicYear' => '2026/2027']);
        }
    }

    public function rules(): array
    {
        return [
            'academicYear' => ['required', 'string', 'regex:/^\d{4}\/\d{4}$/'],
            'namaAnak' => ['required', 'string', 'min:2', 'max:150'],
            'namaOrangTua' => ['required', 'string', 'min:2', 'max:150'],
            'noWhatsapp' => [
                'required',
                'string',
                'max:25',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $stripped = preg_replace('/[\s\-()]/', '', (string) $value) ?? '';
                    if (preg_match('/^(08|628|\+628)[0-9]{8,13}$/', $stripped) !== 1) {
                        $fail('Nomor WhatsApp harus diawali 08, 628, atau +628 dan terdiri dari 10 sampai 15 digit.');
                    }
                },
            ],
            'rencanaBayar' => ['required', 'string', 'min:2', 'max:60'],
            'saluranBayar' => ['required', 'string', 'min:2', 'max:80'],
            'buktiBayar' => ['required', 'array'],
            'buktiBayar.id' => ['required', 'string', 'regex:/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i'],
            'buktiBayar.uploadToken' => ['required', 'string', 'min:1', 'max:128'],
        ];
    }
}
