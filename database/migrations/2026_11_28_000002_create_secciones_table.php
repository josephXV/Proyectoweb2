<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('secciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lote_id')->constrained('lotes');
            $table->string('codigo', 20);
            $table->string('nombre', 100);
            $table->decimal('area_total', 10, 2);
            $table->enum('estado_utilizacion', ['disponible', 'en_uso', 'inactiva'])->default('disponible');
            $table->date('fecha_registro');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['lote_id', 'codigo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('secciones');
    }
};
