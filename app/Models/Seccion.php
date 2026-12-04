<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Seccion extends Model
{
    use SoftDeletes;

    protected $table = 'secciones';

    /**
     * Columnas de la distribución de áreas (RF-04), en hectáreas.
     */
    public const CATEGORIAS_AREA = [
        'area_sin_preparar', 'area_preparada', 'area_sembrada', 'area_disponible',
    ];

    protected $fillable = [
        'lote_id', 'codigo', 'nombre', 'area_total', 'estado_utilizacion', 'fecha_registro',
        'area_sin_preparar', 'area_preparada', 'area_sembrada', 'area_disponible',
    ];

    protected $casts = [
        'lote_id' => 'integer',
        'area_total' => 'float',
        'fecha_registro' => 'date:Y-m-d',
        'area_sin_preparar' => 'float',
        'area_preparada' => 'float',
        'area_sembrada' => 'float',
        'area_disponible' => 'float',
    ];

    public function lote(): BelongsTo
    {
        return $this->belongsTo(Lote::class);
    }

    public function unidadesProductivas(): HasMany
    {
        return $this->hasMany(UnidadProductiva::class);
    }

    /**
     * Suma de las cuatro categorías de áreas registradas, en hectáreas.
     */
    public function areaDistribuida(): float
    {
        $centesimas = 0;

        foreach (self::CATEGORIAS_AREA as $columna) {
            $centesimas += (int) round((float) $this->{$columna} * 100);
        }

        return $centesimas / 100;
    }
}
