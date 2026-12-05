# Revisión de integración y entrega

Fecha de revisión: 4 de diciembre de 2026.

Revisión sobre `main` (`3da622a`) con el ajuste del límite sembrado y las correcciones de integración. El enunciado de Proyecto 01 pide cubrir RF-01 a RF-06, autenticación, permisos y limitación de solicitudes.

## Resultado del aporte de Franklin

RF-05 tiene implementadas sus ocho operaciones: registrar y actualizar el catálogo, consultar etapas, asociarlas a unidades sembradas, cambiarlas, consultar etapa actual, conservar historial y listar secciones por etapa. La correspondencia de requisitos y rutas está en `docs/consultas-por-etapa.md`.

RF-05 usa `areas.area_sembrada` al crear unidades. RF-04 comprueba el límite inverso al reducir el área sembrada. Las pruebas cubren el límite exacto, el exceso de 0.01 ha, una sección sin área sembrada registrada y las unidades inactivas.

La suite integrada de Laravel aprobó 104 pruebas con 609 comprobaciones. Se aplicaron las migraciones a una base vacía y a bases con datos anteriores. Las distribuciones compatibles se trasladan a `areas` antes de retirar las columnas duplicadas. Si ya se retiraron, los registros de `areas` se conservan. Cuando la distribución anterior no está en la base, se carga a partir de los datos reales o de un respaldo.

## Consumo comprobado con Bruno

Se ejecutaron las solicitudes contra la API local con Bruno CLI 4.4.0, además de las pruebas automatizadas de Laravel.

| Carpeta | Solicitudes aprobadas | Pruebas aprobadas |
|---|---:|---:|
| Etapas productivas | 14 | 14 |
| Unidades productivas | 22 | 22 |
| Historial productivo | 25 | 26 |
| Consultas por etapa | 24 | 30 |
| RF-04 - Áreas | 40 | 45 |
| Estructura y acceso | 30 | 30 |
| Total | 155 | 167 |

La ejecución recursiva aprobó 155 solicitudes y 167 comprobaciones en dos recorridos consecutivos sobre la misma base. Todas las solicitudes verifican su respuesta. La estructura y las áreas preparan sus registros y guardan sus identificadores y tokens como variables.

Los códigos 401, 403, 404, 409 y 422 son resultados esperados de los casos de error, no solicitudes fallidas. Las pruebas están en bloques `type: tests`, de manera que Bruno las registra en su resumen. Las variables de token se expresan como cadenas YAML entre comillas.

Para repetir las pruebas, iniciar la API como indica el README, abrir la colección `bruno` y ejecutar cada carpeta desde su solicitud de login. También se pueden ejecutar desde esa carpeta con:

```bash
npx --yes @usebruno/cli@4.4.0 run -r
```

Estas ejecuciones crean datos ficticios en la base local. No deben ejecutarse sobre una base de producción. La instalación temporal de la herramienta de pruebas no forma parte de las dependencias de la API.

## Estado por módulo

| Responsable | Estado en la versión revisada |
|---|---|
| Diana | RF-01, autenticación y permisos. Se verificaron reducción y borrado de fincas, permisos del consultor y revocación del token. |
| Joseph | RF-02 y RF-03 verificados. Se limitan las áreas a dos decimales y se devuelve 404 si se intenta consultar o actualizar un descendiente de un padre eliminado. |
| Emesis | RF-04 integrado y probado por sección, lote, finca y condición. La actualización protege las unidades activas y la migración conserva las distribuciones compatibles. |
| Franklin | RF-05 integrado y probado con límite de área sembrada y conservación de etapas e historial. |
| Jairo | RF-06 (reportes de áreas, producción por etapa y resumen productivo por finca), limitación de solicitudes y errores en español, con pruebas y Bruno. Ver `docs/rf06-reportes-limites-errores.md`. |

## Rúbrica de entrega

- **Código fuente y endpoints (30 puntos).** RF-01 a RF-06 están cubiertos, incluidos el resumen productivo de una finca y los reportes de áreas y producción consolidados, y la limitación de solicitudes. El mecanismo de creación de la base está en las migraciones.
- **Diagrama entidad-relación (10 puntos).** El README documenta la estructura productiva, la tabla `areas` y las relaciones de usuarios, tokens, roles y permisos.
- **Documentación de endpoints (5 puntos).** Hay documentación y ejemplos de los endpoints publicados, incluidos los contratos de RF-06, la respuesta 429 y el formato de errores.
- **Bruno (2.5 puntos).** Los recorridos publicados son repetibles y verifican sus respuestas. La carpeta **Reportes y limites** cubre los reportes y el bloqueo 429.
- **Documento técnico (2.5 puntos).** El README y las guías explican las relaciones, reglas de negocio y la distinción entre superficies sin preparar y disponibles. Las decisiones de RF-06, límites y errores están en `docs/rf06-reportes-limites-errores.md`.
- **Defensa (50 puntos).** El guion de RF-05 está listo. La demostración grupal debe incluir la actualización de áreas, la siembra, el historial y los reportes de RF-06.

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
