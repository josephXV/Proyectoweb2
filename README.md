# API de gestión de fincas piñeras

Proyecto 01 del curso ITI-621, Tecnologías y Sistemas Web III (UTN, Sede Regional San Carlos).

API REST para administrar la estructura física y productiva de una empresa dedicada al cultivo de piña: fincas, lotes, secciones, áreas y etapas productivas.

## Integrantes y módulos

| Integrante | Módulo | Estado |
|---|---|---|
| Diana Pamela Ramírez García | Autenticación, roles y fincas | Implementado; los lotes por finca se consultan con `GET /api/lotes?finca_id=ID` |
| Joseph González Bello | Lotes y secciones | Listo (ver `docs/lotes-y-secciones.md`) |
| Emesis Mairena Sevilla | Áreas | Pendiente |
| Franklin Castillo Umaña | Etapas productivas | Partes 1 a 4 implementadas (RF-05); conciliación con áreas RF-04 pendiente de integración |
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

## Códigos de respuesta

| Código | Significado |
|---|---|
| 200 | Solicitud correcta |
| 201 | Recurso creado |
| 401 | Sin autenticación o credenciales incorrectas |
| 403 | Autenticado, pero sin permiso |
| 404 | Recurso no encontrado |
| 422 | Datos no válidos |

## Reglas de negocio implementadas

- El código de cada finca es único, incluso entre las eliminadas.
- El área total debe ser mayor que cero.
- El estado de una finca es `activa` o `inactiva`.
- Al eliminar una finca, se marca como `inactiva` y se aplica borrado lógico: deja de aparecer en las consultas, pero sigue en la base de datos.

## Pruebas con Bruno

1. En Bruno, usar **Open Collection** y seleccionar la carpeta `bruno`.
2. Ejecutar **Login**: el token se guarda automáticamente en `{{token}}`.
3. Ejecutar las demás solicitudes.

Para probar el error 403, ejecutar **Login** con `consultor@pina.test` (se guarda en `{{token_consultor}}`), correr la solicitud **403 - Consultor crea finca** y volver a iniciar sesión como administrador.

## Etapas productivas: parte 1

Esta parte de RF-05 implementa el catálogo de etapas: registrar, listar, consultar por identificador y actualizar. El catálogo describe las fases del cultivo; registrar una fase todavía no asigna terrenos ni convierte una sección en producción.

### Revisión de la base del equipo

La rama `aporte-Frank` parte del commit `ee38763` de `main`, que contiene autenticación, roles, permisos, fincas y sus solicitudes Bruno. El 28 de noviembre se integró el aporte `8edb1d7` de Joseph (`ccr-61432d49-r2ubxt`), con lotes, secciones y sus pruebas. La revisión del 29 de noviembre no encontró otros avances publicados. Áreas y reportes siguen pendientes. Los lotes asociados a una finca ya se pueden consultar con el filtro `GET /api/lotes?finca_id=ID`.

El módulo reutiliza Sanctum, los usuarios de `RolesSeeder` y los permisos existentes. Las rutas están separadas en `routes/etapas-productivas.php`, que se carga dentro del grupo autenticado de `routes/api.php`. Los controladores y modelos mantienen las carpetas que utiliza el equipo. Las respuestas son objetos o listas JSON directos, como en fincas.

### Preparación

Usar PHP 8.3 o superior. Si la terminal utiliza PHP 8.2 de XAMPP, seleccionar primero un PHP compatible; no se debe bajar la versión de Laravel del proyecto para ejecutarlo.

```bash
composer install
php artisan migrate
php artisan db:seed --class=RolesSeeder
php artisan db:seed --class=EtapasProductivasSeeder
```

El seeder del catálogo incluye las nueve etapas de referencia del enunciado. Puede ejecutarse nuevamente: no duplica nombres existentes ni sobrescribe sus descripciones, orden o estado. Si una etapa de referencia fue renombrada, ejecutar el seeder nuevamente crea la referencia con su nombre original.

### Endpoints del catálogo

| Método | Endpoint | Controlador y método | Permiso | Respuesta |
|---|---|---|---|---|
| GET | `/api/etapas-productivas` | `EtapaProductivaController@index` | `consultar` | 200, lista ordenada |
| GET | `/api/etapas-productivas/{etapaProductiva}` | `EtapaProductivaController@show` | `consultar` | 200, objeto |
| POST | `/api/etapas-productivas` | `EtapaProductivaController@store` | `gestionar-produccion` | 201, objeto creado |
| PUT/PATCH | `/api/etapas-productivas/{etapaProductiva}` | `EtapaProductivaController@update` | `gestionar-produccion` | 200, objeto actualizado |

Administrador y operario pueden consultar y modificar el catálogo. Consultor puede consultar. Las solicitudes sin token reciben 401; las operaciones sin permiso, 403; los identificadores inexistentes, 404; los datos inválidos, 422.

### Campos y decisiones de diseño

