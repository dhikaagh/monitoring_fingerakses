<?php

use App\Http\Controllers\FingerAccessController;
use App\Http\Controllers\LoginController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/', [FingerAccessController::class, 'index'])->name('finger-access.index');
    Route::post('/finger-access', [FingerAccessController::class, 'store'])->name('finger-access.store');
    Route::get('/finger-access/data', [FingerAccessController::class, 'data'])->name('finger-access.data');
    Route::get('/finger-access/stream', [FingerAccessController::class, 'stream'])->name('finger-access.stream');
    Route::get('/finger-access/export', [FingerAccessController::class, 'export'])->name('finger-access.export');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
});
