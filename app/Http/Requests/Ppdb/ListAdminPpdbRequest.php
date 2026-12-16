<?php

namespace App\Http\Requests\Ppdb;

use App\Http\Requests\BaseApiRequest;

class ListAdminPpdbRequest extends BaseApiRequest
{
    protected function prepareForValidation(): void
    {
        $merged = [];
        foreach (['search', 'status', 'kelompok', 'program', 'sortBy', 'sortOrder'] as $field) {
            $val = $this->input($field);
            if (is_string($val) && trim($val) === '') {
                $merged[$field] = null;
            } elseif ($field === 'sortOrder' && is_string($val)) {
                $merged[$field] = strtolower(trim($val));
            }
        }
        if ($merged !== []) {
            $this->merge($merged);
        }
    }

    public function rules(): array
    {
        return [
            'page' => ['nullable', 'integer', 'min:1'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
            'search' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'string', 'in:baru,verifikasi,diterima,ditolak'],
            'kelompok' => ['nullable', 'string', 'in:kelompok-a,kelompok-b'],
            'program' => ['nullable', 'string', 'max:60'],
            'sortBy' => ['nullable', 'string', 'in:created_at,nama_anak,reg_code,status'],
            'sortOrder' => ['nullable', 'string', 'in:asc,desc'],
        ];
    }

    /**
     * @return array{page: int, limit: int, search: ?string, status: ?string, kelompok: ?string, program: ?string, sortBy: string, sortOrder: string}
     */
    public function filters(): array
    {
        return [
            'page' => (int) ($this->input('page') ?? 1),
            'limit' => (int) ($this->input('limit') ?? 10),
            'search' => $this->input('search') !== null ? trim((string) $this->input('search')) : null,
            'status' => $this->input('status') !== null ? (string) $this->input('status') : null,
            'kelompok' => $this->input('kelompok') !== null ? (string) $this->input('kelompok') : null,
            'program' => $this->input('program') !== null ? trim((string) $this->input('program')) : null,
            'sortBy' => (string) ($this->input('sortBy') ?? 'created_at'),
            'sortOrder' => (string) ($this->input('sortOrder') ?? 'desc'),
        ];
    }
}
