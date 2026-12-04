<?php

namespace Tests\Feature;

use App\Models\EtapaProductiva;
use App\Models\User;
use Database\Seeders\EtapasProductivasSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EtapaProductivaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesSeeder::class);
    }

    private function autenticar(string $rol = 'administrador'): void
    {
        $usuario = User::where('email', "$rol@pina.test")->firstOrFail();

        $this->withToken($usuario->createToken('prueba-etapas')->plainTextToken);
    }

    public function test_el_catalogo_exige_autenticacion(): void
    {
        $etapa = EtapaProductiva::factory()->create();

        $this->getJson('/api/etapas-productivas')->assertUnauthorized();
        $this->getJson("/api/etapas-productivas/{$etapa->id}")->assertUnauthorized();
        $this->postJson('/api/etapas-productivas', [])->assertUnauthorized();
        $this->patchJson("/api/etapas-productivas/{$etapa->id}", [])->assertUnauthorized();
    }

    public function test_consultor_puede_listar_y_consultar_el_catalogo_ordenado(): void
    {
        $this->autenticar('consultor');
        $ultima = EtapaProductiva::factory()->create(['orden' => 9, 'estado' => 'inactiva']);
        $primera = EtapaProductiva::factory()->create(['orden' => 1]);

        $this->getJson('/api/etapas-productivas')
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.id', $primera->id)
            ->assertJsonPath('1.id', $ultima->id);

        $this->getJson("/api/etapas-productivas/{$primera->id}")
            ->assertOk()
            ->assertJsonPath('id', $primera->id);
    }

    public function test_administrador_puede_crear_una_etapa(): void
    {
        $this->autenticar();

        $this->postJson('/api/etapas-productivas', [
            'nombre' => 'Siembra',
            'descripcion' => 'Establecimiento del cultivo.',
            'orden' => 2,
        ])
            ->assertCreated()
            ->assertJsonPath('nombre', 'Siembra')
            ->assertJsonPath('estado', 'activa');

        $this->assertDatabaseHas('etapas_productivas', ['nombre' => 'Siembra', 'orden' => 2]);
    }

    public function test_operario_puede_crear_y_actualizar_una_etapa(): void
    {
        $this->autenticar('operario');

        $respuesta = $this->postJson('/api/etapas-productivas', [
            'nombre' => 'Cosecha',
            'orden' => 8,
        ])->assertCreated();

        $id = $respuesta->json('id');

        $this->patchJson("/api/etapas-productivas/{$id}", [
            'descripcion' => 'Recolección del fruto.',
        ])->assertOk()->assertJsonPath('descripcion', 'Recolección del fruto.');
    }

    public function test_consultor_no_puede_modificar_el_catalogo(): void
    {
        $this->autenticar('consultor');
        $etapa = EtapaProductiva::factory()->create();

        $this->postJson('/api/etapas-productivas', ['nombre' => 'Siembra', 'orden' => 2])
            ->assertForbidden();
        $this->patchJson("/api/etapas-productivas/{$etapa->id}", ['estado' => 'inactiva'])
            ->assertForbidden();

        $this->assertDatabaseCount('etapas_productivas', 1);
        $this->assertDatabaseHas('etapas_productivas', ['id' => $etapa->id, 'estado' => 'activa']);
    }

    public function test_rechaza_campos_invalidos_sin_crear_registros(): void
    {
        $this->autenticar();

        $this->postJson('/api/etapas-productivas', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nombre', 'orden']);

        $this->postJson('/api/etapas-productivas', [
            'nombre' => str_repeat('a', 101),
            'descripcion' => str_repeat('a', 1001),
            'orden' => 0,
            'estado' => 'desconocida',
        ])->assertUnprocessable()->assertJsonValidationErrors(['nombre', 'descripcion', 'orden', 'estado']);

        foreach ([1.5, 65536, null] as $orden) {
            $this->postJson('/api/etapas-productivas', ['nombre' => 'Siembra', 'orden' => $orden])
                ->assertUnprocessable()->assertJsonValidationErrors('orden');
        }

        $this->assertDatabaseCount('etapas_productivas', 0);
    }

    public function test_el_nombre_no_se_puede_duplicar_al_crear_o_actualizar(): void
    {
        $this->autenticar();
        EtapaProductiva::factory()->create(['nombre' => 'Siembra']);
        $etapa = EtapaProductiva::factory()->create(['nombre' => 'Cosecha']);

        $this->postJson('/api/etapas-productivas', ['nombre' => 'Siembra', 'orden' => 2])
            ->assertUnprocessable()->assertJsonValidationErrors('nombre');

        $this->patchJson("/api/etapas-productivas/{$etapa->id}", ['nombre' => 'Siembra'])
            ->assertUnprocessable()->assertJsonValidationErrors('nombre');

        $this->assertDatabaseHas('etapas_productivas', ['id' => $etapa->id, 'nombre' => 'Cosecha']);
    }

    public function test_actualizacion_parcial_preserva_el_nombre_y_permite_inactivar(): void
    {
        $this->autenticar();
        $etapa = EtapaProductiva::factory()->create(['nombre' => 'Siembra', 'orden' => 2]);

        $this->patchJson("/api/etapas-productivas/{$etapa->id}", [
            'nombre' => 'Siembra',
            'estado' => 'inactiva',
        ])->assertOk()->assertJsonPath('nombre', 'Siembra')->assertJsonPath('orden', 2);

        $this->assertDatabaseHas('etapas_productivas', ['id' => $etapa->id, 'estado' => 'inactiva']);

        $this->patchJson("/api/etapas-productivas/{$etapa->id}", ['estado' => 'activa'])
            ->assertOk()->assertJsonPath('estado', 'activa');
    }

    public function test_actualizacion_no_admite_nombre_ni_estado_nulos(): void
    {
        $this->autenticar();
        $etapa = EtapaProductiva::factory()->create();

        $this->patchJson("/api/etapas-productivas/{$etapa->id}", ['nombre' => null, 'estado' => null])
            ->assertUnprocessable()->assertJsonValidationErrors(['nombre', 'estado']);
    }

    public function test_put_actualiza_el_catalogo(): void
    {
        $this->autenticar();
        $etapa = EtapaProductiva::factory()->create();

        $this->putJson("/api/etapas-productivas/{$etapa->id}", [
            'nombre' => 'Maduración',
            'descripcion' => null,
            'orden' => 7,
            'estado' => 'activa',
        ])->assertOk()->assertJsonPath('nombre', 'Maduración')->assertJsonPath('descripcion', null);
    }

    public function test_etapa_inexistente_devuelve_404(): void
    {
        $this->autenticar();

        $this->getJson('/api/etapas-productivas/99999')->assertNotFound();
        $this->patchJson('/api/etapas-productivas/99999', ['estado' => 'inactiva'])->assertNotFound();
    }

    public function test_las_etapas_de_referencia_se_cargan_sin_duplicar_ni_reactivar(): void
    {
        $this->seed(EtapasProductivasSeeder::class);
        EtapaProductiva::where('nombre', 'Siembra')->update(['estado' => 'inactiva']);
        $this->seed(EtapasProductivasSeeder::class);

        $this->assertDatabaseCount('etapas_productivas', 9);
        $this->assertDatabaseHas('etapas_productivas', ['nombre' => 'Siembra', 'estado' => 'inactiva']);
        $this->assertDatabaseHas('etapas_productivas', ['nombre' => 'Cosecha', 'orden' => 8]);
    }

    public function test_las_rutas_de_fincas_siguen_disponibles(): void
    {
        $this->autenticar('consultor');

        $this->getJson('/api/fincas')->assertOk();
        $this->postJson('/api/fincas', [])->assertForbidden();
    }
}
