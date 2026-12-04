<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUnidadProductivaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'seccion_id' => ['required', 'integer', Rule::exists('secciones', 'id')->whereNull('deleted_at')],
            'codigo' => ['required', 'string', 'max:20', Rule::unique('unidades_productivas')->where('seccion_id', $this->input('seccion_id'))],
            'nombre' => ['required', 'string', 'max:100'],
            'area_sembrada' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:99999999.99'],
            'fecha_siembra' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'observaciones' => ['nullable', 'string', 'max:1000'],
            'estado' => ['prohibited'],
        ];
    }
}
