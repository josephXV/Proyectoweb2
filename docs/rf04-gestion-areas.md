# Documento técnico individual: RF-04, Gestión de áreas

## 1. Objetivo y responsabilidad

RF-04 registra y consulta la distribución de la superficie de una sección en hectáreas. La responsabilidad individual asignada a Emesis Mairena Sevilla fue implementar este módulo y coordinar su integración con las secciones de RF-03 y las unidades productivas de RF-05.

La distribución se guarda una sola vez en `areas`, relacionada uno a uno con `secciones`. El módulo expone nueve endpoints para modificar la distribución, consultar sus cuatro categorías, obtener resúmenes por lote o finca y filtrar secciones por condición.

## 2. Endpoints

Todos los endpoints requieren `Authorization: Bearer <token>` de Sanctum y `Accept: application/json`.

| # | Método y ruta | Parámetros | Permiso | Respuesta correcta |
|---|---|---|---|---|
| 1 | `PATCH /api/secciones/{seccion}/areas` | ID de sección en la ruta; uno o más campos de superficie en el JSON | `gestionar-produccion` | `200 OK` |
| 2 | `GET /api/secciones/{seccion}/areas` | ID de sección en la ruta | `consultar` | `200 OK` |
| 3 | `GET /api/secciones/{seccion}/areas/sin-preparar` | ID de sección en la ruta | `consultar` | `200 OK` |
| 4 | `GET /api/secciones/{seccion}/areas/preparada` | ID de sección en la ruta | `consultar` | `200 OK` |
| 5 | `GET /api/secciones/{seccion}/areas/sembrada` | ID de sección en la ruta | `consultar` | `200 OK` |
| 6 | `GET /api/secciones/{seccion}/areas/disponible` | ID de sección en la ruta | `consultar` | `200 OK` |
| 7 | `GET /api/lotes/{lote}/areas` | ID de lote en la ruta | `consultar` | `200 OK` |
| 8 | `GET /api/fincas/{finca}/areas` | ID de finca en la ruta | `consultar` | `200 OK` |
| 9 | `GET /api/secciones/condicion/{condicion}` | Condición: `sin-preparar`, `preparada`, `sembrada` o `disponible` | `consultar` | `200 OK` |

El permiso de lectura `consultar` lo poseen administrador, operario y consultor. Administrador y operario tienen `gestionar-produccion`; el consultor no puede modificar áreas y recibe `403 Forbidden`. Sin token se responde `401 Unauthorized`.

### 2.1 Registrar o actualizar parcialmente

Ejemplo de `PATCH /api/secciones/1/areas`:

```json
{
  "area_preparada": 2.5
}
```

Respuesta `200 OK`:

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

Solo se actualizan los campos enviados; los omitidos conservan el valor persistido. Una solicitud vacía no se acepta.

### 2.2 Consultas directas de una sección

`GET /api/secciones/1/areas` devuelve la misma estructura de distribución bajo `data`, sin el campo `message`; su código es `200 OK`. Si todavía no hay fila en `areas`, las cuatro categorías se presentan como cero y `distribucion_registrada` es `false`.

Ejemplo de respuesta:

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

Los cuatro endpoints de categoría responden también con `200 OK`. Por ejemplo, `GET /api/secciones/1/areas/sembrada`:

```json
{
  "data": {
    "seccion_id": 1,
    "condicion": "sembrada",
    "area_total": 12.5,
    "area_sembrada": 5,
    "distribucion_registrada": true,
    "unidad_medida": "hectareas"
  }
}
```

El nombre de la condición y el campo de superficie cambian para `sin-preparar`, `preparada` y `disponible`.

Los ejemplos mínimos de respuesta para las otras tres rutas directas son:

```json
{
  "data": {
    "seccion_id": 1,
    "condicion": "sin-preparar",
    "area_total": 12.5,
    "area_sin_preparar": 3,
    "distribucion_registrada": true,
    "unidad_medida": "hectareas"
  }
}
```

```json
{
  "data": {
    "seccion_id": 1,
    "condicion": "preparada",
    "area_total": 12.5,
    "area_preparada": 2.5,
    "distribucion_registrada": true,
    "unidad_medida": "hectareas"
  }
}
```

```json
{
  "data": {
    "seccion_id": 1,
    "condicion": "disponible",
    "area_total": 12.5,
    "area_disponible": 2,
    "distribucion_registrada": true,
    "unidad_medida": "hectareas"
  }
}
```

### 2.3 Resúmenes y consulta por condición

`GET /api/lotes/1/areas` responde `200 OK` con `data` que contiene `lote_id`, `nombre`, `area_total_lote`, `total_secciones`, `secciones_con_distribucion`, `area_total_secciones`, los cuatro totales de superficie, `total_distribuido`, `area_sin_clasificar` y `unidad_medida`.

Ejemplo de respuesta:

