<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\FincaController;
use App\Http\Controllers\Api\LoteController;
use App\Http\Controllers\Api\SeccionController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    require __DIR__.'/etapas-productivas.php';
    require __DIR__.'/unidades-productivas.php';

    Route::post('/logout', [AuthController::class, 'logout']);

    Route::middleware('permission:consultar')->group(function () {
        Route::get('/fincas', [FincaController::class, 'index']);
        Route::get('/fincas/{finca}', [FincaController::class, 'show']);

        // Lotes (RF-02)
        Route::get('/lotes', [LoteController::class, 'index']);
        Route::get('/lotes/{lote}', [LoteController::class, 'show']);
        Route::get('/lotes/{lote}/secciones', [LoteController::class, 'secciones']);

        // Secciones (RF-03)
        Route::get('/secciones', [SeccionController::class, 'index']);
        Route::get('/secciones/{seccion}', [SeccionController::class, 'show']);
    });

    Route::middleware('permission:gestionar-estructura')->group(function () {
        Route::post('/fincas', [FincaController::class, 'store']);
        Route::match(['put', 'patch'], '/fincas/{finca}', [FincaController::class, 'update']);
        Route::delete('/fincas/{finca}', [FincaController::class, 'destroy']);

        // Lotes (RF-02)
        Route::post('/fincas/{finca}/lotes', [LoteController::class, 'store']);
        Route::match(['put', 'patch'], '/lotes/{lote}', [LoteController::class, 'update']);
        Route::delete('/lotes/{lote}', [LoteController::class, 'destroy']);

        // Secciones (RF-03)
        Route::post('/secciones', [SeccionController::class, 'store']);
        Route::match(['put', 'patch'], '/secciones/{seccion}', [SeccionController::class, 'update']);
        Route::delete('/secciones/{seccion}', [SeccionController::class, 'destroy']);
    });
});
