<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Finca;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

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
        $finca->update($request->validate($this->reglas($finca)));

        return $finca;
    }

    public function destroy(Finca $finca)
    {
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
            'area_total' => [$requerido, 'numeric', 'gt:0', 'max:99999999'],
            'estado' => ['sometimes', 'in:activa,inactiva'],
        ];
    }
}