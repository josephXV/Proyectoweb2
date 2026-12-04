<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Lote;
use App\Models\Seccion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SeccionController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'lote_id' => ['sometimes', 'integer'],
            'estado_utilizacion' => ['sometimes', 'in:sin_uso,en_uso,inactiva'],
        ]);

        return Seccion::query()->whereHas('lote.finca')
            ->when($request->filled('lote_id'), fn ($q) => $q->where('lote_id', $request->integer('lote_id')))
            ->when($request->filled('estado_utilizacion'), fn ($q) => $q->where('estado_utilizacion', $request->input('estado_utilizacion')))
            ->orderBy('id')
            ->get();
    }

    public function store(Request $request)
    {
        $datos = $request->validate([
            'lote_id' => [
                'required', 'integer',
                Rule::exists('lotes', 'id')->whereNull('deleted_at'),
            ],
            ...$this->reglas($request->integer('lote_id')),
        ]);

        $lote = Lote::query()->whereHas('finca')->findOrFail($datos['lote_id']);
        unset($datos['lote_id']);

        $this->validarAreaEnLote($lote, (float) $datos['area_total']);

        $datos['fecha_registro'] = now()->toDateString();

        $seccion = $lote->secciones()->create($datos);

        return response()->json($seccion->fresh(), 201);
    }

    public function show(Seccion $seccion)
    {
        abort_unless($seccion->lote()->whereHas('finca')->exists(), 404);

        return $seccion->load('lote');
    }

    public function update(Request $request, Seccion $seccion)
    {
        return DB::transaction(function () use ($request, $seccion): Seccion {
            $seccion = Seccion::query()->lockForUpdate()->findOrFail($seccion->id);
            $lote = $seccion->lote()->whereHas('finca')->firstOrFail();
            $datos = $request->validate($this->reglas($seccion->lote_id, $seccion));
            $unidadesActivas = $seccion->unidadesProductivas()->where('estado', 'activa');

            if (array_key_exists('area_total', $datos)) {
                $this->validarAreaEnLote($lote, (float) $datos['area_total'], $seccion);
                $sembrada = (int) round((float) $unidadesActivas->sum('area_sembrada') * 100);
                $total = (int) round((float) $datos['area_total'] * 100);

                if ($total < $sembrada) {
                    throw ValidationException::withMessages([
                        'area_total' => ['El área de la sección no puede ser menor que la de sus unidades sembradas activas.'],
                    ]);
                }

                $distribuida = $seccion->areaDistribuida();

                if ($total < (int) round($distribuida * 100)) {
                    throw ValidationException::withMessages([
                        'area_total' => ["El área de la sección no puede ser menor que la superficie ya distribuida ($distribuida ha)."],
                    ]);
                }
            }

            if (isset($datos['estado_utilizacion']) && $datos['estado_utilizacion'] !== 'en_uso'
                && $unidadesActivas->exists()) {
                throw ValidationException::withMessages([
                    'estado_utilizacion' => ['Una sección con unidades sembradas activas debe permanecer en uso.'],
                ]);
            }

            $seccion->update($datos);

            return $seccion->fresh();
        }, 3);
    }

    public function destroy(Seccion $seccion): JsonResponse
    {
        return DB::transaction(function () use ($seccion): JsonResponse {
            $seccion = Seccion::query()->lockForUpdate()->findOrFail($seccion->id);

            if ($seccion->unidadesProductivas()->where('estado', 'activa')->exists()) {
                return response()->json([
                    'message' => 'No se puede eliminar una sección con unidades sembradas activas.',
                ], 409);
            }

            $seccion->update(['estado_utilizacion' => 'inactiva']);
            $seccion->delete();

            return response()->json(['message' => 'Sección eliminada']);
        }, 3);
    }

    private function reglas(int $loteId, ?Seccion $seccion = null): array
    {
        $requerido = $seccion ? 'sometimes' : 'required';

        $reglas = [
            'codigo' => [
                $requerido, 'string', 'max:20',
                Rule::unique('secciones')->where('lote_id', $loteId)->ignore($seccion),
            ],
            'nombre' => [$requerido, 'string', 'max:100'],
            'area_total' => [$requerido, 'numeric', 'decimal:0,2', 'gt:0', 'max:99999999'],
            'estado_utilizacion' => ['sometimes', 'in:sin_uso,en_uso,inactiva'],
            'fecha_registro' => ['prohibited'],
        ];

        // Una sección no se cambia de lote: se elimina y se registra en el otro.
        if ($seccion) {
            $reglas['lote_id'] = ['prohibited'];
        }

        return $reglas;
    }

    /**
     * La suma de las áreas de las secciones no puede superar el área del lote.
     */
    private function validarAreaEnLote(Lote $lote, float $area, ?Seccion $excluir = null): void
    {
        $ocupada = (float) $lote->secciones()
            ->when($excluir, fn ($q) => $q->whereKeyNot($excluir->id))
            ->sum('area_total');

        $disponible = round((float) $lote->area_total - $ocupada, 2);

        if (round($area, 2) > $disponible) {
            throw ValidationException::withMessages([
                'area_total' => ["El área supera el espacio disponible en el lote ($disponible ha)."],
            ]);
        }
    }
}
