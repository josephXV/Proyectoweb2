<?php

use App\Http\Controllers\Api\ReporteController;
use Illuminate\Support\Facades\Route;

// Reportes y consultas consolidadas (RF-06). Solo lectura: basta el permiso consultar.
Route::middleware('permission:consultar')->group(function (): void {
    Route::get('/fincas/{finca}/resumen', [ReporteController::class, 'resumenFinca'])
        ->whereNumber('finca')->name('fincas.resumen');

    Route::prefix('reportes')->name('reportes.')->group(function (): void {
        Route::get('/areas-por-finca', [ReporteController::class, 'areasPorFinca'])->name('areas-por-finca');
        Route::get('/areas-por-lote', [ReporteController::class, 'areasPorLote'])->name('areas-por-lote');
        Route::get('/areas-por-seccion', [ReporteController::class, 'areasPorSeccion'])->name('areas-por-seccion');
        Route::get('/totales-areas', [ReporteController::class, 'totalesAreas'])->name('totales-areas');
        Route::get('/produccion-por-etapa', [ReporteController::class, 'produccionPorEtapa'])->name('produccion-por-etapa');
    });
});
