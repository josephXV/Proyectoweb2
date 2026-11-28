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
    /**
     * GET /api/secciones
     * Filtros opcionales: ?lote_id=1&estado_utilizacion=disponible
     */
    public function index(Request $request)
    {
        $request->validate([
            'lote_id' => ['sometimes', 'integer'],
            'estado_utilizacion' => ['sometimes', 'in:disponible,en_uso,inactiva'],
        ]);

        return Seccion::query()
            ->when($request->filled('lote_id'), fn ($q) => $q->where('lote_id', $request->integer('lote_id')))
            ->when($request->filled('estado_utilizacion'), fn ($q) => $q->where('estado_utilizacion', $request->input('estado_utilizacion')))
            ->orderBy('id')
            ->get();
    }

    /**
     * GET /api/lotes/{lote}/secciones
     */
    public function porLote(Lote $lote)
    {
        return $lote->secciones()->orderBy('id')->get();
    }

    /**
     * POST /api/secciones
     */
    public function store(Request $request)
    {
        $request->validate([
            'lote_id' => ['required', 'integer', Rule::exists('lotes', 'id')->whereNull('deleted_at')],
        ]);

        $lote = Lote::findOrFail($request->integer('lote_id'));

        if ($lote->estado !== 'activo') {
            throw ValidationException::withMessages([
                'lote_id' => ['No se pueden registrar secciones en un lote inactivo.'],
            ]);
        }

        $datos = $request->validate($this->reglas($lote));
        $this->validarArea($lote, (float) $datos['area_total']);

        $datos['lote_id'] = $lote->id;
        $datos['fecha_registro'] = now()->toDateString();

        return response()->json(Seccion::create($datos)->fresh(), 201);
    }

    /**
     * GET /api/secciones/{seccion}
     */
    public function show(Seccion $seccion)
    {
        return $seccion->load('lote:id,finca_id,codigo,nombre');
    }

    /**
     * PUT/PATCH /api/secciones/{seccion}
     * El lote de una sección no se cambia desde aquí.
     */
    public function update(Request $request, Seccion $seccion)
    {
        return DB::transaction(function () use ($request, $seccion): Seccion {
            $seccion = Seccion::query()->lockForUpdate()->findOrFail($seccion->id);
            $datos = $request->validate($this->reglas($seccion->lote, $seccion));

            if (array_key_exists('area_total', $datos)) {
                $this->validarArea($seccion->lote, (float) $datos['area_total'], $seccion);
                $sembrada = (float) $seccion->unidadesProductivas()->where('estado', 'activa')->sum('area_sembrada');
                if ((int) round((float) $datos['area_total'] * 100) < (int) round($sembrada * 100)) {
                    throw ValidationException::withMessages([
                        'area_total' => ['El área de la sección no puede ser menor que la de sus unidades sembradas activas.'],
                    ]);
                }
            }

            if (isset($datos['estado_utilizacion']) && $datos['estado_utilizacion'] !== 'en_uso'
                && $seccion->unidadesProductivas()->where('estado', 'activa')->exists()) {
                throw ValidationException::withMessages([
                    'estado_utilizacion' => ['Una sección con unidades sembradas activas debe permanecer en uso.'],
                ]);
            }

            $seccion->update($datos);

            return $seccion;
        }, 3);
    }

    /**
     * DELETE /api/secciones/{seccion}
     * Borrado lógico: se marca inactiva y se aplica SoftDeletes.
     */
    public function destroy(Seccion $seccion)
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

    private function reglas(Lote $lote, ?Seccion $seccion = null): array
    {
        $requerido = $seccion ? 'sometimes' : 'required';

        return [
            'codigo' => [
                $requerido, 'string', 'max:20',
                Rule::unique('secciones')->where('lote_id', $lote->id)->ignore($seccion),
            ],
            'nombre' => [$requerido, 'string', 'max:100'],
            'area_total' => [$requerido, 'numeric', 'gt:0', 'max:99999999'],
            'estado_utilizacion' => ['sometimes', 'in:disponible,en_uso,inactiva'],
        ];
    }

    /**
     * La suma de las áreas de las secciones no puede superar el área total del lote.
     */
    private function validarArea(Lote $lote, float $area, ?Seccion $seccion = null): void
    {
        $ocupada = (float) $lote->secciones()
            ->when($seccion, fn ($q) => $q->whereKeyNot($seccion->id))
            ->sum('area_total');

        $disponible = round($lote->area_total - $ocupada, 2);

        if ($area > $disponible) {
            throw ValidationException::withMessages([
                'area_total' => ["El área supera la disponible en el lote ({$disponible} ha de {$lote->area_total} ha)."],
            ]);
        }
    }
}
