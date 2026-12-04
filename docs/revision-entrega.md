# Revisión de integración y entrega

Fecha de revisión: 4 de diciembre de 2026.

Revisión sobre `main` (`3da622a`) y el ajuste del límite sembrado de RF-05. El enunciado de Proyecto 01 pide cubrir RF-01 a RF-06, autenticación, permisos y limitación de solicitudes.

## Resultado del aporte de Franklin

RF-05 tiene implementadas sus ocho operaciones: registrar y actualizar el catálogo, consultar etapas, asociarlas a unidades sembradas, cambiarlas, consultar etapa actual, conservar historial y listar secciones por etapa. La correspondencia de requisitos y rutas está en `docs/consultas-por-etapa.md`.

RF-05 usa `areas.area_sembrada` al crear unidades. RF-04 comprueba el límite inverso al reducir el área sembrada. Las pruebas cubren el límite exacto, el exceso de 0.01 ha, una sección sin área sembrada registrada y las unidades inactivas.

La suite integrada de Laravel aprobó 100 pruebas con 578 comprobaciones. Se aplicaron las migraciones a una base vacía y a una base anterior a RF-04 con una unidad y su historial. Las relaciones y los datos previos se conservaron. La distribución de las secciones anteriores debe cargarse con la superficie sembrada real.

## Consumo comprobado con Bruno

Se ejecutaron las solicitudes contra la API local con Bruno CLI 4.4.0, además de las pruebas automatizadas de Laravel.

| Carpeta | Solicitudes aprobadas | Pruebas aprobadas |
|---|---:|---:|
| Etapas productivas | 14 | 14 |
| Unidades productivas | 22 | 22 |
| Historial productivo | 25 | 26 |
| Consultas por etapa | 24 | 30 |
| RF-04 - Áreas | 40 | 45 |
| Total con comprobaciones | 125 | 137 |

La ejecución recursiva envió 152 solicitudes. Las 27 solicitudes en la raíz para autenticación, fincas, lotes y secciones no tienen comprobación automática de su respuesta. Varias dependen de identificadores fijos o de un login manual, por lo que deben revisarse por separado.

Los códigos 401, 403, 404, 409 y 422 son resultados esperados de los casos de error, no solicitudes fallidas. Las pruebas están en bloques `type: tests`, de manera que Bruno las registra en su resumen. Las variables de token se expresan como cadenas YAML entre comillas.

Para repetir las pruebas, iniciar la API como indica el README, abrir la colección `bruno` y ejecutar cada carpeta desde su solicitud de login. También se pueden ejecutar desde esa carpeta con:

```bash
npx --yes @usebruno/cli@4.4.0 run "Etapas productivas"
npx --yes @usebruno/cli@4.4.0 run "Unidades productivas"
npx --yes @usebruno/cli@4.4.0 run "Historial productivo"
npx --yes @usebruno/cli@4.4.0 run "Consultas por etapa"
```

Estas ejecuciones crean datos ficticios en la base local. No deben ejecutarse sobre una base de producción. La instalación temporal de la herramienta de pruebas no forma parte de las dependencias de la API.

## Qué falta del equipo

| Responsable | Avance publicado | Pendiente de integración o entrega |
|---|---|---|
| Diana | RF-01, autenticación y permisos. Se confirmó el rechazo al reducir una finca por debajo de sus lotes (422) o eliminarla con lotes (409) | Coordinar la revisión de lotes cuyo padre fue eliminado con versiones anteriores. |
| Joseph | RF-02 y RF-03 con el filtro por condición y la consulta de áreas de RF-04 | El alta de un lote todavía acepta 0.001 ha. Actualizar el área de un lote cuyo padre ya estaba eliminado devuelve 500. |
| Emesis | RF-04, con validación de distribución y resumen por sección, lote y finca | Acordar la distinción entre área sin preparar y disponible. Se confirmó que la migración retira las columnas de distribución anteriores sin copiar los valores a `areas`. |
| Franklin | RF-05 y ajuste del límite sembrado al registrar unidades | Llevar el ajuste a la versión de entrega y repetir la demostración integrada. |
| Jairo | Los resúmenes de áreas y por etapa están disponibles para construir RF-06 | Publicar los reportes consolidados, el límite de solicitudes y sus pruebas. |

