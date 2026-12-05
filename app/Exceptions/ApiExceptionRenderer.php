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
     * Estos códigos siempre usan un mensaje propio: los que traen Laravel,
     * Symfony o Spatie están en inglés y pueden revelar nombres internos,
     * como el modelo en "No query results for model ...".
     */
    private const MENSAJES = [
        401 => 'No autenticado. Envíe un token válido en el encabezado Authorization.',
        403 => 'No tiene permiso para realizar esta acción.',
        404 => 'No se encontró el registro solicitado.',
        405 => 'El método HTTP no está permitido para esta ruta.',
        429 => 'Demasiadas solicitudes. Intente de nuevo más tarde.',
    ];

    private const MENSAJES_POR_DEFECTO = [
        400 => 'La solicitud no es válida.',
        409 => 'La operación entra en conflicto con el estado actual del recurso.',
        500 => 'Error interno del servidor.',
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

        return $this->responder(500, self::MENSAJES_POR_DEFECTO[500]);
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

        if (isset(self::MENSAJES[$codigo])) {
            return self::MENSAJES[$codigo];
        }

        // Mensajes propios del proyecto, como el 409 de etapa repetida.
        $mensaje = trim($e->getMessage());
        if ($mensaje !== '') {
            return $mensaje;
        }

        return self::MENSAJES_POR_DEFECTO[$codigo]
            ?? self::MENSAJES_POR_DEFECTO[$codigo >= 500 ? 500 : 400];
    }

    private function responder(int $codigo, string $mensaje, array $encabezados = []): JsonResponse
    {
        return response()->json(['message' => $mensaje], $codigo, $encabezados);
    }
}
