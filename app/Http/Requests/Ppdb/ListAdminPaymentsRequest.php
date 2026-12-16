<?php

namespace App\Http\Requests\Ppdb;

use App\Http\Requests\BaseApiRequest;

class ListAdminPaymentsRequest extends BaseApiRequest
{
    protected function prepareForValidation(): void
    {
        $merged = [];
        foreach (['search', 'status'] as $field) {
            $val = $this->input($field);
            if (is_string($val) && trim($val) === '') {
                $merged[$field] = null;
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
            'status' => ['nullable', 'string', 'in:menunggu,disetujui,ditolak'],
        ];
    }

    /**
     * @return array{page: int, limit: int, search: ?string, status: ?string}
     */
    public function filters(): array
    {
        return [
            'page' => (int) ($this->input('page') ?? 1),
            'limit' => (int) ($this->input('limit') ?? 10),
            'search' => $this->input('search') !== null ? trim((string) $this->input('search')) : null,
            'status' => $this->input('status') !== null ? (string) $this->input('status') : null,
        ];
    }
}
