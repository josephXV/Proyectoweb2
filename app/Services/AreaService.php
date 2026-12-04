<?php

namespace App\Services;

use App\Models\Area;
use App\Models\Seccion;
use App\Models\UnidadProductiva;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AreaService
{
    public const CAMPOS = [
        'area_sin_preparar',
        'area_preparada',
        'area_sembrada',
        'area_disponible',
    ];

    public function actualizar(Seccion $seccion, array $datos): Area
    {
        $datos = array_intersect_key(
            $datos,
            array_flip(self::CAMPOS)
        );

        if (empty($datos)) {
            throw ValidationException::withMessages([
                'areas' => [
                    'Debe proporcionar al menos un campo de área.',
                ],
            ]);
        }

        return DB::transaction(function () use ($seccion, $datos) {

            $seccion = Seccion::query()
                ->lockForUpdate()
                ->findOrFail($seccion->id);

            $area = $seccion->area()->first();

            $distribucion = [];

            foreach (self::CAMPOS as $campo) {
                $distribucion[$campo] =
                    $datos[$campo] ?? ($area?->{$campo} ?? 0);
            }

            $areaSembradaCentecimas = (int) round(
                (float) $distribucion['area_sembrada'] * 100
            );

            $areaUnidadesActivasCentecimas = $seccion->unidadesProductivas()
                ->where('estado', 'activa')
                ->get(['area_sembrada'])
                ->sum(
                    fn (UnidadProductiva $unidad): int => (int) round(
                        (float) $unidad->area_sembrada * 100
                    )
                );

            if ($areaSembradaCentecimas < $areaUnidadesActivasCentecimas) {
                throw ValidationException::withMessages([
                    'area_sembrada' => [
                        'El área sembrada no puede ser inferior a la suma de las unidades productivas activas de la sección.',
                    ],
                ]);
            }

            $suma = 0;

            foreach ($distribucion as $valor) {
                $suma += (int) round((float) $valor * 100);
            }

            $areaTotal = (int) round(
                $seccion->area_total * 100
            );

            if ($suma > $areaTotal) {
                throw ValidationException::withMessages([
                    'areas' => [
                        'La suma de las áreas no puede superar el área total de la sección.',
                    ],
                ]);
            }

            return $seccion->area()->updateOrCreate(
                [],
                $distribucion
            );
        });
    }
}