```json
{
  "data": {
    "lote_id": 1,
    "nombre": "Lote Norte",
    "area_total_lote": 20,
    "total_secciones": 1,
    "secciones_con_distribucion": 1,
    "area_total_secciones": 12.5,
    "area_sin_preparar": 3,
    "area_preparada": 2.5,
    "area_sembrada": 5,
    "area_disponible": 2,
    "total_distribuido": 12.5,
    "area_sin_clasificar": 0,
    "unidad_medida": "hectareas"
  }
}
```

`GET /api/fincas/1/areas` devuelve el mismo resumen agregado por finca, con `finca_id`, `nombre` y `area_total_finca`.

Ejemplo de respuesta:

```json
{
  "data": {
    "finca_id": 1,
    "nombre": "Finca La Esperanza",
    "area_total_finca": 100,
    "total_secciones": 1,
    "secciones_con_distribucion": 1,
    "area_total_secciones": 12.5,
    "area_sin_preparar": 3,
    "area_preparada": 2.5,
    "area_sembrada": 5,
    "area_disponible": 2,
    "total_distribuido": 12.5,
    "area_sin_clasificar": 0,
    "unidad_medida": "hectareas"
  }
}
```

`GET /api/secciones/condicion/sembrada` responde `200 OK` con la condición, el conteo y las secciones que tienen un valor mayor que cero en esa categoría:

```json
{
  "condicion": "sembrada",
  "total_secciones": 1,
  "data": [
    {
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
      "unidad_medida": "hectareas",
      "area_condicion": 5
    }
  ]
}
```

Una condición no reconocida produce `422 Unprocessable Entity` e informa las condiciones válidas. Las consultas directas y el PATCH devuelven `404 Not Found` si la sección, su lote o su finca fueron eliminados lógicamente. Las consultas por condición excluyen esas secciones.

## 3. Arquitectura y archivos

La lógica separa la entrada HTTP, las reglas de validación, la persistencia y el formato de respuesta:

- `app/Http/Controllers/Api/AreaController.php`: implementa los nueve endpoints, prepara la estructura JSON, valida la disponibilidad de los padres y agrega los resúmenes. Carga la relación `area` para evitar consultas repetidas al resumir secciones.
- `app/Http/Requests/UpdateAreaRequest.php`: valida los cuatro campos permitidos en el PATCH. Cada valor debe ser numérico, no negativo, máximo `99999999.99` y tener como máximo dos decimales.
- `app/Services/AreaService.php`: conserva los campos omitidos, valida la distribución final y persiste el cambio de forma transaccional.
- `app/Models/Area.php`: representa la tabla `areas`, castea sus superficies a decimal de dos posiciones y define la relación inversa con `Seccion`.
- `app/Models/Seccion.php`: define la relación uno a uno `area`, la relación con unidades productivas y `areaDistribuida()`, que suma las cuatro columnas almacenadas en `areas`.
- `database/migrations/2026_12_03_000155_create_areas_table.php`: crea la tabla de distribución y sus restricciones.
- `routes/api.php`: agrupa las consultas bajo `auth:sanctum` y `permission:consultar`, y el PATCH bajo `auth:sanctum` y `permission:gestionar-produccion`.
- `tests/Feature/AreaAuthorizationTest.php`: verifica permisos y autenticación.
- `tests/Feature/AreaResourceQueriesTest.php`: verifica consultas y exclusión de jerarquías eliminadas lógicamente.
- `tests/Feature/AreaProductionIntegrationTest.php`: verifica límites entre la superficie sembrada y las unidades productivas activas.
- `bruno/RF-04 - Areas/`: contiene solicitudes manuales, aserciones HTTP/contenido y la preparación aislada para el flujo RF-04/RF-05.

## 4. Modelo de datos y decisiones de diseño

`areas` tiene `id`, `seccion_id`, `area_sin_preparar`, `area_preparada`, `area_sembrada`, `area_disponible` y marcas de tiempo. Cada columna de superficie es `DECIMAL(10,2)` con valor predeterminado cero. `seccion_id` es clave foránea a `secciones.id` y tiene restricción `UNIQUE`; por tanto, una sección tiene como máximo un registro de distribución. La tabla no usa borrado lógico.

La relación es `Seccion hasOne Area` y `Area belongsTo Seccion`. La tabla `areas` es la fuente única de estas cuatro superficies. Las cuatro columnas homónimas que se habían agregado directamente a `secciones` se eliminaron para evitar mantener dos copias susceptibles de divergir. `secciones.area_total` continúa siendo el límite físico de la sección.

