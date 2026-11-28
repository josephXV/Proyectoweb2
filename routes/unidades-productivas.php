<?php

use App\Http\Controllers\Api\HistorialEtapaController;
use App\Http\Controllers\Api\UnidadProductivaController;
use Illuminate\Support\Facades\Route;

Route::middleware('permission:consultar')->group(function (): void {
    Route::get('/unidades-productivas/{unidadProductiva}/etapa', [HistorialEtapaController::class, 'actual'])
        ->whereNumber('unidadProductiva')->name('unidades-productivas.etapa.show');
    Route::get('/unidades-productivas/{unidadProductiva}/historial', [HistorialEtapaController::class, 'historial'])
        ->whereNumber('unidadProductiva')->name('unidades-productivas.historial.index');
    Route::get('/secciones/{seccion}/etapas-actuales', [HistorialEtapaController::class, 'actualesPorSeccion'])
        ->whereNumber('seccion')->name('secciones.etapas-actuales.index');
    Route::get('/secciones/{seccion}/historial-etapas', [HistorialEtapaController::class, 'historialPorSeccion'])
        ->whereNumber('seccion')->name('secciones.historial-etapas.index');
    Route::get('/unidades-productivas', [UnidadProductivaController::class, 'index'])->name('unidades-productivas.index');
    Route::get('/unidades-productivas/{unidadProductiva}', [UnidadProductivaController::class, 'show'])
        ->whereNumber('unidadProductiva')->name('unidades-productivas.show');
    Route::get('/secciones/{seccion}/unidades-productivas', [UnidadProductivaController::class, 'porSeccion'])
        ->whereNumber('seccion')->name('secciones.unidades-productivas.index');
});

Route::post('/unidades-productivas', [UnidadProductivaController::class, 'store'])
    ->middleware('permission:gestionar-produccion')->name('unidades-productivas.store');

Route::patch('/unidades-productivas/{unidadProductiva}/etapa', [HistorialEtapaController::class, 'cambiar'])
    ->middleware('permission:gestionar-produccion')->whereNumber('unidadProductiva')
    ->name('unidades-productivas.etapa.update');
