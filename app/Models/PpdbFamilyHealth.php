<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PpdbFamilyHealth extends Model
{
    protected $table = 'ppdb_family_health';

    protected $primaryKey = 'registration_id';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'penghuni_total' => 'integer',
        'penghuni_dewasa' => 'integer',
        'penghuni_anak' => 'integer',
        'lama_asi' => 'integer',
    ];
}
