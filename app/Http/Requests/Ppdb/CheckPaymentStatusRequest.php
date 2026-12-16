<?php

namespace App\Http\Requests\Ppdb;

use App\Http\Requests\BaseApiRequest;
use Illuminate\Validation\Validator;

class CheckPaymentStatusRequest extends BaseApiRequest
{
    protected function prepareForValidation(): void
    {
        $normalized = [];
        foreach (['paymentCode', 'noWhatsapp', 'namaAnak', 'accessToken'] as $field) {
            $val = $this->input($field);
            if (is_string($val)) {
                $trimmed = trim($val);
                if ($trimmed === '') {
                    $normalized[$field] = null;
                } elseif ($field === 'paymentCode') {
                    $normalized[$field] = strtoupper($trimmed);
                } else {
                    $normalized[$field] = $trimmed;
                }
            }
        }
        if ($normalized !== []) {
            $this->merge($normalized);
        }
    }

    public function rules(): array
    {
        return [
            'paymentCode' => ['nullable', 'string', 'regex:/^PAY-\d{4}-\d{4,}$/'],
            'noWhatsapp' => [
                'nullable',
                'string',
                'max:25',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($value === null) {
                        return;
                    }
                    $stripped = preg_replace('/[\s\-()]/', '', (string) $value) ?? '';
                    if (preg_match('/^(08|628|\+628)[0-9]{8,13}$/', $stripped) !== 1) {
                        $fail('Nomor WhatsApp harus diawali 08, 628, atau +628 dan terdiri dari 10 sampai 15 digit.');
                    }
                },
            ],
            'namaAnak' => ['nullable', 'string', 'min:2', 'max:150'],
            'accessToken' => ['nullable', 'string', 'min:32', 'max:128'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            $code = $this->input('paymentCode');
            $wa = $this->input('noWhatsapp');
            $name = $this->input('namaAnak');
            $token = $this->input('accessToken');

            $hasCodeWithAuth = !empty($code) && (!empty($token) || !empty($wa));
            $hasPhoneWithName = !empty($wa) && !empty($name);

            if ($hasCodeWithAuth || $hasPhoneWithName) {
                return;
            }

            if (!empty($code) && empty($wa) && empty($token)) {
                $v->errors()->add('noWhatsapp', 'Nomor WhatsApp wajib diisi untuk mengecek status pembayaran.');

                return;
            }

            if (empty($wa)) {
                $v->errors()->add('noWhatsapp', 'Masukkan nomor WhatsApp yang digunakan saat mengirim bukti pembayaran.');
            }

            if (empty($code) && empty($name)) {
                $v->errors()->add('namaAnak', 'Masukkan nama anak atau kode pembayaran untuk mengecek status.');
            }
        });
    }
}
