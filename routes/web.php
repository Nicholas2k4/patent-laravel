<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\PatentController;
use App\Http\Controllers\PatentDraftController;
use App\Http\Controllers\PatentLlmDraftController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/patents-llm');

Route::get('/patent', [PatentController::class, 'create'])->name('patent.create');
Route::post('/patent/generate', [PatentController::class, 'generate'])->name('patent.generate');

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::post('logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('patents',                      [PatentDraftController::class, 'index'])->name('patents.index');
    Route::get('patents/create',               [PatentDraftController::class, 'create'])->name('patents.create');
    Route::post('patents',                     [PatentDraftController::class, 'store'])->name('patents.store');
    Route::get('patents/{patent}',             [PatentDraftController::class, 'show'])->name('patents.show');
    Route::put('patents/{patent}',             [PatentDraftController::class, 'update'])->name('patents.update');
    Route::post('patents/{patent}/retry',      [PatentDraftController::class, 'retry'])->name('patents.retry');
    Route::match(['get', 'post', 'put'], 'patents/{patent}/download', [PatentDraftController::class, 'download'])->name('patents.download');

    Route::get('patents-llm',                      [PatentLlmDraftController::class, 'index'])->name('patents-llm.index');
    Route::get('patents-llm/create',               [PatentLlmDraftController::class, 'create'])->name('patents-llm.create');
    Route::post('patents-llm',                     [PatentLlmDraftController::class, 'store'])->name('patents-llm.store');
    Route::get('patents-llm/{patent}',             [PatentLlmDraftController::class, 'show'])->name('patents-llm.show');
    Route::put('patents-llm/{patent}',             [PatentLlmDraftController::class, 'update'])->name('patents-llm.update');
    Route::post('patents-llm/{patent}/retry',      [PatentLlmDraftController::class, 'retry'])->name('patents-llm.retry');
    Route::post('patents-llm/{patent}/resume-figures', [PatentLlmDraftController::class, 'resumeFigures'])->name('patents-llm.resume-figures');
    Route::match(['get', 'post', 'put'], 'patents-llm/{patent}/download', [PatentLlmDraftController::class, 'download'])->name('patents-llm.download');
});
