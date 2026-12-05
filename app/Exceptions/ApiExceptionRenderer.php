<?php

namespace App\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Da a los errores de la API un formato único: {"message": "..."} con un
 * mensaje en español y el código HTTP correspondiente. Los errores 422
 * conservan el formato de Laravel ({"message", "errors"}), traducido en
 * lang/es.
 */
class ApiExceptionRenderer
{
    /**
     * Mensaje de cada código. Los que traen Laravel, Symfony o Spatie están en
     * inglés ("Service Unavailable", "The POST data is too large.") y algunos
     * revelan nombres internos ("No query results for model ..."), por lo que
     * no se reenvían. Solo el 409 conserva el mensaje del módulo que lo lanza,
     * como "La unidad ya se encuentra en esa etapa.".
     */
    private const MENSAJES = [
        400 => 'La solicitud no es válida.',
        401 => 'No autenticado. Envíe un token válido en el encabezado Authorization.',
        403 => 'No tiene permiso para realizar esta acción.',
        404 => 'No se encontró el registro solicitado.',
        405 => 'El método HTTP no está permitido para esta ruta.',
        409 => 'La operación entra en conflicto con el estado actual del recurso.',
        413 => 'El contenido de la solicitud es demasiado grande.',
        415 => 'El tipo de contenido de la solicitud no es compatible.',
        419 => 'La sesión expiró. Vuelva a iniciar sesión.',
        429 => 'Demasiadas solicitudes. Intente de nuevo más tarde.',
        500 => 'Error interno del servidor.',
        503 => 'El servicio no está disponible temporalmente. Intente de nuevo más tarde.',
    ];

    public function __invoke(Throwable $e, Request $request): ?JsonResponse
    {
        if (! $request->is('api/*')) {
            return null;
        }

        // Laravel ya responde estos casos con el formato esperado.
        if ($e instanceof ValidationException || $e instanceof HttpResponseException) {
            return null;
        }

        if ($e instanceof AuthenticationException) {
            return $this->responder(401, self::MENSAJES[401]);
        }

        if ($e instanceof HttpExceptionInterface) {
            return $this->responder(
                $e->getStatusCode(),
                $this->mensaje($e, $request),
                $e->getHeaders(),
            );
        }

        // En desarrollo se conserva la respuesta de Laravel con la traza para
        // depurar; con APP_DEBUG=false no se exponen detalles internos.
        if (config('app.debug')) {
            return null;
        }

        return $this->responder(500, self::MENSAJES[500]);
    }

    private function mensaje(HttpExceptionInterface $e, Request $request): string
    {
        $codigo = $e->getStatusCode();

        // Sin ruta resuelta, el 404 se debe a una URL que no existe.
        if ($codigo === 404 && $request->route() === null) {
            return 'La ruta solicitada no existe.';
        }

        if ($codigo === 429 && isset($e->getHeaders()['Retry-After'])) {
            return "Demasiadas solicitudes. Intente de nuevo en {$e->getHeaders()['Retry-After']} segundos.";
        }

        if ($codigo === 409 && trim($e->getMessage()) !== '') {
            return trim($e->getMessage());
        }

        return self::MENSAJES[$codigo] ?? self::MENSAJES[$codigo >= 500 ? 500 : 400];
    }

    private function responder(int $codigo, string $mensaje, array $encabezados = []): JsonResponse
    {
        return response()->json(['message' => $mensaje], $codigo, $encabezados);
    }
}
