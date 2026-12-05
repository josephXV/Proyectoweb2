<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filtros opcionales de los reportes: ?finca_id= y ?lote_id=.
 * Un valor vacío se ignora; uno inválido o de un registro eliminado da 422.
 */
class ReporteFiltroRequest extends FormRequest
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
            'lote_id' => ['sometimes', 'nullable', 'integer', Rule::exists('lotes', 'id')->whereNull('deleted_at')],
        ];
    }

    public function fincaId(): ?int
    {
        return $this->filled('finca_id') ? $this->integer('finca_id') : null;
    }

    public function loteId(): ?int
    {
        return $this->filled('lote_id') ? $this->integer('lote_id') : null;
    }
}
