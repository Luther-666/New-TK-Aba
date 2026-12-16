<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PpdbPaymentSubmission extends Model
{
    protected $table = 'ppdb_payment_submissions';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected $hidden = ['access_token_hash'];

    protected $casts = [
        'reviewed_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];
}
