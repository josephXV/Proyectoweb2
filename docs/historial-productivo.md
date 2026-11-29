# Etapa actual e historial: parte 3 del aporte de Franklin

Esta entrega permite asociar una etapa a una unidad sembrada y registrar cada cambio sin sustituir los registros anteriores. Se revisaron las ramas remotas antes del desarrollo: no había novedades respecto al aporte de lotes y secciones ya integrado. RF-04 de áreas sigue pendiente de publicación.

## Preparación

Con PHP 8.3 o superior y las dependencias instaladas:

```bash
php artisan migrate
php artisan db:seed --class=RolesSeeder
php artisan db:seed --class=EtapasProductivasSeeder
php artisan serve
```

La migración crea `historial_etapas`, sin modificar las siembras ni el catálogo existente. Cada fila contiene:

| Campo | Uso |
|---|---|
| `id` | Identificador del registro histórico |
| `unidad_productiva_id` | FK a la superficie sembrada |
| `etapa_productiva_id` | FK a una etapa del catálogo |
| `fecha_inicio` | Inicio de esa etapa, YYYY-MM-DD |
| `fecha_fin` | Fecha del siguiente cambio; null mientras siga vigente |
| `observaciones` | Texto opcional de hasta 1000 caracteres |
| `estado` | `activa` o `finalizada`, administrado por el servidor |
| `created_at`, `updated_at` | Fechas de registro y actualización |

La sección se obtiene mediante la unidad productiva. No se repite su identificador en el historial para evitar que una fila apunte a una unidad de otra sección.

```mermaid
erDiagram
    secciones ||--o{ unidades_productivas : contiene
    unidades_productivas ||--o{ historial_etapas : conserva
    etapas_productivas ||--o{ historial_etapas : identifica
    historial_etapas {
        bigint id PK
        bigint unidad_productiva_id FK
        bigint etapa_productiva_id FK
        date fecha_inicio
        date fecha_fin
        text observaciones
        enum estado
    }
```

Ambas claves foráneas restringen la eliminación física de los registros referenciados. El índice por unidad y fecha facilita recorrer el historial. En SQLite, el motor del proyecto, un índice UNIQUE parcial impide dos filas `activas` para una misma unidad. En otros motores se conserva el control de la transacción, pero este índice específico solo se crea en SQLite; esos motores no se han validado.

## Endpoints y permisos

Todas las rutas requieren token y `Accept: application/json`.

| Método | Ruta | Método de `HistorialEtapaController` | Permiso |
|---|---|---|---|
| PATCH | `/api/unidades-productivas/{unidadProductiva}/etapa` | `cambiar` | `gestionar-produccion` |
| GET | `/api/unidades-productivas/{unidadProductiva}/etapa` | `actual` | `consultar` |
| GET | `/api/unidades-productivas/{unidadProductiva}/historial` | `historial` | `consultar` |
| GET | `/api/secciones/{seccion}/etapas-actuales` | `actualesPorSeccion` | `consultar` |
| GET | `/api/secciones/{seccion}/historial-etapas` | `historialPorSeccion` | `consultar` |

Administrador y operario asignan o cambian etapas. Consultor puede leer las consultas. Se usan los permisos existentes, sin agregar roles ni dependencias.

### Asignar o cambiar

```json
{
  "etapa_productiva_id": 3,
  "fecha_inicio": "2026-11-28",
  "observaciones": "Inicio del desarrollo vegetativo."
}
```

El mismo PATCH sirve para la primera asignación y los cambios posteriores; responde 200 con la nueva asociación y su etapa del catálogo. El identificador del ejemplo debe reemplazarse por uno existente. `fecha_fin` y `estado` no se aceptan del cliente porque se calculan como parte del cambio.

