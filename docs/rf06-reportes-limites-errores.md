# Documento técnico: RF-06, limitación de solicitudes y manejo de errores

Responsable: Jairo Herrera Romero.

Esta parte cierra el Proyecto 01 con tres piezas:

1. Los reportes y consultas consolidadas de RF-06.
2. La limitación de solicitudes por usuario (API Rate Limits).
3. Un formato de errores único, con mensajes en español, para las respuestas de usuario no autenticado, sin permisos y demás casos.

## 1. Reportes y consultas (RF-06)

Todos requieren `Authorization: Bearer <token>` y el permiso `consultar`. Administrador, operario y consultor pueden acceder. Sin token responden 401 y sin permiso 403. Las rutas están en `routes/reportes.php`, los cálculos en `App\Services\ReporteService` y el controlador `ReporteController` solo lee los filtros y envuelve el resultado en `data`, igual que RF-04.

| Método | Ruta | Método de `ReporteController` | Filtros |
|---|---|---|---|
| GET | `/api/fincas/{finca}/resumen` | `resumenFinca` | — |
| GET | `/api/reportes/areas-por-finca` | `areasPorFinca` | — |
| GET | `/api/reportes/areas-por-lote` | `areasPorLote` | `finca_id` |
| GET | `/api/reportes/areas-por-seccion` | `areasPorSeccion` | `finca_id`, `lote_id` |
| GET | `/api/reportes/totales-areas` | `totalesAreas` | `finca_id`, `lote_id` |
| GET | `/api/reportes/produccion-por-etapa` | `produccionPorEtapa` | `finca_id`, `lote_id` |

`/api/fincas/{finca}/resumen`, `/api/reportes/areas-por-finca` y `/api/reportes/produccion-por-etapa` son las rutas que indica la tabla de endpoints esperados del enunciado.

### 1.1 Correspondencia con el enunciado

| Requisito mínimo de RF-06 | Endpoint y campo |
|---|---|
| Resumen general de una finca | `GET /api/fincas/{finca}/resumen` |
| Distribución de áreas por lote | `GET /api/reportes/areas-por-lote` |
| Distribución de áreas por sección | `GET /api/reportes/areas-por-seccion` |
| Total de hectáreas preparadas | `GET /api/reportes/totales-areas` → `hectareas_preparadas` |
| Total de hectáreas sembradas | `GET /api/reportes/totales-areas` → `hectareas_sembradas` |
| Total de hectáreas pendientes de preparación | `GET /api/reportes/totales-areas` → `hectareas_pendientes_de_preparacion` |
| Total de hectáreas disponibles | `GET /api/reportes/totales-areas` → `hectareas_disponibles` |
| Cantidad de secciones por etapa productiva | `GET /api/reportes/produccion-por-etapa` → `etapas[].cantidad_secciones` |
| Área sembrada distribuida por etapa productiva | `GET /api/reportes/produccion-por-etapa` → `etapas[].area_sembrada` |

Los cuatro totales también aparecen en `totales` de los reportes de áreas, con los nombres de RF-04 (`area_preparada`, `area_sembrada`, `area_sin_preparar`, `area_disponible`). "Pendientes de preparación" corresponde al área **sin preparar** de RF-04.

### 1.2 Fuentes de datos

Los reportes no guardan nada: calculan sobre los datos de los otros módulos.

- **Áreas:** la distribución registrada por RF-04 en la tabla `areas`.
- **Total sembrado:** `areas.area_sembrada` de RF-04.
- **Reparto por etapa:** las unidades productivas de RF-05 según su etapa vigente (`UnidadProductiva::enProduccion()` y la relación `etapaActual`). Las filas finalizadas del historial no cuentan.

Es la regla acordada en `docs/consultas-por-etapa.md`: RF-04 da el total sembrado y RF-05 lo reparte por etapa.

### 1.3 Filtros

- `finca_id` y `lote_id` deben ser enteros de registros no eliminados; si no, responden 422.
- Un filtro vacío (`?finca_id=`) se ignora.
- Si se envían los dos, se aplican juntos: un lote de otra finca no devuelve resultados.

### 1.4 Reportes de áreas

Incluyen las fincas, lotes y secciones no eliminados, activos o inactivos, y excluyen los descendientes de un padre eliminado. Es el mismo criterio de `GET /api/fincas/{finca}/areas` y `GET /api/lotes/{lote}/areas` de RF-04.

Campos derivados:

