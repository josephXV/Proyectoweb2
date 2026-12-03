# Catálogo de etapas productivas

El catálogo contiene las fases que pueden asignarse a una unidad sembrada. Los permisos se comprueban en `routes/etapas-productivas.php`. Todas las rutas requieren un token de Sanctum.

| Método | Ruta | Permiso | Respuesta |
|---|---|---|---|
| GET | `/api/etapas-productivas` | `consultar` | 200, lista ordenada |
| GET | `/api/etapas-productivas/{id}` | `consultar` | 200, etapa consultada |
| POST | `/api/etapas-productivas` | `gestionar-produccion` | 201, etapa creada |
| PUT/PATCH | `/api/etapas-productivas/{id}` | `gestionar-produccion` | 200, etapa actualizada |

## Registro y cambios

Enviar los datos a `POST /api/etapas-productivas`.

```json
{
  "nombre": "Seguimiento del cultivo",
  "descripcion": "Revisión del desarrollo de las plantas.",
  "orden": 10
}
```

El nombre debe ser único y admite hasta 100 caracteres. La descripción es opcional y admite hasta 1000 caracteres. El orden es un entero entre 1 y 65535. Sirve para ordenar el catálogo, con el identificador como desempate. Las reglas para cambiar de etapa se verifican al [registrar una asignación](historial-productivo.md#asignar-o-cambiar).

La respuesta incluye un identificador, fechas y el estado `activa` por defecto. PUT y PATCH actualizan los campos enviados. Para inactivar una etapa, enviar `{"estado":"inactiva"}` al endpoint de esa etapa. Las asignaciones anteriores se conservan y las nuevas requieren una etapa activa.

Sin token la API devuelve 401. Sin permiso para escribir devuelve 403. Un identificador inexistente devuelve 404 y los datos inválidos devuelven 422.

## Datos de ejemplo y pruebas

`php artisan db:seed --class=EtapasProductivasSeeder` carga las nueve fases de referencia. Se puede ejecutar de nuevo para cargar los nombres que falten y conservar las etapas ya configuradas.

En Bruno ejecutar **Etapas productivas** desde **00 Login administrador**. La carpeta registra, consulta y actualiza una etapa. También verifica duplicados, validaciones y los permisos de consultor y operario.

```bash
php artisan test --compact --filter=EtapaProductivaTest
```
