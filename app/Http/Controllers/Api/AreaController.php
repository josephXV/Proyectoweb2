<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateAreaRequest;
use App\Models\Area;
use App\Models\Finca;
use App\Models\Lote;
use App\Models\Seccion;
use App\Services\AreaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;

class AreaController extends Controller
{
    private const CONDICIONES = [
        'sin-preparar' => 'area_sin_preparar',
        'preparada' => 'area_preparada',
        'sembrada' => 'area_sembrada',
        'disponible' => 'area_disponible',
    ];

    // Registrar o actualizar la distribución de áreas.
    public function update(
        UpdateAreaRequest $request,
        Seccion $seccion,
        AreaService $service
    ): JsonResponse {
        $this->asegurarPadresNoEliminados($seccion);

        $area = $service->actualizar(
            $seccion,
            $request->validated()
        );

        $seccion->refresh();
        $seccion->setRelation('area', $area);

        return response()->json([
            'message' => 'Distribución de áreas actualizada correctamente.',
            'data' => $this->distribucion($seccion),
        ], 200);
    }

    // Consultar la distribución completa de una sección.
    public function show(Seccion $seccion): JsonResponse
    {
        $this->asegurarPadresNoEliminados($seccion);
        $seccion->load('area');

        return response()->json([
            'data' => $this->distribucion($seccion),
        ], 200);
    }

    // Consultar el área sin preparar.
    public function sinPreparar(Seccion $seccion): JsonResponse
    {
        return $this->consultarArea($seccion, 'sin-preparar');
    }

    // Consultar el área preparada.
    public function preparada(Seccion $seccion): JsonResponse
    {
        return $this->consultarArea($seccion, 'preparada');
    }

    // Consultar el área sembrada.
    public function sembrada(Seccion $seccion): JsonResponse
    {
        return $this->consultarArea($seccion, 'sembrada');
    }

    // Consultar el área disponible.
    public function disponible(Seccion $seccion): JsonResponse
    {
        return $this->consultarArea($seccion, 'disponible');
    }

    // Consultar el resumen de áreas de un lote.
    public function porLote(Lote $lote): JsonResponse
    {
        abort_unless($lote->finca()->exists(), 404);

        $secciones = $lote->secciones()
            ->with('area')
            ->get();

        return response()->json([
            'data' => [
                'lote_id' => $lote->id,
                'nombre' => $lote->nombre,
                'area_total_lote' => (float) $lote->area_total,
                ...$this->resumen($secciones),
            ],
        ], 200);
    }

    // Consultar el resumen de áreas de una finca.
    public function porFinca(Finca $finca): JsonResponse
    {
        $finca->load('lotes.secciones.area');

        $secciones = $finca->lotes->flatMap(
            fn (Lote $lote) => $lote->secciones
        );

        return response()->json([
            'data' => [
                'finca_id' => $finca->id,
                'nombre' => $finca->nombre,
                'area_total_finca' => (float) $finca->area_total,
                ...$this->resumen($secciones),
            ],
        ], 200);
    }

    // Consultar secciones por condición productiva.
    public function porCondicion(string $condicion): JsonResponse
    {
        if (! isset(self::CONDICIONES[$condicion])) {
            return response()->json([
                'message' => 'Condición productiva no válida.',
                'condiciones_validas' => array_keys(self::CONDICIONES),
            ], 422);
        }

        $campo = self::CONDICIONES[$condicion];

        $secciones = Seccion::query()
            ->whereHas('lote.finca')
            ->whereHas('area', function ($query) use ($campo) {
                $query->where($campo, '>', 0);
            })
            ->with('area')
            ->get();

        return response()->json([
            'condicion' => $condicion,
            'total_secciones' => $secciones->count(),
            'data' => $secciones->map(
                fn (Seccion $seccion) => [
                    ...$this->distribucion($seccion),
                    'area_condicion' => (float) $seccion->area->{$campo},
                ]
            )->values(),
        ], 200);
    }

    // Métodos auxiliares.

    private function valores(?Area $area): array
    {
        $valores = [];

        foreach (AreaService::CAMPOS as $campo) {
            $valores[$campo] = (float) ($area?->{$campo} ?? 0);
        }

        return $valores;
    }

    private function distribucion(Seccion $seccion): array
    {
        $valores = $this->valores($seccion->area);

        $totalDistribuido = round(array_sum($valores), 2);

        return [
            'seccion_id' => $seccion->id,
            'codigo' => $seccion->codigo,
            'nombre' => $seccion->nombre,
            'area_total' => (float) $seccion->area_total,
            ...$valores,
            'total_distribuido' => $totalDistribuido,
            'area_sin_clasificar' => round(
                $seccion->area_total - $totalDistribuido,
                2
            ),
            'distribucion_registrada' => $seccion->area !== null,
            'unidad_medida' => 'hectareas',
        ];
    }

    private function consultarArea(
        Seccion $seccion,
        string $condicion
    ): JsonResponse {
        $this->asegurarPadresNoEliminados($seccion);
        $seccion->load('area');

        $campo = self::CONDICIONES[$condicion];

        return response()->json([
            'data' => [
                'seccion_id' => $seccion->id,
                'condicion' => $condicion,
                'area_total' => (float) $seccion->area_total,
                $campo => (float) ($seccion->area?->{$campo} ?? 0),
                'distribucion_registrada' => $seccion->area !== null,
                'unidad_medida' => 'hectareas',
            ],
        ], 200);
    }

    private function asegurarPadresNoEliminados(Seccion $seccion): void
    {
        abort_unless(
            $seccion->lote()->whereHas('finca')->exists(),
            404
        );
    }

    private function resumen(Collection $secciones): array
    {
        $totales = array_fill_keys(AreaService::CAMPOS, 0);

        foreach ($secciones as $seccion) {
            foreach ($this->valores($seccion->area) as $campo => $valor) {
                $totales[$campo] += (int) round($valor * 100);
            }
        }

        $totales = array_map(
            fn ($valor) => $valor / 100,
            $totales
        );

        $areaTotalSecciones = round(
            $secciones->sum('area_total'),
            2
        );

        $totalDistribuido = round(
            array_sum($totales),
            2
        );

        return [
            'total_secciones' => $secciones->count(),
            'secciones_con_distribucion' => $secciones
                ->filter(fn (Seccion $seccion) => $seccion->area !== null)
                ->count(),
            'area_total_secciones' => $areaTotalSecciones,
            ...$totales,
            'total_distribuido' => $totalDistribuido,
            'area_sin_clasificar' => round(
                $areaTotalSecciones - $totalDistribuido,
                2
            ),
            'unidad_medida' => 'hectareas',
        ];
    }
}
