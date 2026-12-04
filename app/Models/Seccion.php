<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Seccion extends Model
{
    use SoftDeletes;

    protected $table = 'secciones';

    /**
     * Tabla y columnas de la distribución de áreas del módulo RF-04.
     * Relación uno a uno con secciones mediante seccion_id.
     */
    public const TABLA_AREAS = 'areas';

    public const CATEGORIAS_AREA = [
        'area_sin_preparar',
        'area_preparada',
        'area_sembrada',
        'area_disponible',
    ];

    protected $fillable = [
        'lote_id',
        'codigo',
        'nombre',
        'area_total',
        'estado_utilizacion',
        'fecha_registro',
    ];

    protected $casts = [
        'lote_id' => 'integer',
        'area_total' => 'float',
        'fecha_registro' => 'date:Y-m-d',
    ];

    /**
     * Relación con el lote.
     */
    public function lote(): BelongsTo
    {
        return $this->belongsTo(Lote::class);
    }

    /**
     * Distribución de áreas - RF-04.
     */
    public function area(): HasOne
    {
        return $this->hasOne(Area::class, 'seccion_id');
    }

    /**
     * Unidades productivas - RF-05.
     */
    public function unidadesProductivas(): HasMany
    {
        return $this->hasMany(UnidadProductiva::class);
    }

    /**
     * Suma de las cuatro categorías registradas
     * en la tabla de áreas, en hectáreas.
     *
     * Devuelve 0 si la sección todavía no tiene
     * distribución registrada.
     */
    public function areaDistribuida(): float
    {
        if (! Schema::hasTable(self::TABLA_AREAS)) {
            return 0.0;
        }

        $distribucion = DB::table(self::TABLA_AREAS)
            ->where('seccion_id', $this->id)
            ->first(self::CATEGORIAS_AREA);

        if (! $distribucion) {
            return 0.0;
        }

        $centesimas = 0;

        foreach (self::CATEGORIAS_AREA as $columna) {
            $centesimas += (int) round(
                (float) $distribucion->{$columna} * 100
            );
        }

        return $centesimas / 100;
    }
}
