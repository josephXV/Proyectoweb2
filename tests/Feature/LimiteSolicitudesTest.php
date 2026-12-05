<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LimiteSolicitudesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesSeeder::class);
    }

    private function login(string $email, string $password = 'clave-incorrecta')
    {
        return $this->postJson('/api/login', ['email' => $email, 'password' => $password]);
    }

    public function test_las_respuestas_de_la_api_informan_el_limite(): void
    {
        Sanctum::actingAs(User::where('email', 'consultor@pina.test')->firstOrFail());

        $this->getJson('/api/fincas')
            ->assertOk()
            ->assertHeader('X-RateLimit-Limit', (string) config('limites.api_por_minuto'))
            ->assertHeader('X-RateLimit-Remaining', (string) (config('limites.api_por_minuto') - 1));
    }

    public function test_superar_el_limite_de_la_api_devuelve_429(): void
    {
        config(['limites.api_por_minuto' => 3]);
        Sanctum::actingAs(User::where('email', 'consultor@pina.test')->firstOrFail());

        foreach (range(1, 3) as $intento) {
            $this->getJson('/api/fincas')->assertOk();
        }

        $respuesta = $this->getJson('/api/fincas')
            ->assertTooManyRequests()
            ->assertHeader('X-RateLimit-Remaining', '0')
            ->assertHeader('Retry-After');

        $segundos = $respuesta->headers->get('Retry-After');
        $respuesta->assertExactJson([
            'message' => "Demasiadas solicitudes. Intente de nuevo en {$segundos} segundos.",
        ]);
    }

    public function test_el_limite_de_la_api_es_independiente_por_usuario(): void
    {
        config(['limites.api_por_minuto' => 2]);

        Sanctum::actingAs(User::where('email', 'consultor@pina.test')->firstOrFail());
        $this->getJson('/api/fincas')->assertOk();
        $this->getJson('/api/fincas')->assertOk();
        $this->getJson('/api/fincas')->assertTooManyRequests();

        Sanctum::actingAs(User::where('email', 'operario@pina.test')->firstOrFail());
        $this->getJson('/api/fincas')->assertOk();
    }

    public function test_los_reportes_tambien_estan_limitados(): void
    {
        config(['limites.api_por_minuto' => 1]);
        Sanctum::actingAs(User::where('email', 'consultor@pina.test')->firstOrFail());

        $this->getJson('/api/reportes/produccion-por-etapa')->assertOk();
        $this->getJson('/api/reportes/areas-por-finca')->assertTooManyRequests();
    }

    public function test_intentos_fallidos_bloquean_el_correo_aunque_la_clave_sea_correcta(): void
    {
        foreach (range(1, config('limites.login_intentos_fallidos')) as $intento) {
            $this->login('consultor@pina.test')->assertUnauthorized();
        }

        $this->login('consultor@pina.test', 'password123')
            ->assertTooManyRequests()
            ->assertHeader('Retry-After')
            ->assertJsonPath('message', fn (string $mensaje) => str_starts_with($mensaje, 'Demasiadas solicitudes. Intente de nuevo en '));
    }

    public function test_el_bloqueo_de_un_correo_no_afecta_a_otros_usuarios(): void
    {
        foreach (range(1, config('limites.login_intentos_fallidos')) as $intento) {
            $this->login('consultor@pina.test');
        }

        $this->login('consultor@pina.test', 'password123')->assertTooManyRequests();
        $this->login('operario@pina.test', 'password123')->assertOk();
    }

    public function test_un_inicio_correcto_reinicia_los_intentos_fallidos(): void
    {
        $maximo = config('limites.login_intentos_fallidos');

        foreach (range(1, $maximo - 1) as $intento) {
            $this->login('consultor@pina.test')->assertUnauthorized();
        }
        $this->login('consultor@pina.test', 'password123')->assertOk();

        foreach (range(1, $maximo - 1) as $intento) {
            $this->login('consultor@pina.test')->assertUnauthorized();
        }
        $this->login('consultor@pina.test', 'password123')->assertOk();
    }

    public function test_el_bloqueo_expira(): void
    {
        foreach (range(1, config('limites.login_intentos_fallidos')) as $intento) {
            $this->login('consultor@pina.test');
        }
        $this->login('consultor@pina.test', 'password123')->assertTooManyRequests();

        $this->travel(config('limites.login_bloqueo_segundos') + 1)->seconds();

        $this->login('consultor@pina.test', 'password123')->assertOk();
    }

    public function test_valores_vacios_o_invalidos_en_env_no_bloquean_la_api(): void
    {
        foreach (['' => 300, 'abc' => 300, '0' => 1, '-5' => 1, '40' => 40] as $valor => $esperado) {
            $limites = $this->leerLimitesCon('API_RATE_LIMIT', (string) $valor);
            $this->assertSame($esperado, $limites['api_por_minuto'], "API_RATE_LIMIT='{$valor}'");
        }
    }

    public function test_el_login_tiene_limite_por_ip(): void
    {
        config(['limites.login_por_minuto' => 2]);

        $this->login('administrador@pina.test', 'password123')->assertOk();
        $this->login('operario@pina.test', 'password123')->assertOk();
        $this->login('consultor@pina.test', 'password123')->assertTooManyRequests();
    }

    /** Evalúa config/limites.php con una variable de entorno temporal. */
    private function leerLimitesCon(string $variable, string $valor): array
    {
        $anterior = [$_ENV[$variable] ?? null, $_SERVER[$variable] ?? null, getenv($variable)];
        $_ENV[$variable] = $_SERVER[$variable] = $valor;
        putenv("{$variable}={$valor}");

        try {
            return require config_path('limites.php');
        } finally {
            [$env, $server, $putenv] = $anterior;
            if ($env === null) {
                unset($_ENV[$variable]);
            } else {
                $_ENV[$variable] = $env;
            }
            if ($server === null) {
                unset($_SERVER[$variable]);
            } else {
                $_SERVER[$variable] = $server;
            }
            putenv($putenv === false ? $variable : "{$variable}={$putenv}");
        }
    }
}