1. Se verifica que la unidad tenga superficie positiva y siga en producción, incluyendo sección en uso, lote activo y finca activa, sin antecesores eliminados.
2. Se valida que la etapa exista y esté activa. Una etapa inactiva puede conservarse en registros anteriores, pero no asignarse nuevamente.
3. El inicio no puede ser futuro, anterior a la siembra ni anterior al inicio de la etapa vigente.
4. Si la unidad ya está en esa misma etapa, se devuelve 409 y no se duplica el registro.
5. Si hay una etapa previa, se marca `finalizada` y su `fecha_fin` pasa a ser la nueva `fecha_inicio`. No cambian sus observaciones, etapa ni fecha inicial.
6. Se inserta una nueva fila `activa`, con `fecha_fin: null` y las nuevas observaciones.

Todo el cambio ocurre en una transacción con bloqueo de la unidad y de la etapa consultada. Si falla cualquier escritura, se revierte también el cierre anterior. En SQLite se aplica el control transaccional del motor; la validación por API se complementa con el índice parcial.

El orden del catálogo no es un flujo obligatorio: el enunciado no define transiciones restringidas. Se permite volver a una fase que ya ocurrió, creando otra fila. También se permiten cambios el mismo día: el fin de una etapa y el inicio de la siguiente comparten la fecha del límite. Como la precisión es por día, el identificador desempata los registros de la misma fecha.

### Consultas

- Etapa actual devuelve una fila con su etapa del catálogo. Si la unidad no está en producción o todavía no tiene una asignación, devuelve 404.
- Historial devuelve una lista ordenada por `fecha_inicio` e `id`. Una unidad sin asignaciones devuelve `[]`.
- El historial de una unidad sigue accesible si ella o su estructura dejan de estar activos: es una consulta de auditoría, no un listado de producción. No incluye un borrado ni modifica registros.
- Etapas actuales por sección devuelve sus unidades en producción que ya tienen etapa, cada una con `etapa_actual`. Una sección puede tener superficies sembradas en fechas distintas, por lo que no se reduce toda la sección a una sola etapa.
- Historial por sección reúne los registros de sus unidades, incluyendo las inactivas, con la unidad y etapa asociadas. La ruta utiliza el identificador de una sección no eliminada; si la sección fue eliminada lógicamente, todavía se puede consultar el historial por identificador de unidad.
- Los nombres de las etapas se leen del catálogo actual. Renombrar una etapa conserva la referencia histórica por ID; no se almacena una copia antigua del nombre.

Errores: 401 sin autenticación, 403 sin permiso, 404 para unidades/secciones inexistentes o etapa actual ausente, 409 por repetir la etapa vigente y 422 por campos, fechas, unidad no productiva o etapa inactiva. Una referencia inexistente al catálogo enviada en el cuerpo devuelve 422.

## Pruebas

```bash
php artisan test --compact --filter=HistorialEtapaTest
php artisan test --compact
```

Se prueban asignación, cierre y apertura de etapas, fechas, permisos, repetición de etapa, historial ordenado, fases independientes por unidad, catálogo inactivo, unidad sin siembra/inactiva, consultas por sección e índice de unicidad. Una prueba fuerza un fallo de inserción y confirma que la etapa anterior permanece activa y sin fecha final.

En Bruno ejecutar la carpeta **Historial productivo** desde `00 Login administrador`. Crea sus propios padres, una unidad sembrada y dos etapas de prueba. Guarda sus tokens e identificadores en variables con el sufijo `hist`, independientes de las otras carpetas. Los casos usan fechas de noviembre de 2026; se pueden repetir creando otra finca y etapas con nombres nuevos.

Las solicitudes comprueban creación de datos, asignación inicial, cambio, consulta actual, dos registros históricos, consultas por sección, errores 401/403/404/409/422 y cambio autorizado por operario. El historial incluye una comprobación de que la primera etapa se cerró y la siguiente quedó activa.

## Pendiente

La parte 4 ya agrega consultas de secciones por etapa y datos de apoyo para los reportes de Jairo, descritos en `docs/consultas-por-etapa.md`. Falta conciliar las superficies con RF-04 cuando Emesis publique su módulo, como se explica en `docs/unidades-productivas.md`. No se ofrece cierre/inactivación de unidades ni eliminación de historial en estas entregas.
