# API de gestión de fincas piñeras

Proyecto 01 del curso ITI-621, Tecnologías y Sistemas Web III (UTN, Sede Regional San Carlos).

API REST para administrar la estructura física y productiva de una empresa dedicada al cultivo de piña: fincas, lotes, secciones, áreas, etapas productivas y reportes consolidados.

## Integrantes y módulos

| Integrante | Módulo | Estado |
|---|---|---|
| Diana Pamela Ramírez García | Autenticación, roles y fincas | Listo. Lotes por finca con `GET /api/fincas/{finca}/lotes` o `GET /api/lotes?finca_id=ID` |
| Joseph González Bello | Lotes y secciones | Listo |
| Emesis Mairena Sevilla | Áreas | RF-04 implementado e integrado con lotes, secciones y unidades sembradas |
| Franklin Castillo Umaña | Etapas productivas | RF-05 implementado. Las unidades usan el límite de área sembrada de RF-04 |
| Jairo Herrera Romero | Reportes, rate limit, errores y pruebas | RF-06, limitación de solicitudes y errores en español implementados |

## Tecnologías

- PHP 8.3 o superior
- Laravel 13
- Laravel Sanctum (autenticación con tokens)
- Spatie Laravel Permission (roles y permisos)
- SQLite
- Bruno (pruebas de la API)

## Instalación

Requisitos: PHP 8.3 o superior con `pdo_sqlite` habilitado, Composer y Git.

```bash
git clone https://github.com/josephXV/Proyectoweb2.git
cd Proyectoweb2
composer install
```

Crear el archivo de entorno:

```bash
# Windows (CMD)
copy .env.example .env

# Linux o macOS
cp .env.example .env
```

Preparar la aplicación:

```bash
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Si `migrate` pregunta si desea crear la base de datos SQLite, responder `yes`.

En una base ya migrada, `php artisan db:seed` carga los roles, los usuarios de prueba y el catálogo de etapas. Se puede repetir sin duplicar esos datos.

La API queda disponible en `http://127.0.0.1:8000/api`.

## Usuarios de prueba

Solo para desarrollo local. Contraseña de todos: `password123`.

| Correo | Rol | Permisos |
|---|---|---|
| `administrador@pina.test` | administrador | `consultar`, `gestionar-estructura`, `gestionar-produccion` |
| `operario@pina.test` | operario | `consultar`, `gestionar-produccion` |
| `consultor@pina.test` | consultor | `consultar` |

## Autenticación

1. Enviar `POST /api/login`:

```json
{
  "email": "administrador@pina.test",
  "password": "password123"
}
```

2. Usar el token recibido en las demás solicitudes:

```http
Authorization: Bearer <token>
Accept: application/json
```

3. `POST /api/logout` invalida el token usado.

## Endpoints disponibles

