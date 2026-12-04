<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * La distribución de áreas se guarda en la tabla `areas` del módulo RF-04
     * (relación uno a uno con secciones), así que estas columnas sobran.
     */
    public function up(): void
    {
        Schema::table('secciones', function (Blueprint $table) {
            $table->dropColumn(['area_sin_preparar', 'area_preparada', 'area_sembrada', 'area_disponible']);
        });
    }

    public function down(): void
    {
        Schema::table('secciones', function (Blueprint $table) {
            $table->decimal('area_sin_preparar', 10, 2)->default(0);
            $table->decimal('area_preparada', 10, 2)->default(0);
            $table->decimal('area_sembrada', 10, 2)->default(0);
            $table->decimal('area_disponible', 10, 2)->default(0);
        });
    }
};
