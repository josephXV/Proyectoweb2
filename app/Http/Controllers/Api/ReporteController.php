<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReporteFiltroRequest;
use App\Models\Finca;
use App\Services\ReporteService;
use Illuminate\Http\JsonResponse;

/**
 * Reportes y consultas consolidadas (RF-06). Los cálculos están en
 * ReporteService; aquí solo se leen los filtros y se arma la respuesta.
 */
class ReporteController extends Controller
{
    public function __construct(private readonly ReporteService $reportes) {}

    // Resumen general (productivo) de una finca.
    public function resumenFinca(Finca $finca): JsonResponse
    {
        return $this->responder($this->reportes->resumenFinca($finca));
    }

    // Distribución de áreas consolidada por finca.
    public function areasPorFinca(): JsonResponse
    {
        return $this->responder($this->reportes->areasPorFinca());
    }

    // Distribución de áreas por lote; admite ?finca_id=.
    public function areasPorLote(ReporteFiltroRequest $request): JsonResponse
    {
        return $this->responder($this->reportes->areasPorLote($request->fincaId()));
    }

    // Distribución de áreas por sección; admite ?finca_id= y ?lote_id=.
    public function areasPorSeccion(ReporteFiltroRequest $request): JsonResponse
    {
        return $this->responder($this->reportes->areasPorSeccion($request->fincaId(), $request->loteId()));
    }

    // Totales de hectáreas preparadas, sembradas, pendientes y disponibles.
    public function totalesAreas(ReporteFiltroRequest $request): JsonResponse
    {
        return $this->responder($this->reportes->totalesAreas($request->fincaId(), $request->loteId()));
    }

    // Secciones, unidades y área sembrada por etapa productiva.
    public function produccionPorEtapa(ReporteFiltroRequest $request): JsonResponse
    {
        return $this->responder($this->reportes->produccionPorEtapa($request->fincaId(), $request->loteId()));
    }

    private function responder(array $datos): JsonResponse
    {
        return response()->json(['data' => $datos]);
    }
}
