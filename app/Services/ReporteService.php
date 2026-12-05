<?php

namespace App\Services;

use App\Models\Area;
use App\Models\EtapaProductiva;
use App\Models\Finca;
use App\Models\Lote;
use App\Models\Seccion;
use App\Models\UnidadProductiva;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Reportes consolidados de RF-06.
 *
 * - Áreas: suma la distribución de RF-04 (tabla areas) de toda la estructura
 *   no eliminada, igual que los resúmenes por lote y finca de AreaController.
 * - Producción: toma de RF-04 el total sembrado y de RF-05 el reparto por
 *   etapa vigente de las unidades en producción (UnidadProductiva::enProduccion).
 *
 * Las sumas se hacen en centésimas de hectárea (enteros) para no acumular
 * errores de punto flotante, y se devuelven como números con dos decimales.
 */
class ReporteService
{
    public const UNIDAD_MEDIDA = 'hectareas';

    /**
     * Reporte de áreas de todas las fincas, con el detalle de cada una.
     */
    public function areas(): array
    {
        $fincas = Finca::query()
            ->with('lotes.secciones.area')
            ->orderBy('id')
            ->get();

        $totales = $this->acumuladorAreas();
        $detalle = [];

        foreach ($fincas as $finca) {
            $acumulado = $this->acumularAreasDeFinca($finca);
            $detalle[] = $this->formatearAreasDeFinca($finca, $acumulado);

            foreach ($acumulado as $campo => $valor) {
                $totales[$campo] += $valor;
            }
        }

        return [
            'totales' => [
                'cantidad_fincas' => $fincas->count(),
                ...$this->formatearAreas($totales),
            ],
            'fincas' => $detalle,
        ];
    }

    /**
     * Resumen de áreas de una sola finca.
     */
    public function areasDeFinca(Finca $finca): array
    {
        $finca->loadMissing('lotes.secciones.area');

        return $this->formatearAreasDeFinca($finca, $this->acumularAreasDeFinca($finca));
    }

    /**
     * Reporte de producción por etapa vigente, opcionalmente de una finca.
     */
    public function produccion(?int $fincaId = null): array
    {
        $unidades = UnidadProductiva::query()
            ->enProduccion()
            ->when($fincaId, fn (Builder $consulta) => $consulta->whereHas(
                'seccion.lote',
                fn (Builder $lotes) => $lotes->where('finca_id', $fincaId),
            ))
            ->with('etapaActual:id,unidad_productiva_id,etapa_productiva_id')
            ->get(['id', 'seccion_id', 'area_sembrada']);

        $porEtapa = $unidades->groupBy(fn (UnidadProductiva $unidad) => $unidad->etapaActual?->etapa_productiva_id ?? 0);
        $sinEtapa = $porEtapa->get(0, collect());
        $conEtapa = $unidades->filter(fn (UnidadProductiva $unidad) => $unidad->etapaActual !== null);

        $etapas = EtapaProductiva::query()
            ->orderBy('orden')
            ->orderBy('id')
            ->get(['id', 'nombre', 'orden', 'estado'])
            ->map(fn (EtapaProductiva $etapa) => [
                'etapa_productiva_id' => $etapa->id,
                'nombre' => $etapa->nombre,
                'orden' => $etapa->orden,
                'estado' => $etapa->estado,
                ...$this->resumenUnidades($porEtapa->get($etapa->id, collect())),
            ])
            ->values()
            ->all();

        $registrada = $this->areaSembradaRegistrada($fincaId);
        $enUnidades = $this->sumarCentesimas($unidades);

        return [
            'finca_id' => $fincaId,
            'etapas' => $etapas,
            'totales' => [
                'area_sembrada_registrada' => $this->hectareas($registrada),
                'area_en_unidades' => $this->hectareas($enUnidades),
                'area_sembrada_sin_unidades' => $this->hectareas($registrada - $enUnidades),
                'cantidad_unidades' => $unidades->count(),
                'cantidad_secciones' => $unidades->pluck('seccion_id')->unique()->count(),
                'unidades_con_etapa' => $conEtapa->count(),
                'area_con_etapa' => $this->hectareas($this->sumarCentesimas($conEtapa)),
                'unidades_sin_etapa' => $sinEtapa->count(),
                'area_sin_etapa' => $this->hectareas($this->sumarCentesimas($sinEtapa)),
                'unidad_medida' => self::UNIDAD_MEDIDA,
            ],
        ];
    }

    /**
     * Resumen productivo de una finca: estructura, áreas y producción.
     */
    public function resumenFinca(Finca $finca): array
    {
        return [
            'finca' => [
                'id' => $finca->id,
                'codigo' => $finca->codigo,
                'nombre' => $finca->nombre,
                'ubicacion' => $finca->ubicacion,
                'estado' => $finca->estado,
                'area_total' => $this->hectareas($this->centesimas($finca->area_total)),
                'unidad_medida' => self::UNIDAD_MEDIDA,
            ],
            'areas' => $this->areasDeFinca($finca),
            'produccion' => $this->produccion($finca->id),
        ];
    }

