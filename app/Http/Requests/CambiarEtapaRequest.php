<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CambiarEtapaRequest extends FormRequest
{
    /** El permiso gestionar-produccion se comprueba en el middleware de la ruta. */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'etapa_productiva_id' => ['required', 'integer', 'exists:etapas_productivas,id'],
            'fecha_inicio' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'observaciones' => ['nullable', 'string', 'max:1000'],
            'fecha_fin' => ['prohibited'],
            'estado' => ['prohibited'],
        ];
    }
}
