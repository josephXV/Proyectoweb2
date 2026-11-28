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

class LoteSeccionTest extends TestCase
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
            'codigo' => 'L-01', 'nombre' => 'Lote 1', 'area_total' => 40,
        ], $datos));
    }

    public function test_requiere_autenticacion(): void
    {
        $this->getJson('/api/lotes')->assertStatus(401);
        $this->getJson('/api/secciones')->assertStatus(401);
    }

    public function test_administrador_registra_lote_en_finca(): void
    {
        $this->como('administrador');

        $this->postJson("/api/fincas/{$this->finca->id}/lotes", [
            'codigo' => 'L-01', 'nombre' => 'Lote 1', 'area_total' => 40,
        ])->assertCreated()
            ->assertJsonPath('finca_id', $this->finca->id)
            ->assertJsonPath('estado', 'activo');
    }

    public function test_consultor_no_puede_registrar_lote(): void
    {
        $this->como('consultor');

        $this->postJson("/api/fincas/{$this->finca->id}/lotes", [
            'codigo' => 'L-01', 'nombre' => 'Lote 1', 'area_total' => 40,
        ])->assertForbidden();
    }

    public function test_validaciones_de_lote(): void
    {
        $this->como('administrador');
        $this->crearLote();

        $this->postJson("/api/fincas/{$this->finca->id}/lotes", [
            'codigo' => 'L-01', 'nombre' => '', 'area_total' => -5,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['codigo', 'nombre', 'area_total']);
    }

    public function test_lotes_no_superan_area_de_la_finca(): void
    {
        $this->como('administrador');
        $this->crearLote(['area_total' => 70]);

        $this->postJson("/api/fincas/{$this->finca->id}/lotes", [
            'codigo' => 'L-02', 'nombre' => 'Lote 2', 'area_total' => 31,
        ])->assertUnprocessable()->assertJsonValidationErrors('area_total');

        $this->postJson("/api/fincas/{$this->finca->id}/lotes", [
            'codigo' => 'L-02', 'nombre' => 'Lote 2', 'area_total' => 30,
        ])->assertCreated();
    }

    public function test_finca_inexistente_devuelve_404(): void
    {
        $this->como('administrador');

        $this->postJson('/api/fincas/999/lotes', [
            'codigo' => 'L-01', 'nombre' => 'Lote 1', 'area_total' => 10,
        ])->assertNotFound();
    }

    public function test_listar_ver_y_actualizar_lote(): void
    {
        $this->como('administrador');
        $lote = $this->crearLote();

        $this->getJson('/api/lotes')->assertOk()->assertJsonCount(1);
        $this->getJson("/api/lotes/{$lote->id}")->assertOk()->assertJsonPath('finca.codigo', 'F-001');

        $this->patchJson("/api/lotes/{$lote->id}", ['nombre' => 'Lote Norte'])
            ->assertOk()->assertJsonPath('nombre', 'Lote Norte');

        $this->patchJson("/api/lotes/{$lote->id}", ['area_total' => 101])
            ->assertUnprocessable();
    }

    public function test_eliminar_lote_es_logico_y_bloqueado_si_tiene_secciones(): void
    {
        $this->como('administrador');
        $lote = $this->crearLote();
        $seccion = $lote->secciones()->create([
            'codigo' => 'S-01', 'nombre' => 'Sección 1', 'area_total' => 10,
            'fecha_registro' => now()->toDateString(),
        ]);

        $this->deleteJson("/api/lotes/{$lote->id}")->assertStatus(409);

        $this->deleteJson("/api/secciones/{$seccion->id}")->assertOk();
        $this->deleteJson("/api/lotes/{$lote->id}")->assertOk();

        $this->getJson("/api/lotes/{$lote->id}")->assertNotFound();
        $this->assertSoftDeleted('lotes', ['id' => $lote->id, 'estado' => 'inactivo']);
        $this->assertSoftDeleted('secciones', ['id' => $seccion->id, 'estado_utilizacion' => 'inactiva']);
    }

    public function test_registrar_y_consultar_secciones(): void
    {
        $this->como('administrador');
        $lote = $this->crearLote();

        $id = $this->postJson('/api/secciones', [
            'lote_id' => $lote->id, 'codigo' => 'S-01', 'nombre' => 'Sección 1', 'area_total' => 15.5,
        ])->assertCreated()
            ->assertJsonPath('estado_utilizacion', 'disponible')
            ->assertJsonPath('fecha_registro', now()->toDateString())
            ->json('id');

        $this->getJson('/api/secciones')->assertOk()->assertJsonCount(1);
        $this->getJson("/api/secciones/{$id}")->assertOk()->assertJsonPath('lote.codigo', 'L-01');
        $this->getJson("/api/lotes/{$lote->id}/secciones")->assertOk()->assertJsonCount(1);

        $this->putJson("/api/secciones/{$id}", ['estado_utilizacion' => 'en_uso'])
            ->assertOk()->assertJsonPath('estado_utilizacion', 'en_uso');
    }

    public function test_validaciones_de_seccion(): void
    {
        $this->como('administrador');
        $lote = $this->crearLote(['area_total' => 20]);

        $this->postJson('/api/secciones', ['codigo' => 'S-01'])
            ->assertUnprocessable()->assertJsonValidationErrors('lote_id');

        $this->postJson('/api/secciones', ['lote_id' => 999, 'codigo' => 'S-01'])
            ->assertUnprocessable()->assertJsonValidationErrors('lote_id');

        $this->postJson('/api/secciones', [
            'lote_id' => $lote->id, 'codigo' => 'S-01', 'nombre' => 'Sección 1', 'area_total' => 21,
        ])->assertUnprocessable()->assertJsonValidationErrors('area_total');

        $this->postJson('/api/secciones', [
            'lote_id' => $lote->id, 'codigo' => 'S-01', 'nombre' => 'Sección 1', 'area_total' => 20,
        ])->assertCreated();

        $this->postJson('/api/secciones', [
            'lote_id' => $lote->id, 'codigo' => 'S-01', 'nombre' => 'Repetida', 'area_total' => 0.5,
        ])->assertUnprocessable()->assertJsonValidationErrors('codigo');

        $this->postJson('/api/secciones', [
            'lote_id' => $lote->id, 'codigo' => 'S-02', 'nombre' => 'Sin espacio', 'area_total' => 0.5,
        ])->assertUnprocessable()->assertJsonValidationErrors('area_total');
    }

    public function test_lote_no_se_reduce_por_debajo_de_sus_secciones(): void
    {
        $this->como('administrador');
        $lote = $this->crearLote(['area_total' => 30]);
        Seccion::create([
            'lote_id' => $lote->id, 'codigo' => 'S-01', 'nombre' => 'S1', 'area_total' => 25,
            'fecha_registro' => now()->toDateString(),
        ]);

        $this->patchJson("/api/lotes/{$lote->id}", ['area_total' => 20])
            ->assertUnprocessable()->assertJsonValidationErrors('area_total');
    }

    public function test_consultor_puede_consultar_pero_no_modificar_secciones(): void
    {
        $lote = $this->crearLote();
        $this->como('consultor');

        $this->getJson("/api/lotes/{$lote->id}/secciones")->assertOk();
        $this->postJson('/api/secciones', [
            'lote_id' => $lote->id, 'codigo' => 'S-01', 'nombre' => 'S1', 'area_total' => 5,
        ])->assertForbidden();
    }
}
