# Consultas por etapa: parte 4 del aporte de Franklin

Esta parte completa la consulta de secciones por etapa requerida por RF-05 y proporciona conteos y hectáreas para que el módulo de reportes de Jairo los integre. No publica rutas bajo `/api/reportes`, que corresponden a ese módulo.

## Revisión del equipo

Se revisaron todas las ramas remotas el 29 de noviembre de 2026. `main` continúa en `ee38763`; el último aporte de Joseph es `8edb1d7` en `ccr-61432d49-r2ubxt`, ya integrado en `aporte-Frank`. No había módulos nuevos de áreas o reportes publicados. Las nuevas consultas se construyen sobre los modelos y relaciones existentes, sin nuevas tablas ni dependencias.

## Endpoints

Todos requieren autenticación con Sanctum y permiso `consultar`. Administrador, operario y consultor pueden acceder.

| Método | Ruta | Método de `ConsultaEtapaController` |
|---|---|---|
| GET | `/api/etapas-productivas/{etapaProductiva}/secciones` | `secciones` |
| GET | `/api/etapas-productivas/{etapaProductiva}/unidades-productivas` | `unidades` |
| GET | `/api/etapas-productivas/{etapaProductiva}/resumen` | `resumen` |

Las listas devuelven 200 con los resultados ordenados por identificador. Una etapa existente sin producción devuelve `[]` en las listas y ceros en el resumen. Si el ID no existe, devuelve 404; sin token, 401; sin permiso de consulta, 403.

### Secciones y unidades

Una sección aparece una sola vez, aunque tenga varias unidades en la etapa consultada. Cada sección incluye únicamente sus unidades que coinciden con esa etapa vigente, con sus superficies y la asociación `etapa_actual`. No incluye las otras superficies de la sección que estén en fases distintas.

La consulta de unidades devuelve esas mismas superficies de forma individual, con sección, lote, finca y etapa actual precargados. Esto permite revisar los registros que justifican las cifras del resumen.

### Resumen

Ejemplo: una sección de 10 hectáreas tiene dos unidades, de 3 y 2.50 hectáreas, en la misma etapa. Su respuesta es:

```json
{
  "etapa_productiva": {
    "id": 3,
    "nombre": "Desarrollo vegetativo",
    "estado": "activa"
  },
  "cantidad_secciones": 1,
  "cantidad_unidades": 2,
  "area_sembrada": "5.50"
}
```

Los valores de identificación son ilustrativos. `area_sembrada` se expresa en hectáreas como una cadena decimal de dos posiciones. Solo se suman las superficies de las unidades coincidentes; no el área total de la sección, que también puede contener terreno sin sembrar.

## Reglas de conteo

- Se utiliza `UnidadProductiva::enEtapa()`, que combina el filtro de producción existente con la asociación `etapaActual`.
- Solo cuentan unidades activas con superficie positiva, en una sección en uso, lote activo y finca activa. Los antecesores eliminados lógicamente no califican.
- Las filas finalizadas del historial no participan. Cuando una unidad cambia de fase, su superficie deja de contar en la anterior y pasa a la nueva.
- Una unidad sembrada todavía sin etapa no se asigna artificialmente a una fase: queda fuera de estos resúmenes hasta que se registre su asociación.
- El resumen usa `COUNT(*)` de las unidades, `COUNT(DISTINCT seccion_id)` de sus secciones y `SUM(area_sembrada)`. Filtrar mediante existencia de la etapa actual evita multiplicar filas por todo el historial.
- Una sección puede aparecer en los resultados de dos etapas diferentes si sus unidades están en fases distintas. Por eso no deben sumarse los conteos de secciones de todas las etapas para obtener el total global de secciones únicas. Las superficies sí se distribuyen según la etapa actual de cada unidad.
- Inactivar una etapa del catálogo impide nuevas asignaciones, pero no cancela las ya vigentes. Estas siguen apareciendo en las consultas con el estado del catálogo visible. No se pierde superficie por cambiar el estado del catálogo.
- Las consultas son del estado vigente registrado. No calculan producción a una fecha histórica ni equivalen a los reportes consolidados de RF-06.

## Correspondencia de RF-05

