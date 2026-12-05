<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $datos = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $clave = $this->claveIntentos($request, $datos['email']);
        $this->asegurarQueNoEstaBloqueado($clave);

        $usuario = User::where('email', $datos['email'])->first();

        if (! $usuario || ! Hash::check($datos['password'], $usuario->password)) {
            RateLimiter::hit($clave, config('limites.login_bloqueo_segundos'));

            return response()->json(['message' => 'Credenciales incorrectas'], 401);
        }

        RateLimiter::clear($clave);

        return response()->json([
            'token' => $usuario->createToken('api')->plainTextToken,
            'usuario' => $usuario->name,
            'roles' => $usuario->getRoleNames(),
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Sesión cerrada']);
    }

    /**
     * Los intentos fallidos se cuentan por correo e IP: bloquear un correo
     * no impide que otros usuarios de la misma red inicien sesión.
     */
    private function claveIntentos(Request $request, string $email): string
    {
        return 'login-fallido:'.Str::lower($email).'|'.$request->ip();
    }

    private function asegurarQueNoEstaBloqueado(string $clave): void
    {
        $maximo = config('limites.login_intentos_fallidos');

        if (! RateLimiter::tooManyAttempts($clave, $maximo)) {
            return;
        }

        $segundos = max(1, RateLimiter::availableIn($clave));

        throw new ThrottleRequestsException(
            'Demasiados intentos fallidos de inicio de sesión.',
            null,
            [
                'Retry-After' => $segundos,
                'X-RateLimit-Limit' => $maximo,
                'X-RateLimit-Remaining' => 0,
            ],
        );
    }
}
