<?php

use App\Http\Controllers\Account\ProfileController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\LabelController;
use App\Http\Controllers\NoteLockController;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use App\Support\MailDelivery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(auth()->check() ? 'home' : 'login'));

Route::middleware('guest')->group(function (): void {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:6,1');
    Route::get('/login', [SessionController::class, 'create'])->name('login');
    Route::post('/login', [SessionController::class, 'store'])->middleware('throttle:6,1');
    Route::get('/forgot-password', [PasswordResetController::class, 'requestForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])->middleware('throttle:3,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:6,1')->name('password.update');
});

Route::middleware('auth')->group(function (): void {
    Route::view('/home', 'member2.index')->name('home');
    Route::post('/logout', [SessionController::class, 'destroy'])->name('logout');
    Route::get('/email/verify', fn () => redirect()->route('home'))->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
        $request->fulfill();

        return redirect()->route('home')->with('status', 'Email đã được xác minh.');
    })->middleware('signed')->name('verification.verify');
    Route::post('/email/verification-notification', function (Request $request) {
        $message = 'Email đã được xác minh.';
        $ok = true;
        if (! $request->user()->hasVerifiedEmail()) {
            try {
                MailDelivery::ensureConfigured();
                $request->user()->sendEmailVerificationNotification();
                $message = 'Đã gửi liên kết xác minh. Vui lòng kiểm tra hộp thư và thư rác.';
            } catch (\Throwable $e) {
                MailDelivery::logFailure($e);
                $ok = false;
                $message = MailDelivery::failureMessage($e);
            }
        }
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], $ok ? 200 : 503);
        }
        return $ok ? back()->with('status', $message) : back()->withErrors(['email' => $message]);
    })->middleware('throttle:3,1')->name('verification.send');

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/profile/avatar', [ProfileController::class, 'avatar'])->name('profile.avatar');
    Route::put('/profile/password', [ProfileController::class, 'changePassword'])->middleware('throttle:6,1')->name('profile.password');

    Route::get('/labels', [LabelController::class, 'index'])->name('labels.index');
    Route::post('/labels', [LabelController::class, 'store'])->name('labels.store');
    Route::put('/labels/{label}', [LabelController::class, 'update'])->name('labels.update');
    Route::delete('/labels/{label}', [LabelController::class, 'destroy'])->name('labels.destroy');

    Route::get('/notes/{note}/security', [NoteLockController::class, 'page'])->name('notes.security');
    Route::get('/notes/{note}/lock', [NoteLockController::class, 'show'])->name('notes.lock.show');
    Route::post('/notes/{note}/lock', [NoteLockController::class, 'store'])->name('notes.lock.store');
    Route::post('/notes/{note}/unlock', [NoteLockController::class, 'unlock'])->middleware('throttle:5,1')->name('notes.unlock');
    Route::put('/notes/{note}/lock', [NoteLockController::class, 'update'])->middleware('throttle:5,1')->name('notes.lock.update');
    Route::delete('/notes/{note}/lock', [NoteLockController::class, 'destroy'])->middleware('throttle:5,1')->name('notes.lock.destroy');
});

require __DIR__.'/member2.php';