- `total_distribuido`: suma de las cuatro categorías de RF-04.
- `area_sin_clasificar`: área de las secciones que todavía no se asignó a ninguna categoría.
- `area_sin_lotes`: área de las fincas que todavía no se asignó a ningún lote.
- `area_sin_seccionar`: área de los lotes que todavía no se dividió en secciones.

Los ejemplos corresponden a una finca de 100 ha con un lote de 40 ha y una sección de 10 ha que tiene 2 ha preparadas, 5 ha sembradas y 1 ha disponible.

`GET /api/reportes/areas-por-finca`

```json
{
  "data": {
    "totales": {
      "cantidad_fincas": 1,
      "area_total_fincas": 100,
      "cantidad_lotes": 1,
      "area_total_lotes": 40,
      "cantidad_secciones": 1,
      "secciones_con_distribucion": 1,
      "area_total_secciones": 10,
      "area_sin_preparar": 0,
      "area_preparada": 2,
      "area_sembrada": 5,
      "area_disponible": 1,
      "total_distribuido": 8,
      "area_sin_clasificar": 2,
      "area_sin_lotes": 60,
      "area_sin_seccionar": 30,
      "unidad_medida": "hectareas"
    },
    "fincas": [
      {
        "finca_id": 1,
        "codigo": "FR-1",
        "nombre": "Finca reportes",
        "estado": "activa",
        "area_total_finca": 100,
        "cantidad_lotes": 1,
        "area_total_lotes": 40,
        "cantidad_secciones": 1,
        "secciones_con_distribucion": 1,
        "area_total_secciones": 10,
        "area_sin_preparar": 0,
        "area_preparada": 2,
        "area_sembrada": 5,
        "area_disponible": 1,
        "total_distribuido": 8,
        "area_sin_clasificar": 2,
        "area_sin_lotes": 60,
        "area_sin_seccionar": 30,
        "unidad_medida": "hectareas"
      }
    ]
  }
}
```

`GET /api/reportes/areas-por-lote?finca_id=1`

```json
{
  "data": {
    "finca_id": 1,
    "totales": {
      "cantidad_lotes": 1,
      "area_total_lotes": 40,
      "cantidad_secciones": 1,
      "secciones_con_distribucion": 1,
      "area_total_secciones": 10,
      "area_sin_preparar": 0,
      "area_preparada": 2,
      "area_sembrada": 5,
      "area_disponible": 1,
      "total_distribuido": 8,
      "area_sin_clasificar": 2,
      "area_sin_seccionar": 30,
      "unidad_medida": "hectareas"
    },
    "lotes": [
      {
        "lote_id": 1,
        "codigo": "L-R",
        "nombre": "Lote reportes",
        "estado": "activo",
        "finca_id": 1,
        "finca_codigo": "FR-1",
        "finca_nombre": "Finca reportes",
        "area_total_lote": 40,
        "cantidad_secciones": 1,
        "secciones_con_distribucion": 1,
        "area_total_secciones": 10,
        "area_sin_preparar": 0,
        "area_preparada": 2,
        "area_sembrada": 5,
        "area_disponible": 1,
        "total_distribuido": 8,
        "area_sin_clasificar": 2,
        "area_sin_seccionar": 30,
        "unidad_medida": "hectareas"
      }
    ]
  }
}
```

`GET /api/reportes/areas-por-seccion?lote_id=1`

```json
{
  "data": {
    "finca_id": null,
    "lote_id": 1,
    "totales": {
      "cantidad_secciones": 1,
      "secciones_con_distribucion": 1,
      "area_total_secciones": 10,
      "area_sin_preparar": 0,
      "area_preparada": 2,
      "area_sembrada": 5,
      "area_disponible": 1,
      "total_distribuido": 8,
      "area_sin_clasificar": 2,
      "unidad_medida": "hectareas"
    },
    "secciones": [
      {
        "seccion_id": 1,
        "codigo": "S-R",
        "nombre": "Sección reportes",
        "estado_utilizacion": "en_uso",
        "lote_id": 1,
        "lote_codigo": "L-R",
        "finca_id": 1,
        "finca_codigo": "FR-1",
        "area_total": 10,
        "area_sin_preparar": 0,
        "area_preparada": 2,
        "area_sembrada": 5,
        "area_disponible": 1,
        "total_distribuido": 8,
        "area_sin_clasificar": 2,
        "distribucion_registrada": true,
        "unidad_medida": "hectareas"
      }
    ]
  }
}
```

