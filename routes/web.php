<?php

declare(strict_types=1);

use App\Http\Controllers\ApexGridController;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

// Akses Hub Utama & API
Route::get('/', [ApexGridController::class, 'index'])->name('apexgrid.hub');
Route::get('/api/races/{race}/telemetry', [ApexGridController::class, 'telemetryCompare'])
    ->name('apexgrid.telemetry');

// Akses Autentikasi Guest
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login/demo', [AuthController::class, 'demoLogin'])->name('login.demo');
});

// Logout (Hanya User Terautentikasi)
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Akses Player (Registered User)
Route::middleware(['auth'])->group(function () {
    Route::post('/races/{race}/predictions', [ApexGridController::class, 'storePrediction'])
        ->name('apexgrid.predictions.store');

    Route::post('/leagues', [ApexGridController::class, 'createLeague'])
        ->name('apexgrid.leagues.create');

    Route::post('/leagues/join', [ApexGridController::class, 'joinLeague'])
        ->name('apexgrid.leagues.join');
});

// Akses System / Admin
Route::middleware(['auth', 'can:admin-apexgrid'])->group(function () {
    Route::post('/admin/races/{race}/recalculate', [ApexGridController::class, 'triggerPointCalculation'])
        ->name('apexgrid.admin.recalculate');
});
