<?php

namespace Tests\Feature;

use App\Models\Finca;
use App\Models\Seccion;
use App\Models\UnidadProductiva;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AreaProductionIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private Seccion $seccion;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesSeeder::class);
        Sanctum::actingAs(
            User::query()->where('email', 'administrador@pina.test')->firstOrFail()
        );

        $this->seccion = $this->crearEscenario();
    }

    public function test_rejects_seeded_area_below_active_units(): void
    {
        $this->crearUnidad('UP-01', '5.01');

        $this->actualizar(['area_sembrada' => 5])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('area_sembrada');
    }

    public function test_rejected_partial_update_does_not_change_any_distribution_value(): void
    {
        $this->crearUnidad('UP-01', '5.01');
        $distribucionAntes = $this->seccion->area()->firstOrFail()->getAttributes();

        $this->actualizar([
            'area_sembrada' => 5,
            'area_preparada' => 1.5,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('area_sembrada');

        $this->assertSame(
            $distribucionAntes,
            $this->seccion->area()->firstOrFail()->getAttributes()
        );
    }

    public function test_allows_seeded_area_equal_to_active_units(): void
    {
        $this->crearUnidad('UP-01', '3.25');
        $this->crearUnidad('UP-02', '2.25');

        $this->actualizar(['area_sembrada' => 5.5])
            ->assertOk()
            ->assertJsonPath('data.area_sembrada', 5.5);
    }

    public function test_allows_higher_seeded_area_when_total_distribution_fits_section(): void
    {
        $this->crearUnidad('UP-01', '4.25');

        $this->actualizar(['area_sembrada' => 6])
            ->assertOk()
            ->assertJsonPath('data.area_sembrada', 6);
    }

    public function test_ignores_inactive_units(): void
    {
        $this->crearUnidad('UP-01', '2.50');
        $this->crearUnidad('UP-02', '4.50', 'inactiva');

        $this->actualizar(['area_sembrada' => 3])
            ->assertOk()
            ->assertJsonPath('data.area_sembrada', 3);
    }

    public function test_section_without_units_can_change_seeded_area(): void
    {
        $this->actualizar(['area_sembrada' => 0.25])
            ->assertOk()
            ->assertJsonPath('data.area_sembrada', 0.25);
    }

    public function test_partial_update_preserves_seeded_area_when_omitted(): void
    {
        $this->crearUnidad('UP-01', '4.75');

        $this->actualizar(['area_preparada' => 1.5])
            ->assertOk()
            ->assertJsonPath('data.area_sembrada', 5)
            ->assertJsonPath('data.area_preparada', 1.5);
    }

    public function test_uses_hundredths_and_only_counts_units_from_target_section(): void
    {
        $this->seccion->area()->update([
            'area_sin_preparar' => 0.5,
            'area_preparada' => 0.5,
            'area_sembrada' => 0.3,
            'area_disponible' => 0.5,
        ]);
        $this->crearUnidad('UP-01', '0.10');
        $this->crearUnidad('UP-02', '0.20');

        $otraSeccion = $this->seccion->lote->secciones()->create([
            'codigo' => 'S-02',
            'nombre' => 'Sección 2',
            'area_total' => 12.5,
            'estado_utilizacion' => 'en_uso',
            'fecha_registro' => now()->toDateString(),
        ]);
        $otraSeccion->unidadesProductivas()->create([
            'codigo' => 'UP-OTRA',
            'nombre' => 'Unidad de otra sección',
            'area_sembrada' => 12.5,
            'fecha_siembra' => now()->toDateString(),
            'estado' => 'activa',
        ]);

        $this->actualizar(['area_sembrada' => 0.29])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('area_sembrada');

        $this->actualizar(['area_sembrada' => 0.3])
            ->assertOk()
            ->assertJsonPath('data.area_sembrada', 0.3);
    }

    private function actualizar(array $datos): TestResponse
    {
        return $this->patchJson(
            "/api/secciones/{$this->seccion->id}/areas",
            $datos
        );
    }

    private function crearUnidad(
        string $codigo,
        string $areaSembrada,
        string $estado = 'activa'
    ): UnidadProductiva {
        return $this->seccion->unidadesProductivas()->create([
            'codigo' => $codigo,
            'nombre' => "Unidad {$codigo}",
            'area_sembrada' => $areaSembrada,
            'fecha_siembra' => now()->toDateString(),
            'estado' => $estado,
        ]);
    }

    private function crearEscenario(): Seccion
    {
        $finca = Finca::query()->create([
            'codigo' => 'F-AREA-PROD',
            'nombre' => 'Finca de integración RF-04 y RF-05',
            'ubicacion' => 'Pital',
            'area_total' => 20,
            'estado' => 'activa',
            'fecha_registro' => now()->toDateString(),
        ]);

        $lote = $finca->lotes()->create([
            'codigo' => 'L-AREA-PROD',
            'nombre' => 'Lote de integración',
            'area_total' => 12.5,
            'estado' => 'activo',
        ]);

        $seccion = $lote->secciones()->create([
            'codigo' => 'S-AREA-PROD',
            'nombre' => 'Sección de integración',
            'area_total' => 12.5,
            'estado_utilizacion' => 'en_uso',
            'fecha_registro' => now()->toDateString(),
        ]);

        $seccion->area()->create([
            'area_sin_preparar' => 1,
            'area_preparada' => 1,
            'area_sembrada' => 5,
            'area_disponible' => 1,
        ]);

        return $seccion;
    }
}
