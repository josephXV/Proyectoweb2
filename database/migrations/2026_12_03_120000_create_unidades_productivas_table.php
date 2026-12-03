<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unidades_productivas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seccion_id')->constrained('secciones')->restrictOnDelete();
            $table->string('codigo', 20);
            $table->string('nombre', 100);
            $table->decimal('area_sembrada', 10, 2);
            $table->date('fecha_siembra');
            $table->text('observaciones')->nullable();
            $table->enum('estado', ['activa', 'inactiva'])->default('activa');
            $table->timestamps();
            $table->unique(['seccion_id', 'codigo']);
            $table->index(['seccion_id', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unidades_productivas');
    }
};