| Método | Endpoint | Función | Permiso |
|---|---|---|---|
| POST | `/api/login` | Iniciar sesión | Público |
| POST | `/api/logout` | Cerrar sesión | Usuario autenticado |
| GET | `/api/fincas` | Listar fincas | `consultar` |
| GET | `/api/fincas/{finca}` | Ver una finca | `consultar` |
| POST | `/api/fincas` | Registrar finca | `gestionar-estructura` |
| PUT/PATCH | `/api/fincas/{finca}` | Actualizar finca | `gestionar-estructura` |
| DELETE | `/api/fincas/{finca}` | Eliminar lógicamente | `gestionar-estructura` |
| GET | `/api/fincas/{finca}/lotes` | Lotes de una finca (filtro opcional `?estado=`) | `consultar` |
| POST | `/api/fincas/{finca}/lotes` | Registrar un lote en una finca | `gestionar-estructura` |
| GET | `/api/lotes` | Listar lotes (filtros opcionales `?finca_id=` y `?estado=`) | `consultar` |
| GET | `/api/lotes/{lote}` | Ver un lote (incluye la finca y la cantidad de secciones) | `consultar` |
| PUT/PATCH | `/api/lotes/{lote}` | Actualizar lote | `gestionar-estructura` |
| DELETE | `/api/lotes/{lote}` | Eliminar lote lógicamente | `gestionar-estructura` |
| GET | `/api/lotes/{lote}/secciones` | Secciones de un lote | `consultar` |
| POST | `/api/secciones` | Registrar sección (con `lote_id`) | `gestionar-estructura` |
| GET | `/api/secciones` | Listar secciones (filtros opcionales `?lote_id=` y `?estado_utilizacion=`) | `consultar` |
| GET | `/api/secciones/{seccion}` | Ver una sección (incluye su lote) | `consultar` |
| PUT/PATCH | `/api/secciones/{seccion}` | Actualizar sección | `gestionar-estructura` |
| DELETE | `/api/secciones/{seccion}` | Eliminar sección lógicamente | `gestionar-estructura` |
| GET | `/api/secciones/{seccion}/areas` | Consultar distribución completa (`AreaController@show`) | `consultar` |
| GET | `/api/secciones/{seccion}/areas/sin-preparar` | Consultar área sin preparar (`AreaController@sinPreparar`) | `consultar` |
| GET | `/api/secciones/{seccion}/areas/preparada` | Consultar área preparada (`AreaController@preparada`) | `consultar` |
| GET | `/api/secciones/{seccion}/areas/sembrada` | Consultar área sembrada (`AreaController@sembrada`) | `consultar` |
| GET | `/api/secciones/{seccion}/areas/disponible` | Consultar área disponible (`AreaController@disponible`) | `consultar` |
| GET | `/api/lotes/{lote}/areas` | Consultar resumen de áreas del lote (`AreaController@porLote`) | `consultar` |
| GET | `/api/fincas/{finca}/areas` | Consultar resumen de áreas de la finca (`AreaController@porFinca`) | `consultar` |
| GET | `/api/secciones/condicion/{condicion}` | Listar secciones por condición (`AreaController@porCondicion`) | `consultar` |
| PATCH | `/api/secciones/{seccion}/areas` | Registrar o actualizar parcialmente la distribución (`AreaController@update`) | `gestionar-produccion` |
| GET | `/api/fincas/{finca}/resumen` | Resumen productivo de una finca (`ReporteController@resumenFinca`) | `consultar` |
| GET | `/api/reportes/areas-por-finca` | Distribución de áreas por finca, con totales (`ReporteController@areasPorFinca`) | `consultar` |
| GET | `/api/reportes/areas-por-lote` | Distribución de áreas por lote, filtro `?finca_id=` (`ReporteController@areasPorLote`) | `consultar` |
| GET | `/api/reportes/areas-por-seccion` | Distribución de áreas por sección, filtros `?finca_id=` y `?lote_id=` (`ReporteController@areasPorSeccion`) | `consultar` |
| GET | `/api/reportes/totales-areas` | Hectáreas preparadas, sembradas, pendientes de preparación y disponibles (`ReporteController@totalesAreas`) | `consultar` |
| GET | `/api/reportes/produccion-por-etapa` | Secciones, unidades y área sembrada por etapa productiva (`ReporteController@produccionPorEtapa`) | `consultar` |

Los endpoints de etapas, unidades productivas e historial (RF-05) se detallan en las guías enlazadas abajo. Los reportes (RF-06), la limitación de solicitudes y el formato de errores están en el [documento técnico de RF-06](docs/rf06-reportes-limites-errores.md).

### Etapas productivas

- El [documento técnico individual de RF-04](docs/rf04-gestion-areas.md) describe sus endpoints, arquitectura, reglas de negocio e integración.
- El [catálogo de etapas](docs/etapas-productivas.md) explica cómo registrar, consultar y editar las fases del cultivo.
- Las [consultas por etapa](docs/consultas-por-etapa.md) muestran las secciones, unidades y hectáreas en producción.
- Las [unidades productivas](docs/unidades-productivas.md) registran las superficies sembradas con su fecha de siembra.
- El [historial productivo](docs/historial-productivo.md) documenta cómo asignar o cambiar una etapa y consultar el estado vigente y el historial por unidad o sección.

### Ejemplo: registrar una finca

`POST /api/fincas`

```json
{
  "nombre": "Finca La Esperanza",
  "codigo": "F-001",
  "ubicacion": "Pital, San Carlos",
  "area_total": 120.5
}
```

Responde `201 Created`. El estado inicial es `activa` y la fecha de registro se asigna automáticamente.

### Ejemplo: registrar un lote

`POST /api/fincas/1/lotes`

```json
{
  "codigo": "L-01",
  "nombre": "Lote Norte",
  "area_total": 40
}
```

Responde `201 Created` con el lote. La finca se toma de la URL y el estado inicial es `activo`.

