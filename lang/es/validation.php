<?php

/*
|--------------------------------------------------------------------------
| Mensajes de validación en español
|--------------------------------------------------------------------------
|
| Cubre las reglas usadas por la API. Las solicitudes con mensajes propios,
| como UpdateAreaRequest, conservan los suyos.
|
*/

return [

    'accepted' => 'El campo :attribute debe ser aceptado.',
    'array' => 'El campo :attribute debe ser un arreglo.',
    'before_or_equal' => 'El campo :attribute debe ser una fecha anterior o igual a :date.',
    'boolean' => 'El campo :attribute debe ser verdadero o falso.',
    'date' => 'El campo :attribute debe ser una fecha válida.',
    'date_format' => 'El campo :attribute debe tener el formato :format.',
    // AppServiceProvider convierte :decimal de "0,2" en "entre 0 y 2".
    'decimal' => 'El campo :attribute debe tener :decimal decimales.',
    'email' => 'El campo :attribute debe ser una dirección de correo válida.',
    'exists' => 'El valor seleccionado en :attribute no existe.',
    'gt' => [
        'numeric' => 'El campo :attribute debe ser mayor que :value.',
        'string' => 'El campo :attribute debe tener más de :value caracteres.',
    ],
    'in' => 'El valor seleccionado en :attribute no es válido.',
    'integer' => 'El campo :attribute debe ser un número entero.',
    'max' => [
        'array' => 'El campo :attribute no debe tener más de :max elementos.',
        'numeric' => 'El campo :attribute no debe ser mayor que :max.',
        'string' => 'El campo :attribute no debe tener más de :max caracteres.',
    ],
    'min' => [
        'array' => 'El campo :attribute debe tener al menos :min elementos.',
        'numeric' => 'El campo :attribute debe ser al menos :min.',
        'string' => 'El campo :attribute debe tener al menos :min caracteres.',
    ],
    'numeric' => 'El campo :attribute debe ser un número.',
    'prohibited' => 'El campo :attribute no está permitido.',
    'required' => 'El campo :attribute es obligatorio.',
    'string' => 'El campo :attribute debe ser texto.',
    'unique' => 'El valor de :attribute ya está registrado.',

    'custom' => [],

    'values' => [
        'fecha_inicio' => ['today' => 'hoy'],
        'fecha_siembra' => ['today' => 'hoy'],
    ],

    'attributes' => [
        'area_disponible' => 'área disponible',
        'area_preparada' => 'área preparada',
        'area_sembrada' => 'área sembrada',
        'area_sin_preparar' => 'área sin preparar',
        'area_total' => 'área total',
        'codigo' => 'código',
        'descripcion' => 'descripción',
        'email' => 'correo electrónico',
        'estado' => 'estado',
        'estado_utilizacion' => 'estado de utilización',
        'etapa_productiva_id' => 'etapa productiva',
        'fecha_fin' => 'fecha de fin',
        'fecha_inicio' => 'fecha de inicio',
        'fecha_registro' => 'fecha de registro',
        'fecha_siembra' => 'fecha de siembra',
        'finca_id' => 'finca',
        'lote_id' => 'lote',
        'nombre' => 'nombre',
        'observaciones' => 'observaciones',
        'orden' => 'orden',
        'password' => 'contraseña',
        'seccion_id' => 'sección',
        'ubicacion' => 'ubicación',
    ],

];
