<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Datos iniciales del proyecto: roles, permisos, usuarios de prueba y
     * catálogo de etapas productivas. Así `php artisan migrate --seed` y
     * `php artisan db:seed` dejan la API lista para usar. Ambos seeders usan
     * firstOrCreate, de modo que pueden ejecutarse más de una vez.
     */
    public function run(): void
    {
        $this->call([
            RolesSeeder::class,
            EtapasProductivasSeeder::class,
        ]);
    }
}
