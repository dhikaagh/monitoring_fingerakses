<?php

use App\Http\Controllers\FingerAccessController;
use Illuminate\Support\Facades\Route;

Route::get('/', [FingerAccessController::class, 'index'])->name('finger-access.index');
Route::get('/finger-access/data', [FingerAccessController::class, 'data'])->name('finger-access.data');
Route::get('/finger-access/stream', [FingerAccessController::class, 'stream'])->name('finger-access.stream');
Route::get('/finger-access/export', [FingerAccessController::class, 'export'])->name('finger-access.export');