Una sección sin distribución registrada aparece con las cuatro categorías en cero y `distribucion_registrada: false`.

`GET /api/reportes/totales-areas?finca_id=1`

```json
{
  "data": {
    "finca_id": 1,
    "lote_id": null,
    "hectareas_pendientes_de_preparacion": 0,
    "hectareas_preparadas": 2,
    "hectareas_sembradas": 5,
    "hectareas_disponibles": 1,
    "total_distribuido": 8,
    "area_total_secciones": 10,
    "area_sin_clasificar": 2,
    "cantidad_secciones": 1,
    "unidad_medida": "hectareas"
  }
}
```

### 1.5 Producción por etapa

`GET /api/reportes/produccion-por-etapa` (admite `?finca_id=` y `?lote_id=`)

```json
{
  "data": {
    "finca_id": 1,
    "lote_id": null,
    "etapas": [
      {
        "etapa_productiva_id": 3,
        "nombre": "Desarrollo vegetativo",
        "orden": 3,
        "estado": "activa",
        "cantidad_secciones": 1,
        "cantidad_unidades": 1,
        "area_sembrada": 3
      }
    ],
    "totales": {
      "area_sembrada_registrada": 5,
      "area_en_unidades": 3,
      "area_sembrada_sin_unidades": 2,
      "area_en_unidades_pendiente_de_conciliar": 0,
      "cantidad_unidades": 1,
      "cantidad_secciones": 1,
      "unidades_con_etapa": 1,
      "area_con_etapa": 3,
      "unidades_sin_etapa": 0,
      "area_sin_etapa": 0,
      "unidad_medida": "hectareas"
    }
  }
}
```

El ejemplo muestra una sola etapa; la respuesta real lista el catálogo completo ordenado por `orden` (y por identificador si coinciden). Incluye las etapas sin producción, con ceros, y las inactivas. Una etapa inactiva puede seguir mostrando producción, porque inactivarla no cancela las asignaciones vigentes.

Reglas:

- Solo cuentan unidades **en producción**: activas, con superficie positiva, en una sección en uso, lote activo y finca activa. Es el mismo filtro de RF-05, que cumple el requisito de que una sección sin área sembrada no aparezca en producción.
- `area_sembrada_registrada` suma el área sembrada de RF-04 en secciones de estructura activa. `area_sembrada_sin_unidades` suma lo que resta en cada sección después de descontar sus unidades activas, con un mínimo de cero por sección.
- `area_en_unidades_pendiente_de_conciliar` suma las hectáreas de unidades que exceden el área declarada en su propia sección. Permite detectar datos anteriores a RF-04. Por ejemplo, una unidad antigua de 3 ha en una sección sin distribución se conserva en el reporte y aporta 3 ha pendientes de conciliar. Las hectáreas libres de otra sección se mantienen en su propio total. Para conciliar, registrar la superficie real con `PATCH /api/secciones/{seccion}/areas`.
- `cantidad_secciones` de los totales cuenta secciones únicas. No es la suma de las secciones de cada etapa, porque una sección con unidades en dos etapas aparece en ambas.
- Una unidad sin etapa asignada cuenta en `unidades_sin_etapa` y `area_sin_etapa`, nunca en una etapa.

### 1.6 Resumen productivo de una finca

`GET /api/fincas/{finca}/resumen`

```json
{
  "data": {
    "finca": {
      "id": 1,
      "codigo": "FR-1",
      "nombre": "Finca reportes",
      "ubicacion": "Pital",
      "estado": "activa",
      "fecha_registro": "2026-12-05",
      "area_total": 100,
      "unidad_medida": "hectareas"
    },
    "areas": { "...": "mismo formato que cada finca de areas-por-finca" },
    "produccion": { "...": "mismo formato que produccion-por-etapa con finca_id" }
  }
}
```

Una finca inexistente o eliminada responde 404. En una finca inactiva se siguen mostrando sus áreas, pero la producción queda en cero, porque sus unidades dejan de estar en producción.

### 1.7 Decisiones de diseño

