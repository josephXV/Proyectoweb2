<?php

namespace Tests\Feature;

use App\Models\EtapaProductiva;
use App\Models\Finca;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Tests\TestCase;

class ManejoErroresTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesSeeder::class);
        // Con APP_DEBUG activo los errores 4xx tampoco deben exponer la traza.
        config(['app.debug' => true]);
    }

    private function autenticar(string $rol): void
    {
        Sanctum::actingAs(User::where('email', "$rol@pina.test")->firstOrFail());
    }

    private function finca(): Finca
    {
        return Finca::create([
            'codigo' => 'F-ERR', 'nombre' => 'Finca', 'ubicacion' => 'Pital',
            'area_total' => 10, 'fecha_registro' => today()->toDateString(),
        ]);
    }

    public function test_401_en_espanol(): void
    {
        $this->getJson('/api/fincas')
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'No autenticado. Envíe un token válido en el encabezado Authorization.']);
    }

    public function test_403_en_espanol_y_sin_traza(): void
    {
        $this->autenticar('consultor');

        $this->postJson('/api/fincas', [])
            ->assertForbidden()
            ->assertExactJson(['message' => 'No tiene permiso para realizar esta acción.']);
    }

    public function test_404_de_registro_no_revela_el_modelo(): void
    {
        $this->autenticar('consultor');

        $this->getJson('/api/fincas/999')
            ->assertNotFound()
            ->assertExactJson(['message' => 'No se encontró el registro solicitado.']);
    }

    public function test_404_de_descendiente_con_padre_eliminado(): void
    {
        $this->autenticar('consultor');
        $lote = $this->finca()->lotes()->create(['codigo' => 'L', 'nombre' => 'Lote', 'area_total' => 5]);
        $lote->finca->delete();

        $this->getJson("/api/lotes/{$lote->id}")
            ->assertNotFound()
            ->assertExactJson(['message' => 'No se encontró el registro solicitado.']);
    }

    public function test_404_de_ruta_inexistente(): void
    {
        $this->getJson('/api/no-existe')
            ->assertNotFound()
            ->assertExactJson(['message' => 'La ruta solicitada no existe.']);
    }

    public function test_405_en_espanol(): void
    {
        $this->autenticar('administrador');
        $etapa = EtapaProductiva::factory()->create();

        $this->deleteJson("/api/etapas-productivas/{$etapa->id}")
            ->assertMethodNotAllowed()
            ->assertExactJson(['message' => 'El método HTTP no está permitido para esta ruta.']);
    }

    public function test_422_con_mensajes_y_atributos_en_espanol(): void
    {
        $this->autenticar('administrador');

        $this->postJson('/api/fincas', ['area_total' => -1])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'El campo nombre es obligatorio. (y 3 errores más)')
            ->assertJsonPath('errors.codigo.0', 'El campo código es obligatorio.')
            ->assertJsonPath('errors.ubicacion.0', 'El campo ubicación es obligatorio.')
            ->assertJsonPath('errors.area_total.0', 'El campo área total debe ser mayor que 0.');
    }

    public function test_422_de_login_en_espanol(): void
    {
        $this->postJson('/api/login', ['email' => 'no-es-correo'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'El campo correo electrónico debe ser un correo electrónico válido.')
            ->assertJsonPath('errors.password.0', 'El campo contraseña es obligatorio.');
    }

    public function test_409_conserva_el_mensaje_propio(): void
    {
        $this->autenticar('administrador');
        $finca = $this->finca();
        $finca->lotes()->create(['codigo' => 'L', 'nombre' => 'Lote', 'area_total' => 5]);

        $this->deleteJson("/api/fincas/{$finca->id}")
            ->assertConflict()
            ->assertExactJson(['message' => 'La finca tiene lotes asociados; elimínelos primero.']);
    }

    public function test_500_sin_detalles_cuando_debug_esta_desactivado(): void
    {
        config(['app.debug' => false]);
        Route::middleware('api')->get('/api/prueba-error-interno', fn () => throw new RuntimeException('detalle interno'));

        $this->getJson('/api/prueba-error-interno')
            ->assertInternalServerError()
            ->assertExactJson(['message' => 'Error interno del servidor.']);
    }

    public function test_las_rutas_web_conservan_el_manejo_de_laravel(): void
    {
        $this->get('/ruta-web-inexistente')->assertNotFound()->assertDontSee('La ruta solicitada no existe.');
    }
}
