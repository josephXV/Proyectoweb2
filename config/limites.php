<?php

/*
|--------------------------------------------------------------------------
| Limitación de solicitudes
|--------------------------------------------------------------------------
|
| Valores usados por los limitadores definidos en AppServiceProvider y por
| el bloqueo de intentos fallidos de AuthController. Se pueden ajustar en
| el archivo .env sin modificar el código. Un valor vacío o no numérico
| usa el valor por defecto y ningún límite baja de 1, para que un .env mal
| escrito no bloquee toda la API.
|
*/

$entero = static fn (string $variable, int $defecto): int => max(
    1,
    is_numeric(env($variable)) ? (int) env($variable) : $defecto,
);

return [

    // Solicitudes por minuto de cada usuario autenticado en la API.
    'api_por_minuto' => $entero('API_RATE_LIMIT', 300),

    // Solicitudes por minuto a POST /api/login desde una misma IP.
    'login_por_minuto' => $entero('LOGIN_RATE_LIMIT', 60),

    // Intentos fallidos permitidos por correo e IP antes de bloquear.
    'login_intentos_fallidos' => $entero('LOGIN_MAX_ATTEMPTS', 5),

    // Segundos que dura el bloqueo tras agotar los intentos fallidos.
    'login_bloqueo_segundos' => $entero('LOGIN_LOCKOUT_SECONDS', 60),

];
