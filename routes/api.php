<?php

use App\Http\Controllers\Api\Auth\EmailVerificationController;
use App\Http\Controllers\Api\Auth\LoginController;
use App\Http\Controllers\Api\Auth\PasswordResetController;
use App\Http\Controllers\Api\Auth\ProfileController;
use App\Http\Controllers\Api\Auth\RegisterController;
use App\Http\Controllers\Api\PlanController;
use Illuminate\Support\Facades\Route;

Route::get('plans', [PlanController::class, 'index'])->name('plans.index');
Route::get('plans/{plan:slug}', [PlanController::class, 'show'])->name('plans.show');

Route::prefix('auth')->group(function () {
    Route::post('register', [RegisterController::class, 'store'])->name('auth.register');
    Route::post('login', [LoginController::class, 'store'])->name('auth.login');
    Route::post('password/forgot', [PasswordResetController::class, 'sendLink'])->name('auth.password.forgot');
    Route::post('password/reset', [PasswordResetController::class, 'reset'])->name('auth.password.reset');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [LoginController::class, 'destroy'])->name('auth.logout');
        Route::post('refresh', [LoginController::class, 'refresh'])->name('auth.refresh');
        Route::post('email/resend', [EmailVerificationController::class, 'resend'])->name('auth.email.resend');
    });

    Route::get('email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['auth:sanctum', 'signed', 'throttle:6,1'])
        ->name('verification.verify');
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('me', [ProfileController::class, 'show'])->name('me.show');
    Route::patch('me', [ProfileController::class, 'update'])->name('me.update');
    Route::delete('me', [ProfileController::class, 'destroy'])->name('me.destroy');
});
