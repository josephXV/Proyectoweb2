<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configurarLimitesDeSolicitudes();
    }

    /**
     * El limitador "api" cuenta por usuario autenticado (o por IP si no lo
     * hay) y el limitador "login" cuenta por IP. Los intentos fallidos por
     * correo se controlan en AuthController.
     */
    private function configurarLimitesDeSolicitudes(): void
    {
        RateLimiter::for('api', function (Request $request): Limit {
            $usuario = $request->user();

            return Limit::perMinute(config('limites.api_por_minuto'))
                ->by($usuario ? 'usuario:'.$usuario->getKey() : 'ip:'.$request->ip());
        });

        RateLimiter::for('login', fn (Request $request): Limit => Limit::perMinute(config('limites.login_por_minuto'))
            ->by('login-ip:'.$request->ip()));
    }
}
