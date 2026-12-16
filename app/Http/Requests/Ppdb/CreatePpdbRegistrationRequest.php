<?php

namespace App\Http\Requests\Ppdb;

use App\Http\Requests\BaseApiRequest;
use App\Services\Support\DateHelper;
use Illuminate\Validation\Validator;

class CreatePpdbRegistrationRequest extends BaseApiRequest
{
    private const UUID_REGEX = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';
    private const WA_PHONE_REGEX = '/^(08|628|\+628)[0-9]{8,13}$/';
    private const GENERAL_PHONE_REGEX = '/^(0|\+?62)[0-9]{7,14}$/';

    private bool $isRingkasMode = false;

    protected function prepareForValidation(): void
    {
        $anak = $this->input('anak');
        $regMode = $this->input('registrationMode');

        $this->isRingkasMode = ($anak === null || $anak === [])
            && (
                $regMode === 'ringkas'
                || $this->exists('namaAnak')
                || $this->exists('namaOrangTua')
                || $this->exists('noTelepon')
            );

        $year = $this->input('academicYear');
        if ($year === null || (is_string($year) && trim($year) === '')) {
            $this->merge(['academicYear' => '2026/2027']);
        }

        if ($this->isRingkasMode) {
            $this->merge(['registrationMode' => 'ringkas']);

            return;
        }

        $merged = ['registrationMode' => 'lengkap'];

        // Normalize optional nullable top-level fields
        foreach (['emailOrtu', 'penandatanganPernyataan'] as $field) {
            $val = $this->input($field);
            if (is_string($val) && trim($val) === '') {
                $merged[$field] = null;
            }
        }

        // Normalize anak defaults & nullable fields
        if (is_array($anak)) {
            if (!isset($anak['agamaAnak']) || trim((string) $anak['agamaAnak']) === '') {
                $anak['agamaAnak'] = 'Islam';
            }
            if (!isset($anak['statusAnak']) || trim((string) $anak['statusAnak']) === '') {
                $anak['statusAnak'] = 'Orang Tua Lengkap';
            }
            foreach (['namaPanggilan', 'kodePos', 'asalSekolah'] as $nf) {
                if (array_key_exists($nf, $anak) && is_string($anak[$nf]) && trim($anak[$nf]) === '') {
                    $anak[$nf] = null;
                }
            }
            if (array_key_exists('jumlahSaudara', $anak) && is_string($anak['jumlahSaudara'])) {
                $t = trim($anak['jumlahSaudara']);
                $anak['jumlahSaudara'] = $t === '' ? null : (is_numeric($t) ? (int) $t : $anak['jumlahSaudara']);
            }
            $merged['anak'] = $anak;
        }

        // Normalize ayah & ibu default relationStatus
        $ayah = $this->input('ayah');
        if (is_array($ayah)) {
            if (!isset($ayah['relationStatus']) || trim((string) $ayah['relationStatus']) === '') {
                $ayah['relationStatus'] = 'Ayah Kandung';
            }
            $merged['ayah'] = $ayah;
        }

        $ibu = $this->input('ibu');
        if (is_array($ibu)) {
            if (!isset($ibu['relationStatus']) || trim((string) $ibu['relationStatus']) === '') {
                $ibu['relationStatus'] = 'Ibu Kandung';
            }
            $merged['ibu'] = $ibu;
        }

        // Preprocess wali: if all 4 keys empty -> null
        $wali = $this->input('wali');
        if (is_array($wali)) {
            $keys = ['relationStatus', 'fullName', 'occupation', 'phone'];
            $hasAny = false;
            foreach ($keys as $k) {
                if (isset($wali[$k]) && is_string($wali[$k]) && trim($wali[$k]) !== '') {
                    $hasAny = true;
                    break;
                }
            }
            if (!$hasAny) {
                $merged['wali'] = null;
            }
        }

        // Preprocess paymentSubmission.paymentCode uppercase
        $paySub = $this->input('paymentSubmission');
        if (is_array($paySub) && isset($paySub['paymentCode']) && is_string($paySub['paymentCode'])) {
            $paySub['paymentCode'] = strtoupper(trim($paySub['paymentCode']));
            $merged['paymentSubmission'] = $paySub;
        }

        // Preprocess keluargaKesehatan empty strings to null & integer coercions
        $health = $this->input('keluargaKesehatan');
        if (is_array($health)) {
            foreach ($health as $hk => $hv) {
                if (in_array($hk, ['penghuniTotal', 'penghuniDewasa', 'penghuniAnak', 'lamaAsi'], true)) {
                    if (is_string($hv)) {
                        $t = trim($hv);
                        $health[$hk] = $t === '' ? null : (is_numeric($t) ? (int) $t : $hv);
                    }
                } elseif ($hk === 'imunisasi') {
                    if ($hv === null) {
                        $health[$hk] = [];
                    }
                } elseif (is_string($hv) && trim($hv) === '') {
                    $health[$hk] = null;
                }
            }
            $merged['keluargaKesehatan'] = $health;
        }

        $this->merge($merged);
    }

