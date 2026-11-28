<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
}
