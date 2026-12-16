<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PpdbDocument extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'ppdb_documents';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected $hidden = ['file_data', 'upload_token_hash'];

    protected $casts = [
        'size_bytes' => 'integer',
        'created_at' => 'datetime',
    ];
}
