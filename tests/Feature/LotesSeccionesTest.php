<?php

namespace Tests\Feature;

use App\Models\Finca;
use App\Models\Lote;
use App\Models\Seccion;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LotesSeccionesTest extends TestCase
{
    use RefreshDatabase;

    private Finca $finca;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesSeeder::class);

        $this->finca = Finca::create([
            'nombre' => 'Finca La Esperanza',
            'codigo' => 'F-001',
            'ubicacion' => 'Pital, San Carlos',
            'area_total' => 100,
            'fecha_registro' => now()->toDateString(),
        ]);
    }

    private function como(string $rol): void
    {
        Sanctum::actingAs(User::where('email', "$rol@pina.test")->first());
    }

    private function crearLote(array $datos = []): Lote
    {
        return $this->finca->lotes()->create(array_merge([
            'codigo' => 'L-01', 'nombre' => 'Lote norte', 'area_total' => 40,
        ], $datos));
    }

    private function crearSeccion(Lote $lote, array $datos = []): Seccion
    {
        return $lote->secciones()->create(array_merge([
            'codigo' => 'S-01', 'nombre' => 'Sección 1', 'area_total' => 10,
            'fecha_registro' => now()->toDateString(),
        ], $datos));
    }

    // ---------- Lotes ----------

    public function test_registra_un_lote_en_una_finca(): void
    {
        $this->como('administrador');

        $this->postJson("/api/fincas/{$this->finca->id}/lotes", [
            'codigo' => 'L-01', 'nombre' => 'Lote norte', 'area_total' => 40.5,
        ])
            ->assertCreated()
            ->assertJson([
                'finca_id' => $this->finca->id,
                'codigo' => 'L-01',
                'area_total' => 40.5,
                'estado' => 'activo',
            ]);
    }

    public function test_no_registra_lote_con_datos_invalidos(): void
    {
        $this->como('administrador');

        $this->postJson("/api/fincas/{$this->finca->id}/lotes", ['area_total' => -5])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['codigo', 'nombre', 'area_total']);
    }

    public function test_codigo_de_lote_es_unico_dentro_de_la_finca(): void
    {
        $this->como('administrador');
        $this->crearLote();

        $this->postJson("/api/fincas/{$this->finca->id}/lotes", [
            'codigo' => 'L-01', 'nombre' => 'Otro', 'area_total' => 5,
        ])->assertUnprocessable()->assertJsonValidationErrors('codigo');
    }

    public function test_lotes_no_superan_el_area_de_la_finca(): void
    {
        $this->como('administrador');
        $this->crearLote(['area_total' => 80]);

        $this->postJson("/api/fincas/{$this->finca->id}/lotes", [
            'codigo' => 'L-02', 'nombre' => 'Lote sur', 'area_total' => 30,
        ])->assertUnprocessable()->assertJsonValidationErrors('area_total');
    }

    public function test_no_registra_lote_en_finca_inexistente_o_eliminada(): void
    {
        $this->como('administrador');
        $datos = ['codigo' => 'L-01', 'nombre' => 'Lote', 'area_total' => 5];

        $this->postJson('/api/fincas/999/lotes', $datos)->assertNotFound();

        $this->finca->delete();
        $this->postJson("/api/fincas/{$this->finca->id}/lotes", $datos)->assertNotFound();
    }

    public function test_lista_y_muestra_lotes(): void
    {
        $this->como('consultor');
        $lote = $this->crearLote();

        $this->getJson('/api/lotes')->assertOk()->assertJsonCount(1);
        $this->getJson("/api/lotes?finca_id={$this->finca->id}")->assertOk()->assertJsonCount(1);
        $this->getJson('/api/lotes?finca_id=999')->assertOk()->assertJsonCount(0);

        $this->getJson("/api/lotes/{$lote->id}")
            ->assertOk()
            ->assertJsonPath('finca.codigo', 'F-001')
            ->assertJsonPath('secciones_count', 0);

        $this->getJson('/api/lotes/999')->assertNotFound();
    }

    public function test_estructura_exige_superficies_de_hasta_dos_decimales(): void
    {
        $this->como('administrador');
        $lote = $this->crearLote();
        $seccion = $this->crearSeccion($lote);

        $this->patchJson("/api/fincas/{$this->finca->id}", ['area_total' => 100.001])
            ->assertUnprocessable()->assertJsonValidationErrors('area_total');
        $this->postJson("/api/fincas/{$this->finca->id}/lotes", [
            'codigo' => 'L-DEC', 'nombre' => 'Lote de prueba', 'area_total' => 0.001,
        ])->assertUnprocessable()->assertJsonValidationErrors('area_total');
        $this->patchJson("/api/secciones/{$seccion->id}", ['area_total' => 10.001])
            ->assertUnprocessable()->assertJsonValidationErrors('area_total');

        $this->assertDatabaseHas('fincas', ['id' => $this->finca->id, 'area_total' => 100]);
        $this->assertDatabaseMissing('lotes', ['codigo' => 'L-DEC']);
        $this->assertDatabaseHas('secciones', ['id' => $seccion->id, 'area_total' => 10]);
    }

    public function test_padres_eliminados_dejan_la_estructura_fuera_de_consultas_y_actualizaciones(): void
    {
        $this->como('administrador');
        $lote = $this->crearLote();
        $seccion = $this->crearSeccion($lote);
        $this->finca->delete();

        $this->getJson('/api/lotes')->assertOk()->assertExactJson([]);
        $this->getJson("/api/lotes/{$lote->id}")->assertNotFound();
        $this->getJson("/api/lotes/{$lote->id}/secciones")->assertNotFound();
        $this->patchJson("/api/lotes/{$lote->id}", ['area_total' => 39])->assertNotFound();

        $this->getJson('/api/secciones')->assertOk()->assertExactJson([]);
        $this->getJson("/api/secciones/{$seccion->id}")->assertNotFound();
        $this->patchJson("/api/secciones/{$seccion->id}", ['area_total' => 9])->assertNotFound();
        $this->postJson('/api/secciones', [
            'lote_id' => $lote->id, 'codigo' => 'S-OTRA', 'nombre' => 'Sección de prueba', 'area_total' => 1,
        ])->assertNotFound();

        $this->assertDatabaseHas('lotes', ['id' => $lote->id, 'area_total' => 40]);
        $this->assertDatabaseHas('secciones', ['id' => $seccion->id, 'area_total' => 10]);
    }

    public function test_migracion_conserva_las_areas_anteriores_al_retirar_las_columnas(): void
    {
        $lote = $this->crearLote();
        $seccion = $this->crearSeccion($lote);
        $sinDistribucion = $this->crearSeccion($lote, ['codigo' => 'S-SEGUNDA']);

        (require database_path('migrations/2026_12_04_100000_add_distribucion_areas_to_secciones_table.php'))->up();
        DB::table('secciones')->where('id', $seccion->id)->update(['area_preparada' => 2.5, 'area_sembrada' => 3.75]);

        (require database_path('migrations/2026_12_04_105000_preserve_distribucion_areas.php'))->up();
        (require database_path('migrations/2026_12_04_110000_remove_distribucion_areas_from_secciones_table.php'))->up();

        $this->assertDatabaseHas('areas', ['seccion_id' => $seccion->id, 'area_preparada' => 2.5, 'area_sembrada' => 3.75]);
        $this->assertDatabaseMissing('areas', ['seccion_id' => $sinDistribucion->id]);
        $this->assertFalse(Schema::hasColumn('secciones', 'area_sembrada'));
    }

    public function test_migracion_detiene_una_distribucion_incompatible_sin_perder_datos(): void
    {
        $lote = $this->crearLote();
        $primera = $this->crearSeccion($lote);
        $segunda = $this->crearSeccion($lote, ['codigo' => 'S-SEGUNDA']);
        $segunda->area()->create(['area_sembrada' => 4]);

        (require database_path('migrations/2026_12_04_100000_add_distribucion_areas_to_secciones_table.php'))->up();
        DB::table('secciones')->whereIn('id', [$primera->id, $segunda->id])->update(['area_sembrada' => 3]);

        try {
            (require database_path('migrations/2026_12_04_105000_preserve_distribucion_areas.php'))->up();
            $this->fail('La migración debe detenerse si hay dos distribuciones distintas.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString("La sección {$segunda->id}", $e->getMessage());
        }

        $this->assertDatabaseHas('secciones', ['id' => $segunda->id, 'area_sembrada' => 3]);
        $this->assertDatabaseHas('areas', ['seccion_id' => $segunda->id, 'area_sembrada' => 4]);
        $this->assertDatabaseMissing('areas', ['seccion_id' => $primera->id]);
    }

    public function test_actualiza_un_lote(): void
    {
        $this->como('administrador');
        $lote = $this->crearLote();

        $this->patchJson("/api/lotes/{$lote->id}", ['nombre' => 'Lote renombrado', 'estado' => 'inactivo'])
            ->assertOk()
            ->assertJson(['nombre' => 'Lote renombrado', 'estado' => 'inactivo', 'codigo' => 'L-01']);

        $this->putJson("/api/lotes/{$lote->id}", ['area_total' => 200])
            ->assertUnprocessable()->assertJsonValidationErrors('area_total');

        $this->patchJson("/api/lotes/{$lote->id}", ['finca_id' => 2])
            ->assertUnprocessable()->assertJsonValidationErrors('finca_id');
    }

    public function test_area_del_lote_no_baja_de_la_suma_de_sus_secciones(): void
    {
        $this->como('administrador');
        $lote = $this->crearLote();
        $this->crearSeccion($lote, ['area_total' => 30]);

        $this->patchJson("/api/lotes/{$lote->id}", ['area_total' => 20])
            ->assertUnprocessable()->assertJsonValidationErrors('area_total');

        $this->patchJson("/api/lotes/{$lote->id}", ['area_total' => 30])->assertOk();
    }

    public function test_area_de_la_finca_no_baja_de_la_suma_de_sus_lotes(): void
    {
        $this->como('administrador');
        $this->crearLote(['area_total' => 40]);
        $this->crearLote(['codigo' => 'L-02', 'area_total' => 30, 'estado' => 'inactivo']);

        $this->patchJson("/api/fincas/{$this->finca->id}", ['area_total' => 60])
            ->assertUnprocessable()->assertJsonValidationErrors('area_total');

        $this->patchJson("/api/fincas/{$this->finca->id}", ['area_total' => 70])->assertOk();
    }

    public function test_no_elimina_finca_con_lotes(): void
    {
        $this->como('administrador');
        $lote = $this->crearLote(['estado' => 'inactivo']);

        $this->deleteJson("/api/fincas/{$this->finca->id}")->assertStatus(409);
        $this->assertNotSoftDeleted('fincas', ['id' => $this->finca->id]);

        $this->deleteJson("/api/lotes/{$lote->id}")->assertOk();
        $this->deleteJson("/api/fincas/{$this->finca->id}")->assertOk();
        $this->assertSoftDeleted('fincas', ['id' => $this->finca->id]);
    }

    public function test_elimina_lote_logicamente(): void
    {
        $this->como('administrador');
        $lote = $this->crearLote();

        $this->deleteJson("/api/lotes/{$lote->id}")->assertOk();

        $this->assertSoftDeleted('lotes', ['id' => $lote->id, 'estado' => 'inactivo']);
        $this->getJson("/api/lotes/{$lote->id}")->assertNotFound();
    }

    public function test_no_elimina_lote_con_secciones(): void
    {
        $this->como('administrador');
        $lote = $this->crearLote();
        $this->crearSeccion($lote);

        $this->deleteJson("/api/lotes/{$lote->id}")->assertStatus(409);
        $this->assertNotSoftDeleted('lotes', ['id' => $lote->id]);
    }

    public function test_lista_secciones_de_un_lote(): void
    {
        $this->como('consultor');
        $lote = $this->crearLote();
        $otro = $this->crearLote(['codigo' => 'L-02', 'area_total' => 10]);
        $this->crearSeccion($lote, ['codigo' => 'S-01']);
        $this->crearSeccion($lote, ['codigo' => 'S-02']);
        $this->crearSeccion($otro, ['codigo' => 'S-01']);

        $this->getJson("/api/lotes/{$lote->id}/secciones")
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.codigo', 'S-01');
    }

    // ---------- Secciones ----------

    public function test_registra_una_seccion(): void
    {
        $this->como('administrador');
        $lote = $this->crearLote();

        $this->postJson('/api/secciones', [
            'lote_id' => $lote->id, 'codigo' => 'S-01', 'nombre' => 'Sección 1', 'area_total' => 12.75,
        ])
            ->assertCreated()
            ->assertJson([
                'lote_id' => $lote->id,
                'area_total' => 12.75,
                'estado_utilizacion' => 'sin_uso',
                'fecha_registro' => now()->toDateString(),
            ]);
    }

    public function test_no_registra_seccion_invalida(): void
    {
        $this->como('administrador');
        $lote = $this->crearLote();

        $this->postJson('/api/secciones', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['lote_id', 'codigo', 'nombre', 'area_total']);

        $this->postJson('/api/secciones', [
            'lote_id' => 999, 'codigo' => 'S-01', 'nombre' => 'X', 'area_total' => 1,
        ])->assertUnprocessable()->assertJsonValidationErrors('lote_id');

        $this->postJson('/api/secciones', [
            'lote_id' => $lote->id, 'codigo' => 'S-01', 'nombre' => 'X', 'area_total' => 1,
            'estado_utilizacion' => 'otro',
        ])->assertUnprocessable()->assertJsonValidationErrors('estado_utilizacion');
    }

    public function test_no_registra_seccion_en_lote_eliminado(): void
    {
        $this->como('administrador');
        $lote = $this->crearLote();
        $lote->delete();

        $this->postJson('/api/secciones', [
            'lote_id' => $lote->id, 'codigo' => 'S-01', 'nombre' => 'X', 'area_total' => 1,
        ])->assertUnprocessable()->assertJsonValidationErrors('lote_id');
    }

    public function test_secciones_no_superan_el_area_del_lote(): void
    {
        $this->como('administrador');
        $lote = $this->crearLote();
        $this->crearSeccion($lote, ['area_total' => 35]);

        $this->postJson('/api/secciones', [
            'lote_id' => $lote->id, 'codigo' => 'S-02', 'nombre' => 'X', 'area_total' => 6,
        ])->assertUnprocessable()->assertJsonValidationErrors('area_total');

        $this->postJson('/api/secciones', [
            'lote_id' => $lote->id, 'codigo' => 'S-02', 'nombre' => 'X', 'area_total' => 5,
        ])->assertCreated();
    }

    public function test_codigo_de_seccion_es_unico_dentro_del_lote(): void
    {
        $this->como('administrador');
        $lote = $this->crearLote();
        $otro = $this->crearLote(['codigo' => 'L-02', 'area_total' => 10]);
        $this->crearSeccion($lote);

        $datos = ['codigo' => 'S-01', 'nombre' => 'X', 'area_total' => 1];

        $this->postJson('/api/secciones', ['lote_id' => $lote->id, ...$datos])
            ->assertUnprocessable()->assertJsonValidationErrors('codigo');

        $this->postJson('/api/secciones', ['lote_id' => $otro->id, ...$datos])->assertCreated();
    }

    public function test_lista_y_muestra_secciones(): void
    {
        $this->como('consultor');
        $lote = $this->crearLote();
        $seccion = $this->crearSeccion($lote);

        $this->getJson('/api/secciones')->assertOk()->assertJsonCount(1);
        $this->getJson('/api/secciones?estado_utilizacion=en_uso')->assertOk()->assertJsonCount(0);

        $this->getJson("/api/secciones/{$seccion->id}")
            ->assertOk()
            ->assertJsonPath('lote.codigo', 'L-01');

        $this->getJson('/api/secciones/999')->assertNotFound();
    }

    public function test_actualiza_una_seccion(): void
    {
        $this->como('administrador');
        $lote = $this->crearLote();
        $seccion = $this->crearSeccion($lote);

        $this->patchJson("/api/secciones/{$seccion->id}", ['estado_utilizacion' => 'en_uso', 'area_total' => 40])
            ->assertOk()
            ->assertJson(['estado_utilizacion' => 'en_uso', 'area_total' => 40]);

        $this->patchJson("/api/secciones/{$seccion->id}", ['area_total' => 41])
            ->assertUnprocessable()->assertJsonValidationErrors('area_total');

        $this->patchJson("/api/secciones/{$seccion->id}", ['lote_id' => 5])
            ->assertUnprocessable()->assertJsonValidationErrors('lote_id');
    }

    public function test_area_de_la_seccion_no_baja_de_la_superficie_distribuida(): void
    {
        // Simula la tabla `areas` del módulo RF-04 si todavía no está migrada.
        if (! Schema::hasTable(Seccion::TABLA_AREAS)) {
            Schema::create(Seccion::TABLA_AREAS, function (Blueprint $table) {
                $table->id();
                $table->foreignId('seccion_id')->unique();
                foreach (Seccion::CATEGORIAS_AREA as $columna) {
                    $table->decimal($columna, 10, 2)->default(0);
                }
                $table->timestamps();
            });
        }

        $this->como('administrador');
        $lote = $this->crearLote();
        $seccion = $this->crearSeccion($lote, ['area_total' => 12.5]);

        $this->assertSame(0.0, $seccion->areaDistribuida());

        DB::table(Seccion::TABLA_AREAS)->insert([
            'seccion_id' => $seccion->id,
            ...array_combine(Seccion::CATEGORIAS_AREA, [3, 4, 2.5, 2.5]),
        ]);

        $this->assertSame(12.0, $seccion->areaDistribuida());

        $this->patchJson("/api/secciones/{$seccion->id}", ['area_total' => 10])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('area_total');

        $this->patchJson("/api/secciones/{$seccion->id}", ['area_total' => 11.99])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('area_total');

        $this->assertSame(12.5, $seccion->fresh()->area_total);

        $this->patchJson("/api/secciones/{$seccion->id}", ['area_total' => 12])
            ->assertOk()
            ->assertJson(['area_total' => 12]);
    }

    public function test_elimina_seccion_logicamente_y_libera_area(): void
    {
        $this->como('administrador');
        $lote = $this->crearLote();
        $seccion = $this->crearSeccion($lote, ['area_total' => 40]);

        $this->deleteJson("/api/secciones/{$seccion->id}")->assertOk();

        $this->assertSoftDeleted('secciones', ['id' => $seccion->id, 'estado_utilizacion' => 'inactiva']);
        $this->getJson("/api/lotes/{$lote->id}/secciones")->assertOk()->assertJsonCount(0);
        $this->deleteJson("/api/lotes/{$lote->id}")->assertOk();
    }

    // ---------- Seguridad ----------

    public function test_sin_token_responde_401(): void
    {
        $this->getJson('/api/lotes')->assertUnauthorized();
        $this->getJson('/api/secciones')->assertUnauthorized();
    }

    public function test_sin_permiso_de_estructura_responde_403(): void
    {
        $lote = $this->crearLote();
        $seccion = $this->crearSeccion($lote);

        foreach (['consultor', 'operario'] as $rol) {
            $this->como($rol);

            $this->postJson("/api/fincas/{$this->finca->id}/lotes", [])->assertForbidden();
            $this->patchJson("/api/lotes/{$lote->id}", [])->assertForbidden();
            $this->deleteJson("/api/lotes/{$lote->id}")->assertForbidden();
            $this->postJson('/api/secciones', [])->assertForbidden();
            $this->patchJson("/api/secciones/{$seccion->id}", [])->assertForbidden();
            $this->deleteJson("/api/secciones/{$seccion->id}")->assertForbidden();
        }
    }
}
