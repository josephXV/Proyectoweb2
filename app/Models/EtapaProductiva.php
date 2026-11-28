<?php

namespace App\Models;

use Database\Factories\EtapaProductivaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EtapaProductiva extends Model
{
    /** @use HasFactory<EtapaProductivaFactory> */
    use HasFactory;

    protected $table = 'etapas_productivas';

    protected $fillable = ['nombre', 'descripcion', 'orden', 'estado'];

    protected function casts(): array
    {
        return [
            'orden' => 'integer',
        ];
    }

    public function historialEtapas(): HasMany
    {
        return $this->hasMany(HistorialEtapa::class);
    }
}
