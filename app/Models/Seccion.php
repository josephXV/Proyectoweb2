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

    protected $fillable = [
        'lote_id', 'codigo', 'nombre', 'area_total', 'estado_utilizacion', 'fecha_registro',
    ];

    protected $casts = [
        'lote_id' => 'integer',
        'area_total' => 'float',
        'fecha_registro' => 'date:Y-m-d',
    ];

    public function lote(): BelongsTo
    {
        return $this->belongsTo(Lote::class);
    }

    public function unidadesProductivas(): HasMany
    {
        return $this->hasMany(UnidadProductiva::class);
    }
}