| Requisito del enunciado | Operación implementada |
|---|---|
| Registrar una etapa | POST `/api/etapas-productivas` |
| Consultar catálogo | GET `/api/etapas-productivas` |
| Actualizar una etapa | PUT/PATCH `/api/etapas-productivas/{etapaProductiva}` |
| Asociar una etapa a superficie sembrada | POST `/api/unidades-productivas` y PATCH `/api/unidades-productivas/{unidadProductiva}/etapa` |
| Cambiar etapa | PATCH `/api/unidades-productivas/{unidadProductiva}/etapa` |
| Consultar etapa actual | GET `/api/unidades-productivas/{unidadProductiva}/etapa` o GET `/api/secciones/{seccion}/etapas-actuales` |
| Consultar historial | GET `/api/unidades-productivas/{unidadProductiva}/historial` o GET `/api/secciones/{seccion}/historial-etapas` |
| Consultar secciones en una etapa | GET `/api/etapas-productivas/{etapaProductiva}/secciones` |

Las reglas de registro de superficie y la integración pendiente con áreas están en `docs/unidades-productivas.md`. Las reglas de fechas, cierre de etapas y preservación de historial están en `docs/historial-productivo.md`.

## Diagrama integrado de la rama

```mermaid
erDiagram
    fincas ||--o{ lotes : contiene
    lotes ||--o{ secciones : contiene
    secciones ||--o{ unidades_productivas : registra
    unidades_productivas ||--o{ historial_etapas : conserva
    etapas_productivas ||--o{ historial_etapas : clasifica
    fincas {
        bigint id PK
        varchar codigo UK
        decimal area_total
    }
    lotes {
        bigint id PK
        bigint finca_id FK
        varchar codigo "único por finca"
        decimal area_total
    }
    secciones {
        bigint id PK
        bigint lote_id FK
        varchar codigo "único por lote"
        decimal area_total
    }
    unidades_productivas {
        bigint id PK
        bigint seccion_id FK
        varchar codigo "único por sección"
        decimal area_sembrada
        date fecha_siembra
        enum estado
    }
    etapas_productivas {
        bigint id PK
        varchar nombre UK
        smallint orden
        enum estado
    }
    historial_etapas {
        bigint id PK
        bigint unidad_productiva_id FK
        bigint etapa_productiva_id FK
        date fecha_inicio
        date fecha_fin
        enum estado
    }
```

El diagrama muestra las entidades productivas integradas hasta ahora y sus claves principales; no incluye autenticación ni el módulo de áreas aún no publicado. La base completa conserva las tablas de Sanctum y permisos.

## Preparación y pruebas

En una instalación existente con las partes anteriores basta actualizar la rama. En una instalación nueva seguir el README, ejecutar las migraciones y cargar `RolesSeeder`. Esta parte no introduce migraciones adicionales.

```bash
php artisan test --compact --filter=ConsultaEtapaTest
php artisan test --compact
```

Se comprueban permisos, varias unidades por sección, superficies parciales, distintas secciones y etapas, exclusión de historial, unidades y padres inactivos/eliminados, unidades sin asociación, etapas vacías, identificadores inexistentes y catálogo inactivo con asignaciones vigentes.

En Bruno ejecutar **Consultas por etapa** desde `00 Login administrador`. La carpeta prepara sus propios datos, realiza un cambio de etapa y registra otra superficie. Comprueba una sección con dos unidades y 5.50 ha, la ausencia de producción en la fase histórica y los permisos. Utiliza identificadores y tokens propios con el sufijo `consulta`. La carpeta puede repetirse desde el principio; genera otros códigos y nombres de prueba. Los casos usan fechas de noviembre de 2026 y conservan esos datos de prueba en la base local.

## Integración pendiente

RF-05 dispone de los endpoints solicitados, pero la conciliación con RF-04 debe verificarse cuando Emesis publique las áreas: no deben sumarse como superficies distintas el resumen de áreas y las unidades sembradas. Los reportes globales, rate limit y manejo transversal de errores siguen bajo la responsabilidad asignada a Jairo. Ninguna de esas partes se considera terminada por estos endpoints de apoyo.