- **Servicio aparte.** `ReporteService` concentra los cálculos, como `AreaService` en RF-04, y deja el controlador delgado. Los cinco reportes de áreas comparten la misma acumulación por secciones, por lo que sus cifras siempre coinciden entre sí.
- **Centésimas.** Todas las sumas se hacen con enteros en centésimas de hectárea y se convierten al final. Así 0.10 + 0.20 da exactamente 0.30, igual que en RF-04 y RF-05.
- **Números en JSON.** Las hectáreas se devuelven como números con hasta dos decimales, igual que RF-04. RF-05 devuelve `area_sembrada` como texto (`"5.50"`); los reportes lo normalizan a número para poder sumar y comparar sin conversiones.
- **Sin N+1.** Los reportes cargan las relaciones necesarias de una vez (`lotes.secciones.area`, `lote.finca`). El de producción obtiene las unidades en una consulta con su etapa vigente precargada y agrupa en memoria.

## 2. Limitación de solicitudes

Se usan los limitadores de Laravel (`RateLimiter`) con el middleware `throttle`. Los valores están en `config/limites.php` y se ajustan en `.env`:

| Variable | Por defecto | Qué limita |
|---|---:|---|
| `API_RATE_LIMIT` | 300 | Solicitudes por minuto de cada usuario autenticado en toda la API |
| `LOGIN_RATE_LIMIT` | 60 | Solicitudes por minuto a `POST /api/login` desde una misma IP |
| `LOGIN_MAX_ATTEMPTS` | 5 | Intentos fallidos de inicio de sesión por correo e IP antes de bloquear |
| `LOGIN_LOCKOUT_SECONDS` | 60 | Duración del bloqueo por intentos fallidos |

Un valor vacío o no numérico usa el valor por defecto, y ningún límite baja de 1. Así un `.env` mal escrito no deja la API respondiendo 429 a todo.

- **Limitador `api`** (`AppServiceProvider`): se aplica al grupo autenticado de `routes/api.php`, después de `auth:sanctum`, para contar por usuario y no por IP. Así los usuarios que comparten red no se afectan entre sí. Cubre todos los módulos, incluidos los reportes.
- **Limitador `login`**: se aplica a `POST /api/login` y cuenta por IP.
- **Intentos fallidos** (`AuthController`): cada contraseña incorrecta suma un intento para la pareja correo + IP. Después de 5, ese correo queda bloqueado 60 segundos aunque la siguiente contraseña sea correcta. Un inicio de sesión correcto reinicia el contador. El bloqueo de un correo no impide que otros usuarios inicien sesión.

El valor de 300 por minuto deja margen para ejecutar toda la colección de Bruno: el administrador hace unas 110 solicitudes autenticadas en pocos segundos, y la colección puede repetirse sin recibir 429.

Toda respuesta de la API autenticada incluye los encabezados `X-RateLimit-Limit` y `X-RateLimit-Remaining`. Al superar un límite la respuesta es:

```http
HTTP/1.1 429 Too Many Requests
Retry-After: 60
X-RateLimit-Limit: 300
X-RateLimit-Remaining: 0
```

```json
{
  "message": "Demasiadas solicitudes. Intente de nuevo en 60 segundos."
}
```

Los contadores se guardan en el almacén de caché configurado (`CACHE_STORE=database` en `.env.example`), que usa la tabla `cache` de las migraciones.

## 3. Manejo de errores

`App\Exceptions\ApiExceptionRenderer` se registra en `bootstrap/app.php` y se aplica a las rutas `api/*`. Todas las respuestas de error tienen la forma `{"message": "..."}`. Las de validación agregan `errors` por campo.

| Código | Cuándo | Mensaje |
|---|---|---|
| 401 | Sin token o token inválido | `No autenticado. Envíe un token válido en el encabezado Authorization.` |
| 401 | Credenciales incorrectas en el login | `Credenciales incorrectas` |
| 403 | Autenticado sin el permiso de la ruta | `No tiene permiso para realizar esta acción.` |
| 404 | Registro inexistente, eliminado o con un padre eliminado | `No se encontró el registro solicitado.` |
| 404 | URL que no existe | `La ruta solicitada no existe.` |
| 405 | Método HTTP no admitido por la ruta | `El método HTTP no está permitido para esta ruta.` |
| 409 | Conflicto de negocio | Mensaje propio del módulo, por ejemplo `La unidad ya se encuentra en esa etapa.` |
| 413 | Cuerpo de la solicitud demasiado grande | `El contenido de la solicitud es demasiado grande.` |
| 422 | Datos no válidos | Mensajes de validación en español, con `errors` |
| 429 | Límite superado | `Demasiadas solicitudes. Intente de nuevo en N segundos.` |
| 500 | Error inesperado con `APP_DEBUG=false` | `Error interno del servidor.` |
| 503 | API en mantenimiento (`php artisan down`) | `El servicio no está disponible temporalmente. Intente de nuevo más tarde.` |

