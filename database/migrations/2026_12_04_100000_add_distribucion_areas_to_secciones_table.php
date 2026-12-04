<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Distribución de áreas de la sección en hectáreas (RF-04).
     * Cada hectárea pertenece a una sola categoría, por lo que la suma
     * de las cuatro no puede superar el área total de la sección.
     */
    public function up(): void
    {
        Schema::table('secciones', function (Blueprint $table) {
            $table->decimal('area_sin_preparar', 10, 2)->default(0);
            $table->decimal('area_preparada', 10, 2)->default(0);
            $table->decimal('area_sembrada', 10, 2)->default(0);
            $table->decimal('area_disponible', 10, 2)->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('secciones', function (Blueprint $table) {
            $table->dropColumn(['area_sin_preparar', 'area_preparada', 'area_sembrada', 'area_disponible']);
        });
    }
};