    // Métodos auxiliares.

    private function acumuladorAreas(): array
    {
        return [
            'area_total_fincas' => 0,
            'cantidad_lotes' => 0,
            'area_total_lotes' => 0,
            'cantidad_secciones' => 0,
            'secciones_con_distribucion' => 0,
            'area_total_secciones' => 0,
            ...array_fill_keys(AreaService::CAMPOS, 0),
        ];
    }

    private function acumularAreasDeFinca(Finca $finca): array
    {
        $acumulado = $this->acumuladorAreas();
        $acumulado['area_total_fincas'] = $this->centesimas($finca->area_total);

        foreach ($finca->lotes as $lote) {
            /** @var Lote $lote */
            $acumulado['cantidad_lotes']++;
            $acumulado['area_total_lotes'] += $this->centesimas($lote->area_total);

            foreach ($lote->secciones as $seccion) {
                /** @var Seccion $seccion */
                $acumulado['cantidad_secciones']++;
                $acumulado['area_total_secciones'] += $this->centesimas($seccion->area_total);

                if ($seccion->area !== null) {
                    $acumulado['secciones_con_distribucion']++;
                }

                foreach (AreaService::CAMPOS as $campo) {
                    $acumulado[$campo] += $this->centesimas($seccion->area?->{$campo} ?? 0);
                }
            }
        }

        return $acumulado;
    }

    private function formatearAreasDeFinca(Finca $finca, array $acumulado): array
    {
        $areas = $this->formatearAreas($acumulado);
        $areaFinca = $areas['area_total_fincas'];
        unset($areas['area_total_fincas']);

        return [
            'finca_id' => $finca->id,
            'codigo' => $finca->codigo,
            'nombre' => $finca->nombre,
            'estado' => $finca->estado,
            'area_total_finca' => $areaFinca,
            ...$areas,
        ];
    }

    /**
     * Convierte los acumulados en centésimas a la respuesta en hectáreas.
     */
    private function formatearAreas(array $acumulado): array
    {
        $distribuido = array_sum(array_intersect_key($acumulado, array_flip(AreaService::CAMPOS)));

        $respuesta = [];
        foreach ($acumulado as $campo => $valor) {
            $respuesta[$campo] = str_starts_with($campo, 'cantidad_') || $campo === 'secciones_con_distribucion'
                ? $valor
                : $this->hectareas($valor);
        }

        return [
            ...$respuesta,
            'total_distribuido' => $this->hectareas($distribuido),
            'area_sin_clasificar' => $this->hectareas($acumulado['area_total_secciones'] - $distribuido),
            'area_sin_lotes' => $this->hectareas($acumulado['area_total_fincas'] - $acumulado['area_total_lotes']),
            'area_sin_seccionar' => $this->hectareas($acumulado['area_total_lotes'] - $acumulado['area_total_secciones']),
            'unidad_medida' => self::UNIDAD_MEDIDA,
        ];
    }

    private function resumenUnidades(Collection $unidades): array
    {
        return [
            'cantidad_secciones' => $unidades->pluck('seccion_id')->unique()->count(),
            'cantidad_unidades' => $unidades->count(),
            'area_sembrada' => $this->hectareas($this->sumarCentesimas($unidades)),
        ];
    }

    /**
     * Área sembrada declarada en RF-04 para secciones de estructura activa:
     * sección no inactiva, lote activo y finca activa, ninguno eliminado.
     * Es el mismo criterio de estructura que exige enProduccion(), por lo que
     * la superficie de las unidades nunca supera este total.
     */
    private function areaSembradaRegistrada(?int $fincaId): int
    {
        return Area::query()
            ->whereHas('seccion', fn (Builder $secciones) => $secciones
                ->where('estado_utilizacion', '!=', 'inactiva')
                ->whereHas('lote', fn (Builder $lotes) => $lotes
                    ->where('estado', 'activo')
                    ->when($fincaId, fn (Builder $consulta) => $consulta->where('finca_id', $fincaId))
                    ->whereHas('finca', fn (Builder $fincas) => $fincas->where('estado', 'activa'))))
            ->pluck('area_sembrada')
            ->sum(fn ($valor) => $this->centesimas($valor));
    }

    private function sumarCentesimas(Collection $unidades): int
    {
        return $unidades->sum(fn (UnidadProductiva $unidad) => $this->centesimas($unidad->area_sembrada));
    }

    private function centesimas(mixed $hectareas): int
    {
        return (int) round((float) $hectareas * 100);
    }

    private function hectareas(int $centesimas): float
    {
        return round($centesimas / 100, 2);
    }
}
