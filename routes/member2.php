<?php

use App\Http\Controllers\Member2Controller as Member2;
use App\Http\Middleware\RequireUnlockedNote;
use Illuminate\Support\Facades\Route;

Route::pattern('note', '[0-9a-fA-F-]{36}');

// Public shell contains no account or note data. All data endpoints require authentication.
Route::view('/member2-shell', 'member2.index');
Route::get('/member2', fn () => redirect()->route('home'))
    ->middleware('auth')
    ->name('member2.home');

Route::prefix('member2/api')
    ->middleware(\App\Http\Middleware\NoStoreNotes::class)
    ->group(function () {
        Route::get('/session', [Member2::class, 'session']);

        Route::middleware('auth')->group(function () {
            Route::get('/notifications', [\App\Http\Controllers\NotificationController::class, 'index']);
            Route::patch('/notifications/read-all', [\App\Http\Controllers\NotificationController::class, 'markAllAsRead']);
            Route::patch('/notifications/{notification}/read', [\App\Http\Controllers\NotificationController::class, 'markAsRead']);
            Route::get('/notes', [Member2::class, 'index']);
            Route::post('/notes', [Member2::class, 'create']);
            Route::get('/notes/{note}/shares', [\App\Http\Controllers\NoteShareController::class, 'index']);
            Route::post('/notes/{note}/shares', [\App\Http\Controllers\NoteShareController::class, 'store']);
            Route::patch('/shares/{share}', [\App\Http\Controllers\NoteShareController::class, 'update']);
            Route::delete('/shares/{share}', [\App\Http\Controllers\NoteShareController::class, 'destroy']);
            Route::post('/notes/{note}/realtime-ticket', [\App\Http\Controllers\RealtimeTicketController::class, 'store'])->middleware('throttle:60,1');

            Route::middleware(RequireUnlockedNote::class)->group(function () {
                Route::get('/notes/{note}', [Member2::class, 'show']);
                Route::patch('/notes/{note}/organize', [Member2::class, 'organize']);
                Route::patch('/notes/{note}', [Member2::class, 'update']);
                Route::delete('/notes/{note}', [Member2::class, 'destroy']);
                Route::post('/notes/{note}/images', [Member2::class, 'upload']);
                Route::get('/notes/{note}/images/{image}', [Member2::class, 'image']);
                Route::delete('/notes/{note}/images/{image}', [Member2::class, 'removeImage']);
            });
        });
    });
