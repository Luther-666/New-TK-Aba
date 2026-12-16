<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Support\ApiResponse;
use App\Services\Support\DateHelper;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class HealthController extends Controller
{
    public function show(): JsonResponse
    {
        DB::select('SELECT 1 AS ok');

        return ApiResponse::success(
            message: 'Layanan berjalan dengan baik.',
            data: [
                'status' => 'ok',
                'database' => 'connected',
                'timestamp' => DateHelper::toIsoString(new DateTimeImmutable('now', new DateTimeZone('UTC'))),
            ]
        );
    }
}
