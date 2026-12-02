<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lote extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'finca_id', 'codigo', 'nombre', 'area_total', 'estado',
    ];

    protected $casts = [
        'finca_id' => 'integer',
        'area_total' => 'float',
    ];

    public function finca(): BelongsTo
    {
        return $this->belongsTo(Finca::class);
    }

    public function secciones(): HasMany
    {
        return $this->hasMany(Seccion::class);
    }
}
