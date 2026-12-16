<?php

use App\Http\Controllers\StaticFrontendController;
use App\Services\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [StaticFrontendController::class, 'servePage'])
    ->defaults('filename', 'index.html');

foreach (StaticFrontendController::ALLOWED_HTML_PAGES as $page) {
    Route::get('/' . $page, [StaticFrontendController::class, 'servePage'])
        ->defaults('filename', $page);
}

Route::get('/admin', [StaticFrontendController::class, 'servePage'])
    ->defaults('filename', 'admin.html');

Route::get('/admin/', [StaticFrontendController::class, 'servePage'])
    ->defaults('filename', 'admin.html');

Route::get('/assets/{path}', [StaticFrontendController::class, 'serveAsset'])
    ->where('path', '.*');

Route::fallback(function (Request $request) {
    if ($request->is('api') || $request->is('api/*')) {
        return ApiResponse::error(404, 'Endpoint API tidak ditemukan.');
    }

    return response('Halaman tidak ditemukan.', 404, [
        'Content-Type' => 'text/plain; charset=utf-8',
    ]);
});
