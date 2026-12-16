<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SchoolAchievement extends Model
{
    protected $table = 'school_achievements';

    protected $guarded = [];

    protected $casts = [
        'sort_order' => 'integer',
        'is_active' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];
}