    public function rules(): array
    {
        if ($this->isRingkasMode) {
            return [
                'registrationMode' => ['required', 'in:ringkas'],
                'academicYear' => ['required', 'string', 'regex:/^\d{4}\/\d{4}$/'],
                'namaAnak' => ['required', 'string', 'min:2', 'max:150'],
                'namaOrangTua' => ['required', 'string', 'min:2', 'max:150'],
                'noTelepon' => [$this->phoneRule(self::GENERAL_PHONE_REGEX, 'Nomor telepon tidak valid. Gunakan format 08xxxxxxxxxx atau +628xxxxxxxxxx.'), 'required', 'string', 'max:25'],
                'alamat' => ['required', 'string', 'min:5', 'max:500'],
                'buktiBayar' => ['nullable', 'array'],
                'buktiBayar.id' => ['required_with:buktiBayar', 'string', 'regex:' . self::UUID_REGEX],
                'buktiBayar.uploadToken' => ['required_with:buktiBayar', 'string', 'min:1', 'max:128'],
            ];
        }

        return [
            'registrationMode' => ['required', 'in:lengkap'],
            'academicYear' => ['required', 'string', 'regex:/^\d{4}\/\d{4}$/'],
            'kelompokBelajar' => ['required', 'string', 'in:kelompok-a,kelompok-b'],
            'programKelas' => ['required', 'string', 'min:3', 'max:60'],
            'ukuranHijau' => ['required', 'string', 'in:S,M,L,XL,XXL'],
            'ukuranBatik' => ['required', 'string', 'in:S,M,L,XL,XXL'],
            'ukuranOlga' => ['required', 'string', 'in:S,M,L,XL,XXL'],
            'penghasilanSebulan' => ['required', 'string', 'min:2', 'max:60'],
            'emailOrtu' => ['nullable', 'string', 'email', 'max:120'],
            'rencanaBayar' => ['required', 'string', 'min:2', 'max:60'],
            'saluranBayar' => ['required', 'string', 'min:2', 'max:80'],
            'penandatanganPernyataan' => ['nullable', 'string', 'in:Ayah,Ibu,Wali Lainnya'],
            'persetujuan' => [
                'required',
                'boolean',
                function (string $attr, mixed $val, \Closure $fail): void {
                    if ($val !== true) {
                        $fail('Anda harus menyetujui pernyataan kebenaran data pendaftaran.');
                    }
                },
            ],

            'anak' => ['required', 'array'],
            'anak.namaAnak' => ['required', 'string', 'min:3', 'max:150'],
            'anak.namaPanggilan' => ['nullable', 'string', 'max:80'],
            'anak.nikAnak' => ['required', 'string', 'regex:/^\d{16}$/'],
            'anak.jenisKelamin' => ['required', 'string', 'in:Laki-laki,Perempuan'],
            'anak.agamaAnak' => ['required', 'string', 'min:2', 'max:20'],
            'anak.tempatLahir' => ['required', 'string', 'min:2', 'max:100'],
            'anak.tanggalLahir' => ['required', 'string', $this->pastOrTodayDateRule('Tanggal lahir anak')],
            'anak.alamatJalan' => ['required', 'string', 'min:5', 'max:500'],
            'anak.alamatRt' => ['required', 'string', 'min:1', 'max:5'],
            'anak.alamatRw' => ['required', 'string', 'min:1', 'max:5'],
            'anak.desaKelurahan' => ['required', 'string', 'min:2', 'max:100'],
            'anak.kecamatan' => ['required', 'string', 'min:2', 'max:100'],
            'anak.kabupaten' => ['required', 'string', 'min:2', 'max:100'],
            'anak.kodePos' => ['nullable', 'string', 'max:10'],
            'anak.noWhatsapp' => ['required', 'string', 'max:25', $this->phoneRule(self::WA_PHONE_REGEX, 'Nomor WhatsApp harus diawali 08, 628, atau +628 dan terdiri dari 10 sampai 15 digit.')],
            'anak.jumlahSaudara' => ['nullable', 'integer', 'min:0', 'max:20'],
            'anak.statusAnak' => ['required', 'string', 'min:2', 'max:40'],
            'anak.asalSekolah' => ['nullable', 'string', 'max:150'],

            'ayah' => ['required', 'array'],
            'ayah.relationStatus' => ['required', 'string', 'min:2', 'max:60'],
            'ayah.fullName' => ['required', 'string', 'min:2', 'max:150'],
            'ayah.birthPlace' => ['required', 'string', 'min:2', 'max:100'],
            'ayah.birthDate' => ['required', 'string', $this->pastOrTodayDateRule('Tanggal lahir ayah')],
            'ayah.nik' => ['required', 'string', 'regex:/^\d{16}$/'],
            'ayah.education' => ['required', 'string', 'min:2', 'max:60'],
            'ayah.occupation' => ['required', 'string', 'min:2', 'max:120'],
            'ayah.phone' => ['required', 'string', 'max:25', $this->phoneRule(self::GENERAL_PHONE_REGEX, 'Nomor telepon ayah tidak valid.')],

            'ibu' => ['required', 'array'],
            'ibu.relationStatus' => ['required', 'string', 'min:2', 'max:60'],
            'ibu.fullName' => ['required', 'string', 'min:2', 'max:150'],
            'ibu.birthPlace' => ['required', 'string', 'min:2', 'max:100'],
            'ibu.birthDate' => ['required', 'string', $this->pastOrTodayDateRule('Tanggal lahir ibu')],
            'ibu.nik' => ['required', 'string', 'regex:/^\d{16}$/'],
            'ibu.education' => ['required', 'string', 'min:2', 'max:60'],
            'ibu.occupation' => ['required', 'string', 'min:2', 'max:120'],
            'ibu.phone' => ['required', 'string', 'max:25', $this->phoneRule(self::GENERAL_PHONE_REGEX, 'Nomor telepon ibu tidak valid.')],

            'wali' => ['nullable', 'array'],
            'wali.relationStatus' => ['required_with:wali', 'string', 'min:2', 'max:60'],
            'wali.fullName' => ['required_with:wali', 'string', 'min:2', 'max:150'],
            'wali.occupation' => ['required_with:wali', 'string', 'min:2', 'max:120'],
            'wali.phone' => ['required_with:wali', 'string', 'max:25', $this->phoneRule(self::GENERAL_PHONE_REGEX, 'Nomor telepon wali tidak valid.')],

            'keluargaKesehatan' => ['nullable', 'array'],
            'keluargaKesehatan.penghuniTotal' => ['nullable', 'integer', 'min:0', 'max:50'],
            'keluargaKesehatan.penghuniDewasa' => ['nullable', 'integer', 'min:0', 'max:30'],
            'keluargaKesehatan.penghuniAnak' => ['nullable', 'integer', 'min:0', 'max:30'],
            'keluargaKesehatan.lamaAsi' => ['nullable', 'integer', 'min:0', 'max:60'],
            'keluargaKesehatan.imunisasi' => ['nullable', 'array', 'max:20'],
            'keluargaKesehatan.imunisasi.*' => ['required', 'string', 'min:1', 'max:60'],
            'keluargaKesehatan.imunisasiLainnya' => ['nullable', 'string', 'max:500'],

            'riwayatPenyakit' => ['nullable', 'array', 'max:5'],
            'riwayatPenyakit.*.jenisPenyakit' => ['nullable', 'string', 'max:150'],
            'riwayatPenyakit.*.waktuMenderita' => ['nullable', 'string', 'max:80'],
            'riwayatPenyakit.*.lamaMenderita' => ['nullable', 'string', 'max:80'],

            'paymentSubmission' => ['required', 'array'],
            'paymentSubmission.id' => ['required', 'string', 'regex:' . self::UUID_REGEX],
            'paymentSubmission.paymentCode' => ['required', 'string', 'regex:/^PAY-\d{4}-\d{4,}$/'],
            'paymentSubmission.approvalToken' => ['required', 'string', 'min:32', 'max:128'],

            'documents' => ['required', 'array'],
            'documents.akta' => ['required', 'array'],
            'documents.akta.id' => ['required', 'string', 'regex:' . self::UUID_REGEX],
            'documents.akta.uploadToken' => ['required', 'string', 'min:1', 'max:128'],
            'documents.kk' => ['required', 'array'],
            'documents.kk.id' => ['required', 'string', 'regex:' . self::UUID_REGEX],
            'documents.kk.uploadToken' => ['required', 'string', 'min:1', 'max:128'],
            'documents.foto' => ['nullable', 'array'],
            'documents.foto.id' => ['required_with:documents.foto', 'string', 'regex:' . self::UUID_REGEX],
            'documents.foto.uploadToken' => ['required_with:documents.foto', 'string', 'min:1', 'max:128'],
            'documents.buktiBayar' => ['nullable', 'array'],
            'documents.buktiBayar.id' => ['required_with:documents.buktiBayar', 'string', 'regex:' . self::UUID_REGEX],
            'documents.buktiBayar.uploadToken' => ['required_with:documents.buktiBayar', 'string', 'min:1', 'max:128'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        if ($this->isRingkasMode) {
            return;
        }

        $validator->after(function (Validator $v): void {
            if ($this->input('penandatanganPernyataan') === 'Wali Lainnya' && empty($this->input('wali'))) {
                $v->errors()->add('wali', "Data wali wajib diisi apabila penanda tangan pernyataan adalah 'Wali Lainnya'.");
            }

            $docs = $this->input('documents');
            if (is_array($docs)) {
                $docIds = [];
                foreach (['akta', 'kk', 'foto', 'buktiBayar'] as $slot) {
                    if (isset($docs[$slot]['id']) && is_string($docs[$slot]['id'])) {
                        $docIds[] = strtolower(trim($docs[$slot]['id']));
                    }
                }
                if (count($docIds) !== count(array_unique($docIds))) {
                    $v->errors()->add('documents', 'Berkas yang dilampirkan tidak boleh sama antar kolom unggahan.');
                }
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function normalizedPayload(): array
    {
        $data = $this->validated();

        if ($this->isRingkasMode) {
            return [
                'registrationMode' => 'ringkas',
                'academicYear' => (string) $data['academicYear'],
                'namaAnak' => trim((string) $data['namaAnak']),
                'namaOrangTua' => trim((string) $data['namaOrangTua']),
                'noTelepon' => trim((string) $data['noTelepon']),
                'alamat' => trim((string) $data['alamat']),
                'buktiBayar' => $data['buktiBayar'] ?? null,
            ];
        }

        $diseases = [];
        foreach (($data['riwayatPenyakit'] ?? []) as $row) {
            $jenis = isset($row['jenisPenyakit']) ? trim((string) $row['jenisPenyakit']) : '';
            if ($jenis !== '') {
                $diseases[] = [
                    'jenisPenyakit' => $jenis,
                    'waktuMenderita' => isset($row['waktuMenderita']) && trim((string) $row['waktuMenderita']) !== ''
                        ? trim((string) $row['waktuMenderita'])
                        : null,
                    'lamaMenderita' => isset($row['lamaMenderita']) && trim((string) $row['lamaMenderita']) !== ''
                        ? trim((string) $row['lamaMenderita'])
                        : null,
                ];
            }
        }

        $data['riwayatPenyakit'] = $diseases;
        $data['keluargaKesehatan'] = $this->input('keluargaKesehatan') ?? [];
        $data['wali'] = $this->input('wali') ?: null;

        return $data;
    }

    private function phoneRule(string $regex, string $message): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) use ($regex, $message): void {
            if ($value === null) {
                return;
            }
            $stripped = preg_replace('/[\s\-()]/', '', (string) $value) ?? '';
            if (preg_match($regex, $stripped) !== 1) {
                $fail($message);
            }
        };
    }

    private function pastOrTodayDateRule(string $label): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) use ($label): void {
            $str = trim((string) $value);
            if (!DateHelper::isValidIsoDate($str)) {
                $fail("{$label} harus berformat YYYY-MM-DD yang valid.");

                return;
            }
            if ($str > DateHelper::todayJakarta()) {
                $fail("{$label} tidak boleh melebihi tanggal hari ini.");
            }
        };
    }
}
