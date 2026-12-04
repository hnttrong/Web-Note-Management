<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Member2Controller as M;
use App\Http\Middleware\RequireUnlockedNote;

Route::pattern('note', '[0-9a-fA-F-]{36}');

// Public shell contains no account or note data. All data endpoints require authentication.
Route::view('/member2-shell', 'member2.index');
Route::get('/member2', fn () => redirect()->route('home'))->middleware('auth')->name('member2.home');
Route::prefix('member2/api')->middleware(\App\Http\Middleware\NoStoreNotes::class)->group(function () {
    Route::get('/session', [M::class, 'session']);
    Route::middleware('auth')->group(function () {
        Route::get('/notes', [M::class, 'index']);
        Route::post('/notes', [M::class, 'create']);
        Route::middleware(RequireUnlockedNote::class)->group(function () {
            Route::get('/notes/{note}', [M::class, 'show']);
            Route::patch('/notes/{note}', [M::class, 'update']);
            Route::delete('/notes/{note}', [M::class, 'destroy']);
            Route::post('/notes/{note}/images', [M::class, 'upload']);
            Route::get('/notes/{note}/images/{image}', [M::class, 'image']);
            Route::delete('/notes/{note}/images/{image}', [M::class, 'removeImage']);
        });
    });
});
