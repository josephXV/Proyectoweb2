<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAreaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'area_sin_preparar' => [
                'sometimes', 'required', 'numeric',
                'min:0', 'max:99999999.99', 'decimal:0,2',
            ],
            'area_preparada' => [
                'sometimes', 'required', 'numeric',
                'min:0', 'max:99999999.99', 'decimal:0,2',
            ],
            'area_sembrada' => [
                'sometimes', 'required', 'numeric',
                'min:0', 'max:99999999.99', 'decimal:0,2',
            ],
            'area_disponible' => [
                'sometimes', 'required', 'numeric',
                'min:0', 'max:99999999.99', 'decimal:0,2',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            '*.required' => 'El campo :attribute es obligatorio cuando se envía.',
            '*.numeric' => 'El campo :attribute debe ser numérico.',
            '*.min' => 'El campo :attribute no puede ser negativo.',
            '*.max' => 'El campo :attribute supera el valor máximo permitido.',
            '*.decimal' => 'El campo :attribute admite como máximo dos decimales.',
        ];
    }

    public function attributes(): array
    {
        return [
            'area_sin_preparar' => 'área sin preparar',
            'area_preparada' => 'área preparada',
            'area_sembrada' => 'área sembrada',
            'area_disponible' => 'área disponible',
        ];
    }
}
