# API de gestión de fincas piñeras

Proyecto 01 del curso ITI-621, Tecnologías y Sistemas Web III (UTN, Sede Regional San Carlos).

API REST para administrar la estructura física y productiva de una empresa dedicada al cultivo de piña: fincas, lotes, secciones, áreas y etapas productivas.

## Integrantes y módulos

| Integrante | Módulo | Estado |
|---|---|---|
| Diana Pamela Ramírez García | Autenticación, roles y fincas | Listo. Lotes por finca con `GET /api/lotes?finca_id=ID` |
| Joseph González Bello | Lotes y secciones | Listo |
| Emesis Mairena Sevilla | Áreas | Pendiente |
| Franklin Castillo Umaña | Etapas productivas | RF-05 implementado. Integración con áreas pendiente |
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
php artisan db:seed --class=EtapasProductivasSeeder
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

### Etapas productivas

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
- El área total de una sección no se puede reducir por debajo de la superficie ya distribuida (suma de `area_sin_preparar`, `area_preparada`, `area_sembrada` y `area_disponible`). Estas columnas inician en 0 y se registran con el módulo de áreas (RF-04), no al actualizar la sección.
- El estado de un lote es `activo` o `inactivo`. El estado de utilización de una sección es `sin_uso`, `en_uso` o `inactiva`.
- No se puede registrar un lote en una finca eliminada (404) ni una sección en un lote eliminado (422).
- Un lote no se cambia de finca ni una sección de lote: `finca_id` y `lote_id` no se aceptan al actualizar.
- Al eliminar un lote o una sección se marca como inactivo y se aplica borrado lógico. Un lote con secciones activas no se puede eliminar (409): primero se eliminan sus secciones. El área de un registro eliminado queda libre.

## Pruebas con Bruno

1. En Bruno, usar **Open Collection** y seleccionar la carpeta `bruno`.
2. Ejecutar **Login**: el token se guarda automáticamente en `{{token}}`.
3. Ejecutar las demás solicitudes.

Para lotes y secciones, **Crear lote** y **Crear sección** guardan los identificadores en `{{lote_id}}` y `{{seccion_id}}`, que usan las demás solicitudes. Se incluyen casos de error 403, 404, 409 y 422.

Para probar el error 403, ejecutar **Login** con `consultor@pina.test` (se guarda en `{{token_consultor}}`), correr la solicitud **403 - Consultor crea finca** y volver a iniciar sesión como administrador.

Las carpetas **Etapas productivas**, **Unidades productivas**, **Historial productivo** y **Consultas por etapa** se ejecutan por separado desde su solicitud de login. El [guion de defensa](docs/defensa-rf05.md) muestra el recorrido completo de una siembra.

## Diagrama entidad-relación (lotes y secciones)

```mermaid
erDiagram
    FINCAS ||--o{ LOTES : "tiene"
    LOTES ||--o{ SECCIONES : "tiene"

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
        decimal area_sin_preparar "RF-04"
        decimal area_preparada "RF-04"
        decimal area_sembrada "RF-04"
        decimal area_disponible "RF-04"
        date fecha_registro
        timestamp deleted_at "borrado lógico"
    }
```

## Pruebas automáticas

```bash
php artisan test
```
