<?php

namespace Tests\Feature;

use App\Models\EtapaProductiva;
use App\Models\Finca;
use App\Models\Lote;
use App\Models\Seccion;
use App\Models\UnidadProductiva;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReporteTest extends TestCase
{
    use RefreshDatabase;

    private Finca $fincaA;

    private Finca $fincaB;

    private Lote $loteA1;

    private Lote $loteA2;

    private EtapaProductiva $etapa1;

    private EtapaProductiva $etapa2;

    private EtapaProductiva $etapa3;

    /**
     * Escenario:
     * - Finca A (100 ha): lote A1 (40 ha) con S1 (10 ha) y S2 (8 ha, sin
     *   distribución); lote A2 (20 ha) con S3 (5 ha). S4 está eliminada.
     * - Finca B (50 ha): lote B1 (10 ha) con SB (4 ha).
     * - Finca C eliminada.
     * - Unidades: U1 2.00 y U2 1.50 en etapa 1, U3 1.25 en etapa 2 (S1);
     *   U4 3.00 en etapa 2 que antes estuvo en etapa 1 (S3); U5 1.00 sin
     *   etapa e U7 0.50 inactiva (SB).
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesSeeder::class);

        $this->etapa1 = EtapaProductiva::factory()->create(['nombre' => 'Etapa uno', 'orden' => 1]);
        $this->etapa2 = EtapaProductiva::factory()->create(['nombre' => 'Etapa dos', 'orden' => 2]);
        $this->etapa3 = EtapaProductiva::factory()->create(['nombre' => 'Etapa tres', 'orden' => 3]);

        $this->fincaA = $this->finca('F-A', 100);
        $loteA1 = $this->loteA1 = $this->fincaA->lotes()->create(['codigo' => 'L-A1', 'nombre' => 'Lote A1', 'area_total' => 40]);
        $this->loteA2 = $this->fincaA->lotes()->create(['codigo' => 'L-A2', 'nombre' => 'Lote A2', 'area_total' => 20]);

        $s1 = $this->seccion($loteA1, 'S1', 10, ['area_sin_preparar' => 1, 'area_preparada' => 2, 'area_sembrada' => 5, 'area_disponible' => 1]);
        $this->seccion($loteA1, 'S2', 8);
        $s3 = $this->seccion($this->loteA2, 'S3', 5, ['area_sembrada' => 3]);
        $this->seccion($loteA1, 'S4', 2, ['area_sembrada' => 1])->delete();

        $this->fincaB = $this->finca('F-B', 50);
        $loteB1 = $this->fincaB->lotes()->create(['codigo' => 'L-B1', 'nombre' => 'Lote B1', 'area_total' => 10]);
        $sb = $this->seccion($loteB1, 'SB', 4, ['area_sembrada' => 2, 'area_disponible' => 2]);

        $fincaC = $this->finca('F-C', 30);
        $loteC = $fincaC->lotes()->create(['codigo' => 'L-C', 'nombre' => 'Lote C', 'area_total' => 10]);
        $this->seccion($loteC, 'SC', 5, ['area_sembrada' => 5]);
        $fincaC->delete();

        $this->unidad($s1, 'U1', 2, $this->etapa1);
        $this->unidad($s1, 'U2', 1.5, $this->etapa1);
        $this->unidad($s1, 'U3', 1.25, $this->etapa2);
        $u4 = $this->unidad($s3, 'U4', 3, $this->etapa1, today()->subDays(15)->toDateString());
        $u4->etapaActual->update(['estado' => 'finalizada', 'fecha_fin' => today()->subDays(5)->toDateString()]);
        $u4->historialEtapas()->create(['etapa_productiva_id' => $this->etapa2->id, 'fecha_inicio' => today()->subDays(5)->toDateString()]);
        $this->unidad($sb, 'U5', 1);
        $this->unidad($sb, 'U7', 0.5, $this->etapa1)->update(['estado' => 'inactiva']);
    }

    private function finca(string $codigo, float $area): Finca
    {
        return Finca::create([
            'codigo' => $codigo, 'nombre' => "Finca $codigo", 'ubicacion' => 'Pital',
            'area_total' => $area, 'fecha_registro' => today()->toDateString(),
        ]);
    }

    private function seccion(Lote $lote, string $codigo, float $area, ?array $distribucion = null): Seccion
    {
        $seccion = $lote->secciones()->create([
            'codigo' => $codigo, 'nombre' => "Sección $codigo", 'area_total' => $area,
            'estado_utilizacion' => 'en_uso', 'fecha_registro' => today()->toDateString(),
        ]);

        if ($distribucion !== null) {
            $seccion->area()->create($distribucion);
        }

        return $seccion;
    }

    private function unidad(Seccion $seccion, string $codigo, float $area, ?EtapaProductiva $etapa = null, ?string $inicio = null): UnidadProductiva
    {
        $unidad = $seccion->unidadesProductivas()->create([
            'codigo' => $codigo, 'nombre' => $codigo, 'area_sembrada' => $area,
            'fecha_siembra' => today()->subDays(20)->toDateString(),
        ]);

        if ($etapa) {
            $unidad->historialEtapas()->create([
                'etapa_productiva_id' => $etapa->id,
                'fecha_inicio' => $inicio ?? today()->subDays(10)->toDateString(),
            ]);
        }

        return $unidad;
    }

    private function autenticar(string $rol = 'consultor'): void
    {
        Sanctum::actingAs(User::where('email', "$rol@pina.test")->firstOrFail());
    }

    private function rutas(): array
    {
        return [
            "/api/fincas/{$this->fincaA->id}/resumen",
            '/api/reportes/areas-por-finca',
            '/api/reportes/areas-por-lote',
            '/api/reportes/areas-por-seccion',
            '/api/reportes/totales-areas',
            '/api/reportes/produccion-por-etapa',
        ];
    }

    public function test_los_reportes_exigen_token(): void
    {
        foreach ($this->rutas() as $ruta) {
            $this->getJson($ruta)->assertUnauthorized();
        }
    }

    public function test_los_tres_roles_consultan_y_sin_permiso_es_403(): void
    {
        foreach (['consultor', 'operario', 'administrador'] as $rol) {
            $this->autenticar($rol);
            foreach ($this->rutas() as $ruta) {
                $this->getJson($ruta)->assertOk();
            }
        }

        Sanctum::actingAs(User::factory()->create());
        foreach ($this->rutas() as $ruta) {
            $this->getJson($ruta)->assertForbidden();
        }
    }

    public function test_reporte_de_areas_consolida_todas_las_fincas(): void
    {
        $this->autenticar();

        $this->getJson('/api/reportes/areas-por-finca')
            ->assertOk()
            ->assertJsonCount(2, 'data.fincas')
            ->assertJsonPath('data.totales', [
                'cantidad_fincas' => 2,
                'area_total_fincas' => 150,
                'cantidad_lotes' => 3,
                'area_total_lotes' => 70,
                'cantidad_secciones' => 4,
                'secciones_con_distribucion' => 3,
                'area_total_secciones' => 27,
                'area_sin_preparar' => 1,
                'area_preparada' => 2,
                'area_sembrada' => 10,
                'area_disponible' => 3,
                'total_distribuido' => 16,
                'area_sin_clasificar' => 11,
                'area_sin_lotes' => 80,
                'area_sin_seccionar' => 43,
                'unidad_medida' => 'hectareas',
            ]);
    }

    public function test_reporte_de_areas_detalla_cada_finca_y_excluye_eliminadas(): void
    {
        $this->autenticar();

        $respuesta = $this->getJson('/api/reportes/areas-por-finca')->assertOk();

        $this->assertSame(['F-A', 'F-B'], array_column($respuesta->json('data.fincas'), 'codigo'));
        $respuesta->assertJsonPath('data.fincas.0.area_total_finca', 100)
            ->assertJsonPath('data.fincas.0.cantidad_lotes', 2)
            ->assertJsonPath('data.fincas.0.cantidad_secciones', 3)
            ->assertJsonPath('data.fincas.0.area_sembrada', 8)
            ->assertJsonPath('data.fincas.0.total_distribuido', 12)
            ->assertJsonPath('data.fincas.0.area_sin_clasificar', 11)
            ->assertJsonPath('data.fincas.1.area_sembrada', 2)
            ->assertJsonPath('data.fincas.1.area_sin_clasificar', 0);
    }

    public function test_reporte_de_produccion_reparte_por_etapa_vigente(): void
    {
        $this->autenticar();

        $respuesta = $this->getJson('/api/reportes/produccion-por-etapa')->assertOk()
            ->assertJsonPath('data.finca_id', null)
            ->assertJsonCount(3, 'data.etapas');

        $etapas = collect($respuesta->json('data.etapas'))->keyBy('etapa_productiva_id');

        // U4 estuvo en la etapa 1, pero solo cuenta en su etapa vigente.
        $this->assertSame([1, 2, 3.5], $this->cifras($etapas[$this->etapa1->id]));
        $this->assertSame([2, 2, 4.25], $this->cifras($etapas[$this->etapa2->id]));
        $this->assertSame([0, 0, 0], $this->cifras($etapas[$this->etapa3->id]));
        $this->assertSame(['Etapa uno', 'Etapa dos', 'Etapa tres'], $etapas->pluck('nombre')->values()->all());

        $respuesta->assertJsonPath('data.totales', [
            'area_sembrada_registrada' => 10,
            'area_en_unidades' => 8.75,
            'area_sembrada_sin_unidades' => 1.25,
            'area_en_unidades_pendiente_de_conciliar' => 0,
            'cantidad_unidades' => 5,
            'cantidad_secciones' => 3,
            'unidades_con_etapa' => 4,
            'area_con_etapa' => 7.75,
            'unidades_sin_etapa' => 1,
            'area_sin_etapa' => 1,
            'unidad_medida' => 'hectareas',
        ]);
    }

    public function test_reporte_de_produccion_filtra_por_finca(): void
    {
        $this->autenticar();

        $this->getJson("/api/reportes/produccion-por-etapa?finca_id={$this->fincaA->id}")
            ->assertOk()
            ->assertJsonPath('data.finca_id', $this->fincaA->id)
            ->assertJsonPath('data.totales.area_sembrada_registrada', 8)
            ->assertJsonPath('data.totales.area_en_unidades', 7.75)
            ->assertJsonPath('data.totales.area_sembrada_sin_unidades', 0.25)
            ->assertJsonPath('data.totales.cantidad_unidades', 4)
            ->assertJsonPath('data.totales.cantidad_secciones', 2)
            ->assertJsonPath('data.totales.unidades_sin_etapa', 0);
    }

    public function test_reporte_separa_unidades_anteriores_a_rf04_de_las_hectareas_sin_unidades(): void
    {
        $this->autenticar('administrador');
        $finca = $this->finca('F-ANTERIOR', 40);
        $lote = $finca->lotes()->create(['codigo' => 'L-ANT', 'nombre' => 'Lote anterior', 'area_total' => 25]);
        $seccion = $this->seccion($lote, 'S-ANT', 12.5);
        $unidad = $this->unidad($seccion, 'U-ANT', 3, $this->etapa1);
        $ruta = "/api/reportes/produccion-por-etapa?finca_id={$finca->id}";

        $this->getJson($ruta)->assertOk()
            ->assertJsonPath('data.totales.area_sembrada_registrada', 0)
            ->assertJsonPath('data.totales.area_en_unidades', 3)
            ->assertJsonPath('data.totales.area_sembrada_sin_unidades', 0)
            ->assertJsonPath('data.totales.area_en_unidades_pendiente_de_conciliar', 3)
            ->assertJsonPath('data.etapas.0.area_sembrada', 3);

        $this->seccion($lote, 'S-NUEVA', 10, ['area_sembrada' => 5]);
        $this->getJson("/api/fincas/{$finca->id}/resumen")->assertOk()
            ->assertJsonPath('data.produccion.totales.area_sembrada_registrada', 5)
            ->assertJsonPath('data.produccion.totales.area_sembrada_sin_unidades', 5)
            ->assertJsonPath('data.produccion.totales.area_en_unidades_pendiente_de_conciliar', 3);

        $this->patchJson("/api/secciones/{$seccion->id}/areas", ['area_sembrada' => 4])->assertOk();
        $this->getJson($ruta)->assertOk()
            ->assertJsonPath('data.totales.area_sembrada_sin_unidades', 6)
            ->assertJsonPath('data.totales.area_en_unidades_pendiente_de_conciliar', 0)
            ->assertJsonPath('data.etapas.0.area_sembrada', 3);

        $this->assertDatabaseHas('historial_etapas', ['unidad_productiva_id' => $unidad->id, 'estado' => 'activa']);
    }

    public function test_filtro_de_finca_vacio_se_ignora(): void
    {
        $this->autenticar();

        $this->getJson('/api/reportes/produccion-por-etapa?finca_id=')
            ->assertOk()
            ->assertJsonPath('data.finca_id', null)
            ->assertJsonPath('data.totales.cantidad_unidades', 5);
    }

    public function test_reporte_de_areas_por_lote(): void
    {
        $this->autenticar();

        $respuesta = $this->getJson('/api/reportes/areas-por-lote')->assertOk()
            ->assertJsonPath('data.finca_id', null)
            ->assertJsonPath('data.totales', [
                'cantidad_lotes' => 3,
                'area_total_lotes' => 70,
                'cantidad_secciones' => 4,
                'secciones_con_distribucion' => 3,
                'area_total_secciones' => 27,
                'area_sin_preparar' => 1,
                'area_preparada' => 2,
                'area_sembrada' => 10,
                'area_disponible' => 3,
                'total_distribuido' => 16,
                'area_sin_clasificar' => 11,
                'area_sin_seccionar' => 43,
                'unidad_medida' => 'hectareas',
            ]);

        // El lote de la finca eliminada no aparece.
        $this->assertSame(['L-A1', 'L-A2', 'L-B1'], array_column($respuesta->json('data.lotes'), 'codigo'));
        $respuesta->assertJsonPath('data.lotes.0.finca_codigo', 'F-A')
            ->assertJsonPath('data.lotes.0.area_total_lote', 40)
            ->assertJsonPath('data.lotes.0.cantidad_secciones', 2)
            ->assertJsonPath('data.lotes.0.area_sembrada', 5)
            ->assertJsonPath('data.lotes.0.total_distribuido', 9)
            ->assertJsonPath('data.lotes.0.area_sin_clasificar', 9)
            ->assertJsonPath('data.lotes.0.area_sin_seccionar', 22);

        $this->getJson("/api/reportes/areas-por-lote?finca_id={$this->fincaA->id}")->assertOk()
            ->assertJsonPath('data.finca_id', $this->fincaA->id)
            ->assertJsonPath('data.totales.cantidad_lotes', 2)
            ->assertJsonCount(2, 'data.lotes');
    }

    public function test_reporte_de_areas_por_seccion(): void
    {
        $this->autenticar();

        $respuesta = $this->getJson('/api/reportes/areas-por-seccion')->assertOk()
            ->assertJsonPath('data.totales.cantidad_secciones', 4)
            ->assertJsonPath('data.totales.area_sembrada', 10)
            ->assertJsonPath('data.totales.total_distribuido', 16);

        // S4 está eliminada y SC pertenece a una finca eliminada.
        $this->assertSame(['S1', 'S2', 'S3', 'SB'], array_column($respuesta->json('data.secciones'), 'codigo'));
        $respuesta->assertJsonPath('data.secciones.0.lote_codigo', 'L-A1')
            ->assertJsonPath('data.secciones.0.finca_codigo', 'F-A')
            ->assertJsonPath('data.secciones.0.area_total', 10)
            ->assertJsonPath('data.secciones.0.area_sin_preparar', 1)
            ->assertJsonPath('data.secciones.0.area_preparada', 2)
            ->assertJsonPath('data.secciones.0.area_sembrada', 5)
            ->assertJsonPath('data.secciones.0.area_disponible', 1)
            ->assertJsonPath('data.secciones.0.total_distribuido', 9)
            ->assertJsonPath('data.secciones.0.area_sin_clasificar', 1)
            ->assertJsonPath('data.secciones.0.distribucion_registrada', true)
            ->assertJsonPath('data.secciones.1.distribucion_registrada', false)
            ->assertJsonPath('data.secciones.1.area_sin_clasificar', 8);

        $porLote = $this->getJson("/api/reportes/areas-por-seccion?lote_id={$this->loteA1->id}")->assertOk()
            ->assertJsonPath('data.lote_id', $this->loteA1->id);
        $this->assertSame(['S1', 'S2'], array_column($porLote->json('data.secciones'), 'codigo'));

        $porFinca = $this->getJson("/api/reportes/areas-por-seccion?finca_id={$this->fincaB->id}")->assertOk();
        $this->assertSame(['SB'], array_column($porFinca->json('data.secciones'), 'codigo'));
    }

    public function test_totales_de_hectareas_por_condicion(): void
    {
        $this->autenticar();

        $this->getJson('/api/reportes/totales-areas')->assertOk()
            ->assertJsonPath('data', [
                'finca_id' => null,
                'lote_id' => null,
                'hectareas_pendientes_de_preparacion' => 1,
                'hectareas_preparadas' => 2,
                'hectareas_sembradas' => 10,
                'hectareas_disponibles' => 3,
                'total_distribuido' => 16,
                'area_total_secciones' => 27,
                'area_sin_clasificar' => 11,
                'cantidad_secciones' => 4,
                'unidad_medida' => 'hectareas',
            ]);

        $this->getJson("/api/reportes/totales-areas?finca_id={$this->fincaA->id}")->assertOk()
            ->assertJsonPath('data.hectareas_sembradas', 8)
            ->assertJsonPath('data.hectareas_disponibles', 1);

        $this->getJson("/api/reportes/totales-areas?lote_id={$this->loteA2->id}")->assertOk()
            ->assertJsonPath('data.hectareas_sembradas', 3)
            ->assertJsonPath('data.cantidad_secciones', 1);
    }

    public function test_reporte_de_produccion_filtra_por_lote(): void
    {
        $this->autenticar();

        $respuesta = $this->getJson("/api/reportes/produccion-por-etapa?lote_id={$this->loteA2->id}")->assertOk()
            ->assertJsonPath('data.lote_id', $this->loteA2->id)
            ->assertJsonPath('data.totales.area_sembrada_registrada', 3)
            ->assertJsonPath('data.totales.area_en_unidades', 3)
            ->assertJsonPath('data.totales.cantidad_unidades', 1);

        $etapas = collect($respuesta->json('data.etapas'))->keyBy('etapa_productiva_id');
        $this->assertSame([0, 0, 0], $this->cifras($etapas[$this->etapa1->id]));
        $this->assertSame([1, 1, 3], $this->cifras($etapas[$this->etapa2->id]));
    }

    public function test_filtro_de_lote_invalido_o_eliminado_devuelve_422(): void
    {
        $this->autenticar();
        $eliminado = $this->fincaB->lotes()->create(['codigo' => 'L-DEL', 'nombre' => 'Eliminado', 'area_total' => 1]);
        $eliminado->delete();

        foreach (['areas-por-seccion', 'totales-areas', 'produccion-por-etapa'] as $reporte) {
            foreach (['abc', '999', (string) $eliminado->id] as $valor) {
                $this->getJson("/api/reportes/{$reporte}?lote_id={$valor}")
                    ->assertUnprocessable()
                    ->assertJsonValidationErrors('lote_id');
            }
        }
    }

    public function test_filtro_de_finca_invalido_o_eliminado_devuelve_422(): void
    {
        $this->autenticar();
        $eliminada = Finca::onlyTrashed()->firstOrFail();

        foreach (['areas-por-lote', 'areas-por-seccion', 'totales-areas', 'produccion-por-etapa'] as $reporte) {
            foreach (['abc', '999', (string) $eliminada->id] as $valor) {
                $this->getJson("/api/reportes/{$reporte}?finca_id={$valor}")
                    ->assertUnprocessable()
                    ->assertJsonValidationErrors('finca_id');
            }
        }
    }

    public function test_estructura_inactiva_sale_de_produccion_sin_dejar_totales_negativos(): void
    {
        $this->autenticar();
        $this->loteA2->update(['estado' => 'inactivo']);

        $respuesta = $this->getJson('/api/reportes/produccion-por-etapa')->assertOk();
        $etapas = collect($respuesta->json('data.etapas'))->keyBy('etapa_productiva_id');

        $this->assertSame([1, 1, 1.25], $this->cifras($etapas[$this->etapa2->id]));
        $respuesta->assertJsonPath('data.totales.area_sembrada_registrada', 7)
            ->assertJsonPath('data.totales.area_en_unidades', 5.75)
            ->assertJsonPath('data.totales.area_sembrada_sin_unidades', 1.25);
    }

    public function test_resumen_productivo_de_una_finca(): void
    {
        $this->autenticar();

        $this->getJson("/api/fincas/{$this->fincaA->id}/resumen")
            ->assertOk()
            ->assertJsonPath('data.finca.codigo', 'F-A')
            ->assertJsonPath('data.finca.fecha_registro', today()->toDateString())
            ->assertJsonPath('data.finca.area_total', 100)
            ->assertJsonPath('data.areas.cantidad_lotes', 2)
            ->assertJsonPath('data.areas.area_sembrada', 8)
            ->assertJsonPath('data.areas.area_sin_lotes', 40)
            ->assertJsonPath('data.areas.area_sin_seccionar', 37)
            ->assertJsonPath('data.produccion.finca_id', $this->fincaA->id)
            ->assertJsonPath('data.produccion.totales.area_en_unidades', 7.75)
            ->assertJsonCount(3, 'data.produccion.etapas');
    }

    public function test_resumen_de_finca_inactiva_conserva_areas_sin_produccion(): void
    {
        $this->autenticar();
        $this->fincaB->update(['estado' => 'inactiva']);

        $this->getJson("/api/fincas/{$this->fincaB->id}/resumen")
            ->assertOk()
            ->assertJsonPath('data.finca.estado', 'inactiva')
            ->assertJsonPath('data.areas.area_sembrada', 2)
            ->assertJsonPath('data.produccion.totales.area_sembrada_registrada', 0)
            ->assertJsonPath('data.produccion.totales.cantidad_unidades', 0);
    }

    public function test_resumen_de_finca_inexistente_o_eliminada_devuelve_404(): void
    {
        $this->autenticar();
        $eliminada = Finca::onlyTrashed()->firstOrFail();

        $this->getJson('/api/fincas/999/resumen')->assertNotFound()
            ->assertExactJson(['message' => 'No se encontró el registro solicitado.']);
        $this->getJson("/api/fincas/{$eliminada->id}/resumen")->assertNotFound();
    }

    public function test_sin_datos_los_reportes_responden_en_cero(): void
    {
        UnidadProductiva::query()->each(fn (UnidadProductiva $unidad) => $unidad->historialEtapas()->delete());
        UnidadProductiva::query()->delete();
        Seccion::withTrashed()->each(function (Seccion $seccion): void {
            $seccion->area()->delete();
            $seccion->forceDelete();
        });
        Lote::withTrashed()->forceDelete();
        Finca::withTrashed()->forceDelete();
        $this->autenticar();

        $this->getJson('/api/reportes/areas-por-finca')->assertOk()
            ->assertJsonPath('data.fincas', [])
            ->assertJsonPath('data.totales.cantidad_fincas', 0)
            ->assertJsonPath('data.totales.total_distribuido', 0);
        $this->getJson('/api/reportes/produccion-por-etapa')->assertOk()
            ->assertJsonPath('data.totales.cantidad_unidades', 0)
            ->assertJsonPath('data.totales.area_sembrada_registrada', 0);
    }

    /** @return array{int, int, int|float} secciones, unidades y hectáreas */
    private function cifras(array $etapa): array
    {
        return [$etapa['cantidad_secciones'], $etapa['cantidad_unidades'], $etapa['area_sembrada']];
    }
}