### Ejemplo: registrar una sección

`POST /api/secciones`

```json
{
  "lote_id": 1,
  "codigo": "S-01",
  "nombre": "Sección 1",
  "area_total": 12.5
}
```

Responde `201 Created`. El `estado_utilizacion` inicial es `sin_uso` y la fecha de registro se asigna automáticamente.

### Ejemplo: actualizar parcialmente la distribución de áreas

`PATCH /api/secciones/1/areas`

Requiere `Authorization: Bearer <token>` de un usuario con permiso `gestionar-produccion`.

```json
{
  "area_preparada": 2.5
}
```

Responde `200 OK`. En el escenario de pruebas, los campos omitidos conservan sus valores:

```json
{
  "message": "Distribución de áreas actualizada correctamente.",
  "data": {
    "seccion_id": 1,
    "codigo": "S-01",
    "nombre": "Sección 1",
    "area_total": 12.5,
    "area_sin_preparar": 3,
    "area_preparada": 2.5,
    "area_sembrada": 5,
    "area_disponible": 2,
    "total_distribuido": 12.5,
    "area_sin_clasificar": 0,
    "distribucion_registrada": true,
    "unidad_medida": "hectareas"
  }
}
```

### Ejemplo: consultar la distribución de áreas

`GET /api/secciones/1/areas`

Requiere autenticación y permiso `consultar`. Después de la actualización anterior responde `200 OK` con la distribución:

```json
{
  "data": {
    "seccion_id": 1,
    "codigo": "S-01",
    "nombre": "Sección 1",
    "area_total": 12.5,
    "area_sin_preparar": 3,
    "area_preparada": 2.5,
    "area_sembrada": 5,
    "area_disponible": 2,
    "total_distribuido": 12.5,
    "area_sin_clasificar": 0,
    "distribucion_registrada": true,
    "unidad_medida": "hectareas"
  }
}
```

## Códigos de respuesta

| Código | Significado |
|---|---|
| 200 | Solicitud correcta |
| 201 | Recurso creado |
| 401 | Sin autenticación o credenciales incorrectas |
| 403 | Autenticado, pero sin permiso |
| 404 | Recurso no encontrado |
| 405 | Método HTTP no permitido para la ruta |
| 409 | Conflicto (por ejemplo, eliminar un lote que todavía tiene secciones) |
| 422 | Datos no válidos |
| 429 | Demasiadas solicitudes (ver límites abajo) |
| 500 | Error interno; con `APP_DEBUG=false` no expone detalles |
| 503 | API en mantenimiento |

Los errores responden `{"message": "..."}` en español; los 422 agregan `errors` por campo. Los mensajes de Laravel en inglés y la traza de depuración ya no aparecen en los errores HTTP. Solo un 500 con `APP_DEBUG=true` conserva la depuración de Laravel.

### Limitación de solicitudes

| Límite | Valor por defecto | Variable de `.env` |
|---|---:|---|
| Solicitudes por minuto de cada usuario autenticado | 300 | `API_RATE_LIMIT` |
| Solicitudes por minuto a `POST /api/login` por IP | 60 | `LOGIN_RATE_LIMIT` |
| Intentos fallidos de login por correo e IP antes de bloquear | 5 | `LOGIN_MAX_ATTEMPTS` |
| Duración del bloqueo, en segundos | 60 | `LOGIN_LOCKOUT_SECONDS` |

Las respuestas autenticadas incluyen `X-RateLimit-Limit` y `X-RateLimit-Remaining`. Al superar un límite se responde 429 con `Retry-After` y el mensaje `Demasiadas solicitudes. Intente de nuevo en N segundos.`

## Reglas de negocio implementadas

- El código de cada finca es único, incluso entre las eliminadas.
- El área total debe ser mayor que cero y admite hasta dos decimales.
- El estado de una finca es `activa` o `inactiva`.
- Al eliminar una finca, se marca como `inactiva` y se aplica borrado lógico: deja de aparecer en las consultas, pero sigue en la base de datos.

### Lotes y secciones

