<?php

namespace App\Http\Requests\Ppdb;

use App\Http\Requests\BaseApiRequest;

class UuidParamRequest extends BaseApiRequest
{
    public function rules(): array
    {
        $rules = [];
        if ($this->route('id') !== null) {
            $rules['id'] = ['required', 'string', 'regex:/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i'];
        }
        if ($this->route('docId') !== null) {
            $rules['docId'] = ['required', 'string', 'regex:/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'id.regex' => 'ID harus berupa UUID yang valid.',
            'docId.regex' => 'ID berkas harus berupa UUID yang valid.',
        ];
    }
}
