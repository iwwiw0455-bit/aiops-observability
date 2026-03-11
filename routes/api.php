<?php

use App\Http\Controllers\Api\MetricsController;
use App\Http\Controllers\Api\TestController;
use Illuminate\Support\Facades\Route;

Route::get('/normal', [TestController::class, 'normal'])->name('api.normal');
Route::get('/slow', [TestController::class, 'slow'])->name('api.slow');
Route::get('/error', [TestController::class, 'error'])->name('api.error');
Route::get('/random', [TestController::class, 'random'])->name('api.random');
Route::get('/db', [TestController::class, 'db'])->name('api.db');
Route::post('/validate', [TestController::class, 'validatePayload'])->name('api.validate');

Route::get('/metrics', [MetricsController::class, 'index'])->name('metrics');