<?php

namespace Tests\Feature;

use App\Models\EtapaProductiva;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DatosInicialesTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_seeder_principal_deja_usuarios_roles_y_etapas(): void
    {
        $this->seed();

        foreach (['administrador', 'operario', 'consultor'] as $rol) {
            $this->assertTrue(User::where('email', "$rol@pina.test")->firstOrFail()->hasRole($rol));
        }
        $this->assertSame(0, User::where('email', 'test@example.com')->count());
        $this->assertGreaterThan(0, EtapaProductiva::count());

        $this->postJson('/api/login', ['email' => 'administrador@pina.test', 'password' => 'password123'])
            ->assertOk()
            ->assertJsonStructure(['token']);
    }

    public function test_ejecutarlo_dos_veces_no_duplica_datos(): void
    {
        $this->seed();
        $conteos = [User::count(), Role::count(), EtapaProductiva::count()];

        $this->seed();

        $this->assertSame($conteos, [User::count(), Role::count(), EtapaProductiva::count()]);
    }
}
