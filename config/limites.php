<?php

/*
|--------------------------------------------------------------------------
| Limitación de solicitudes
|--------------------------------------------------------------------------
|
| Valores usados por los limitadores definidos en AppServiceProvider y por
| el bloqueo de intentos fallidos de AuthController. Se pueden ajustar en
| el archivo .env sin modificar el código.
|
*/

return [

    // Solicitudes por minuto de cada usuario autenticado en la API.
    'api_por_minuto' => (int) env('API_RATE_LIMIT', 300),

    // Solicitudes por minuto a POST /api/login desde una misma IP.
    'login_por_minuto' => (int) env('LOGIN_RATE_LIMIT', 60),

    // Intentos fallidos permitidos por correo e IP antes de bloquear.
    'login_intentos_fallidos' => (int) env('LOGIN_MAX_ATTEMPTS', 5),

    // Segundos que dura el bloqueo tras agotar los intentos fallidos.
    'login_bloqueo_segundos' => (int) env('LOGIN_LOCKOUT_SECONDS', 60),

];