- Un lote pertenece a una finca y una sección pertenece a un lote.
- El código de un lote es único dentro de su finca, y el de una sección es único dentro de su lote (incluye los eliminados).
- El área total debe ser mayor que cero y admite hasta dos decimales.
- La suma de las áreas de los lotes no puede superar el área total de la finca.
- La suma de las áreas de las secciones no puede superar el área total del lote. Tampoco se puede reducir el área de un lote por debajo de la suma de sus secciones.
- El área total de una sección no se puede reducir por debajo de la superficie ya distribuida (suma de las cuatro categorías registradas en la tabla `areas` del módulo RF-04). Si la sección no tiene distribución registrada, la superficie distribuida es 0.
- El estado de un lote es `activo` o `inactivo`. El estado de utilización de una sección es `sin_uso`, `en_uso` o `inactiva`.
- No se puede registrar un lote en una finca eliminada (404) ni una sección en un lote eliminado (422).
- Si versiones anteriores dejaron lotes o secciones con un padre eliminado, se excluyen de los listados. Consultarlos o actualizarlos por identificador devuelve 404. Los registros se conservan en la base de datos.
- Un lote no se cambia de finca ni una sección de lote: `finca_id` y `lote_id` no se aceptan al actualizar.
- Al eliminar un lote o una sección se marca como inactivo y se aplica borrado lógico. Un lote con secciones activas no se puede eliminar (409): primero se eliminan sus secciones. El área de un registro eliminado queda libre.

### Áreas (RF-04)

- RF-04 expone nueve endpoints: actualización parcial, cinco consultas directas por sección, resúmenes por lote y finca, y consulta por condición; están enumerados en la tabla de endpoints.
- La tabla `areas` es la única fuente de almacenamiento de la distribución. Cada sección tiene como máximo una fila: `Seccion::area` es una relación uno a uno y `areas.seccion_id` es una clave foránea con restricción `UNIQUE`.
- Las columnas `area_sin_preparar`, `area_preparada`, `area_sembrada` y `area_disponible` ya no se almacenan en `secciones`; la migración `2026_12_04_110000_remove_distribucion_areas_from_secciones_table` las elimina para evitar duplicar la distribución. `secciones.area_total` se conserva.
- Las cuatro superficies aceptan valores numéricos no negativos, con máximo de dos decimales y hasta `99999999.99` hectáreas por campo. Cada columna se almacena como `DECIMAL(10,2)`.
- La actualización es parcial: los campos omitidos conservan el valor guardado; si todavía no existe una distribución, los campos omitidos comienzan en cero. Una solicitud vacía no se acepta.
- La suma de las cuatro superficies no puede superar `area_total` de la sección. La comparación usa centésimas para mantener la precisión decimal.
- La superficie resultante de `area_sembrada` no puede ser menor que la suma de `area_sembrada` de las unidades productivas con `estado = activa` de esa sección. La validación también aplica cuando un PATCH omite `area_sembrada`, conserva su valor previo y responde 422 asociado a ese campo si no alcanza la suma activa.
- Al registrar una unidad, RF-05 suma las unidades activas y el área solicitada. El total debe caber en el área sembrada registrada por RF-04. Una sección sin distribución o con cero hectáreas sembradas devuelve 422 al intentar registrar una unidad.
- Una superficie **sin preparar** ya se destinó al cultivo y espera labores de preparación. Una superficie **disponible** todavía está en reserva, sin incorporarse al proceso. Registrar cada superficie en una sola categoría.
- Todas las rutas RF-04 requieren `auth:sanctum`. Administradores y operarios pueden actualizar con `gestionar-produccion`; consultores y los demás usuarios con `consultar` pueden leer. Los usuarios no autenticados reciben 401 y los autenticados sin permiso, 403.
- Las cinco consultas directas por sección y el PATCH responden 404 si la sección, su lote o su finca fueron eliminados lógicamente. La consulta por condición excluye secciones cuyos padres fueron eliminados. Los resúmenes por lote y finca conservan la exclusión de descendientes eliminados.
- Al reducir `secciones.area_total`, el controlador de secciones comprueba la distribución guardada en `areas` y la superficie de unidades productivas activas; esta regla es distinta de la validación del PATCH de áreas.

## Pruebas con Bruno

En Bruno, usar **Open Collection** y seleccionar la carpeta `bruno`. Ejecutar la colección en una base local de pruebas. Por línea de comandos, desde `bruno`, ejecutar `npx --yes @usebruno/cli@4.4.0 run -r`.

Las solicitudes de la raíz crean su finca, lote y sección de prueba y guardan los identificadores recibidos. Los logins de administrador y consultor guardan sus tokens por separado. El recorrido verifica los permisos, los conflictos de borrado y el rechazo del token después de cerrar sesión.

