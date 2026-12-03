<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CambiarEtapaRequest;
use App\Models\EtapaProductiva;
use App\Models\HistorialEtapa;
use App\Models\Seccion;
use App\Models\UnidadProductiva;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class HistorialEtapaController extends Controller
{
    /**
     * Cierra la etapa vigente y abre la siguiente sin sustituir el historial.
     * Si falla una escritura, la transacción conserva la etapa anterior activa.
     */
    public function cambiar(CambiarEtapaRequest $request, UnidadProductiva $unidadProductiva): JsonResponse
    {
        $datos = $request->validated();

        $registro = DB::transaction(function () use ($datos, $unidadProductiva): HistorialEtapa {
            $unidad = UnidadProductiva::query()->lockForUpdate()->findOrFail($unidadProductiva->id);

            if (! UnidadProductiva::query()->enProduccion()->whereKey($unidad->id)->exists()) {
                throw ValidationException::withMessages([
                    'unidad_productiva_id' => ['La unidad debe estar activa y tener superficie sembrada en una estructura activa.'],
                ]);
            }

            $etapa = EtapaProductiva::query()->lockForUpdate()->findOrFail($datos['etapa_productiva_id']);

            if ($etapa->estado !== 'activa') {
                throw ValidationException::withMessages([
                    'etapa_productiva_id' => ['No se puede asignar una etapa inactiva.'],
                ]);
            }

            if ($datos['fecha_inicio'] < $unidad->fecha_siembra->format('Y-m-d')) {
                throw ValidationException::withMessages([
                    'fecha_inicio' => ['El inicio no puede ser anterior a la fecha de siembra.'],
                ]);
            }

            $actual = $unidad->etapaActual()->lockForUpdate()->first();

            if ($actual && $actual->etapa_productiva_id === $etapa->id) {
                throw new ConflictHttpException('La unidad ya se encuentra en esa etapa.');
            }

            if ($actual && $datos['fecha_inicio'] < $actual->fecha_inicio->format('Y-m-d')) {
                throw ValidationException::withMessages([
                    'fecha_inicio' => ['El cambio no puede ser anterior al inicio de la etapa actual.'],
                ]);
            }

            if ($actual) {
                $actual->update(['fecha_fin' => $datos['fecha_inicio'], 'estado' => 'finalizada']);
            }

            return $unidad->historialEtapas()->create([
                'etapa_productiva_id' => $etapa->id,
                'fecha_inicio' => $datos['fecha_inicio'],
                'observaciones' => $datos['observaciones'] ?? null,
            ])->fresh('etapaProductiva');
        }, 3);

        return response()->json($registro);
    }

    public function actual(UnidadProductiva $unidadProductiva): HistorialEtapa
    {
        UnidadProductiva::query()->enProduccion()->findOrFail($unidadProductiva->id);

        return $unidadProductiva->etapaActual()->with('etapaProductiva')->firstOrFail();
    }

    /** El historial sigue disponible para consultar unidades que ya no producen. */
    public function historial(UnidadProductiva $unidadProductiva): Collection
    {
        return $unidadProductiva->historialEtapas()->with('etapaProductiva')
            ->orderBy('fecha_inicio')->orderBy('id')->get();
    }

    public function actualesPorSeccion(Seccion $seccion): Collection
    {
        return $seccion->unidadesProductivas()->enProduccion()
            ->whereHas('etapaActual')->with('etapaActual.etapaProductiva')->orderBy('id')->get();
    }

    public function historialPorSeccion(Seccion $seccion): Collection
    {
        return HistorialEtapa::query()
            ->whereHas('unidadProductiva', fn (Builder $query): Builder => $query->where('seccion_id', $seccion->id))
            ->with(['etapaProductiva', 'unidadProductiva'])
            ->orderBy('fecha_inicio')->orderBy('id')->get();
    }
}
