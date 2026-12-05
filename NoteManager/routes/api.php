<?php

use App\Http\Controllers\NoteShareController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\RealtimeTicketController;
use Illuminate\Support\Facades\Route;

// TV3 collaboration endpoints. Sanctum accepts authenticated Laravel sessions or API tokens.
Route::middleware('auth:sanctum')->group(function (): void {
    Route::apiResource('notes.shares', NoteShareController::class)
        ->except(['show'])
        ->shallow();

    Route::post('/notes/{note}/realtime-ticket', [RealtimeTicketController::class, 'store']);
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead']);
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);
});
