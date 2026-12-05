<?php

use App\Http\Controllers\Api\ReporteController;
use Illuminate\Support\Facades\Route;

// Reportes consolidados (RF-06). Solo lectura: basta el permiso consultar.
Route::middleware('permission:consultar')->prefix('reportes')->group(function (): void {
    Route::get('/areas', [ReporteController::class, 'areas'])->name('reportes.areas');
    Route::get('/produccion', [ReporteController::class, 'produccion'])->name('reportes.produccion');
    Route::get('/fincas/{finca}', [ReporteController::class, 'finca'])
        ->whereNumber('finca')->name('reportes.fincas.show');
});
