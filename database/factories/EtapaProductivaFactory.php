<?php

namespace Database\Factories;

use App\Models\EtapaProductiva;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<EtapaProductiva> */
class EtapaProductivaFactory extends Factory
{
    protected $model = EtapaProductiva::class;

    public function definition(): array
    {
        return [
            'nombre' => fake()->unique()->words(3, true),
            'descripcion' => fake()->sentence(),
            'orden' => fake()->numberBetween(1, 100),
            'estado' => 'activa',
        ];
    }
}
