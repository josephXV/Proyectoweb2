<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\FincaController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    require __DIR__.'/etapas-productivas.php';

    Route::post('/logout', [AuthController::class, 'logout']);

    Route::middleware('permission:consultar')->group(function () {
        Route::get('/fincas', [FincaController::class, 'index']);
        Route::get('/fincas/{finca}', [FincaController::class, 'show']);
    });

    Route::middleware('permission:gestionar-estructura')->group(function () {
        Route::post('/fincas', [FincaController::class, 'store']);
        Route::match(['put', 'patch'], '/fincas/{finca}', [FincaController::class, 'update']);
        Route::delete('/fincas/{finca}', [FincaController::class, 'destroy']);
    });
});
