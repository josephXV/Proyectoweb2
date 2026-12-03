<?php

namespace Tests\Feature;

use App\Models\EtapaProductiva;
use App\Models\Finca;
use App\Models\Seccion;
use App\Models\UnidadProductiva;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ConsultaEtapaTest extends TestCase
{
    use RefreshDatabase;

    private Seccion $seccion;

    private EtapaProductiva $etapa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesSeeder::class);
        $finca = Finca::create([
            'codigo' => 'F-C', 'nombre' => 'Finca consultas', 'ubicacion' => 'Pital',
            'area_total' => 100, 'fecha_registro' => today()->toDateString(),
        ]);
        $lote = $finca->lotes()->create(['codigo' => 'L-C', 'nombre' => 'Lote', 'area_total' => 40]);
        $this->seccion = $lote->secciones()->create([
            'codigo' => 'S-C', 'nombre' => 'Sección', 'area_total' => 10,
            'estado_utilizacion' => 'en_uso', 'fecha_registro' => today()->toDateString(),
        ]);
        $this->etapa = EtapaProductiva::factory()->create();
    }

    private function autenticar(string $rol = 'consultor'): void
    {
        Sanctum::actingAs(User::where('email', "$rol@pina.test")->firstOrFail());
    }

    private function unidad(string $codigo, float $area, ?Seccion $seccion = null, ?EtapaProductiva $etapa = null): UnidadProductiva
    {
        $unidad = ($seccion ?? $this->seccion)->unidadesProductivas()->create([
            'codigo' => $codigo, 'nombre' => $codigo, 'area_sembrada' => $area,
            'fecha_siembra' => today()->subDays(20)->toDateString(),
        ]);
        $unidad->historialEtapas()->create([
            'etapa_productiva_id' => ($etapa ?? $this->etapa)->id,
            'fecha_inicio' => today()->subDays(10)->toDateString(),
        ]);

        return $unidad;
    }

    public function test_las_consultas_exigen_token(): void
    {
        foreach (['secciones', 'unidades-productivas', 'resumen'] as $recurso) {
            $this->getJson("/api/etapas-productivas/{$this->etapa->id}/{$recurso}")->assertUnauthorized();
        }
    }

    public function test_tres_roles_pueden_consultar_y_sin_permiso_es_403(): void
    {
        $this->unidad('UP-1', 2);
        foreach (['consultor', 'operario', 'administrador'] as $rol) {
            $this->autenticar($rol);
            foreach (['secciones', 'unidades-productivas', 'resumen'] as $recurso) {
                $this->getJson("/api/etapas-productivas/{$this->etapa->id}/{$recurso}")->assertOk();
            }
        }

        Sanctum::actingAs(User::factory()->create());
        $this->getJson("/api/etapas-productivas/{$this->etapa->id}/resumen")->assertForbidden();
    }

    public function test_dos_unidades_de_una_seccion_no_duplican_seccion_ni_hectareas(): void
    {
        $this->autenticar();
        $this->unidad('UP-1', 1.25);
        $this->unidad('UP-2', 1.50);

        $this->getJson("/api/etapas-productivas/{$this->etapa->id}/secciones")
            ->assertOk()->assertJsonCount(1)->assertJsonCount(2, '0.unidades_productivas')
            ->assertJsonPath('0.id', $this->seccion->id);
        $this->getJson("/api/etapas-productivas/{$this->etapa->id}/unidades-productivas")
            ->assertOk()->assertJsonCount(2);
        $this->getJson("/api/etapas-productivas/{$this->etapa->id}/resumen")
            ->assertOk()->assertJsonPath('cantidad_secciones', 1)
            ->assertJsonPath('cantidad_unidades', 2)->assertJsonPath('area_sembrada', '2.75');
    }

    public function test_cuenta_distintas_secciones_de_una_misma_etapa(): void
    {
        $this->autenticar();
        $otra = $this->seccion->replicate();
        $otra->codigo = 'S-OTRA';
        $otra->save();
        $this->unidad('UP-1', 2);
        $this->unidad('UP-2', 3, $otra);

        $this->getJson("/api/etapas-productivas/{$this->etapa->id}/resumen")
            ->assertOk()->assertJsonPath('cantidad_secciones', 2)
            ->assertJsonPath('cantidad_unidades', 2)->assertJsonPath('area_sembrada', '5.00');
    }

    public function test_ignora_historial_y_solo_muestra_etapa_vigente(): void
    {
        $this->autenticar('administrador');
        $unidad = $this->unidad('UP-1', 3);
        $otra = EtapaProductiva::factory()->create();
        $this->patchJson("/api/unidades-productivas/{$unidad->id}/etapa", [
            'etapa_productiva_id' => $otra->id, 'fecha_inicio' => today()->toDateString(),
        ])->assertOk();

        $this->getJson("/api/etapas-productivas/{$this->etapa->id}/secciones")->assertOk()->assertExactJson([]);
        $this->getJson("/api/etapas-productivas/{$this->etapa->id}/resumen")
            ->assertJsonPath('cantidad_unidades', 0)->assertJsonPath('area_sembrada', '0.00');
        $this->getJson("/api/etapas-productivas/{$otra->id}/resumen")
            ->assertJsonPath('cantidad_unidades', 1)->assertJsonPath('area_sembrada', '3.00');
    }

    public function test_seccion_en_dos_etapas_solo_incluye_las_unidades_correspondientes(): void
    {
        $this->autenticar();
        $incluida = $this->unidad('UP-1', 2);
        $otra = EtapaProductiva::factory()->create();
        $this->unidad('UP-2', 3, null, $otra);

        $this->getJson("/api/etapas-productivas/{$this->etapa->id}/secciones")
            ->assertOk()->assertJsonCount(1)->assertJsonCount(1, '0.unidades_productivas')
            ->assertJsonPath('0.unidades_productivas.0.id', $incluida->id);
        $this->getJson("/api/etapas-productivas/{$this->etapa->id}/resumen")->assertJsonPath('area_sembrada', '2.00');
        $this->getJson("/api/etapas-productivas/{$otra->id}/resumen")->assertJsonPath('area_sembrada', '3.00');
    }

    public function test_estructura_o_unidad_inactiva_eliminada_y_sin_siembra_no_se_cuentan(): void
    {
        $this->autenticar();
        $unidad = $this->unidad('UP-1', 2);
        $unidad->update(['estado' => 'inactiva']);
        $this->getJson("/api/etapas-productivas/{$this->etapa->id}/resumen")->assertJsonPath('cantidad_unidades', 0);
        $unidad->update(['estado' => 'activa', 'area_sembrada' => 0]);
        $this->getJson("/api/etapas-productivas/{$this->etapa->id}/secciones")->assertExactJson([]);
        $unidad->update(['area_sembrada' => 2]);
        $this->seccion->lote->update(['estado' => 'inactivo']);
        $this->getJson("/api/etapas-productivas/{$this->etapa->id}/resumen")->assertJsonPath('area_sembrada', '0.00');
        $this->seccion->lote->update(['estado' => 'activo']);
        $this->seccion->lote->finca->delete();
        $this->getJson("/api/etapas-productivas/{$this->etapa->id}/unidades-productivas")->assertExactJson([]);
    }

    public function test_catalogo_inactivo_con_asignaciones_vigentes_sigue_siendo_consultable(): void
    {
        $this->autenticar();
        $this->unidad('UP-1', 2);
        $this->etapa->update(['estado' => 'inactiva']);
        $this->getJson("/api/etapas-productivas/{$this->etapa->id}/resumen")
            ->assertOk()->assertJsonPath('etapa_productiva.estado', 'inactiva')
            ->assertJsonPath('cantidad_unidades', 1)->assertJsonPath('area_sembrada', '2.00');
    }

    public function test_etapa_vacia_y_unidad_sin_asignacion_no_generan_produccion_por_etapa(): void
    {
        $this->autenticar();
        $this->seccion->unidadesProductivas()->create([
            'codigo' => 'UP-SIN', 'nombre' => 'Sin etapa', 'area_sembrada' => 3,
            'fecha_siembra' => today()->toDateString(),
        ]);
        $this->getJson("/api/etapas-productivas/{$this->etapa->id}/secciones")->assertOk()->assertExactJson([]);
        $this->getJson("/api/etapas-productivas/{$this->etapa->id}/unidades-productivas")->assertOk()->assertExactJson([]);
        $this->getJson("/api/etapas-productivas/{$this->etapa->id}/resumen")
            ->assertOk()->assertJsonPath('cantidad_unidades', 0)
            ->assertJsonPath('cantidad_secciones', 0)->assertJsonPath('area_sembrada', '0.00');
    }

    public function test_etapa_inexistente_devuelve_404_en_todas_las_consultas(): void
    {
        $this->autenticar();
        foreach (['secciones', 'unidades-productivas', 'resumen'] as $recurso) {
            $this->getJson("/api/etapas-productivas/99999/{$recurso}")->assertNotFound();
        }
    }
}
