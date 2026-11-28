# Lotes (RF-02) y secciones (RF-03)

Responsable: Joseph González Bello.

## Tablas

**lotes**

| Columna | Tipo | Notas |
|---|---|---|
| id | entero | PK |
| finca_id | FK → fincas | obligatorio |
| codigo | texto (20) | único dentro de la finca |
| nombre | texto (100) | |
| area_total | decimal(10,2) | hectáreas, > 0 |
| estado | `activo` / `inactivo` | por defecto `activo` |
| created_at, updated_at, deleted_at | | borrado lógico |

**secciones**

| Columna | Tipo | Notas |
|---|---|---|
| id | entero | PK |
| lote_id | FK → lotes | obligatorio |
| codigo | texto (20) | único dentro del lote |
| nombre | texto (100) | |
| area_total | decimal(10,2) | hectáreas, > 0 |
| estado_utilizacion | `disponible` / `en_uso` / `inactiva` | por defecto `disponible` |
| fecha_registro | fecha | la asigna el sistema al crear |
| created_at, updated_at, deleted_at | | borrado lógico |

Relaciones: `Finca 1—N Lote 1—N Seccion`. Modelos: `Finca::lotes()`, `Lote::finca()`, `Lote::secciones()`, `Seccion::lote()`.

## Endpoints

Todos requieren token (`Authorization: Bearer ...`). Consultar requiere `consultar`; crear, modificar y eliminar requieren `gestionar-estructura`.

| Método | Endpoint | Respuesta |
|---|---|---|
| POST | `/api/fincas/{finca}/lotes` | 201 con el lote creado |
| GET | `/api/lotes` | lista; filtros `?finca_id=` y `?estado=` |
| GET | `/api/lotes/{lote}` | lote con su finca (`id`, `codigo`, `nombre`) |
| PUT/PATCH | `/api/lotes/{lote}` | lote actualizado |
| DELETE | `/api/lotes/{lote}` | `{"message": "Lote eliminado"}` |
| GET | `/api/lotes/{lote}/secciones` | secciones del lote |
| POST | `/api/secciones` | 201 con la sección creada (requiere `lote_id`) |
| GET | `/api/secciones` | lista; filtros `?lote_id=` y `?estado_utilizacion=` |
| GET | `/api/secciones/{seccion}` | sección con su lote |
| PUT/PATCH | `/api/secciones/{seccion}` | sección actualizada |
| DELETE | `/api/secciones/{seccion}` | `{"message": "Sección eliminada"}` |

Ejemplo para crear un lote:

```json
POST /api/fincas/1/lotes
{ "codigo": "L-01", "nombre": "Lote Norte", "area_total": 40 }
```

Ejemplo para crear una sección:

```json
POST /api/secciones
{ "lote_id": 1, "codigo": "S-01", "nombre": "Sección 1", "area_total": 12.5 }
```

## Reglas y decisiones de diseño

- **Las áreas no se desbordan.** La suma de los lotes de una finca no puede superar el área de la finca, y la suma de las secciones de un lote no puede superar el área del lote. Al actualizar, el registro que se edita no se cuenta dos veces. Si se excede, se responde 422 en `area_total` e indica cuánta área queda disponible.
- **Un lote no puede quedar más pequeño que sus secciones.** Si se reduce `area_total` por debajo de la suma de sus secciones, se responde 422.
- **Los códigos son únicos dentro de su padre** (`L-01` puede repetirse en otra finca). Esto incluye los registros eliminados lógicamente, porque el índice único está en la base de datos.
- **Solo se registra en padres activos.** No se crean lotes en una finca inactiva ni secciones en un lote inactivo (422).
- **El padre no cambia al actualizar.** `finca_id` y `lote_id` no se modifican por PUT/PATCH, para no romper la suma de áreas de los padres.
- **Borrado lógico.** `DELETE` marca el estado como `inactivo`/`inactiva` y llena `deleted_at`. Los registros eliminados no aparecen en las consultas y responden 404.
- **No se elimina un lote con secciones.** Se responde 409 y hay que eliminar primero sus secciones, para que no queden secciones huérfanas.
- **Errores.** 401 sin token, 403 sin permiso, 404 si la finca, el lote o la sección no existen, 422 si falla una validación y 409 si se intenta eliminar un lote con secciones.

## Bruno

Carpetas `bruno/Lotes` y `bruno/Secciones`, con casos de éxito y de error (403, 404, 409 y 422). Hay que ejecutar antes `Login` (como administrador y como consultor) para cargar `{{token}}` y `{{token_consultor}}`, y tener creada la finca 1.

## Pruebas

`tests/Feature/LoteSeccionTest.php` (14 pruebas). Se ejecutan con `php artisan test`.
