<?php

namespace Tests\Feature;

use App\Models\EtapaProductiva;
use App\Models\Finca;
use App\Models\HistorialEtapa;
use App\Models\UnidadProductiva;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Tests\TestCase;

class HistorialEtapaTest extends TestCase
{
    use RefreshDatabase;

    private UnidadProductiva $unidad;

    private EtapaProductiva $siembra;

    private EtapaProductiva $desarrollo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesSeeder::class);
        $finca = Finca::create([
            'codigo' => 'F-H', 'nombre' => 'Finca historial', 'ubicacion' => 'Pital',
            'area_total' => 100, 'fecha_registro' => today()->toDateString(),
        ]);
        $lote = $finca->lotes()->create(['codigo' => 'L-H', 'nombre' => 'Lote', 'area_total' => 20]);
        $seccion = $lote->secciones()->create([
            'codigo' => 'S-H', 'nombre' => 'Sección', 'area_total' => 10,
            'estado_utilizacion' => 'en_uso', 'fecha_registro' => today()->toDateString(),
        ]);
        $this->unidad = $seccion->unidadesProductivas()->create([
            'codigo' => 'U-H', 'nombre' => 'Unidad historial', 'area_sembrada' => 3,
            'fecha_siembra' => today()->subDays(20)->toDateString(),
        ]);
        $this->siembra = EtapaProductiva::factory()->create(['nombre' => 'Siembra', 'orden' => 2]);
        $this->desarrollo = EtapaProductiva::factory()->create(['nombre' => 'Desarrollo vegetativo', 'orden' => 3]);
    }

    private function autenticar(string $rol = 'administrador'): void
    {
        Sanctum::actingAs(User::where('email', "$rol@pina.test")->firstOrFail());
    }

    private function cambiar(?EtapaProductiva $etapa = null, array $cambios = []): TestResponse
    {
        return $this->patchJson("/api/unidades-productivas/{$this->unidad->id}/etapa", array_merge([
            'etapa_productiva_id' => ($etapa ?? $this->siembra)->id,
            'fecha_inicio' => today()->subDays(10)->toDateString(),
            'observaciones' => 'Primera etapa.',
        ], $cambios));
    }

    public function test_las_cinco_operaciones_requieren_token(): void
    {
        $this->cambiar()->assertUnauthorized();
        $this->getJson("/api/unidades-productivas/{$this->unidad->id}/etapa")->assertUnauthorized();
        $this->getJson("/api/unidades-productivas/{$this->unidad->id}/historial")->assertUnauthorized();
        $this->getJson("/api/secciones/{$this->unidad->seccion_id}/etapas-actuales")->assertUnauthorized();
        $this->getJson("/api/secciones/{$this->unidad->seccion_id}/historial-etapas")->assertUnauthorized();
    }

    public function test_asigna_primera_etapa_a_una_unidad_sembrada(): void
    {
        $this->autenticar();
        $this->cambiar()->assertOk()->assertJsonPath('estado', 'activa')
            ->assertJsonPath('fecha_fin', null)->assertJsonPath('etapa_productiva.nombre', 'Siembra');
        $this->assertDatabaseCount('historial_etapas', 1);
        $this->getJson("/api/unidades-productivas/{$this->unidad->id}/etapa")
            ->assertOk()->assertJsonPath('etapa_productiva_id', $this->siembra->id);
    }

    public function test_cambio_cierra_anterior_sin_perder_observaciones(): void
    {
        $this->autenticar();
        $primero = $this->cambiar()->assertOk()->json('id');
        $fecha = today()->subDays(5)->toDateString();
        $this->cambiar($this->desarrollo, ['fecha_inicio' => $fecha, 'observaciones' => 'Nueva etapa.'])
            ->assertOk()->assertJsonPath('estado', 'activa');
        $this->assertDatabaseHas('historial_etapas', [
            'id' => $primero, 'estado' => 'finalizada', 'fecha_fin' => $fecha, 'observaciones' => 'Primera etapa.',
        ]);
        $this->assertSame(1, $this->unidad->historialEtapas()->where('estado', 'activa')->count());
        $this->getJson("/api/unidades-productivas/{$this->unidad->id}/historial")
            ->assertOk()->assertJsonCount(2)->assertJsonPath('0.id', $primero)
            ->assertJsonPath('1.etapa_productiva_id', $this->desarrollo->id);
    }

    public function test_no_duplica_la_misma_etapa_actual(): void
    {
        $this->autenticar();
        $this->cambiar()->assertOk();
        $this->cambiar()->assertStatus(409);
        $this->assertDatabaseCount('historial_etapas', 1);
        $this->assertDatabaseHas('historial_etapas', ['estado' => 'activa', 'fecha_fin' => null]);
    }

    public function test_permite_cambio_el_mismo_dia_y_regreso_a_etapa_anterior(): void
    {
        $this->autenticar();
        $this->cambiar()->assertOk();
        $this->cambiar($this->desarrollo)->assertOk();
        $this->cambiar()->assertOk();
        $this->assertDatabaseCount('historial_etapas', 3);
        $this->assertSame(1, $this->unidad->historialEtapas()->where('estado', 'activa')->count());
    }

    public function test_rechaza_fechas_anteriores_a_siembra_o_etapa_actual(): void
    {
        $this->autenticar();
        $this->cambiar(null, ['fecha_inicio' => today()->subDays(21)->toDateString()])
            ->assertUnprocessable()->assertJsonValidationErrors('fecha_inicio');
        $this->cambiar()->assertOk();
        $this->cambiar($this->desarrollo, ['fecha_inicio' => today()->subDays(11)->toDateString()])
            ->assertUnprocessable()->assertJsonValidationErrors('fecha_inicio');
        $this->assertDatabaseCount('historial_etapas', 1);
        $this->assertDatabaseHas('historial_etapas', ['estado' => 'activa', 'fecha_fin' => null]);
    }

    public function test_valida_fechas_campos_obligatorios_y_catalogo(): void
    {
        $this->autenticar();
        $this->patchJson("/api/unidades-productivas/{$this->unidad->id}/etapa", [])
            ->assertUnprocessable()->assertJsonValidationErrors(['etapa_productiva_id', 'fecha_inicio']);
        $this->cambiar(null, ['etapa_productiva_id' => 99999])->assertUnprocessable()
            ->assertJsonValidationErrors('etapa_productiva_id');
        foreach (['2026-02-30', today()->addDay()->toDateString()] as $fecha) {
            $this->cambiar(null, ['fecha_inicio' => $fecha])->assertUnprocessable()->assertJsonValidationErrors('fecha_inicio');
        }
        $this->cambiar(null, ['observaciones' => str_repeat('x', 1001), 'fecha_fin' => today()->toDateString(), 'estado' => 'finalizada'])
            ->assertUnprocessable()->assertJsonValidationErrors(['observaciones', 'fecha_fin', 'estado']);
        $this->assertDatabaseCount('historial_etapas', 0);
    }

    public function test_no_asigna_etapa_inactiva_y_conserva_la_actual(): void
    {
        $this->autenticar();
        $this->cambiar()->assertOk();
        $this->desarrollo->update(['estado' => 'inactiva']);
        $this->cambiar($this->desarrollo)->assertUnprocessable()->assertJsonValidationErrors('etapa_productiva_id');
        $this->siembra->update(['estado' => 'inactiva']);
        $this->getJson("/api/unidades-productivas/{$this->unidad->id}/historial")
            ->assertOk()->assertJsonPath('0.etapa_productiva.nombre', 'Siembra');
        $this->assertDatabaseCount('historial_etapas', 1);
    }

    public function test_operario_cambia_y_consultor_solo_consulta(): void
    {
        $this->autenticar('operario');
        $this->cambiar()->assertOk();
        $this->autenticar('consultor');
        $this->getJson("/api/unidades-productivas/{$this->unidad->id}/etapa")->assertOk();
        $this->getJson("/api/unidades-productivas/{$this->unidad->id}/historial")->assertOk();
        $this->cambiar($this->desarrollo)->assertForbidden();
        $this->assertDatabaseCount('historial_etapas', 1);
    }

    public function test_sin_etapa_actual_es_404_e_historial_vacio(): void
    {
        $this->autenticar();
        $this->getJson("/api/unidades-productivas/{$this->unidad->id}/etapa")->assertNotFound();
        $this->getJson("/api/unidades-productivas/{$this->unidad->id}/historial")->assertExactJson([]);
        $this->getJson('/api/unidades-productivas/99999/historial')->assertNotFound();
        $this->getJson('/api/unidades-productivas/99999/etapa')->assertNotFound();
        $this->patchJson('/api/unidades-productivas/99999/etapa', [])->assertNotFound();
    }

    public function test_no_cambia_unidad_inactiva_sin_siembra_o_estructura_inactiva(): void
    {
        $this->autenticar();
        $this->unidad->update(['estado' => 'inactiva']);
        $this->cambiar()->assertUnprocessable();
        $this->unidad->update(['estado' => 'activa', 'area_sembrada' => 0]);
        $this->cambiar()->assertUnprocessable();
        $this->unidad->update(['area_sembrada' => 3]);
        $this->unidad->seccion->lote->finca->update(['estado' => 'inactiva']);
        $this->cambiar()->assertUnprocessable();
        $this->assertDatabaseCount('historial_etapas', 0);
    }

    public function test_historial_sigue_disponible_cuando_la_unidad_deja_de_producir(): void
    {
        $this->autenticar();
        $this->cambiar()->assertOk();
        $this->unidad->update(['estado' => 'inactiva']);
        $this->getJson("/api/unidades-productivas/{$this->unidad->id}/etapa")->assertNotFound();
        $this->getJson("/api/unidades-productivas/{$this->unidad->id}/historial")->assertOk()->assertJsonCount(1);
    }

    public function test_consulta_por_seccion_conserva_etapas_independientes(): void
    {
        $this->autenticar();
        $this->cambiar()->assertOk();
        $segunda = $this->unidad->replicate();
        $segunda->codigo = 'U-SEGUNDA';
        $segunda->save();
        $this->patchJson("/api/unidades-productivas/{$segunda->id}/etapa", [
            'etapa_productiva_id' => $this->desarrollo->id, 'fecha_inicio' => today()->toDateString(),
        ])->assertOk();
        $this->getJson("/api/secciones/{$this->unidad->seccion_id}/etapas-actuales")
            ->assertOk()->assertJsonCount(2)->assertJsonPath('0.etapa_actual.etapa_productiva_id', $this->siembra->id)
            ->assertJsonPath('1.etapa_actual.etapa_productiva_id', $this->desarrollo->id);
        $this->getJson("/api/secciones/{$this->unidad->seccion_id}/historial-etapas")->assertOk()->assertJsonCount(2);
        $this->getJson('/api/secciones/99999/historial-etapas')->assertNotFound();
    }

    public function test_sqlite_impide_dos_registros_activos_para_una_unidad(): void
    {
        $this->autenticar();
        $this->cambiar()->assertOk();
        $this->expectException(QueryException::class);
        HistorialEtapa::create([
            'unidad_productiva_id' => $this->unidad->id, 'etapa_productiva_id' => $this->desarrollo->id,
            'fecha_inicio' => today()->toDateString(),
        ]);
    }

    public function test_un_fallo_al_insertar_revierte_el_cierre_de_la_etapa_anterior(): void
    {
        $this->autenticar();
        $id = $this->cambiar()->assertOk()->json('id');
        HistorialEtapa::creating(function (): void {
            throw new RuntimeException('Fallo de inserción de prueba.');
        });
        $this->withoutExceptionHandling();

        try {
            $this->cambiar($this->desarrollo);
            $this->fail('Se esperaba el fallo de inserción.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Fallo de inserción de prueba.', $exception->getMessage());
        } finally {
            HistorialEtapa::flushEventListeners();
        }

        $this->assertDatabaseCount('historial_etapas', 1);
        $this->assertDatabaseHas('historial_etapas', ['id' => $id, 'estado' => 'activa', 'fecha_fin' => null]);
    }
}
