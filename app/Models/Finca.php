<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Finca extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'nombre', 'codigo', 'ubicacion', 'area_total', 'estado', 'fecha_registro',
    ];

    protected $casts = [
        'area_total' => 'float',
        'fecha_registro' => 'date:Y-m-d',
    ];

    public function lotes(): HasMany
    {
        return $this->hasMany(Lote::class);
    }
}
