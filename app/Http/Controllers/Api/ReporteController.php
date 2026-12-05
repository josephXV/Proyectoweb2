<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReporteProduccionRequest;
use App\Models\Finca;
use App\Services\ReporteService;
use Illuminate\Http\JsonResponse;

class ReporteController extends Controller
{
    public function __construct(private readonly ReporteService $reportes) {}

    // Reporte consolidado de áreas de todas las fincas.
    public function areas(): JsonResponse
    {
        return response()->json(['data' => $this->reportes->areas()]);
    }

    // Reporte de producción por etapa vigente; admite ?finca_id=.
    public function produccion(ReporteProduccionRequest $request): JsonResponse
    {
        $fincaId = $request->filled('finca_id') ? $request->integer('finca_id') : null;

        return response()->json(['data' => $this->reportes->produccion($fincaId)]);
    }

    // Resumen productivo de una finca.
    public function finca(Finca $finca): JsonResponse
    {
        return response()->json(['data' => $this->reportes->resumenFinca($finca)]);
    }
}
