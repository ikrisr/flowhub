<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\TwoFactorAuthenticationController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('register', [RegisteredUserController::class, 'create'])
        ->name('register');

    Route::post('register', [RegisteredUserController::class, 'store']);

    Route::get('login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');

    Route::post('login', [AuthenticatedSessionController::class, 'store']);

    Route::get(
        'two-factor-challenge',
        [TwoFactorAuthenticationController::class, 'challenge']
    )->name('two-factor.challenge');

    Route::post(
        'two-factor-challenge',
        [TwoFactorAuthenticationController::class, 'verifyChallenge']
    )
        ->middleware('throttle:6,1')
        ->name('two-factor.verify');

    Route::get('auth/google/redirect', [GoogleAuthController::class, 'redirect'])
        ->name('auth.google.redirect');

    Route::get('auth/google/callback', [GoogleAuthController::class, 'callback'])
        ->name('auth.google.callback');
});

Route::middleware('auth')->group(function () {
    Route::get('confirm-password', [PasswordController::class, 'confirmForm'])
        ->name('password.confirm');

    Route::post('confirm-password', [PasswordController::class, 'confirm']);

    Route::post(
        'two-factor-authentication',
        [TwoFactorAuthenticationController::class, 'enable']
    )->name('two-factor.enable');

    Route::post(
        'confirmed-two-factor-authentication',
        [TwoFactorAuthenticationController::class, 'confirm']
    )->name('two-factor.confirm');

    Route::delete(
        'two-factor-authentication',
        [TwoFactorAuthenticationController::class, 'disable']
    )->name('two-factor.disable');

    Route::post(
        'two-factor-recovery-codes',
        [TwoFactorAuthenticationController::class, 'regenerateRecoveryCodes']
    )->name('two-factor.recovery-codes');

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});
