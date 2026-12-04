<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Finca;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FincaController extends Controller
{
    public function index()
    {
        return Finca::all();
    }

    public function store(Request $request)
    {
        $datos = $request->validate($this->reglas());
        $datos['fecha_registro'] = now()->toDateString();

        return response()->json(Finca::create($datos)->fresh(), 201);
    }

    public function show(Finca $finca)
    {
        return $finca;
    }

    public function update(Request $request, Finca $finca)
    {
        $datos = $request->validate($this->reglas($finca));

        if (array_key_exists('area_total', $datos)) {
            $areaLotes = round((float) $finca->lotes()->sum('area_total'), 2);

            if (round((float) $datos['area_total'], 2) < $areaLotes) {
                throw ValidationException::withMessages([
                    'area_total' => ["El área de la finca no puede ser menor que la suma de sus lotes ($areaLotes ha)."],
                ]);
            }
        }

        $finca->update($datos);

        return $finca;
    }

    public function destroy(Finca $finca)
    {
        if ($finca->lotes()->exists()) {
            return response()->json([
                'message' => 'La finca tiene lotes asociados; elimínelos primero.',
            ], 409);
        }

        $finca->update(['estado' => 'inactiva']);
        $finca->delete();

        return response()->json(['message' => 'Finca eliminada']);
    }

    private function reglas(?Finca $finca = null): array
    {
        $requerido = $finca ? 'sometimes' : 'required';

        return [
            'nombre' => [$requerido, 'string', 'max:100'],
            'codigo' => [$requerido, 'string', 'max:20', Rule::unique('fincas')->ignore($finca)],
            'ubicacion' => [$requerido, 'string', 'max:255'],
            'area_total' => [$requerido, 'numeric', 'decimal:0,2', 'gt:0', 'max:99999999'],
            'estado' => ['sometimes', 'in:activa,inactiva'],
        ];
    }
}
