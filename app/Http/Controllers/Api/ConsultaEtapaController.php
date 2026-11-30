<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EtapaProductiva;
use App\Models\Seccion;
use App\Models\UnidadProductiva;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;

class ConsultaEtapaController extends Controller
{
    public function secciones(EtapaProductiva $etapaProductiva): Collection
    {
        return Seccion::query()
            ->whereHas('unidadesProductivas', fn (Builder $unidades): Builder => $unidades->enEtapa($etapaProductiva->id))
            ->with([
                'lote:id,finca_id,codigo,nombre',
                'unidadesProductivas' => function (Builder|HasMany $unidades) use ($etapaProductiva): void {
                    $unidades->enEtapa($etapaProductiva->id)->with('etapaActual.etapaProductiva')->orderBy('id');
                },
            ])
            ->orderBy('id')->get();
    }

    public function unidades(EtapaProductiva $etapaProductiva): Collection
    {
        return UnidadProductiva::query()->enEtapa($etapaProductiva->id)
            ->with(['seccion.lote.finca', 'etapaActual.etapaProductiva'])
            ->orderBy('id')->get();
    }

    /** Cuenta secciones distintas y suma únicamente las superficies coincidentes. */
    public function resumen(EtapaProductiva $etapaProductiva): JsonResponse
    {
        $resumen = UnidadProductiva::query()->enEtapa($etapaProductiva->id)
            ->selectRaw('COUNT(*) AS cantidad_unidades, COUNT(DISTINCT seccion_id) AS cantidad_secciones, COALESCE(SUM(area_sembrada), 0) AS area_sembrada')
            ->first();

        return response()->json([
            'etapa_productiva' => $etapaProductiva->only(['id', 'nombre', 'estado']),
            'cantidad_secciones' => (int) $resumen->cantidad_secciones,
            'cantidad_unidades' => (int) $resumen->cantidad_unidades,
            'area_sembrada' => $resumen->area_sembrada,
        ]);
    }
}
