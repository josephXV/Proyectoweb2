<?php

namespace Tests\Feature;

use App\Models\Finca;
use App\Models\Seccion;
use App\Models\UnidadProductiva;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UnidadProductivaTest extends TestCase
{
    use RefreshDatabase;

    private Seccion $seccion;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesSeeder::class);

        $finca = Finca::create([
            'codigo' => 'F-UP', 'nombre' => 'Finca de prueba', 'ubicacion' => 'Pital',
            'area_total' => 100, 'fecha_registro' => today()->toDateString(),
        ]);
        $lote = $finca->lotes()->create(['codigo' => 'L-UP', 'nombre' => 'Lote', 'area_total' => 40]);
        $this->seccion = $lote->secciones()->create([
            'codigo' => 'S-UP', 'nombre' => 'Sección', 'area_total' => 12.5,
            'fecha_registro' => today()->toDateString(),
        ]);
        $this->seccion->area()->create(['area_sembrada' => 5]);
    }

    private function autenticar(string $rol = 'administrador'): void
    {
        Sanctum::actingAs(User::where('email', "$rol@pina.test")->firstOrFail());
    }

    private function datos(array $cambios = []): array
    {
        return array_merge([
            'seccion_id' => $this->seccion->id, 'codigo' => 'UP-01', 'nombre' => 'Siembra norte',
            'area_sembrada' => 3.25, 'fecha_siembra' => today()->toDateString(),
        ], $cambios);
    }

    public function test_las_rutas_exigen_autenticacion(): void
    {
        $this->getJson('/api/unidades-productivas')->assertUnauthorized();
        $this->postJson('/api/unidades-productivas', $this->datos())->assertUnauthorized();
        $this->getJson('/api/unidades-productivas/1')->assertUnauthorized();
        $this->getJson("/api/secciones/{$this->seccion->id}/unidades-productivas")->assertUnauthorized();
    }

    public function test_administrador_registra_siembra_y_marca_seccion_en_uso(): void
    {
        $this->autenticar();
        $id = $this->postJson('/api/unidades-productivas', $this->datos())
            ->assertCreated()->assertJsonPath('area_sembrada', '3.25')
            ->assertJsonPath('estado', 'activa')->json('id');

        $this->assertDatabaseHas('unidades_productivas', ['id' => $id, 'seccion_id' => $this->seccion->id]);
        $this->assertDatabaseHas('secciones', ['id' => $this->seccion->id, 'estado_utilizacion' => 'en_uso']);
    }

    public function test_operario_registra_y_consultor_solo_consulta(): void
    {
        $this->autenticar('operario');
        $id = $this->postJson('/api/unidades-productivas', $this->datos())->assertCreated()->json('id');
        $this->autenticar('consultor');

        $this->getJson('/api/unidades-productivas')->assertOk()->assertJsonCount(1);
        $this->getJson("/api/unidades-productivas/{$id}")->assertOk();
        $this->getJson("/api/secciones/{$this->seccion->id}/unidades-productivas")->assertOk()->assertJsonCount(1);
        $this->postJson('/api/unidades-productivas', $this->datos(['codigo' => 'UP-02']))->assertForbidden();
        $this->assertDatabaseCount('unidades_productivas', 1);
    }

    public function test_admite_dos_superficies_con_fechas_distintas_hasta_el_limite(): void
    {
        $this->autenticar();
        $this->postJson('/api/unidades-productivas', $this->datos(['area_sembrada' => 3.25]))->assertCreated();
        $this->postJson('/api/unidades-productivas', $this->datos([
            'codigo' => 'UP-02', 'area_sembrada' => 1.75, 'fecha_siembra' => today()->subDays(10)->toDateString(),
        ]))->assertCreated();

        $this->getJson("/api/unidades-productivas?seccion_id={$this->seccion->id}")
            ->assertOk()->assertJsonCount(2);
        $this->assertDatabaseCount('unidades_productivas', 2);
    }

    public function test_rechaza_superar_el_area_sembrada_aunque_quede_area_total(): void
    {
        $this->autenticar();
        $this->postJson('/api/unidades-productivas', $this->datos())->assertCreated();
        $this->postJson('/api/unidades-productivas', $this->datos(['codigo' => 'UP-02', 'area_sembrada' => 1.76]))
            ->assertUnprocessable()->assertJsonValidationErrors('area_sembrada');
        $this->assertDatabaseCount('unidades_productivas', 1);
        $this->assertDatabaseHas('areas', ['seccion_id' => $this->seccion->id, 'area_sembrada' => 5]);
    }

    public function test_rechaza_una_unidad_si_la_seccion_no_tiene_area_sembrada_registrada(): void
    {
        $this->autenticar();
        $this->seccion->area()->delete();

        $this->postJson('/api/unidades-productivas', $this->datos())
            ->assertUnprocessable()->assertJsonValidationErrors('area_sembrada');

        $this->patchJson("/api/secciones/{$this->seccion->id}/areas", ['area_preparada' => 5])->assertOk();
        $this->postJson('/api/unidades-productivas', $this->datos())
            ->assertUnprocessable()->assertJsonValidationErrors('area_sembrada');

        $this->assertDatabaseCount('unidades_productivas', 0);
        $this->assertDatabaseHas('secciones', ['id' => $this->seccion->id, 'estado_utilizacion' => 'sin_uso']);
    }

    public function test_registro_y_reduccion_respetan_la_misma_superficie_sembrada(): void
    {
        $this->autenticar();
        $rutaAreas = "/api/secciones/{$this->seccion->id}/areas";

        $this->patchJson($rutaAreas, ['area_sembrada' => 5.5])->assertOk();
        $unidadId = $this->postJson('/api/unidades-productivas', $this->datos(['area_sembrada' => 5.5]))
            ->assertCreated()->json('id');
        $this->patchJson($rutaAreas, ['area_sembrada' => 5.49])
            ->assertUnprocessable()->assertJsonValidationErrors('area_sembrada');

        UnidadProductiva::findOrFail($unidadId)->update(['estado' => 'inactiva']);
        $this->patchJson($rutaAreas, ['area_sembrada' => 5])->assertOk();
        $this->postJson('/api/unidades-productivas', $this->datos(['codigo' => 'UP-02', 'area_sembrada' => 5]))
            ->assertCreated();
    }

    public function test_no_hay_desbordamiento_por_redondeo_decimal(): void
    {
        $this->autenticar();
        $this->seccion->area()->update(['area_sembrada' => 0.30]);
        $this->postJson('/api/unidades-productivas', $this->datos(['area_sembrada' => '0.10']))->assertCreated();
        $this->postJson('/api/unidades-productivas', $this->datos(['codigo' => 'UP-02', 'area_sembrada' => '0.20']))->assertCreated();
        $this->postJson('/api/unidades-productivas', $this->datos(['codigo' => 'UP-03', 'area_sembrada' => '0.01']))
            ->assertUnprocessable();
    }

    public function test_valida_campos_y_no_admite_superficies_sin_sembrar(): void
    {
        $this->autenticar();
        $this->postJson('/api/unidades-productivas', [])->assertUnprocessable()
            ->assertJsonValidationErrors(['seccion_id', 'codigo', 'nombre', 'area_sembrada', 'fecha_siembra']);

        foreach ([0, -1, '0.001', 100000000] as $area) {
            $this->postJson('/api/unidades-productivas', $this->datos(['area_sembrada' => $area]))
                ->assertUnprocessable()->assertJsonValidationErrors('area_sembrada');
        }

        $this->postJson('/api/unidades-productivas', $this->datos([
            'codigo' => str_repeat('C', 21), 'nombre' => '',
            'observaciones' => str_repeat('a', 1001), 'estado' => 'inactiva',
            'fecha_siembra' => today()->addDay()->toDateString(),
        ]))->assertUnprocessable()->assertJsonValidationErrors(['codigo', 'nombre', 'observaciones', 'estado', 'fecha_siembra']);
        $this->postJson('/api/unidades-productivas', $this->datos(['fecha_siembra' => '2026-02-30']))
            ->assertUnprocessable()->assertJsonValidationErrors('fecha_siembra');

        $this->assertDatabaseCount('unidades_productivas', 0);
        $this->assertDatabaseHas('secciones', ['id' => $this->seccion->id, 'estado_utilizacion' => 'sin_uso']);
    }

    public function test_codigo_es_unico_por_seccion_pero_admite_otra_seccion(): void
    {
        $this->autenticar();
        $this->postJson('/api/unidades-productivas', $this->datos())->assertCreated();
        $this->postJson('/api/unidades-productivas', $this->datos())
            ->assertUnprocessable()->assertJsonValidationErrors('codigo');

        $otra = $this->seccion->replicate();
        $otra->codigo = 'S-OTRA';
        $otra->save();
        $otra->area()->create(['area_sembrada' => 3.25]);
        $this->postJson('/api/unidades-productivas', $this->datos(['seccion_id' => $otra->id]))->assertCreated();

        $this->getJson("/api/unidades-productivas?seccion_id={$otra->id}")
            ->assertOk()->assertJsonCount(1)->assertJsonPath('0.seccion_id', $otra->id);
    }

    public function test_seccion_inexistente_o_eliminada_no_admite_registro(): void
    {
        $this->autenticar();
        $this->postJson('/api/unidades-productivas', $this->datos(['seccion_id' => 99999]))
            ->assertUnprocessable()->assertJsonValidationErrors('seccion_id');
        $this->seccion->delete();
        $this->postJson('/api/unidades-productivas', $this->datos())
            ->assertUnprocessable()->assertJsonValidationErrors('seccion_id');
    }

    public function test_no_se_registra_en_estructura_inactiva_o_eliminada(): void
    {
        $this->autenticar();
        $this->seccion->update(['estado_utilizacion' => 'inactiva']);
        $this->postJson('/api/unidades-productivas', $this->datos())->assertUnprocessable();
        $this->seccion->update(['estado_utilizacion' => 'sin_uso']);

        $lote = $this->seccion->lote;
        $lote->update(['estado' => 'inactivo']);
        $this->postJson('/api/unidades-productivas', $this->datos())->assertUnprocessable();
        $lote->update(['estado' => 'activo']);

        $finca = $lote->finca;
        $finca->update(['estado' => 'inactiva']);
        $this->postJson('/api/unidades-productivas', $this->datos())->assertUnprocessable();
        $finca->delete();
        $this->postJson('/api/unidades-productivas', $this->datos())->assertUnprocessable();
        $this->assertDatabaseCount('unidades_productivas', 0);
    }

    public function test_sin_unidades_sembradas_no_aparece_produccion(): void
    {
        $this->autenticar('consultor');
        $this->seccion->update(['estado_utilizacion' => 'en_uso']);
        $this->getJson('/api/unidades-productivas')->assertOk()->assertExactJson([]);
        $this->getJson("/api/secciones/{$this->seccion->id}/unidades-productivas")
            ->assertOk()->assertExactJson([]);
    }

    public function test_unidades_o_padres_inactivos_no_aparecen_en_produccion(): void
    {
        $this->autenticar();
        $id = $this->postJson('/api/unidades-productivas', $this->datos())->assertCreated()->json('id');
        $unidad = UnidadProductiva::findOrFail($id);
        $unidad->update(['estado' => 'inactiva']);
        $this->getJson('/api/unidades-productivas')->assertExactJson([]);
        $unidad->update(['estado' => 'activa']);
        $this->seccion->lote->finca->update(['estado' => 'inactiva']);
        $this->getJson('/api/unidades-productivas')->assertExactJson([]);
        $this->getJson("/api/unidades-productivas/{$id}")->assertNotFound();
        $this->assertDatabaseHas('unidades_productivas', ['id' => $id]);
    }

    public function test_no_se_puede_reducir_seccion_por_debajo_de_sus_unidades(): void
    {
        $this->autenticar();
        $this->postJson('/api/unidades-productivas', $this->datos(['area_sembrada' => 5]))->assertCreated();
        $this->patchJson("/api/secciones/{$this->seccion->id}", ['area_total' => 4.99])
            ->assertUnprocessable()->assertJsonValidationErrors('area_total');
        $this->patchJson("/api/secciones/{$this->seccion->id}", ['area_total' => 5])->assertOk();
    }

    public function test_no_se_elimina_ni_se_marca_sin_uso_una_seccion_sembrada(): void
    {
        $this->autenticar();
        $this->postJson('/api/unidades-productivas', $this->datos())->assertCreated();
        $this->deleteJson("/api/secciones/{$this->seccion->id}")->assertStatus(409);
        $this->patchJson("/api/secciones/{$this->seccion->id}", ['estado_utilizacion' => 'sin_uso'])
            ->assertUnprocessable()->assertJsonValidationErrors('estado_utilizacion');
        $this->patchJson("/api/secciones/{$this->seccion->id}", ['estado_utilizacion' => 'inactiva'])
            ->assertUnprocessable()->assertJsonValidationErrors('estado_utilizacion');
        $this->assertNotSoftDeleted('secciones', ['id' => $this->seccion->id]);
    }

    public function test_identificadores_inexistentes_y_filtros_invalidos(): void
    {
        $this->autenticar('consultor');
        $this->getJson('/api/unidades-productivas/99999')->assertNotFound();
        $this->getJson('/api/unidades-productivas/999999999999999999999999999999')->assertNotFound();
        $this->getJson('/api/secciones/99999/unidades-productivas')->assertNotFound();
        $this->getJson('/api/unidades-productivas?seccion_id=abc')->assertUnprocessable();
        $this->getJson('/api/unidades-productivas?seccion_id=99999')->assertOk()->assertExactJson([]);
    }
}
