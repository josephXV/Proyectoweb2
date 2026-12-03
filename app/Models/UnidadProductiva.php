<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class UnidadProductiva extends Model
{
    protected $table = 'unidades_productivas';

    protected $fillable = [
        'seccion_id', 'codigo', 'nombre', 'area_sembrada',
        'fecha_siembra', 'observaciones', 'estado',
    ];

    protected function casts(): array
    {
        return [
            'area_sembrada' => 'decimal:2',
            'fecha_siembra' => 'date:Y-m-d',
        ];
    }

    public function seccion(): BelongsTo
    {
        return $this->belongsTo(Seccion::class);
    }

    /** Excluye superficies sin sembrar y unidades con estructura inactiva o eliminada. */
    public function scopeEnProduccion(Builder $query): Builder
    {
        return $query->where('estado', 'activa')
            ->where('area_sembrada', '>', 0)
            ->whereHas('seccion', function (Builder $secciones): void {
                $secciones->where('estado_utilizacion', 'en_uso')
                    ->whereHas('lote', function (Builder $lotes): void {
                        $lotes->where('estado', 'activo')
                            ->whereHas('finca', fn (Builder $fincas): Builder => $fincas->where('estado', 'activa'));
                    });
            });
    }

    public function historialEtapas(): HasMany
    {
        return $this->hasMany(HistorialEtapa::class);
    }

    /** Filtra la etapa vigente; las filas finalizadas del historial no participan. */
    public function scopeEnEtapa(Builder $query, int $etapaId): Builder
    {
        return $query->enProduccion()->whereHas(
            'etapaActual',
            fn (Builder $historial): Builder => $historial->where('etapa_productiva_id', $etapaId),
        );
    }

    public function etapaActual(): HasOne
    {
        return $this->hasOne(HistorialEtapa::class)->where('estado', 'activa');
    }
}
