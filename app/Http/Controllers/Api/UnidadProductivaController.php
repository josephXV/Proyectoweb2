<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\IndexUnidadProductivaRequest;
use App\Http\Requests\StoreUnidadProductivaRequest;
use App\Models\Seccion;
use App\Models\UnidadProductiva;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UnidadProductivaController extends Controller
{
    public function index(IndexUnidadProductivaRequest $request): Collection
    {
        $consulta = UnidadProductiva::query()->enProduccion()->with('seccion');

        if ($request->filled('seccion_id')) {
            $consulta->where('seccion_id', $request->integer('seccion_id'));
        }

        return $consulta->orderBy('id')->get();
    }

    public function show(UnidadProductiva $unidadProductiva): UnidadProductiva
    {
        return UnidadProductiva::query()->enProduccion()
            ->with('seccion.lote.finca')->findOrFail($unidadProductiva->id);
    }

    public function porSeccion(Seccion $seccion): Collection
    {
        return $seccion->unidadesProductivas()->enProduccion()->orderBy('id')->get();
    }

    /**
     * Guarda la siembra y marca su sección en uso en una sola transacción.
     */
    public function store(StoreUnidadProductivaRequest $request): JsonResponse
    {
        $datos = $request->validated();

        $unidad = DB::transaction(function () use ($datos): UnidadProductiva {
            // Comparte el bloqueo de la sección con la actualización de áreas.
            $seccion = Seccion::query()->lockForUpdate()->findOrFail($datos['seccion_id']);
            $lote = $seccion->lote;
            $finca = $lote?->finca;

            if ($seccion->estado_utilizacion === 'inactiva'
                || ! $lote || $lote->estado !== 'activo'
                || ! $finca || $finca->estado !== 'activa') {
                throw ValidationException::withMessages([
                    'seccion_id' => ['La sección, el lote y la finca deben estar activos para registrar una siembra.'],
                ]);
            }

            $ocupada = (int) round((float) $seccion->unidadesProductivas()->where('estado', 'activa')->sum('area_sembrada') * 100);
            $solicitada = (int) round((float) $datos['area_sembrada'] * 100);
            $sembrada = (int) round((float) ($seccion->area()->value('area_sembrada') ?? 0) * 100);

            if ($ocupada + $solicitada > $sembrada) {
                throw ValidationException::withMessages([
                    'area_sembrada' => ['La suma de las unidades activas no puede superar el área sembrada registrada en la sección.'],
                ]);
            }

            $unidad = $seccion->unidadesProductivas()->create($datos);
            $seccion->update(['estado_utilizacion' => 'en_uso']);

            return $unidad->refresh();
        }, 3);

        return response()->json($unidad, 201);
    }
}
