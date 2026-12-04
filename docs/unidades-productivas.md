# Unidades productivas: parte 2 del aporte de Franklin

Esta parte de RF-05 registra superficies sembradas independientes dentro de una sección. Dos superficies sembradas en fechas distintas se registran como unidades distintas. La asignación de etapas y su historial están implementados en la parte 3, documentada en `docs/historial-productivo.md`.

## Base integrada del equipo

Se utilizan los modelos `Finca`, `Lote` y `Seccion` de la API. La relación `Seccion::unidadesProductivas()` permite consultar las siembras y proteger su superficie al actualizar o eliminar la sección.

## Instalación

Desde la raíz del proyecto, con PHP 8.3 o superior:

```bash
composer install
php artisan migrate
php artisan db:seed --class=RolesSeeder
php artisan serve
```

La migración de unidades se ejecuta después de las migraciones de lotes y secciones publicadas en `main`. Si usaste una base de pruebas de la rama anterior `aporte-Frank`, conservá esa base y configurá otra ruta SQLite para la versión integrada, ya que la rama anterior usaba otras migraciones de lotes y secciones.

## Tabla y relaciones

| Campo | Definición |
|---|---|
| `id` | Clave primaria |
| `seccion_id` | Clave foránea a `secciones.id`, con eliminación física restringida |
| `codigo` | Texto de hasta 20 caracteres, único dentro de la sección |
| `nombre` | Texto obligatorio de hasta 100 caracteres |
| `area_sembrada` | Hectáreas, decimal(10,2), valor positivo con máximo dos decimales |
| `fecha_siembra` | Fecha real de siembra, formato YYYY-MM-DD, no futura |
| `observaciones` | Texto opcional, hasta 1000 caracteres |
| `estado` | Activa por defecto; reservado para el ciclo de vida de la unidad |
| `created_at`, `updated_at` | Fechas administradas por Laravel |

```mermaid
erDiagram
    fincas ||--o{ lotes : contiene
    lotes ||--o{ secciones : contiene
    secciones ||--o{ unidades_productivas : registra
    unidades_productivas {
        bigint id PK
        bigint seccion_id FK
        varchar codigo "único por sección"
        varchar nombre
        decimal area_sembrada
        date fecha_siembra
        text observaciones
        enum estado
    }
```

## Endpoints

Todos requieren token de Sanctum y `Accept: application/json`. Las rutas se cargan desde `routes/unidades-productivas.php`, dentro del grupo autenticado existente.

| Método | Ruta | Controlador y método | Permiso |
|---|---|---|---|
| POST | `/api/unidades-productivas` | `UnidadProductivaController@store` | `gestionar-produccion` |
| GET | `/api/unidades-productivas` | `UnidadProductivaController@index` | `consultar` |
| GET | `/api/unidades-productivas/{unidadProductiva}` | `UnidadProductivaController@show` | `consultar` |
| GET | `/api/secciones/{seccion}/unidades-productivas` | `UnidadProductivaController@porSeccion` | `consultar` |

La lista general admite `?seccion_id=1`. Un filtro inexistente devuelve lista vacía; un filtro inválido devuelve 422. Las consultas individuales y la ruta anidada devuelven 404 cuando el recurso no existe.

Ejemplo de registro:

```json
{
  "seccion_id": 1,
  "codigo": "UP-01",
  "nombre": "Siembra norte",
  "area_sembrada": 3.25,
  "fecha_siembra": "2026-11-28",
  "observaciones": "Superficie sembrada en el primer grupo de trabajo."
}
```

Devuelve 201 con la unidad creada, `estado: activa`, identificador y fechas. `area_sembrada` se devuelve como cadena decimal con dos posiciones para conservar su representación. El identificador debe ser el de una sección existente en la base local.

## Reglas de negocio