El detalle de las entidades y cardinalidades de los demás módulos se encuentra en el diagrama ER del [README](../README.md#diagrama-entidad-relación-integrado).

## 5. Reglas de negocio y precisión

1. Las superficies se expresan en hectáreas y aceptan cero o valores positivos con hasta dos decimales.
2. Ninguna superficie individual puede superar el máximo admitido por el campo `DECIMAL(10,2)`.
3. La suma de `area_sin_preparar`, `area_preparada`, `area_sembrada` y `area_disponible` no puede superar `secciones.area_total`.
4. La suma y las comparaciones de superficie usan centésimas enteras para evitar errores de coma flotante al evaluar límites.
5. El PATCH es parcial. El servicio calcula primero la distribución resultante combinando los valores enviados con los persistidos (o cero cuando aún no existe registro), y valida el resultado completo.
6. La superficie sembrada resultante no puede ser inferior a la suma de `area_sembrada` de las unidades productivas de esa sección con `estado = activa`. Las unidades inactivas y las de otras secciones no se suman. Si no alcanza, el servidor devuelve `422` con el error asociado a `area_sembrada`; la distribución no cambia.
7. El sistema trata las cuatro categorías como campos separados de distribución y suma cada una una vez. No redefine el significado de área disponible frente a área sin preparar; esa interpretación debe mantenerse pendiente de acuerdo del equipo.
8. Una sección cuyo lote o finca tenga `deleted_at` deja de ser consultable o modificable por los endpoints directos y no aparece en los resultados por condición. Los agregados de finca/lote operan sobre descendientes activos mediante las relaciones Eloquent.
9. El estado administrativo (`activa`, `inactiva`, etc.) no equivale por sí mismo a borrado lógico; esta regla de RF-04 se refiere a `deleted_at`.

## 6. Transacciones y consistencia

`AreaService::actualizar()` ejecuta la lectura, combinación, validación y escritura dentro de `DB::transaction()`. Bloquea la fila de la sección con `lockForUpdate()` antes de calcular el resultado, y usa `updateOrCreate()` para insertar o actualizar su única distribución. Una `ValidationException` aborta la transacción y Laravel la representa como respuesta `422`.

El registro de unidades productivas también bloquea su sección en el flujo de RF-05, para coordinar el alta con la validación inversa de RF-04 en motores que aplican bloqueos de fila. SQLite en memoria se usa para las pruebas automatizadas; sus garantías de concurrencia no son idénticas a las de un motor de producción con bloqueos de fila.

## 7. Autenticación y autorización

Sanctum autentica todas las rutas de áreas. Spatie Laravel Permission aplica los permisos de ruta:

| Rol | Consultar áreas | Actualizar distribución |
|---|---:|---:|
| Administrador | Sí (`consultar`) | Sí (`gestionar-produccion`) |
| Operario | Sí (`consultar`) | Sí (`gestionar-produccion`) |
| Consultor | Sí (`consultar`) | No (responde 403) |

La autorización no se resuelve otorgando `gestionar-estructura` al operario: el PATCH de RF-04 está fuera del grupo de gestión de estructura y solo requiere `gestionar-produccion`.

## 8. Integración con RF-02, RF-03 y RF-05

- **RF-02 y RF-03:** áreas pertenece a una sección; sus resúmenes usan las relaciones lote → secciones → área. La reducción del área total de una sección se contrasta con la distribución persistida por `Seccion::areaDistribuida()` y con la superficie de unidades activas.
- **RF-05:** la validación inversa está implementada en RF-04: no se puede reducir `areas.area_sembrada` por debajo de la suma activa de unidades productivas. Sigue pendiente de Franklin la validación inversa al crear una unidad: el controlador actual compara las nuevas unidades con `secciones.area_total`, no con la superficie sembrada de `areas`. Por ello, RF-05 todavía puede aceptar una suma de unidades que exceda `area_sembrada`, siempre que no exceda `area_total`; esta dependencia no se presenta como resuelta.
- **Distribución y estadísticas:** no se mantienen columnas duplicadas de categorías en `secciones`; los resúmenes de áreas leen las superficies de `areas`. El área total de una sección y la superficie sembrada de sus unidades son magnitudes distintas y no deben agregarse como si fueran superficies independientes.

## 9. Pruebas automatizadas y Bruno

`phpunit.xml` configura SQLite en memoria y las pruebas propias de RF-04 usan `RefreshDatabase`; no ejecutan migraciones contra la base local de desarrollo.

Ejecutar las pruebas Feature propias:

```bash
php artisan test tests/Feature/AreaAuthorizationTest.php tests/Feature/AreaResourceQueriesTest.php tests/Feature/AreaProductionIntegrationTest.php
```

Ejecutar toda la suite:

```bash
php artisan test
```

Verificación realizada para esta entrega: los tres archivos Feature de RF-04 aprobaron **19 pruebas y 101 aserciones**; la suite completa aprobó **98 pruebas y 561 aserciones en 4.79 segundos**. La colección Bruno fue revisada estáticamente, pero no ejecutada: el ejecutable `bru` no está disponible en este entorno.

La colección Bruno se abre desde `bruno/` y luego `RF-04 - Areas/`. Los logins obtienen los tokens durante la ejecución; no se deben pegar tokens fijos en los archivos. Para el flujo de integración RF-04/RF-05, seguir los pasos numerados de [Colección Bruno del RF-04 en README](../README.md#colección-bruno-del-rf-04): crear/resolver la fixture por código, normalizar estructura con administrador, preparar la distribución con operario, registrar una unidad de 0.50 ha, probar 422 para 0.49 ha, aceptar 0.50 ha y restaurar el área sembrada a 5 ha.
