<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Finca;
use App\Models\Seccion;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AreaAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_operario_with_production_permission_can_partially_update_area_distribution(): void
    {
        $seccion = $this->crearEscenario();
        $operario = User::query()->where('email', 'operario@pina.test')->firstOrFail();

        $this->assertTrue($operario->hasRole('operario'));
        $this->assertTrue($operario->can('gestionar-produccion'));
        $this->assertFalse($operario->can('gestionar-estructura'));

        Sanctum::actingAs($operario);

        $this->patchJson("/api/secciones/{$seccion->id}/areas", [
            'area_preparada' => 2.5,
        ])
            ->assertOk()
            ->assertJsonPath('data.area_sin_preparar', 3)
            ->assertJsonPath('data.area_preparada', 2.5)
            ->assertJsonPath('data.area_sembrada', 5)
            ->assertJsonPath('data.area_disponible', 2);

        $areaActualizada = Area::query()
            ->where('seccion_id', $seccion->id)
            ->firstOrFail();

        $this->assertSame('3.00', $areaActualizada->area_sin_preparar);
        $this->assertSame('2.50', $areaActualizada->area_preparada);
        $this->assertSame('5.00', $areaActualizada->area_sembrada);
        $this->assertSame('2.00', $areaActualizada->area_disponible);
        $this->assertSame(
            1,
            Area::query()->where('seccion_id', $seccion->id)->count()
        );
    }

    public function test_consultant_receives_403_when_updating_area_distribution(): void
    {
        $seccion = $this->crearEscenario();
        $consultor = User::query()->where('email', 'consultor@pina.test')->firstOrFail();

        Sanctum::actingAs($consultor);

        $this->patchJson("/api/secciones/{$seccion->id}/areas", [
            'area_preparada' => 2.5,
        ])->assertForbidden();

        $this->assertSame(
            '2.00',
            Area::query()->where('seccion_id', $seccion->id)->firstOrFail()->area_preparada
        );
    }

    public function test_administrator_can_update_area_distribution(): void
    {
        $seccion = $this->crearEscenario();
        $administrador = User::query()->where('email', 'administrador@pina.test')->firstOrFail();

        Sanctum::actingAs($administrador);

        $this->patchJson("/api/secciones/{$seccion->id}/areas", [
            'area_preparada' => 2.5,
        ])
            ->assertOk()
            ->assertJsonPath('data.area_preparada', 2.5);

        $this->assertSame(
            '2.50',
            Area::query()->where('seccion_id', $seccion->id)->firstOrFail()->area_preparada
        );
    }

    public function test_unauthenticated_request_receives_401_when_updating_area_distribution(): void
    {
        $seccion = $this->crearEscenario();

        $this->patchJson("/api/secciones/{$seccion->id}/areas", [
            'area_preparada' => 2.5,
        ])->assertUnauthorized();
    }

    private function crearEscenario(): Seccion
    {
        $this->seed(RolesSeeder::class);

        $finca = Finca::query()->create([
            'nombre' => 'Finca La Esperanza',
            'codigo' => 'F-001',
            'ubicacion' => 'Pital, San Carlos',
            'area_total' => 12.50,
            'fecha_registro' => now()->toDateString(),
        ]);

        $lote = $finca->lotes()->create([
            'codigo' => 'L-01',
            'nombre' => 'Lote norte',
            'area_total' => 12.50,
        ]);

        $seccion = $lote->secciones()->create([
            'codigo' => 'S-01',
            'nombre' => 'Sección 1',
            'area_total' => 12.50,
            'fecha_registro' => now()->toDateString(),
        ]);

        $seccion->area()->create([
            'area_sin_preparar' => 3.00,
            'area_preparada' => 2.00,
            'area_sembrada' => 5.00,
            'area_disponible' => 2.00,
        ]);

        return $seccion;
    }
}
