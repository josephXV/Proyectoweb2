<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lotes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('finca_id')->constrained('fincas');
            $table->string('codigo', 20);
            $table->string('nombre', 100);
            $table->decimal('area_total', 10, 2);
            $table->enum('estado', ['activo', 'inactivo'])->default('activo');
            $table->timestamps();
            $table->softDeletes();

            // El código no se repite dentro de una misma finca.
            $table->unique(['finca_id', 'codigo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lotes');
    }
};
