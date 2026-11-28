<?php

use App\Http\Controllers\Api\UnidadProductivaController;
use Illuminate\Support\Facades\Route;

Route::middleware('permission:consultar')->group(function (): void {
    Route::get('/unidades-productivas', [UnidadProductivaController::class, 'index'])->name('unidades-productivas.index');
    Route::get('/unidades-productivas/{unidadProductiva}', [UnidadProductivaController::class, 'show'])
        ->whereNumber('unidadProductiva')->name('unidades-productivas.show');
    Route::get('/secciones/{seccion}/unidades-productivas', [UnidadProductivaController::class, 'porSeccion'])
        ->whereNumber('seccion')->name('secciones.unidades-productivas.index');
});

Route::post('/unidades-productivas', [UnidadProductivaController::class, 'store'])
    ->middleware('permission:gestionar-produccion')->name('unidades-productivas.store');
