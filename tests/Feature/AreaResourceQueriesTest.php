<?php

namespace Tests\Feature;

use App\Models\Finca;
use App\Models\Lote;
use App\Models\Seccion;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AreaResourceQueriesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesSeeder::class);
        Sanctum::actingAs(
            User::query()->where('email', 'administrador@pina.test')->firstOrFail()
        );
    }

    public function test_active_area_queries_work_for_sections_lots_farms_and_conditions(): void
    {
        [$finca, $lote, $seccion] = $this->crearEscenario();

        $this->getJson("/api/secciones/{$seccion->id}/areas")
            ->assertOk()
            ->assertJsonPath('data.area_total', 12.5);

        $this->getJson("/api/secciones/{$seccion->id}/areas/sin-preparar")
            ->assertOk()
            ->assertJsonPath('data.area_sin_preparar', 3);

        $this->getJson("/api/lotes/{$lote->id}/areas")
            ->assertOk()
            ->assertJsonPath('data.total_secciones', 1)
            ->assertJsonPath('data.area_sembrada', 5);

        $this->getJson("/api/fincas/{$finca->id}/areas")
            ->assertOk()
            ->assertJsonPath('data.total_secciones', 1)
            ->assertJsonPath('data.area_disponible', 2);

        $condiciones = [
            'sin-preparar' => ['area_sin_preparar', 3],
            'preparada' => ['area_preparada', 2],
            'sembrada' => ['area_sembrada', 5],
            'disponible' => ['area_disponible', 2],
        ];

        foreach ($condiciones as $condicion => [$campo, $area]) {
            $this->getJson("/api/secciones/condicion/{$condicion}")
                ->assertOk()
                ->assertJsonPath('total_secciones', 1)
                ->assertJsonPath("data.0.{$campo}", $area);
        }
    }

    public function test_soft_deleted_section_is_not_queryable_or_included_in_summaries(): void
    {
        [$finca, $lote, $seccion] = $this->crearEscenario();
        $seccion->delete();

        $this->getJson("/api/secciones/{$seccion->id}/areas")->assertNotFound();
        $this->getJson("/api/secciones/{$seccion->id}/areas/sin-preparar")->assertNotFound();

        $this->getJson("/api/lotes/{$lote->id}/areas")
            ->assertOk()
            ->assertJsonPath('data.total_secciones', 0);

        $this->getJson("/api/fincas/{$finca->id}/areas")
            ->assertOk()
            ->assertJsonPath('data.total_secciones', 0);

        $this->getJson('/api/secciones/condicion/sin-preparar')
            ->assertOk()
            ->assertJsonPath('total_secciones', 0);
    }

    public function test_soft_deleted_lot_is_not_queryable_or_included_in_farm_summary(): void
    {
        [$finca, $lote] = $this->crearEscenario();
        $lote->delete();

        $this->getJson("/api/lotes/{$lote->id}/areas")->assertNotFound();

        $this->getJson("/api/fincas/{$finca->id}/areas")
            ->assertOk()
            ->assertJsonPath('data.total_secciones', 0)
            ->assertJsonPath('data.area_total_secciones', 0);
    }

    public function test_soft_deleted_farm_is_not_queryable_or_usable_for_lot_area_query(): void
    {
        [$finca, $lote] = $this->crearEscenario();
        $finca->delete();

        $this->getJson("/api/fincas/{$finca->id}/areas")->assertNotFound();
        $this->getJson("/api/lotes/{$lote->id}/areas")->assertNotFound();
    }

    public function test_area_endpoints_reject_sections_with_soft_deleted_lot(): void
    {
        [, $lote, $seccion] = $this->crearEscenario();
        $lote->delete();

        $this->assertAreaEndpointsUnavailable($seccion);
    }

    public function test_area_endpoints_reject_sections_with_soft_deleted_farm(): void
    {
        [$finca, , $seccion] = $this->crearEscenario();
        $finca->delete();

        $this->assertAreaEndpointsUnavailable($seccion);
    }

    public function test_farm_summary_excludes_soft_deleted_lots_and_sections(): void
    {
        [$finca, , $seccionActiva] = $this->crearEscenario();

        $loteConSeccionEliminada = $finca->lotes()->create([
            'codigo' => 'L-02',
            'nombre' => 'Lote con sección eliminada',
            'area_total' => 10,
        ]);
        $seccionEliminada = $this->crearSeccion($loteConSeccionEliminada, 'S-02');
        $seccionEliminada->delete();

        $loteEliminado = $finca->lotes()->create([
            'codigo' => 'L-03',
            'nombre' => 'Lote eliminado',
            'area_total' => 10,
        ]);
        $this->crearSeccion($loteEliminado, 'S-03');
        $loteEliminado->delete();

        $this->getJson("/api/fincas/{$finca->id}/areas")
            ->assertOk()
            ->assertJsonPath('data.total_secciones', 1)
            ->assertJsonPath('data.area_total_secciones', $seccionActiva->area_total);
    }

    private function assertAreaEndpointsUnavailable(Seccion $seccion): void
    {
        $areaAntes = $seccion->area()->firstOrFail()->only([
            'area_sin_preparar',
            'area_preparada',
            'area_sembrada',
            'area_disponible',
        ]);
        $base = "/api/secciones/{$seccion->id}/areas";

        foreach ([
            '',
            '/sin-preparar',
            '/preparada',
            '/sembrada',
            '/disponible',
        ] as $sufijo) {
            $this->getJson($base.$sufijo)->assertNotFound();
        }

        $this->patchJson($base, [
            'area_preparada' => 2.5,
        ])->assertNotFound();

        $this->getJson('/api/secciones/condicion/sin-preparar')
            ->assertOk()
            ->assertJsonPath('total_secciones', 0)
            ->assertJsonPath('data', []);

        $areaDespues = $seccion->area()->firstOrFail()->only([
            'area_sin_preparar',
            'area_preparada',
            'area_sembrada',
            'area_disponible',
        ]);

        $this->assertSame($areaAntes, $areaDespues);
    }

    /**
     * @return array{Finca, Lote, Seccion}
     */
    private function crearEscenario(): array
    {
        $finca = Finca::query()->create([
            'nombre' => 'Finca de prueba',
            'codigo' => 'F-01',
            'ubicacion' => 'Pital, San Carlos',
            'area_total' => 50,
            'fecha_registro' => now()->toDateString(),
        ]);

        $lote = $finca->lotes()->create([
            'codigo' => 'L-01',
            'nombre' => 'Lote de prueba',
            'area_total' => 50,
        ]);

        $seccion = $this->crearSeccion($lote, 'S-01');

        return [$finca, $lote, $seccion];
    }

    private function crearSeccion(Lote $lote, string $codigo): Seccion
    {
        $seccion = $lote->secciones()->create([
            'codigo' => $codigo,
            'nombre' => "Sección {$codigo}",
            'area_total' => 12.50,
            'fecha_registro' => now()->toDateString(),
        ]);

        $seccion->area()->create([
            'area_sin_preparar' => 3,
            'area_preparada' => 2,
            'area_sembrada' => 5,
            'area_disponible' => 2,
        ]);

        return $seccion;
    }
}
