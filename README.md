# API de gestión de fincas piñeras

Proyecto 01 del curso ITI-621, Tecnologías y Sistemas Web III (UTN, Sede Regional San Carlos).

API REST para administrar la estructura física y productiva de una empresa dedicada al cultivo de piña: fincas, lotes, secciones, áreas y etapas productivas.

## Integrantes y módulos

| Integrante | Módulo | Estado |
|---|---|---|
| Diana Pamela Ramírez García | Autenticación, roles y fincas | En progreso (falta listar lotes por finca) |
| Joseph González Bello | Lotes y secciones | Listo |
| Emesis Mairena Sevilla | Áreas | Listo |
| Franklin Castillo Umaña | Etapas productivas | Pendiente |
| Jairo Herrera Romero | Reportes, rate limit, errores y pruebas | Pendiente |

## Tecnologías

- PHP 8.3 o superior
- Laravel 13
- Laravel Sanctum (autenticación con tokens)
- Spatie Laravel Permission (roles y permisos)
- SQLite
- Bruno (pruebas de la API)

## Instalación

Requisitos: PHP 8.3+, Composer y Git.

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
php artisan migrate
php artisan db:seed --class=RolesSeeder
php artisan serve
```

Si `migrate` pregunta si desea crear la base de datos SQLite, responder `yes`.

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
| 409 | Conflicto (por ejemplo, eliminar un lote que todavía tiene secciones) |
| 422 | Datos no válidos |

## Reglas de negocio implementadas

- El código de cada finca es único, incluso entre las eliminadas.
- El área total debe ser mayor que cero.
- El estado de una finca es `activa` o `inactiva`.
- Al eliminar una finca, se marca como `inactiva` y se aplica borrado lógico: deja de aparecer en las consultas, pero sigue en la base de datos.

### Lotes y secciones

- Un lote pertenece a una finca y una sección pertenece a un lote.
- El código de un lote es único dentro de su finca, y el de una sección es único dentro de su lote (incluye los eliminados).
- El área total debe ser mayor que cero.
- La suma de las áreas de los lotes no puede superar el área total de la finca.
- La suma de las áreas de las secciones no puede superar el área total del lote. Tampoco se puede reducir el área de un lote por debajo de la suma de sus secciones.
- El estado de un lote es `activo` o `inactivo`. El estado de utilización de una sección es `sin_uso`, `en_uso` o `inactiva`.
- No se puede registrar un lote en una finca eliminada (404) ni una sección en un lote eliminado (422).
- Un lote no se cambia de finca ni una sección de lote: `finca_id` y `lote_id` no se aceptan al actualizar.
- Al eliminar un lote o una sección se marca como inactivo y se aplica borrado lógico. Un lote con secciones activas no se puede eliminar (409): primero se eliminan sus secciones. El área de un registro eliminado queda libre.

### Áreas (RF-04)

- Cada sección puede tener como máximo una distribución de áreas. La relación `Seccion::area` es uno a uno y `areas.seccion_id` es una clave foránea única.
- Las cuatro superficies (`area_sin_preparar`, `area_preparada`, `area_sembrada` y `area_disponible`) aceptan valores numéricos no negativos, con un máximo de dos decimales. Cada columna se almacena como `DECIMAL(10,2)` en hectáreas.
- La actualización es parcial: los campos omitidos conservan el valor guardado; si todavía no existe una distribución, los campos omitidos comienzan en cero. Una solicitud vacía no se acepta.
- La suma de las cuatro superficies no puede superar `area_total` de la sección. El cálculo usa centésimas para mantener la precisión decimal.
- La interpretación de `area_disponible` frente a `area_sin_preparar` no se redefine aquí; la implementación las trata como categorías separadas para validar la suma y queda pendiente confirmar su significado con el equipo.
- Todas las rutas RF-04 requieren `auth:sanctum`. Las consultas requieren `consultar`; el `PATCH` requiere `gestionar-produccion`. Un usuario sin autenticar recibe 401 y uno autenticado sin el permiso necesario recibe 403.
- Las consultas por sección no encuentran secciones eliminadas lógicamente. Los resúmenes excluyen lotes y secciones eliminados; el resumen de un lote devuelve 404 si el lote o su finca padre están eliminados, y el resumen de una finca devuelve 404 si la finca está eliminada.
- Sigue pendiente validar la reducción de `area_total` de una sección frente a su distribución existente; véase [Dependencias de integración pendientes](#dependencias-de-integración-pendientes). No se presenta como una validación implementada.

## Pruebas con Bruno

1. En Bruno, usar **Open Collection** y seleccionar la carpeta `bruno`.
2. Ejecutar **Login**: el token se guarda automáticamente en `{{token}}`.
3. Ejecutar las demás solicitudes.

Para lotes y secciones, **Crear lote** y **Crear sección** guardan los identificadores en `{{lote_id}}` y `{{seccion_id}}`, que usan las demás solicitudes. Se incluyen casos de error 403, 404, 409 y 422.

Para probar el error 403, ejecutar **Login** con `consultor@pina.test` (se guarda en `{{token_consultor}}`), correr la solicitud **403 - Consultor crea finca** y volver a iniciar sesión como administrador.

### Colección Bruno del RF-04

1. Iniciar el servidor local con `php artisan serve` y abrir la colección desde [bruno/](bruno/); después, seleccionar la carpeta [RF-04 - Areas/](<bruno/RF-04 - Areas>).
2. Ejecutar [Login operario.yml](<bruno/RF-04 - Areas/Login operario.yml>). Si el inicio de sesión tiene éxito, el script guarda el token en `{{token_operario}}`; las solicitudes de consulta y modificación usan autenticación Bearer con esa variable.
3. Para comprobar el 403 del consultor, ejecutar [Login consultor.yml](<bruno/RF-04 - Areas/Login consultor.yml>) y luego [403 - Consultor modifica areas.yml](<bruno/RF-04 - Areas/403 - Consultor modifica areas.yml>), que usa `{{token_consultor}}`.
4. Ejecutar las solicitudes del folder RF-04. Las URLs de la colección apuntan a `http://127.0.0.1:8000` y usan los identificadores `1` para sección, lote y finca; debe existir información activa con esos identificadores o deben ajustarse las rutas de las solicitudes.
5. Las solicitudes de autenticación no requieren token. Los casos sin token o con token inválido son intencionalmente solicitudes de error.

