<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReporteProduccionRequest extends FormRequest
{
    /** El permiso consultar se comprueba en el middleware de la ruta. */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'finca_id' => ['sometimes', 'nullable', 'integer', Rule::exists('fincas', 'id')->whereNull('deleted_at')],
        ];
    }
}
