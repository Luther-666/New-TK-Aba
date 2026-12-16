<?php

namespace App\Services\Support;

class LikeEscapeHelper
{
    public static function escape(string $term): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term);
    }
}
