<?php

use App\Http\Controllers\Api\EtapaProductivaController;
use Illuminate\Support\Facades\Route;

Route::middleware('permission:consultar')->group(function (): void {
    Route::get('/etapas-productivas', [EtapaProductivaController::class, 'index'])->name('etapas-productivas.index');
    Route::get('/etapas-productivas/{etapaProductiva}', [EtapaProductivaController::class, 'show'])
        ->whereNumber('etapaProductiva')
        ->name('etapas-productivas.show');
});

Route::middleware('permission:gestionar-produccion')->group(function (): void {
    Route::post('/etapas-productivas', [EtapaProductivaController::class, 'store'])->name('etapas-productivas.store');
    Route::match(['put', 'patch'], '/etapas-productivas/{etapaProductiva}', [EtapaProductivaController::class, 'update'])
        ->whereNumber('etapaProductiva')
        ->name('etapas-productivas.update');
});
