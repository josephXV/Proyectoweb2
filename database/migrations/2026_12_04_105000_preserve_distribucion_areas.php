<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const CAMPOS = ['area_sin_preparar', 'area_preparada', 'area_sembrada', 'area_disponible'];

    public function up(): void
    {
        if (! Schema::hasColumns('secciones', self::CAMPOS)) {
            return;
        }

        DB::transaction(function (): void {
            DB::table('secciones')->select('id', 'area_total', ...self::CAMPOS)
                ->chunkById(100, function ($secciones): void {
                    foreach ($secciones as $seccion) {
                        $historica = $this->enCentesimas($seccion);
                        if ($historica === array_fill_keys(self::CAMPOS, 0)) {
                            continue;
                        }

                        $actual = DB::table('areas')->where('seccion_id', $seccion->id)->first(self::CAMPOS);
                        if ($actual !== null && $this->enCentesimas($actual) !== $historica) {
                            throw new RuntimeException("La sección {$seccion->id} tiene dos distribuciones distintas. Concílielas antes de migrar.");
                        }

                        $unidades = DB::table('unidades_productivas')->where('seccion_id', $seccion->id)
                            ->where('estado', 'activa')->sum('area_sembrada');
                        if (min($historica) < 0 || array_sum($historica) > round((float) $seccion->area_total * 100)
                            || $historica['area_sembrada'] < round((float) $unidades * 100)) {
                            throw new RuntimeException("La distribución histórica de la sección {$seccion->id} excede sus límites. Revísela antes de migrar.");
                        }

                        if ($actual === null) {
                            DB::table('areas')->insert([
                                'seccion_id' => $seccion->id,
                                ...array_map(fn (int $valor): float => $valor / 100, $historica),
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                        }
                    }
                });
        });
    }

    public function down(): void
    {
        // Las filas reconciliadas se conservan como parte de la distribución de RF-04.
    }

    private function enCentesimas(object $distribucion): array
    {
        $valores = [];
        foreach (self::CAMPOS as $campo) {
            $valores[$campo] = (int) round((float) $distribucion->{$campo} * 100);
        }

        return $valores;
    }
};
