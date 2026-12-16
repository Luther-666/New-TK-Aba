<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ContactController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\MediaController;
use App\Http\Controllers\Api\NewsController;
use App\Http\Controllers\Api\SiteContentController;
use Illuminate\Support\Facades\Route;

Route::get('/health', [HealthController::class, 'show']);

Route::prefix('auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('pg.ratelimit:login');
    Route::get('/me', [AuthController::class, 'me'])
        ->middleware('jwt.admin:admin');
});

Route::get('/media/{id}', [MediaController::class, 'show']);

// Public site content endpoints
Route::get('/site-content', [SiteContentController::class, 'getPublicSiteContent']);
Route::get('/gallery', [SiteContentController::class, 'getPublicGallery']);
Route::get('/achievements', [SiteContentController::class, 'getPublicAchievements']);

// Public news endpoints
Route::get('/news', [NewsController::class, 'listPublicNews']);
Route::get('/news/{slug}', [NewsController::class, 'getPublicNewsBySlug']);

// Public contact endpoint
Route::post('/contacts', [ContactController::class, 'createPublicContact'])
    ->middleware('pg.ratelimit:public-write');

Route::prefix('admin')->middleware('jwt.admin:admin')->group(function () {
    Route::get('/site-content', [SiteContentController::class, 'getAdminSiteContent']);
    Route::get('/news', [NewsController::class, 'listAdminNews']);
    Route::post('/news', [NewsController::class, 'createArticle']);
    Route::put('/news/{id}', [NewsController::class, 'updateArticle']);
    Route::delete('/news/{id}', [NewsController::class, 'deleteArticle']);

    Route::get('/contacts', [ContactController::class, 'listAdminContacts']);
    Route::patch('/contacts/{id}', [ContactController::class, 'updateContactStatus']);
    Route::post('/contacts/{id}/reply', [ContactController::class, 'replyContactByEmail']);
    Route::delete('/contacts/{id}', [ContactController::class, 'deleteContact']);

    Route::middleware('pg.ratelimit:admin-cms')->group(function () {
        Route::post('/media', [MediaController::class, 'store']);
        Route::delete('/media/{id}', [MediaController::class, 'destroy']);

        Route::prefix('site-content')->group(function () {
            Route::put('/hero', [SiteContentController::class, 'updateHeroContent']);
            Route::put('/principal', [SiteContentController::class, 'updatePrincipalGreeting']);
            Route::put('/hallway', [SiteContentController::class, 'updateHallwayInfo']);
            Route::put('/about', [SiteContentController::class, 'updateAboutSchool']);
            Route::put('/featured-programs', [SiteContentController::class, 'updateFeaturedPrograms']);
            Route::put('/teachers', [SiteContentController::class, 'updateTeachersTeam']);

            Route::post('/hero-slides', [SiteContentController::class, 'createHeroSlide']);
            Route::put('/hero-slides/{id}', [SiteContentController::class, 'updateHeroSlide']);
            Route::delete('/hero-slides/{id}', [SiteContentController::class, 'deleteHeroSlide']);

            Route::post('/facilities', [SiteContentController::class, 'createFacility']);
            Route::put('/facilities/{id}', [SiteContentController::class, 'updateFacility']);
            Route::delete('/facilities/{id}', [SiteContentController::class, 'deleteFacility']);

            Route::post('/gallery', [SiteContentController::class, 'createGalleryItem']);
            Route::put('/gallery/{id}', [SiteContentController::class, 'updateGalleryItem']);
            Route::delete('/gallery/{id}', [SiteContentController::class, 'deleteGalleryItem']);

            Route::post('/achievements', [SiteContentController::class, 'createAchievement']);
            Route::put('/achievements/{id}', [SiteContentController::class, 'updateAchievement']);
            Route::delete('/achievements/{id}', [SiteContentController::class, 'deleteAchievement']);
        });
    });
});
