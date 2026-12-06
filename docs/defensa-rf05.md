# Defensa del módulo de etapas productivas (RF-05)

Responsable: Franklin Castillo Umaña. Este recorrido sirve para estudiar el código y demostrar el módulo en unos diez minutos. Los requisitos y el diagrama integrado se encuentran en [Consultas por etapa](consultas-por-etapa.md).

## 1. Explicar el alcance

El módulo permite administrar el catálogo de etapas, asignarlas a superficies sembradas, cambiar la etapa vigente y consultar el historial. También permite consultar las secciones y unidades que se encuentran en una etapa, con sus hectáreas y conteos.

Una sección puede tener siembras con fechas distintas. Por eso se utiliza una unidad productiva para cada superficie sembrada: cada unidad tiene su área, fecha de siembra e historial. La sección conserva su función dentro de la estructura finca, lote y sección.

## 2. Preparar la demostración

Usar una base local de pruebas y PHP 8.3 o superior. Comprobar la versión con `php -v` y seguir la instalación del [README](../README.md) si todavía no se ha preparado el proyecto. Iniciar la API desde la raíz del repositorio:

```bash
php artisan serve
```

Abrir la colección de la carpeta `bruno`. Sus solicitudes apuntan a `http://127.0.0.1:8000/api`; no necesitan seleccionar un entorno para esa dirección. Cada carpeta del aporte prepara sus propios datos y guarda los identificadores y tokens en variables.

Ejecutar las solicitudes en orden y comprobar la respuesta antes de continuar. Si aparece una variable sin resolver, volver al login o a la solicitud de creación que la guarda. Si la conexión es rechazada, comprobar que el servidor sigue abierto en el puerto 8000.

Las pruebas crean registros ficticios. Para repetir el recorrido, comenzar otra vez desde `00`; no borrar la base de datos ni reutilizar identificadores escritos a mano.

## 3. Mostrar el catálogo y una siembra (dos minutos)

En **Historial productivo**, ejecutar `00` a `06`:

1. Iniciar sesión como administrador.
2. Crear la finca, el lote y la sección.
3. Registrar 3 hectáreas sembradas en RF-04 con la solicitud `03b Registrar área sembrada`.
4. Registrar una unidad sembrada de 3 hectáreas con fecha `2026-11-01`.
5. Crear las dos etapas de prueba.

Explicar que las etapas pertenecen al catálogo y se pueden reutilizar en distintas unidades. Crear una etapa no asigna automáticamente una superficie a producción. La unidad debe tener área positiva y pertenecer a una estructura activa.

## 4. Cambiar la etapa y conservar el historial (tres minutos)

Continuar en **Historial productivo**:

1. `07 Asignar primera etapa`: asigna la primera etapa desde `2026-11-01` mediante `PATCH /api/unidades-productivas/{id}/etapa`.
2. `08 Consultar etapa actual`: devuelve la asignación vigente.
3. `09 Cambiar a desarrollo`: cambia a la segunda etapa desde `2026-11-10`.
4. `10 Historial conserva dos etapas`: devuelve dos registros; el primero queda `finalizada` y el segundo `activa`. La fecha de cierre del primero coincide con el inicio del segundo.
5. `11` y `12`: permiten ver las etapas actuales y el historial desde la sección.

Abrir `app/Http/Controllers/Api/HistorialEtapaController.php`, método `cambiar`. Mostrar la validación de fechas y la transacción que cierra la etapa anterior y crea la siguiente. Si una escritura falla, se revierten las dos operaciones. El historial conserva la etapa, las fechas, las observaciones y el estado de cada asignación.

## 5. Comprobar los conteos (dos minutos)

Pasar a **Consultas por etapa** y ejecutar desde `00`, porque esta carpeta usa sus propias variables y datos. Ejecutar hasta `16`:

