<?php

use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

Route::get('/', [SiteController::class, 'create'])->name('home');
Route::get('/dashboard', [SiteController::class, 'dashboard'])->name('dashboard');
Route::post('/sites', [SiteController::class, 'store'])->name('sites.store')->middleware('throttle:10,1');

// Builder (owner-only, addressed by an unguessable edit token).
Route::prefix('b/{site}')->name('builder.')->group(function () {
    Route::get('/', [SiteController::class, 'show'])->name('show');
    Route::post('/answers', [SiteController::class, 'answer'])->name('answer');
    Route::post('/retry', [SiteController::class, 'retry'])->name('retry');
    Route::post('/restart', [SiteController::class, 'restart'])->name('restart');
    Route::post('/fallback', [SiteController::class, 'fallback'])->name('fallback');
    Route::post('/photos', [SiteController::class, 'addPhotos'])->name('photos');
    Route::post('/theme', [SiteController::class, 'theme'])->name('theme');
    Route::post('/regenerate', [SiteController::class, 'regenerateAll'])->name('regenerateAll')->middleware('throttle:20,1');
    Route::post('/sections/{section}/regenerate', [SiteController::class, 'regenerate'])->name('regenerate')->middleware('throttle:30,1');
    Route::post('/publish', [SiteController::class, 'publish'])->name('publish');
    Route::post('/unpublish', [SiteController::class, 'unpublish'])->name('unpublish');
    Route::get('/preview', [SiteController::class, 'preview'])->name('preview');
    Route::get('/studio', [SiteController::class, 'studio'])->name('studio');
    Route::post('/studio', [SiteController::class, 'studioApply'])->name('studio.apply')->middleware('throttle:30,1');
    Route::post('/studio/undo', [SiteController::class, 'studioUndo'])->name('studio.undo');
});

Route::get('/media/{source}', [SiteController::class, 'media'])->name('media');

// Public, published websites.
Route::get('/sites/{slug}', [SiteController::class, 'publicShow'])->name('public.show');
