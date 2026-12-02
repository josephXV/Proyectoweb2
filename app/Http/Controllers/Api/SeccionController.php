<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Lote;
use App\Models\Seccion;
use Illuminate\Http\Request;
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

        return Seccion::query()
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

        $lote = Lote::findOrFail($datos['lote_id']);
        unset($datos['lote_id']);

        $this->validarAreaEnLote($lote, (float) $datos['area_total']);

        $datos['fecha_registro'] = now()->toDateString();

        $seccion = $lote->secciones()->create($datos);

        return response()->json($seccion->fresh(), 201);
    }

    public function show(Seccion $seccion)
    {
        return $seccion->load('lote');
    }

    public function update(Request $request, Seccion $seccion)
    {
        $datos = $request->validate($this->reglas($seccion->lote_id, $seccion));

        if (array_key_exists('area_total', $datos)) {
            $this->validarAreaEnLote($seccion->lote, (float) $datos['area_total'], $seccion);
        }

        $seccion->update($datos);

        return $seccion->fresh();
    }

    public function destroy(Seccion $seccion)
    {
        $seccion->update(['estado_utilizacion' => 'inactiva']);
        $seccion->delete();

        return response()->json(['message' => 'Sección eliminada']);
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
            'area_total' => [$requerido, 'numeric', 'gt:0', 'max:99999999'],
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
