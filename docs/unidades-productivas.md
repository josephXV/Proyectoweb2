# Unidades productivas: parte 2 del aporte de Franklin

Esta parte de RF-05 registra superficies sembradas independientes dentro de una sección. Dos superficies sembradas en fechas distintas se registran como unidades distintas. La asignación de etapas y su historial están implementados en la parte 3, documentada en `docs/historial-productivo.md`.

## Base integrada del equipo

Se revisaron las ramas remotas antes de comenzar. `main` continúa en `ee38763` y el aporte `8edb1d7` de Joseph está publicado en `ccr-61432d49-r2ubxt`. Esta rama incorpora ese aporte mediante un merge, conservando su historial, modelos, migraciones, rutas, pruebas y documentación.

Se utilizan `Finca`, `Lote` y `Seccion` existentes. Los cambios de integración son la relación `Seccion::unidadesProductivas()` y validaciones en la actualización y eliminación de secciones para proteger sus superficies sembradas. No se agregaron dependencias.

## Instalación

Desde la raíz del proyecto, con PHP 8.3 o superior:

```bash
composer install
php artisan migrate
php artisan db:seed --class=RolesSeeder
php artisan serve
```

La migración de unidades se ejecuta después de las migraciones de lotes y secciones. No se requiere volver a crear la base de datos.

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
- La suma de las superficies de unidades activas no puede superar el área total de la sección. El cálculo se compara en centésimas de hectárea para evitar diferencias de redondeo. Se aceptan exactamente los límites, por ejemplo 0.10 + 0.20 dentro de una sección de 0.30 ha.
- El código es único por sección, también si la unidad se inactiva en el futuro. El índice compuesto de la migración respalda la validación.
- Registrar la unidad y marcar la sección `en_uso` ocurre en la misma transacción. Si falla la validación, no se crea la unidad ni se cambia la sección.
- Registrar siembras, modificar el área de la sección y eliminar la sección utilizan transacciones y bloqueo de la sección. En SQLite se aplica el control transaccional del motor; en motores con bloqueo de filas se utiliza `lockForUpdate()`.
- Una sección con unidades activas no puede reducirse por debajo de su superficie sembrada, ni cambiar a disponible/inactiva: devuelve 422. Tampoco puede eliminarse: devuelve 409.
- Las consultas de producción solo muestran unidades activas con superficie positiva en una sección en uso, un lote activo y una finca activa. Si un antecesor se inactiva o elimina, la unidad se conserva, pero no aparece en esas consultas; el detalle responde 404. Esto no borra información.
- Una sección sin unidades sembradas no aparece como producción solo por tener `estado_utilizacion: en_uso`.
- Esta entrega no ofrece edición, eliminación ni inactivación de unidades: esos cambios requieren definir primero el cierre del ciclo y la conservación del historial. El campo `estado` no se puede enviar en el POST.

## Integración pendiente con áreas (RF-04)

En la revisión del remoto todavía no existe el módulo de Emesis ni un campo o tabla oficial de distribución de áreas. Por ello `area_sembrada` de la unidad se registra como declaración de una siembra; el límite verificable hoy es el área total de la sección y la suma de las unidades activas.

Cuando RF-04 se publique, deberá existir una única definición de superficie sembrada por sección: calcularla desde unidades activas o mantener el resumen de áreas y las unidades de forma transaccional. No se deben sumar ambos registros como si fueran superficies distintas. Si el resumen de RF-04 es el dato autorizado, la creación de unidades también deberá limitarse a su superficie sembrada disponible, no solo al área total.

La validación actual no verifica linderos ni superposición geográfica: el registro de dos códigos distintos presupone superficies independientes. No existe cartografía en el enunciado. También queda pendiente validar que las reducciones del futuro módulo de áreas respeten las unidades existentes.

## Bruno y pruebas

En Bruno abrir la colección existente y ejecutar la carpeta **Unidades productivas** en orden, desde `00 Login administrador`. La carpeta crea sus propios padres y guarda sus identificadores automáticamente. Utiliza tokens propios del módulo, sin sustituir los de las solicitudes anteriores.

Incluye registros, consultas, dos fechas de siembra, exceso de hectáreas, superficie cero, código duplicado, reducción de sección, eliminación protegida, consultor, operario, sin token y recurso inexistente. Cada solicitud verifica el código HTTP esperado. Al repetir la carpeta completa se crea otra finca de prueba con código nuevo; los ejemplos usan fechas del 27 y 28 de noviembre de 2026.

```bash
php artisan test --compact --filter=UnidadProductivaTest
php artisan test --compact
```

Las pruebas usan SQLite en memoria. Cubren creación, permisos, estructura inactiva/eliminada, códigos, fechas, hectáreas, redondeo, consultas y restricciones de secciones. Las pruebas anteriores de lotes, secciones, fincas y catálogo se conservan.

## Próxima parte

La parte 3 agrega asignación y cambio de etapas con fechas, observaciones, estado, etapa actual e historial por unidad y sección. Quedan las consultas de secciones por etapa y la integración con RF-04 cuando se publique el módulo de áreas.
