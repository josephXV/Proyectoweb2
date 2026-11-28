# API de gestión de fincas piñeras

Proyecto 01 del curso ITI-621, Tecnologías y Sistemas Web III (UTN, Sede Regional San Carlos).

API REST para administrar la estructura física y productiva de una empresa dedicada al cultivo de piña: fincas, lotes, secciones, áreas y etapas productivas.

## Integrantes y módulos

| Integrante | Módulo | Estado |
|---|---|---|
| Diana Pamela Ramírez García | Autenticación, roles y fincas | En progreso (falta listar lotes por finca) |
| Joseph González Bello | Lotes y secciones | Listo (ver `docs/lotes-y-secciones.md`) |
| Emesis Mairena Sevilla | Áreas | Pendiente |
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