| Campo | Regla |
|---|---|
| `id` | Clave primaria generada por la base de datos |
| `nombre` | Obligatorio, texto de hasta 100 caracteres y único |
| `descripcion` | Opcional, admite null, hasta 1000 caracteres |
| `orden` | Obligatorio, entero entre 1 y 65535 |
| `estado` | `activa` o `inactiva`; `activa` por defecto |
| `created_at`, `updated_at` | Fechas administradas por Laravel |

`orden`, `descripcion` y el estado del catálogo son decisiones de esta implementación para organizar y administrar las fases. El enunciado no fija los campos exactos del catálogo. El orden sirve para mostrar las etapas: no obliga a avanzar automáticamente ni impide repetir una fase en un nuevo ciclo. Se permiten etapas con el mismo orden y se desempata por identificador.

El nombre tiene restricción UNIQUE en la migración y validación al crear o actualizar. En SQLite la comparación de nombres distingue mayúsculas. PUT y PATCH permiten actualizar solo los campos enviados; enviar null en nombre, orden o estado es inválido. Solo se persisten los campos validados.

La inactivación se hace mediante PATCH. No se ofrece eliminación física del catálogo, para preparar la conservación del historial. Las etapas inactivas siguen siendo consultables. La restricción para no asignarlas a nuevas unidades se implementará junto con las asociaciones en la siguiente parte.

En esta primera tabla no corresponde una clave foránea: es un catálogo independiente. Las claves hacia secciones y etapas pertenecerán a las migraciones de unidades productivas e historial, cuando se implemente esa parte.

```mermaid
erDiagram
    etapas_productivas {
        bigint id PK
        varchar nombre UK
        text descripcion
        smallint orden
        enum estado
        timestamp created_at
        timestamp updated_at
    }
```

### Ejemplo

`POST /api/etapas-productivas`, con token de administrador u operario:

```json
{
  "nombre": "Seguimiento del cultivo",
  "descripcion": "Revisión del desarrollo de las plantas.",
  "orden": 10
}
```

Respuesta 201, con identificador y fechas asignados por la aplicación:

```json
{
  "id": 10,
  "nombre": "Seguimiento del cultivo",
  "descripcion": "Revisión del desarrollo de las plantas.",
  "orden": 10,
  "estado": "activa",
  "created_at": "2026-11-27T18:00:00.000000Z",
  "updated_at": "2026-11-27T18:00:00.000000Z"
}
```

Para inactivarla, enviar `PATCH /api/etapas-productivas/10` con `{"estado":"inactiva"}`. El identificador real depende de la base de datos.

### Pruebas de esta parte

```bash
php artisan test --compact --filter=EtapaProductivaTest
```

Las pruebas usan SQLite en memoria y verifican autenticación con tokens, permisos de los tres roles, orden del catálogo, creación, cambios parciales, inactivación y reactivación, nombres duplicados, campos inválidos, 404 y carga repetida del seeder. También comprueban las rutas existentes de fincas.

En Bruno, abrir la carpeta **Etapas productivas** y ejecutar desde **00 Login administrador**. Cada carpeta de tu aporte tiene su propia preparación y puede probarse de forma independiente.

1. Listar, crear, consultar y actualizar. Crear guarda `etapa_id` automáticamente y genera un nombre de prueba nuevo en cada ejecución.
2. Comprobar nombre duplicado y datos inválidos (422), identificador inexistente (404) y consulta sin token (401).
3. Iniciar sesión como consultor, consultar el catálogo (200) e intentar crear (403).
4. Iniciar sesión como operario y actualizar la etapa de prueba (200).

Cada solicitud contiene una comprobación del código HTTP esperado. Las pruebas de creación dejan una etapa adicional en la base local. Las solicitudes de fincas existentes conservan su configuración.

La revisión de requisitos, resultados de pruebas y pendientes del equipo está en `docs/revision-entrega.md`. Para estudiar el módulo, seguir el recorrido de rutas, validaciones, controladores, modelos y pruebas indicado en ese documento.

El [guion de defensa de RF-05](docs/defensa-rf05.md) reúne el recorrido en Bruno, los resultados esperados y las decisiones del código que conviene explicar.

### Siguientes partes del aporte

- Parte 2 implementada: unidades productivas vinculadas a las secciones de Joseph, con superficie y fecha de siembra. Ver `docs/unidades-productivas.md`. Queda pendiente conciliar esa superficie con la distribución de áreas de Emesis cuando se publique RF-04.
- Parte 3 implementada: asignación y cambio de etapa, fechas, observaciones, estado del registro, etapa actual e historial por unidad y sección. Ver `docs/historial-productivo.md`.
- Parte 4 implementada: consultas de secciones y unidades por etapa vigente, resumen de hectáreas y conteos para los reportes de Jairo. Ver `docs/consultas-por-etapa.md`, con el diagrama integrado y la correspondencia de RF-05 con sus endpoints.

En esas partes se debe validar que una sección sin área sembrada no aparezca en producción y que las unidades no contabilicen dos veces la misma superficie. El catálogo puede contener “Preparación del terreno” como referencia del enunciado; esto por sí solo no autoriza asociar una superficie sin sembrar a producción.