Cualquier otro código 4xx usa `La solicitud no es válida.` y cualquier otro 5xx, `Error interno del servidor.`

Decisiones:

- Los mensajes de Laravel, Symfony y Spatie estaban en inglés (`Service Unavailable`, `The POST data is too large.`) y, con `APP_DEBUG=true`, incluían la traza y rutas del servidor. El 404 además revelaba el modelo (`No query results for model [App\Models\Finca] 999`). Ahora los errores HTTP usan siempre el mensaje de la tabla, sin traza, también en desarrollo.
- Solo el 409 conserva el mensaje de la excepción que lo produce, porque es el único que el proyecto lanza con texto propio (`HistorialEtapaController`). Los 409 que devuelven los controladores con `response()->json()` no pasan por este manejador y quedan igual.
- Las respuestas que los controladores construyen directamente, como el 401 de credenciales incorrectas o el 422 de condición inválida de RF-04, no cambian.
- Una solicitud a `api/*` sin `Accept: application/json` y sin token válido respondía 500, porque Laravel intentaba redirigir a una ruta `login` que la API no tiene. `bootstrap/app.php` desactiva esa redirección para la API (`redirectGuestsTo`), y ahora responde 401 con el mensaje de la tabla.
- Un error 500 conserva la página de depuración de Laravel cuando `APP_DEBUG=true` y oculta todo detalle cuando `APP_DEBUG=false`, como debe estar en producción.
- Las rutas web (fuera de `api/*`) no cambian.

### Mensajes de validación en español

El idioma por defecto pasa a `es` (`config/app.php` y `APP_LOCALE=es` en `.env.example`). `lang/es/validation.php` traduce las reglas usadas por la API y los nombres de los campos (`area_total` → "área total"). `lang/es.json` traduce el resumen "(y N errores más)". `AppServiceProvider` adapta la regla `decimal:0,2` para que se lea "debe tener entre 0 y 2 decimales". Ejemplo:

```json
{
  "message": "El campo nombre es obligatorio. (y 3 errores más)",
  "errors": {
    "nombre": ["El campo nombre es obligatorio."],
    "codigo": ["El campo código es obligatorio."],
    "ubicacion": ["El campo ubicación es obligatorio."],
    "area_total": ["El campo área total debe ser mayor que 0."]
  }
}
```

En una instalación existente cambiar `APP_LOCALE=en` por `APP_LOCALE=es` en `.env`. Las pruebas no dependen de ese archivo: `phpunit.xml` fija el idioma y los límites, de modo que dan el mismo resultado con cualquier `.env`.

## 4. Pruebas

```bash
php artisan test --filter=ReporteTest
php artisan test --filter=LimiteSolicitudesTest
php artisan test --filter=ManejoErroresTest
php artisan test
```

- `ReporteTest`: permisos de los seis reportes, totales exactos de áreas por finca, lote y sección, y producción por etapa vigente. También cubre filtros, unidades inactivas o sin etapa, estructura eliminada, datos vacíos y la conciliación de unidades registradas antes de RF-04.
- `LimiteSolicitudesTest`: encabezados, 429 de la API, límite independiente por usuario, reportes limitados, bloqueo por intentos fallidos, reinicio tras un login correcto, expiración del bloqueo, límite por IP del login y valores vacíos o inválidos en `.env`.
- `ManejoErroresTest`: formato y mensajes de 400, 401 (también sin encabezado `Accept`), 403, 404, 405, 409, 413, 422, 500 y 503, mensajes del framework en inglés reemplazados, sin traza con `APP_DEBUG=true` en los errores HTTP, depuración de Laravel conservada en el 500 con `APP_DEBUG=true` y rutas web sin cambios.

En Bruno ejecutar la carpeta **Reportes y limites** desde `00 Login administrador`. Crea su propia finca, lote, sección, área sembrada, unidad y etapa, y comprueba los valores exactos de los seis reportes. También verifica el consultor, los errores 401, 404, 405 y 422, los encabezados del límite y el bloqueo 429 tras cinco intentos fallidos. El bloqueo usa un correo ficticio distinto en cada ejecución, de modo que no afecta a los usuarios de prueba. La carpeta puede repetirse.
