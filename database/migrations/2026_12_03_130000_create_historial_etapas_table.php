<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('historial_etapas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('unidad_productiva_id')->constrained('unidades_productivas')->restrictOnDelete();
            $table->foreignId('etapa_productiva_id')->constrained('etapas_productivas')->restrictOnDelete();
            $table->date('fecha_inicio');
            $table->date('fecha_fin')->nullable();
            $table->text('observaciones')->nullable();
            $table->enum('estado', ['activa', 'finalizada'])->default('activa');
            $table->timestamps();
            $table->index(['unidad_productiva_id', 'fecha_inicio']);
        });

        if (DB::getDriverName() === 'sqlite') {
            /** Permite varias etapas finalizadas, pero solo una activa por unidad. */
            DB::statement("CREATE UNIQUE INDEX historial_etapas_unica_activa ON historial_etapas (unidad_productiva_id) WHERE estado = 'activa'");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('historial_etapas');
    }
};