- Solo administrador y operario pueden registrar unidades. Consultor puede consultar, pero un registro devuelve 403. Sin token se devuelve 401.
- El POST registra una siembra efectivamente realizada, declarada mediante superficie positiva y fecha de siembra. No sirve para reservar terreno disponible ni registrar una siembra futura.
- La sección debe existir y no estar eliminada ni inactiva. Su lote y finca también deben existir, no estar eliminados y permanecer activos.
- La suma de las superficies de unidades activas no puede superar `areas.area_sembrada` de su sección. Se aceptan exactamente los límites. Por ejemplo, 0.10 + 0.20 ha ocupan un área sembrada de 0.30 ha. Se compara en centésimas de hectárea.
- El código es único por sección, también si la unidad se inactiva en el futuro. El índice compuesto de la migración respalda la validación.
- Registrar la unidad y marcar la sección `en_uso` ocurre en la misma transacción. Si falla la validación, no se crea la unidad ni se cambia la sección.
- Registrar siembras, modificar el área de la sección y eliminar la sección utilizan transacciones y bloqueo de la sección. En SQLite se aplica el control transaccional del motor; en motores con bloqueo de filas se utiliza `lockForUpdate()`.
- Una sección con unidades activas debe permanecer `en_uso` y conservar al menos su superficie sembrada. Reducirla por debajo de ese límite o marcarla `sin_uso` o `inactiva` devuelve 422. Eliminarla devuelve 409.
- Las consultas de producción solo muestran unidades activas con superficie positiva en una sección en uso, un lote activo y una finca activa. Si un antecesor se inactiva o elimina, la unidad se conserva, pero no aparece en esas consultas; el detalle responde 404. Esto no borra información.
- Una sección sin unidades sembradas no aparece como producción solo por tener `estado_utilizacion: en_uso`.
- Esta entrega no ofrece edición, eliminación ni inactivación de unidades: esos cambios requieren definir primero el cierre del ciclo y la conservación del historial. El campo `estado` no se puede enviar en el POST.

## Integración con áreas (RF-04)

Antes de registrar unidades, declarar la superficie sembrada de la sección en RF-04 mediante `PATCH /api/secciones/{id}/areas`. Si la sección no tiene una distribución registrada o declara cero hectáreas sembradas, el POST de unidades devuelve 422 en `area_sembrada`.

Una sección de 12.50 ha con 5.00 ha sembradas admite hasta 5.00 ha en unidades activas. Las superficies de las unidades forman parte de esas 5.00 ha. Al reducir el área sembrada desde RF-04, el nuevo valor debe seguir cubriendo todas las unidades activas.

Las unidades existentes conservan su historial. En una base anterior a RF-04, validar y cargar la distribución de esas secciones con los datos reales antes de registrar más unidades. La API controla el límite declarado en hectáreas. Los linderos de cada superficie se administran fuera de la API.

## Bruno y pruebas

En Bruno abrir la colección existente y ejecutar la carpeta **Unidades productivas** en orden, desde `00 Login administrador`. La carpeta crea sus propios padres y guarda sus identificadores automáticamente. Utiliza tokens propios del módulo, sin sustituir los de las solicitudes anteriores.

La solicitud `03b Registrar área sembrada` registra 5 ha para una sección de 12.50 ha. El flujo crea dos unidades con fechas distintas, rechaza un alta que llevaría el total a 5.01 ha y permite llegar a 5.00 ha con el registro del operario. También comprueba permisos, consultas, reducción y eliminación de la sección, superficie cero, código duplicado y recursos inexistentes.

```bash
php artisan test --compact --filter=UnidadProductivaTest
php artisan test --compact
```

Las pruebas usan SQLite en memoria. Cubren creación, permisos, estructura inactiva/eliminada, códigos, fechas, hectáreas, redondeo, consultas y restricciones de secciones. Las pruebas anteriores de lotes, secciones, fincas y catálogo se conservan.

## Etapas e historial

El [historial productivo](historial-productivo.md) explica cómo asignar etapas a las unidades sembradas. Las [consultas por etapa](consultas-por-etapa.md) muestran la etapa vigente y sus hectáreas.
