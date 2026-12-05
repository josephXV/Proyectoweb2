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
    public function index(Request $request)
    {
        $request->validate([
            'finca_id' => ['sometimes', 'integer'],
            'estado' => ['sometimes', 'in:activo,inactivo'],
        ]);

        return Lote::query()->whereHas('finca')
            ->when($request->filled('finca_id'), fn ($q) => $q->where('finca_id', $request->integer('finca_id')))
            ->when($request->filled('estado'), fn ($q) => $q->where('estado', $request->input('estado')))
            ->orderBy('id')
            ->get();
    }

    /**
     * Lotes de una finca (RF-01). Admite ?estado= como GET /api/lotes.
     * Una finca eliminada responde 404 por el enlace de modelo de la ruta.
     */
    public function porFinca(Request $request, Finca $finca)
    {
        $request->validate([
            'estado' => ['sometimes', 'in:activo,inactivo'],
        ]);

        return $finca->lotes()
            ->when($request->filled('estado'), fn ($q) => $q->where('estado', $request->input('estado')))
            ->orderBy('id')
            ->get();
    }

    public function store(Request $request, Finca $finca)
    {
        $datos = $request->validate($this->reglas($finca->id));

        $this->validarAreaEnFinca($finca, (float) $datos['area_total']);

        $lote = $finca->lotes()->create($datos);

        return response()->json($lote->fresh(), 201);
    }

    public function show(Lote $lote)
    {
        $lote->load('finca');
        abort_unless($lote->finca, 404);

        return $lote->loadCount('secciones');
    }

    public function update(Request $request, Lote $lote)
    {
        $finca = $lote->finca()->firstOrFail();
        $datos = $request->validate($this->reglas($lote->finca_id, $lote));

        if (array_key_exists('area_total', $datos)) {
            $nuevaArea = (float) $datos['area_total'];

            $this->validarAreaEnFinca($finca, $nuevaArea, $lote);

            $areaSecciones = round((float) $lote->secciones()->sum('area_total'), 2);

            if ($nuevaArea < $areaSecciones) {
                throw ValidationException::withMessages([
                    'area_total' => ["El área del lote no puede ser menor que la suma de sus secciones ($areaSecciones ha)."],
                ]);
            }
        }

        $lote->update($datos);

        return $lote->fresh();
    }

    public function destroy(Lote $lote)
    {
        if ($lote->secciones()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar un lote que tiene secciones activas. Elimine primero sus secciones.',
            ], 409);
        }

        $lote->update(['estado' => 'inactivo']);
        $lote->delete();

        return response()->json(['message' => 'Lote eliminado']);
    }

    public function secciones(Lote $lote)
    {
        abort_unless($lote->finca()->exists(), 404);

        return $lote->secciones()->orderBy('id')->get();
    }

    private function reglas(int $fincaId, ?Lote $lote = null): array
    {
        $requerido = $lote ? 'sometimes' : 'required';

        return [
            'codigo' => [
                $requerido, 'string', 'max:20',
                Rule::unique('lotes')->where('finca_id', $fincaId)->ignore($lote),
            ],
            'nombre' => [$requerido, 'string', 'max:100'],
            'area_total' => [$requerido, 'numeric', 'decimal:0,2', 'gt:0', 'max:99999999'],
            'estado' => ['sometimes', 'in:activo,inactivo'],
            'finca_id' => ['prohibited'],
        ];
    }

    /**
     * La suma de las áreas de los lotes no puede superar el área de la finca.
     */
    private function validarAreaEnFinca(Finca $finca, float $area, ?Lote $excluir = null): void
    {
        $ocupada = (float) $finca->lotes()
            ->when($excluir, fn ($q) => $q->whereKeyNot($excluir->id))
            ->sum('area_total');

        $disponible = round((float) $finca->area_total - $ocupada, 2);

        if (round($area, 2) > $disponible) {
            throw ValidationException::withMessages([
                'area_total' => ["El área supera el espacio disponible en la finca ($disponible ha)."],
            ]);
        }
    }
}