Las carpetas **Etapas productivas**, **Unidades productivas**, **Historial productivo**, **Consultas por etapa** y **Reportes y limites** se ejecutan por separado desde su solicitud de login. **Reportes y limites** comprueba los seis reportes con valores exactos, los errores en español y el bloqueo 429 del login. El [guion de defensa](docs/defensa-rf05.md) muestra el recorrido completo de una siembra.

### Colección Bruno del RF-04

Ejecutar [RF-04 - Areas](<bruno/RF-04 - Areas>) desde **00 Login administrador integración**. La preparación crea o recupera los registros reservados de prueba mediante los códigos `RF04-INT-FINCA`, `RF04-INT-LOTE` y `RF04-INT-SECC`. Guarda sus identificadores dinámicamente y luego inicia sesión como operario para las operaciones de producción.

La carpeta tiene 40 solicitudes con comprobaciones de consulta, validaciones y permisos. El recorrido de integración registra una unidad de 0.50 ha. Después comprueba que 0.49 ha se rechazan, que 0.50 ha se aceptan y restaura el área sembrada a 5 ha. Reservar esa sección para las pruebas de RF-04.

## Diagrama entidad-relación integrado

```mermaid
erDiagram
    FINCAS ||--o{ LOTES : "tiene"
    LOTES ||--o{ SECCIONES : "tiene"
    SECCIONES ||--o| AREAS : "distribuye"
    SECCIONES ||--o{ UNIDADES_PRODUCTIVAS : "registra"
    UNIDADES_PRODUCTIVAS ||--o{ HISTORIAL_ETAPAS : "mantiene"
    ETAPAS_PRODUCTIVAS ||--o{ HISTORIAL_ETAPAS : "clasifica"

    FINCAS {
        bigint id PK
        string nombre "varchar(100)"
        string codigo UK "varchar(20)"
        string ubicacion
        decimal area_total "DECIMAL(10,2), hectareas"
        enum estado "activa | inactiva"
        date fecha_registro
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at "borrado logico"
    }

    LOTES {
        bigint id PK
        bigint finca_id FK
        string codigo "UNIQUE(finca_id, codigo)"
        string nombre "varchar(100)"
        decimal area_total "DECIMAL(10,2), hectareas"
        enum estado "activo | inactivo"
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at "borrado lógico"
    }
    SECCIONES {
        bigint id PK
        bigint lote_id FK
        string codigo "UNIQUE(lote_id, codigo)"
        string nombre "varchar(100)"
        decimal area_total "DECIMAL(10,2), hectareas"
        enum estado_utilizacion "sin_uso | en_uso | inactiva"
        date fecha_registro
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at "borrado lógico"
    }
    AREAS {
        bigint id PK
        bigint seccion_id FK "UNIQUE; referencia secciones.id"
        decimal area_sin_preparar "DECIMAL(10,2), default 0"
        decimal area_preparada "DECIMAL(10,2), default 0"
        decimal area_sembrada "DECIMAL(10,2), default 0"
        decimal area_disponible "DECIMAL(10,2), default 0"
        timestamp created_at
        timestamp updated_at
    }
    UNIDADES_PRODUCTIVAS {
        bigint id PK
        bigint seccion_id FK
        string codigo "UNIQUE(seccion_id, codigo)"
        string nombre "varchar(100)"
        decimal area_sembrada "DECIMAL(10,2)"
        date fecha_siembra
        text observaciones "nullable"
        enum estado "activa | inactiva"
        timestamp created_at
        timestamp updated_at
    }
    ETAPAS_PRODUCTIVAS {
        bigint id PK
        string nombre UK "varchar(100)"
        text descripcion "nullable"
        smallint orden "unsigned"
        enum estado "activa | inactiva"
        timestamp created_at
        timestamp updated_at
    }
    HISTORIAL_ETAPAS {
        bigint id PK
        bigint unidad_productiva_id FK "restrict on delete"
        bigint etapa_productiva_id FK "restrict on delete"
        date fecha_inicio
        date fecha_fin "nullable"
        text observaciones "nullable"
        enum estado "activa | finalizada"
        timestamp created_at
        timestamp updated_at
    }
```

