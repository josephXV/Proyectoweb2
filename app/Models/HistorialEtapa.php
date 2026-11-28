<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HistorialEtapa extends Model
{
    protected $table = 'historial_etapas';

    protected $fillable = [
        'unidad_productiva_id', 'etapa_productiva_id', 'fecha_inicio',
        'fecha_fin', 'observaciones', 'estado',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date:Y-m-d',
            'fecha_fin' => 'date:Y-m-d',
        ];
    }

    public function unidadProductiva(): BelongsTo
    {
        return $this->belongsTo(UnidadProductiva::class);
    }

    public function etapaProductiva(): BelongsTo
    {
        return $this->belongsTo(EtapaProductiva::class);
    }
}
