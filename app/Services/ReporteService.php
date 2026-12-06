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
 * - Áreas: suman la distribución de RF-04 (tabla areas) de la estructura no
 *   eliminada, igual que los resúmenes por lote y finca de AreaController.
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
     * Distribución de áreas de cada finca, con totales globales.
     */
    public function areasPorFinca(): array
    {
        $fincas = Finca::query()
            ->with('lotes.secciones.area')
            ->orderBy('id')
            ->get();

        $totales = ['area_total_fincas' => 0, 'cantidad_lotes' => 0, 'area_total_lotes' => 0, ...$this->acumuladorSecciones()];
        $detalle = [];

        foreach ($fincas as $finca) {
            $acumulado = $this->acumularFinca($finca);
            $detalle[] = $this->formatearFinca($finca, $acumulado);
            $totales = $this->sumar($totales, $acumulado);
        }

        return [
            'totales' => [
                'cantidad_fincas' => $fincas->count(),
                'area_total_fincas' => $this->hectareas($totales['area_total_fincas']),
                'cantidad_lotes' => $totales['cantidad_lotes'],
                'area_total_lotes' => $this->hectareas($totales['area_total_lotes']),
                ...$this->formatearSecciones($totales),
                'area_sin_lotes' => $this->hectareas($totales['area_total_fincas'] - $totales['area_total_lotes']),
                'area_sin_seccionar' => $this->hectareas($totales['area_total_lotes'] - $totales['area_total_secciones']),
                'unidad_medida' => self::UNIDAD_MEDIDA,
            ],
            'fincas' => $detalle,
        ];
    }

    /**
     * Distribución de áreas de cada lote, opcionalmente de una finca.
     */
    public function areasPorLote(?int $fincaId = null): array
    {
        $lotes = Lote::query()
            ->whereHas('finca')
            ->when($fincaId, fn (Builder $consulta) => $consulta->where('finca_id', $fincaId))
            ->with(['finca:id,codigo,nombre', 'secciones.area'])
            ->orderBy('id')
            ->get();

        $totales = ['area_total_lotes' => 0, ...$this->acumuladorSecciones()];
        $detalle = [];

        foreach ($lotes as $lote) {
            $acumulado = ['area_total_lotes' => $this->centesimas($lote->area_total), ...$this->acumularSecciones($lote->secciones)];
            $totales = $this->sumar($totales, $acumulado);

            $detalle[] = [
                'lote_id' => $lote->id,
                'codigo' => $lote->codigo,
                'nombre' => $lote->nombre,
                'estado' => $lote->estado,
                'finca_id' => $lote->finca->id,
                'finca_codigo' => $lote->finca->codigo,
                'finca_nombre' => $lote->finca->nombre,
                'area_total_lote' => $this->hectareas($acumulado['area_total_lotes']),
                ...$this->formatearSecciones($acumulado),
                'area_sin_seccionar' => $this->hectareas($acumulado['area_total_lotes'] - $acumulado['area_total_secciones']),
                'unidad_medida' => self::UNIDAD_MEDIDA,
            ];
        }

        return [
            'finca_id' => $fincaId,
            'totales' => [
                'cantidad_lotes' => $lotes->count(),
                'area_total_lotes' => $this->hectareas($totales['area_total_lotes']),
                ...$this->formatearSecciones($totales),
                'area_sin_seccionar' => $this->hectareas($totales['area_total_lotes'] - $totales['area_total_secciones']),
                'unidad_medida' => self::UNIDAD_MEDIDA,
            ],
            'lotes' => $detalle,
        ];
    }

    /**
     * Distribución de áreas de cada sección, opcionalmente de una finca o lote.
     */
    public function areasPorSeccion(?int $fincaId = null, ?int $loteId = null): array
    {
        $secciones = $this->secciones($fincaId, $loteId)
            ->with(['area', 'lote:id,finca_id,codigo,nombre', 'lote.finca:id,codigo,nombre'])
            ->orderBy('id')
            ->get();

        $detalle = $secciones->map(function (Seccion $seccion): array {
            $formateado = $this->formatearSecciones($this->acumularSecciones([$seccion]));

            return [
                'seccion_id' => $seccion->id,
                'codigo' => $seccion->codigo,
                'nombre' => $seccion->nombre,
                'estado_utilizacion' => $seccion->estado_utilizacion,
                'lote_id' => $seccion->lote->id,
                'lote_codigo' => $seccion->lote->codigo,
                'finca_id' => $seccion->lote->finca->id,
                'finca_codigo' => $seccion->lote->finca->codigo,
                'area_total' => $formateado['area_total_secciones'],
                ...array_intersect_key($formateado, array_flip([
                    ...AreaService::CAMPOS, 'total_distribuido', 'area_sin_clasificar',
                ])),
                'distribucion_registrada' => $seccion->area !== null,
                'unidad_medida' => self::UNIDAD_MEDIDA,
            ];
        })->values()->all();

        return [
            'finca_id' => $fincaId,
            'lote_id' => $loteId,
            'totales' => [
                ...$this->formatearSecciones($this->acumularSecciones($secciones)),
                'unidad_medida' => self::UNIDAD_MEDIDA,
            ],
            'secciones' => $detalle,
        ];
    }

    /**
     * Totales de hectáreas por condición, con los nombres del enunciado.
     */
    public function totalesAreas(?int $fincaId = null, ?int $loteId = null): array
    {
        $formateado = $this->formatearSecciones(
            $this->acumularSecciones($this->secciones($fincaId, $loteId)->with('area')->get()),
        );

        return [
            'finca_id' => $fincaId,
            'lote_id' => $loteId,
            'hectareas_pendientes_de_preparacion' => $formateado['area_sin_preparar'],
            'hectareas_preparadas' => $formateado['area_preparada'],
            'hectareas_sembradas' => $formateado['area_sembrada'],
            'hectareas_disponibles' => $formateado['area_disponible'],
            'total_distribuido' => $formateado['total_distribuido'],
            'area_total_secciones' => $formateado['area_total_secciones'],
            'area_sin_clasificar' => $formateado['area_sin_clasificar'],
            'cantidad_secciones' => $formateado['cantidad_secciones'],
            'unidad_medida' => self::UNIDAD_MEDIDA,
        ];
    }

    /**
     * Producción por etapa vigente, opcionalmente de una finca o lote.
     */
    public function produccionPorEtapa(?int $fincaId = null, ?int $loteId = null): array
    {
        $unidades = UnidadProductiva::query()
            ->enProduccion()
            ->when($fincaId, fn (Builder $consulta) => $consulta->whereHas(
                'seccion.lote',
                fn (Builder $lotes) => $lotes->where('finca_id', $fincaId),
            ))
            ->when($loteId, fn (Builder $consulta) => $consulta->whereHas(
                'seccion',
                fn (Builder $secciones) => $secciones->where('lote_id', $loteId),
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

        $sembradaPorSeccion = $this->areaSembradaPorSeccion($fincaId, $loteId);
        $unidadesPorSeccion = $unidades->groupBy('seccion_id')
            ->map(fn (Collection $grupo): int => $this->sumarUnidades($grupo));

        // La superficie sobrante de una sección no cubre faltantes de otra.
        $sinUnidades = $sembradaPorSeccion->sum(fn (int $area, int $seccionId): int => max(
            0,
            $area - $unidadesPorSeccion->get($seccionId, 0),
        ));
        $porConciliar = $unidadesPorSeccion->sum(fn (int $area, int $seccionId): int => max(
            0,
            $area - $sembradaPorSeccion->get($seccionId, 0),
        ));

        return [
            'finca_id' => $fincaId,
            'lote_id' => $loteId,
            'etapas' => $etapas,
            'totales' => [
                'area_sembrada_registrada' => $this->hectareas($sembradaPorSeccion->sum()),
                'area_en_unidades' => $this->hectareas($unidadesPorSeccion->sum()),
                'area_sembrada_sin_unidades' => $this->hectareas($sinUnidades),
                'area_en_unidades_pendiente_de_conciliar' => $this->hectareas($porConciliar),
                'cantidad_unidades' => $unidades->count(),
                'cantidad_secciones' => $unidades->pluck('seccion_id')->unique()->count(),
                'unidades_con_etapa' => $conEtapa->count(),
                'area_con_etapa' => $this->hectareas($this->sumarUnidades($conEtapa)),
                'unidades_sin_etapa' => $sinEtapa->count(),
                'area_sin_etapa' => $this->hectareas($this->sumarUnidades($sinEtapa)),
                'unidad_medida' => self::UNIDAD_MEDIDA,
            ],
        ];
    }

    /**
     * Resumen productivo de una finca: datos, áreas y producción.
     */
    public function resumenFinca(Finca $finca): array
    {
        $finca->loadMissing('lotes.secciones.area');

        return [
            'finca' => [
                'id' => $finca->id,
                'codigo' => $finca->codigo,
                'nombre' => $finca->nombre,
                'ubicacion' => $finca->ubicacion,
                'estado' => $finca->estado,
                'fecha_registro' => $finca->fecha_registro?->format('Y-m-d'),
                'area_total' => $this->hectareas($this->centesimas($finca->area_total)),
                'unidad_medida' => self::UNIDAD_MEDIDA,
            ],
            'areas' => $this->formatearFinca($finca, $this->acumularFinca($finca)),
            'produccion' => $this->produccionPorEtapa($finca->id),
        ];
    }

    // Métodos auxiliares.

    /**
     * Secciones no eliminadas cuyo lote y finca tampoco están eliminados.
     */
    private function secciones(?int $fincaId, ?int $loteId): Builder
    {
        return Seccion::query()
            ->whereHas('lote.finca')
            ->when($fincaId, fn (Builder $consulta) => $consulta->whereHas(
                'lote',
                fn (Builder $lotes) => $lotes->where('finca_id', $fincaId),
            ))
            ->when($loteId, fn (Builder $consulta) => $consulta->where('lote_id', $loteId));
    }

    private function acumuladorSecciones(): array
    {
        return [
            'cantidad_secciones' => 0,
            'secciones_con_distribucion' => 0,
            'area_total_secciones' => 0,
            ...array_fill_keys(AreaService::CAMPOS, 0),
        ];
    }

    /**
     * Cantidades y centésimas de un conjunto de secciones con su área cargada.
     */
    private function acumularSecciones(iterable $secciones): array
    {
        $acumulado = $this->acumuladorSecciones();

        foreach ($secciones as $seccion) {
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

        return $acumulado;
    }

    private function acumularFinca(Finca $finca): array
    {
        return [
            'area_total_fincas' => $this->centesimas($finca->area_total),
            'cantidad_lotes' => $finca->lotes->count(),
            'area_total_lotes' => $finca->lotes->sum(fn (Lote $lote) => $this->centesimas($lote->area_total)),
            ...$this->acumularSecciones($finca->lotes->flatMap->secciones),
        ];
    }

    private function formatearFinca(Finca $finca, array $acumulado): array
    {
        return [
            'finca_id' => $finca->id,
            'codigo' => $finca->codigo,
            'nombre' => $finca->nombre,
            'estado' => $finca->estado,
            'area_total_finca' => $this->hectareas($acumulado['area_total_fincas']),
            'cantidad_lotes' => $acumulado['cantidad_lotes'],
            'area_total_lotes' => $this->hectareas($acumulado['area_total_lotes']),
            ...$this->formatearSecciones($acumulado),
            'area_sin_lotes' => $this->hectareas($acumulado['area_total_fincas'] - $acumulado['area_total_lotes']),
            'area_sin_seccionar' => $this->hectareas($acumulado['area_total_lotes'] - $acumulado['area_total_secciones']),
            'unidad_medida' => self::UNIDAD_MEDIDA,
        ];
    }

    /**
     * Pasa a hectáreas los acumulados de secciones y agrega los derivados.
     */
    private function formatearSecciones(array $acumulado): array
    {
        $distribuido = array_sum(array_intersect_key($acumulado, array_flip(AreaService::CAMPOS)));

        $areas = [];
        foreach (AreaService::CAMPOS as $campo) {
            $areas[$campo] = $this->hectareas($acumulado[$campo]);
        }

        return [
            'cantidad_secciones' => $acumulado['cantidad_secciones'],
            'secciones_con_distribucion' => $acumulado['secciones_con_distribucion'],
            'area_total_secciones' => $this->hectareas($acumulado['area_total_secciones']),
            ...$areas,
            'total_distribuido' => $this->hectareas($distribuido),
            'area_sin_clasificar' => $this->hectareas($acumulado['area_total_secciones'] - $distribuido),
        ];
    }

    private function sumar(array $totales, array $acumulado): array
    {
        foreach ($acumulado as $campo => $valor) {
            $totales[$campo] = ($totales[$campo] ?? 0) + $valor;
        }

        return $totales;
    }

    private function resumenUnidades(Collection $unidades): array
    {
        return [
            'cantidad_secciones' => $unidades->pluck('seccion_id')->unique()->count(),
            'cantidad_unidades' => $unidades->count(),
            'area_sembrada' => $this->hectareas($this->sumarUnidades($unidades)),
        ];
    }

    /**
     * Área sembrada declarada en RF-04 para secciones de estructura activa:
     * sección no inactiva, lote activo y finca activa, ninguno eliminado.
     * La clave de sección permite conciliar las unidades con su propia área.
     *
     * @return Collection<int, int>
     */
    private function areaSembradaPorSeccion(?int $fincaId, ?int $loteId): Collection
    {
        return Area::query()
            ->whereHas('seccion', fn (Builder $secciones) => $secciones
                ->where('estado_utilizacion', '!=', 'inactiva')
                ->when($loteId, fn (Builder $consulta) => $consulta->where('lote_id', $loteId))
                ->whereHas('lote', fn (Builder $lotes) => $lotes
                    ->where('estado', 'activo')
                    ->when($fincaId, fn (Builder $consulta) => $consulta->where('finca_id', $fincaId))
                    ->whereHas('finca', fn (Builder $fincas) => $fincas->where('estado', 'activa'))))
            ->pluck('area_sembrada', 'seccion_id')
            ->map(fn ($valor): int => $this->centesimas($valor));
    }

    private function sumarUnidades(Collection $unidades): int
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