## Rúbrica de entrega

- **Código fuente y endpoints (30 puntos).** RF-01 a RF-05 están cubiertos. Faltan el resumen productivo de una finca y los reportes de áreas y producción consolidados de RF-06. El mecanismo de creación de la base está en las migraciones.
- **Diagrama entidad-relación (10 puntos).** El README describe la estructura productiva con la tabla `areas`. Queda por incorporar las tablas de autenticación y permisos si se entrega un diagrama de toda la solución.
- **Documentación de endpoints (5 puntos).** Hay documentación y ejemplos de los endpoints publicados. Agregar los contratos de RF-06 y la respuesta del límite de solicitudes.
- **Bruno (2.5 puntos).** Las carpetas RF-04 y RF-05 tienen comprobaciones. Agregar preparación reproducible y comprobaciones a las solicitudes de la raíz y casos de los reportes.
- **Documento técnico (2.5 puntos).** El README y las guías explican las reglas y relaciones actuales. Falta reunir las decisiones y reglas de RF-06 y aclarar cómo se distingue el terreno disponible del que está sin preparar.
- **Defensa (50 puntos).** El guion de RF-05 está listo. La demostración grupal debe incluir la actualización de áreas, la siembra, el historial y los reportes cuando estén integrados.

## Recorrido recomendado para estudiar el código

1. `routes/etapas-productivas.php` y `routes/unidades-productivas.php`: relacionan verbo HTTP, ruta, controlador y permiso.
2. `app/Http/Requests`: define qué datos se admiten. La autorización de esas operaciones se aplica mediante los middleware de las rutas.
3. `EtapaProductivaController`: administra el catálogo. `UnidadProductivaController`: registra superficies sembradas y comprueba sus límites.
4. `HistorialEtapaController`: valida fechas, cierra la etapa vigente y abre la siguiente dentro de una transacción. Un fallo revierte ambas escrituras.
5. `ConsultaEtapaController`: consulta solo la etapa vigente. Cuenta secciones distintas y suma las unidades, evitando multiplicar hectáreas por el historial.
6. `app/Models`: contiene atributos asignables, conversiones de fechas y decimales, y relaciones entre tablas. `enProduccion()` y `enEtapa()` centralizan los filtros utilizados en las consultas.
7. `database/migrations`: crea tablas, claves e índices. `EtapasProductivasSeeder` carga las nueve fases de referencia sin duplicarlas.
8. `tests/Feature`: muestra ejemplos de solicitudes válidas, inválidas y sin permisos que se pueden contrastar con Bruno.

Los comentarios del código explican decisiones concretas, como las transacciones, la comparación de hectáreas y la diferencia entre etapa actual e historial. La explicación de requisitos y diseño se mantiene en estos documentos para no llenar los métodos de comentarios repetidos.

## Relación con la materia

La estructura utiliza los conceptos de la guía: migraciones, claves foráneas, modelos Eloquent, `hasMany`, `belongsTo`, `hasOne`, carga anticipada con `with`, validación y códigos HTTP. El historial es un modelo independiente porque necesita guardar repeticiones de una etapa con distintas fechas y observaciones.

La guía también enseña API Resources. El enunciado de Proyecto 01 no los exige expresamente; se conserva el formato JSON directo del repositorio para mantener la integración con los otros módulos. No se cambian las respuestas existentes solo por añadir una capa adicional.

Las pruebas demuestran los comportamientos comprobados; la aprobación final depende además de integrar las áreas, los reportes y la defensa. El enunciado asigna 50 puntos a la defensa, por lo que conviene poder explicar las reglas y recorrer una siembra completa desde Bruno.

El [guion de defensa de RF-05](defensa-rf05.md) propone una demostración de diez minutos con las solicitudes existentes de Bruno y los archivos que explican cada comportamiento.
