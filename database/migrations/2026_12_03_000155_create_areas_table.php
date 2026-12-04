
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('areas', function (Blueprint $table) {
            $table->id();

            $table->foreignId('seccion_id')
                ->unique()
                ->constrained('secciones');

            $table->decimal('area_sin_preparar', 10, 2)->default(0);
            $table->decimal('area_preparada', 10, 2)->default(0);
            $table->decimal('area_sembrada', 10, 2)->default(0);
            $table->decimal('area_disponible', 10, 2)->default(0);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('areas');
    }
};
