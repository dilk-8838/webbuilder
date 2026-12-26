<?php

declare(strict_types=1);

use App\Http\Controllers\AuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LiveSiteController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\SdlcProjectController;
use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

// Public landing, SEO & supporting pages
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/sitemap.xml', [PageController::class, 'sitemap'])->name('sitemap');
Route::get('/features', [PageController::class, 'features'])->name('pages.features');
Route::get('/how-it-works', [PageController::class, 'howItWorks'])->name('pages.how');
Route::get('/docs', [PageController::class, 'docs'])->name('pages.docs');
Route::get('/security', [PageController::class, 'security'])->name('pages.security');
Route::get('/privacy', [PageController::class, 'privacy'])->name('pages.privacy');
Route::get('/terms', [PageController::class, 'terms'])->name('pages.terms');
Route::get('/changelog', [PageController::class, 'changelog'])->name('pages.changelog');
Route::get('/contact', [PageController::class, 'contact'])->name('pages.contact');
Route::get('/api/ai/status', [SiteController::class, 'aiStatus'])->name('api.ai.status');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:15,1')->name('login.attempt');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('register.store');
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->middleware('throttle:6,1')->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:6,1')->name('password.update');
});

// Protected builder workspace & APIs (requires login + ownership check on every site)
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/account', [AuthController::class, 'account'])->name('account');
    Route::patch('/account/profile', [AuthController::class, 'updateProfile'])->name('account.profile');
    Route::patch('/account/password', [AuthController::class, 'updatePassword'])->name('account.password');
    Route::delete('/account', [AuthController::class, 'destroyAccount'])->name('account.destroy');

    Route::get('/dashboard', [SiteController::class, 'dashboard'])->name('dashboard');
    Route::post('/sites', [SiteController::class, 'store'])->name('sites.store');
    Route::post('/sites/generate', [SiteController::class, 'generate'])->middleware('throttle:20,1')->name('sites.generate');
    Route::post('/sites/{site}/duplicate', [SiteController::class, 'duplicate'])->name('sites.duplicate');
    Route::delete('/sites/{site}', [SiteController::class, 'destroy'])->name('sites.destroy');
    Route::get('/sites/{site}/export', [SiteController::class, 'export'])->name('sites.export');

    Route::get('/editor/{site}', [SiteController::class, 'editor'])->name('sites.editor');
    Route::match(['get', 'post'], '/preview/{site}', [SiteController::class, 'preview'])->name('sites.preview');

    Route::prefix('api/sites')->group(function () {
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

    // 7-Phase SDLC Website Generation Engine
    Route::prefix('sdlc')->group(function () {
        Route::get('/', [SdlcProjectController::class, 'index'])->name('sdlc.index');
        Route::post('/', [SdlcProjectController::class, 'store'])->middleware('throttle:10,1')->name('sdlc.store');
        Route::get('/{project}', [SdlcProjectController::class, 'studio'])->name('sdlc.studio');
        Route::get('/{project}/export', [SdlcProjectController::class, 'export'])->name('sdlc.export');
        Route::delete('/{project}', [SdlcProjectController::class, 'destroy'])->name('sdlc.destroy');
    });

    Route::prefix('api/projects')->group(function () {
        Route::get('/', [SdlcProjectController::class, 'apiIndex'])->name('api.projects.index');
        Route::post('/', [SdlcProjectController::class, 'store'])->middleware('throttle:10,1')->name('api.projects.store');
        Route::get('/{project}', [SdlcProjectController::class, 'show'])->name('api.projects.show');
        Route::get('/{project}/events', [SdlcProjectController::class, 'events'])->name('api.projects.events');
        Route::post('/{project}/pause', [SdlcProjectController::class, 'pause'])->name('api.projects.pause');
        Route::post('/{project}/resume', [SdlcProjectController::class, 'resume'])->name('api.projects.resume');
        Route::post('/{project}/step', [SdlcProjectController::class, 'step'])->name('api.projects.step');
        Route::post('/{project}/cancel', [SdlcProjectController::class, 'cancel'])->name('api.projects.cancel');
        Route::post('/{project}/phases/{phase}/approve', [SdlcProjectController::class, 'approvePhase'])->name('api.projects.phases.approve');
        Route::post('/{project}/tasks/{task}/retry', [SdlcProjectController::class, 'retryTask'])->name('api.projects.tasks.retry');
        Route::get('/{project}/files/content', [SdlcProjectController::class, 'fileContent'])->name('api.projects.files.content');
        Route::post('/{project}/changes', [SdlcProjectController::class, 'applyChange'])->middleware('throttle:15,1')->name('api.projects.changes');
        Route::post('/{project}/brand/regenerate', [SdlcProjectController::class, 'regenerateBrand'])->middleware('throttle:20,1')->name('api.projects.brand.regenerate');
        Route::post('/{project}/checkpoints/{checkpoint}/restore', [SdlcProjectController::class, 'restoreCheckpoint'])->name('api.projects.checkpoints.restore');
        Route::get('/{project}/export', [SdlcProjectController::class, 'export'])->name('api.projects.export');
        Route::post('/{project}/deploy', [SdlcProjectController::class, 'deploy'])->name('api.projects.deploy');
        Route::delete('/{project}', [SdlcProjectController::class, 'destroy'])->name('api.projects.destroy');
    });
});

// Public live published websites
Route::post('/live/{slug}/contact', [LiveSiteController::class, 'submitContact'])->middleware('throttle:15,1')->name('live.contact');
Route::post('/live/{slug}/checkout', [LiveSiteController::class, 'createCheckout'])->middleware('throttle:20,1')->name('live.checkout');
Route::get('/sites/{slug}', [LiveSiteController::class, 'show'])->name('live.show');
