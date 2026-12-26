<?php

declare(strict_types=1);

use App\Http\Controllers\HomeController;
use App\Http\Controllers\LiveSiteController;
use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/dashboard', [SiteController::class, 'dashboard'])->name('dashboard');

Route::post('/sites', [SiteController::class, 'store'])->name('sites.store');
Route::post('/sites/generate', [SiteController::class, 'generate'])->middleware('throttle:20,1')->name('sites.generate');
Route::post('/sites/{site}/duplicate', [SiteController::class, 'duplicate'])->name('sites.duplicate');
Route::delete('/sites/{site}', [SiteController::class, 'destroy'])->name('sites.destroy');
Route::get('/sites/{site}/export', [SiteController::class, 'export'])->name('sites.export');

Route::get('/editor/{site}', [SiteController::class, 'editor'])->name('sites.editor');
Route::match(['get', 'post'], '/preview/{site}', [SiteController::class, 'preview'])->name('sites.preview');

Route::prefix('api')->group(function () {
    Route::get('/ai/status', [SiteController::class, 'aiStatus'])->name('api.ai.status');

    Route::prefix('sites')->group(function () {
        Route::get('/', [SiteController::class, 'apiIndex'])->name('api.sites.index');
        Route::get('/{site}', [SiteController::class, 'apiShow'])->name('api.sites.show');
        Route::post('/{site}/duplicate', [SiteController::class, 'duplicate'])->name('api.sites.duplicate');
        Route::patch('/{site}/draft', [SiteController::class, 'saveDraft'])->name('api.sites.draft');
        Route::post('/{site}/publish', [SiteController::class, 'publish'])->name('api.sites.publish');
        Route::get('/{site}/revisions', [SiteController::class, 'revisions'])->name('api.sites.revisions');
        Route::post('/{site}/revisions/{revision}/restore', [SiteController::class, 'restoreRevision'])->name('api.sites.revisions.restore');
        Route::post('/{site}/ai-edit', [SiteController::class, 'aiEdit'])->middleware('throttle:15,1')->name('api.sites.ai-edit');
        Route::post('/{site}/ai-section', [SiteController::class, 'aiSection'])->middleware('throttle:20,1')->name('api.sites.ai-section');
        Route::post('/{site}/rewrite', [SiteController::class, 'rewrite'])->middleware('throttle:40,1')->name('api.sites.rewrite');
        Route::get('/{site}/assets', [SiteController::class, 'assets'])->name('api.sites.assets.index');
        Route::post('/{site}/assets', [SiteController::class, 'uploadAsset'])->middleware('throttle:30,1')->name('api.sites.assets.upload');
        Route::get('/{site}/security', [SiteController::class, 'securityReport'])->name('api.sites.security');
        Route::post('/{site}/security/fix', [SiteController::class, 'securityFix'])->name('api.sites.security.fix');
        Route::get('/{site}/payments', [SiteController::class, 'payments'])->name('api.sites.payments.index');
        Route::post('/{site}/payments', [SiteController::class, 'savePayment'])->name('api.sites.payments.save');
        Route::delete('/{site}/payments/{provider}', [SiteController::class, 'deletePayment'])->name('api.sites.payments.delete');
        Route::delete('/{site}', [SiteController::class, 'destroy'])->name('api.sites.destroy');
    });
});

// Live published websites
Route::post('/live/{slug}/contact', [LiveSiteController::class, 'submitContact'])->middleware('throttle:15,1')->name('live.contact');
Route::post('/live/{slug}/checkout', [LiveSiteController::class, 'createCheckout'])->middleware('throttle:20,1')->name('live.checkout');
Route::get('/sites/{slug}', [LiveSiteController::class, 'show'])->name('live.show');