Los tokens se obtienen durante la ejecución de los logins; no se guardan tokens reales en los archivos de la colección.

## Diagrama entidad-relación (fincas, lotes, secciones y áreas)

```mermaid
erDiagram
    FINCAS ||--o{ LOTES : "tiene"
    LOTES ||--o{ SECCIONES : "tiene"
    SECCIONES ||--o| AREAS : "distribuye"

    LOTES {
        bigint id PK
        bigint finca_id FK
        string codigo "único por finca"
        string nombre
        decimal area_total "hectáreas"
        enum estado "activo | inactivo"
        timestamp deleted_at "borrado lógico"
    }
    SECCIONES {
        bigint id PK
        bigint lote_id FK
        string codigo "único por lote"
        string nombre
        decimal area_total "hectáreas"
        enum estado_utilizacion "sin_uso | en_uso | inactiva"
        date fecha_registro
        timestamp deleted_at "borrado lógico"
    }
    AREAS {
        bigint id PK
        bigint seccion_id FK "UNIQUE; referencia secciones.id"
        decimal area_sin_preparar "DECIMAL(10,2), default 0, hectáreas"
        decimal area_preparada "DECIMAL(10,2), default 0, hectáreas"
        decimal area_sembrada "DECIMAL(10,2), default 0, hectáreas"
        decimal area_disponible "DECIMAL(10,2), default 0, hectáreas"
        timestamp created_at
        timestamp updated_at
    }
```

`areas.seccion_id` es clave foránea y tiene restricción `UNIQUE`, por lo que existe como máximo una fila de áreas por sección. La tabla `areas` no tiene borrado lógico.

## Dependencias de integración pendientes

- **Secciones:** Joseph realizará la validación para impedir que se reduzca `area_total` por debajo de la suma de la distribución guardada. Esa corrección todavía no está implementada en `SeccionController`.
- **Fincas:** Los hallazgos de integración relacionados con la reducción del área total de una finca frente a sus lotes y con fincas eliminadas lógicamente se comunicaron a Diana. No se presentan aquí como corregidos por RF-04.
- **RF-05:** Las etapas y unidades productivas deberán respetar la superficie registrada en `area_sembrada`; esa integración pertenece al módulo RF-05 y no está implementada en RF-04.

## Pruebas automáticas

```bash
php artisan test tests/Feature/AreaAuthorizationTest.php
php artisan test tests/Feature/AreaResourceQueriesTest.php
php artisan test
```

Las dos pruebas Feature propias de RF-04 contienen cuatro pruebas de autorización (19 aserciones) y cinco de consultas de recursos (39 aserciones): **nueve pruebas y 58 aserciones en total**.

Resultado general registrado: **32 pruebas aprobadas, 164 aserciones y 1.85 segundos**. La duración puede variar entre ejecuciones; al documentar este resultado, la suite volvió a aprobar las 32 pruebas y 164 aserciones en 2.197 segundos.
