<?php

namespace Tests\Feature;

use App\Models\Finca;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LotesPorFincaTest extends TestCase
{
    use RefreshDatabase;

    private Finca $finca;

    private Finca $otra;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesSeeder::class);

        $this->finca = $this->finca('F-1');
        $this->otra = $this->finca('F-2');

        $this->finca->lotes()->create(['codigo' => 'L-1', 'nombre' => 'Lote 1', 'area_total' => 10]);
        $this->finca->lotes()->create(['codigo' => 'L-2', 'nombre' => 'Lote 2', 'area_total' => 5, 'estado' => 'inactivo']);
        $this->finca->lotes()->create(['codigo' => 'L-3', 'nombre' => 'Lote 3', 'area_total' => 5])->delete();
        $this->otra->lotes()->create(['codigo' => 'L-9', 'nombre' => 'Lote de otra finca', 'area_total' => 5]);
    }

    private function finca(string $codigo): Finca
    {
        return Finca::create([
            'codigo' => $codigo, 'nombre' => "Finca $codigo", 'ubicacion' => 'Pital',
            'area_total' => 100, 'fecha_registro' => today()->toDateString(),
        ]);
    }

    private function autenticar(string $rol = 'consultor'): void
    {
        Sanctum::actingAs(User::where('email', "$rol@pina.test")->firstOrFail());
    }

    public function test_exige_token(): void
    {
        $this->getJson("/api/fincas/{$this->finca->id}/lotes")->assertUnauthorized();
    }

    public function test_los_tres_roles_consultan_y_sin_permiso_es_403(): void
    {
        foreach (['consultor', 'operario', 'administrador'] as $rol) {
            $this->autenticar($rol);
            $this->getJson("/api/fincas/{$this->finca->id}/lotes")->assertOk();
        }

        Sanctum::actingAs(User::factory()->create());
        $this->getJson("/api/fincas/{$this->finca->id}/lotes")->assertForbidden();
    }

    public function test_lista_solo_los_lotes_no_eliminados_de_la_finca(): void
    {
        $this->autenticar();

        $respuesta = $this->getJson("/api/fincas/{$this->finca->id}/lotes")->assertOk()->assertJsonCount(2);

        $this->assertSame(['L-1', 'L-2'], array_column($respuesta->json(), 'codigo'));
        $respuesta->assertJsonPath('0.finca_id', $this->finca->id)
            ->assertJsonPath('0.area_total', 10)
            ->assertJsonPath('1.estado', 'inactivo');
    }

    public function test_coincide_con_el_filtro_de_lotes_por_finca(): void
    {
        $this->autenticar();

        $this->assertSame(
            $this->getJson("/api/lotes?finca_id={$this->finca->id}")->json(),
            $this->getJson("/api/fincas/{$this->finca->id}/lotes")->json(),
        );
    }

    public function test_filtra_por_estado(): void
    {
        $this->autenticar();

        $activos = $this->getJson("/api/fincas/{$this->finca->id}/lotes?estado=activo")->assertOk()->assertJsonCount(1);
        $this->assertSame(['L-1'], array_column($activos->json(), 'codigo'));

        $this->getJson("/api/fincas/{$this->finca->id}/lotes?estado=otro")
            ->assertUnprocessable()
            ->assertJsonPath('errors.estado.0', 'El valor seleccionado en estado no es válido.');
    }

    public function test_finca_sin_lotes_devuelve_lista_vacia(): void
    {
        $this->autenticar();
        $vacia = $this->finca('F-VACIA');

        $this->getJson("/api/fincas/{$vacia->id}/lotes")->assertOk()->assertExactJson([]);
    }

    public function test_finca_inexistente_o_eliminada_devuelve_404(): void
    {
        $this->autenticar();
        $this->otra->lotes()->delete();
        $this->otra->delete();

        foreach ([999, $this->otra->id] as $id) {
            $this->getJson("/api/fincas/{$id}/lotes")
                ->assertNotFound()
                ->assertExactJson(['message' => 'No se encontró el registro solicitado.']);
        }
    }

    public function test_el_registro_de_lotes_sigue_en_la_misma_ruta(): void
    {
        $this->autenticar('consultor');
        $this->postJson("/api/fincas/{$this->finca->id}/lotes", [])->assertForbidden();

        $this->autenticar('administrador');
        $this->postJson("/api/fincas/{$this->finca->id}/lotes", [
            'codigo' => 'L-4', 'nombre' => 'Lote 4', 'area_total' => 1,
        ])->assertCreated();

        $this->getJson("/api/fincas/{$this->finca->id}/lotes")->assertJsonCount(3);
    }
}
