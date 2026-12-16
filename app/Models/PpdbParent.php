<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PpdbParent extends Model
{
    protected $table = 'ppdb_parents';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'birth_date' => 'date:Y-m-d',
    ];
}
