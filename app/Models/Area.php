<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Area extends Model
{
    protected $table = 'areas';

    protected $fillable = [
        'seccion_id',
        'area_sin_preparar',
        'area_preparada',
        'area_sembrada',
        'area_disponible',
    ];

    protected $casts = [
        'seccion_id' => 'integer',
        'area_sin_preparar' => 'decimal:2',
        'area_preparada' => 'decimal:2',
        'area_sembrada' => 'decimal:2',
        'area_disponible' => 'decimal:2',
    ];

    public function seccion(): BelongsTo
    {
        return $this->belongsTo(Seccion::class);
    }
}