`areas.seccion_id` es clave foránea y tiene restricción `UNIQUE`, por lo que existe como máximo una fila de áreas por sección. La tabla `areas` no tiene borrado lógico y es la única fuente de las cuatro superficies; `secciones` conserva únicamente su área total. Los códigos de lotes y secciones son únicos dentro de su padre. `historial_etapas` permite varias filas finalizadas, pero tiene un índice único parcial de SQLite que permite como máximo una etapa con estado `activa` por unidad productiva. Las cardinalidades reflejan las claves foráneas de las migraciones.

### Autenticación y permisos

```mermaid
erDiagram
    USERS ||--o{ PERSONAL_ACCESS_TOKENS : obtiene
    USERS ||--o{ MODEL_HAS_ROLES : recibe
    ROLES ||--o{ MODEL_HAS_ROLES : asigna
    USERS ||--o{ MODEL_HAS_PERMISSIONS : recibe
    PERMISSIONS ||--o{ MODEL_HAS_PERMISSIONS : asigna
    ROLES ||--o{ ROLE_HAS_PERMISSIONS : agrupa
    PERMISSIONS ||--o{ ROLE_HAS_PERMISSIONS : concede

    USERS {
        bigint id PK
        string name
        string email UK
        string password
    }
    PERSONAL_ACCESS_TOKENS {
        bigint id PK
        bigint tokenable_id
        string tokenable_type
        string token UK
        timestamp expires_at
    }
    ROLES {
        bigint id PK
        string name
        string guard_name
    }
    PERMISSIONS {
        bigint id PK
        string name
        string guard_name
    }
    MODEL_HAS_ROLES {
        bigint role_id PK, FK
        bigint model_id PK
        string model_type PK
    }
    MODEL_HAS_PERMISSIONS {
        bigint permission_id PK, FK
        bigint model_id PK
        string model_type PK
    }
    ROLE_HAS_PERMISSIONS {
        bigint role_id PK, FK
        bigint permission_id PK, FK
    }
```

Sanctum relaciona los tokens con los usuarios mediante `tokenable_type` y `tokenable_id`. Spatie usa `model_type` y `model_id` para asignar roles y permisos. Esos pares identifican relaciones polimórficas en Laravel. Los permisos de las rutas se comprueban después de autenticar el usuario.

## Actualización desde bases anteriores

- `2026_12_04_105000_preserve_distribucion_areas` copia las distribuciones compatibles a `areas` antes de retirar las columnas duplicadas. Si las dos fuentes difieren o las hectáreas son incompatibles, se detiene para que se concilien los datos antes de continuar.
- Si la eliminación de columnas ya se ejecutó y había valores que quedaron fuera de `areas`, recuperar la distribución desde un respaldo o cargarla con los datos reales. Las unidades y sus historiales permanecen en sus tablas. El reporte muestra la superficie que requiere conciliación en `area_en_unidades_pendiente_de_conciliar`.

### Reportes (RF-06)

- Los reportes no almacenan datos: el total sembrado sale de `areas.area_sembrada` (RF-04) y el reparto por etapa, de la etapa vigente de las unidades en producción (RF-05).
- Los reportes de áreas incluyen fincas, lotes y secciones no eliminados, igual que los resúmenes de RF-04. El reporte de producción por etapa cuenta unidades activas con superficie positiva en secciones en uso, lotes activos y fincas activas.
- El reporte compara las hectáreas sembradas de RF-04 con las unidades de cada sección. Las diferencias se muestran como superficie sin unidades o como superficie pendiente de conciliar. Las hectáreas se suman en centésimas.
- Los reportes de áreas informan también el área sin asignar a lotes (`area_sin_lotes`) y la de lotes sin seccionar (`area_sin_seccionar`).

## Integración

RF-01 a RF-06, la autenticación, los permisos y la limitación de solicitudes están integrados.

## Pruebas automáticas

```bash
php artisan test tests/Feature/AreaAuthorizationTest.php tests/Feature/AreaResourceQueriesTest.php tests/Feature/AreaProductionIntegrationTest.php
php artisan test
```

`ReporteTest`, `LimiteSolicitudesTest` y `ManejoErroresTest` cubren RF-06, la limitación de solicitudes y el formato de errores.

Las tres pruebas Feature propias de RF-04 cubren autorización, consultas de recursos e integración con RF-05. `phpunit.xml` usa SQLite en memoria y `RefreshDatabase`.

La suite integrada incluye casos de igualdad y exceso de superficie al registrar unidades, y de reducción de la superficie sembrada desde RF-04.
