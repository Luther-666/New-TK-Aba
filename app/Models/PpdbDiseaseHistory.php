<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PpdbDiseaseHistory extends Model
{
    protected $table = 'ppdb_disease_histories';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'sort_order' => 'integer',
    ];
}
