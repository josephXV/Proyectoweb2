<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Finca;
use App\Models\Lote;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LoteController extends Controller
{
    /**
     * GET /api/lotes
     * Filtros opcionales: ?finca_id=1&estado=activo
     */
    public function index(Request $request)
    {
        $request->validate([
            'finca_id' => ['sometimes', 'integer'],
            'estado' => ['sometimes', 'in:activo,inactivo'],
        ]);

        return Lote::query()
            ->when($request->filled('finca_id'), fn ($q) => $q->where('finca_id', $request->integer('finca_id')))
            ->when($request->filled('estado'), fn ($q) => $q->where('estado', $request->input('estado')))
            ->orderBy('id')
            ->get();
    }

    /**
     * POST /api/fincas/{finca}/lotes
     */
    public function store(Request $request, Finca $finca)
    {
        if ($finca->estado !== 'activa') {
            throw ValidationException::withMessages([
                'finca' => ['No se pueden registrar lotes en una finca inactiva.'],
            ]);
        }

        $datos = $request->validate($this->reglas($finca));
        $this->validarArea($finca, (float) $datos['area_total']);

        $lote = $finca->lotes()->create($datos);

        return response()->json($lote->fresh(), 201);
    }

    /**
     * GET /api/lotes/{lote}
     */
    public function show(Lote $lote)
    {
        return $lote->load('finca:id,codigo,nombre');
    }

    /**
     * PUT/PATCH /api/lotes/{lote}
     */
    public function update(Request $request, Lote $lote)
    {
        $datos = $request->validate($this->reglas($lote->finca, $lote));

        if (array_key_exists('area_total', $datos)) {
            $area = (float) $datos['area_total'];
            $this->validarArea($lote->finca, $area, $lote);

            $areaSecciones = (float) $lote->secciones()->sum('area_total');
            if ($area < $areaSecciones) {
                throw ValidationException::withMessages([
                    'area_total' => ["El área del lote no puede ser menor que la suma de sus secciones ({$areaSecciones} ha)."],
                ]);
            }
        }

        $lote->update($datos);

        return $lote;
    }

    /**
     * DELETE /api/lotes/{lote}
     * Borrado lógico: se marca inactivo y se aplica SoftDeletes.
     */
    public function destroy(Lote $lote)
    {
        if ($lote->secciones()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar un lote que tiene secciones registradas. Elimine primero sus secciones.',
            ], 409);
        }

        $lote->update(['estado' => 'inactivo']);
        $lote->delete();

        return response()->json(['message' => 'Lote eliminado']);
    }

    private function reglas(Finca $finca, ?Lote $lote = null): array
    {
        $requerido = $lote ? 'sometimes' : 'required';

        return [
            'codigo' => [
                $requerido, 'string', 'max:20',
                Rule::unique('lotes')->where('finca_id', $finca->id)->ignore($lote),
            ],
            'nombre' => [$requerido, 'string', 'max:100'],
            'area_total' => [$requerido, 'numeric', 'gt:0', 'max:99999999'],
            'estado' => ['sometimes', 'in:activo,inactivo'],
        ];
    }

    /**
     * La suma de las áreas de los lotes no puede superar el área total de la finca.
     */
    private function validarArea(Finca $finca, float $area, ?Lote $lote = null): void
    {
        $ocupada = (float) $finca->lotes()
            ->when($lote, fn ($q) => $q->whereKeyNot($lote->id))
            ->sum('area_total');

        $disponible = round($finca->area_total - $ocupada, 2);

        if ($area > $disponible) {
            throw ValidationException::withMessages([
                'area_total' => ["El área supera la disponible en la finca ({$disponible} ha de {$finca->area_total} ha)."],
            ]);
        }
    }
}
