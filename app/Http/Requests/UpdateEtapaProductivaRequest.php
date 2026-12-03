<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEtapaProductivaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre' => ['sometimes', 'required', 'string', 'max:100', Rule::unique('etapas_productivas', 'nombre')->ignore($this->route('etapaProductiva'))],
            'descripcion' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'orden' => ['sometimes', 'required', 'integer', 'min:1', 'max:65535'],
            'estado' => ['sometimes', 'required', 'in:activa,inactiva'],
        ];
    }
}