1. `00` a `09` preparan otra sección con una unidad y su cambio de etapa.
2. `10` y `11` agregan una segunda unidad de 2,50 hectáreas y la asignan a la misma etapa vigente.
3. `12` muestra una sección con sus dos unidades; la sección no se repite.
4. `13` muestra las dos unidades en esa etapa.
5. `14 Resumen de hectareas` devuelve `cantidad_secciones: 1`, `cantidad_unidades: 2` y `area_sembrada: "5.50"`.
6. `15` y `16` muestran que la etapa anterior, aunque figure en el historial, ya no tiene secciones ni hectáreas vigentes en este escenario.

Abrir `app/Http/Controllers/Api/ConsultaEtapaController.php` y el modelo `app/Models/UnidadProductiva.php`. Explicar que `enEtapa()` consulta la etapa actual y que el resumen cuenta secciones distintas. Las hectáreas se suman por unidad, sin multiplicarlas por sus registros históricos.

Una sección con unidades en etapas diferentes puede aparecer en ambas consultas. Por eso no se deben sumar los conteos de todas las etapas para obtener el número global de secciones distintas.

## 6. Demostrar validaciones y permisos (dos minutos)

Retomar **Historial productivo**, después de haber ejecutado `00` a `12`, y continuar desde `13`:

- `13`: repetir la etapa vigente devuelve 409.
- `14` y `15`: una fecha anterior al inicio vigente o a la siembra devuelve 422.
- `17`: consultar el historial de una unidad inexistente devuelve 404.
- `18`: consultar sin token devuelve 401.
- `19` a `21`: el consultor puede leer el historial, pero cambiar una etapa devuelve 403.
- `22` y `23`: el operario puede cambiar la etapa.

Los casos con errores esperados también deben aprobar su comprobación en Bruno. El token identifica al usuario; los permisos de las rutas determinan qué operaciones puede realizar.

## Cierre grupal con RF-06

En **Reportes y limites**, ejecutar de `00` a `08` para mostrar el resumen de una finca con 5 ha sembradas, 3 ha en la etapa vigente y 2 ha sembradas sin unidades. Luego ejecutar `23` a `28` para mostrar el bloqueo `429` con el correo ficticio del recorrido.

## Preguntas para repasar

- **¿Dónde están las claves foráneas?** En las migraciones. Relacionan la unidad con su sección y cada registro de historial con su unidad y etapa. Las relaciones Eloquent permiten consultar esas asociaciones desde PHP.
- **¿Por qué el historial tiene un modelo propio?** Cada asignación tiene fechas, observaciones y estado. Una unidad puede regresar a una etapa y debe conservar ambos registros.
- **¿Qué relaciones se utilizan?** La sección tiene muchas unidades; la unidad pertenece a una sección y tiene muchos registros históricos. `etapaActual()` devuelve una sola asignación activa y cada registro pertenece a una etapa del catálogo.
- **¿Cómo se limita la superficie?** Al crear una unidad se compara la suma de superficies activas con el área sembrada de RF-04 dentro de una transacción. RF-04 también impide reducirla por debajo de las unidades activas.
- **¿Qué pasa al inactivar una etapa del catálogo?** Se impiden nuevas asignaciones, pero se conservan las asignaciones vigentes y el historial para no ocultar producción ya registrada.
- **¿Cómo se verificó?** La [revisión de entrega](revision-entrega.md) describe las pruebas de Laravel y las cuatro colecciones de Bruno que comprueban el módulo.
- **¿Cómo encajan los reportes de RF-06?** RF-04 aporta las hectáreas sembradas y RF-05 aporta las unidades con su etapa vigente. En Bruno, **08 Resumen productivo de la finca** reúne ambas cifras. El ejemplo muestra 5 ha registradas, 3 ha en una unidad y 2 ha sembradas sin unidades.

Para profundizar, seguir el recorrido de rutas, validaciones, controladores, modelos, migraciones y pruebas indicado en [Revisión de entrega](revision-entrega.md). Conviene practicar la demostración y explicar cada decisión con palabras propias.
