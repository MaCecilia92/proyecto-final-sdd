# Diseño · 003 Respuestas anidadas

> **Fase 2 del método · Diseñar (S4).** Se apoya en el diseño de la spec 001: mismos módulos, misma
> API y mismas decisiones D-01 a D-11, salvo lo que se cambia acá.

## 1. Decisiones

| ID | Decisión | Alternativas descartadas | Origen | ADR |
|---|---|---|---|---|
| D-12 | Columna `respuesta_padre_id` nula en `respuesta`, con clave foránea compuesta `(comentario_id, respuesta_padre_id)` → `respuesta (comentario_id, id)`. | Tabla aparte para el nivel 2; tabla única de mensajes con `padre_id`; profundidad controlada por la base. | RN-ANI-001, RN-ANI-002 | [ADR-005](../../docs/adr/ADR-005-segundo-nivel-de-respuestas.md) |
| D-13 | La **misma acción** `publicar_respuesta` sirve para los dos niveles: si llega `respuesta_padre_id`, es nivel 2. | Una acción nueva `publicar_respuesta_anidada` (duplica validación y contrato). | RF-ANI-001, RF-ANI-005 | — |
| D-14 | Nuevo código de error `NIVEL_MAXIMO` (400) para responder a una respuesta de nivel 2. | Reusar `VALIDACION` (el campo está bien formado; lo que falla es la regla de profundidad). | RF-ANI-002 | — |
| D-15 | Si la respuesta padre no existe **o** es de otro comentario, se responde 404 `NO_ENCONTRADO` con `campo = respuesta_padre_id`: para ese comentario, esa respuesta no existe. | 400 para el caso de otro comentario (le daría al cliente información que no necesita). | RF-ANI-003 | — |
| D-16 | El cambio de esquema va en una **migración** en `sql/migraciones/`, que no reescribe datos, y `schema.sql` queda igual al resultado de migrar. | Pedir que se reinstale la base (se pierden los comentarios). | Skill `migracion-sql` | — |
| D-17 | La consulta trae todas las respuestas con un solo `SELECT` ordenado y arma el árbol en PHP: primero el nivel 1, después cuelga el nivel 2 de su padre. | Una consulta por respuesta (N+1). | RF-ANI-006, D-08 | — |

## 2. Módulos que cambian

| Módulo | Cambio | Decisiones |
|---|---|---|
| `sql/migraciones/20261214_003_respuestas_anidadas.sql` | Nuevo: agrega columna, índice único y clave foránea. | D-12, D-16 |
| `sql/schema.sql` | Igual al resultado de la migración. | D-16 |
| `api/validacion.php` | `validar_respuesta_padre_id` (opcional: nulo o entero positivo). | RF-ANI-004 |
| `api/acceso_datos.php` | `bd_buscar_respuesta`; `bd_insertar_respuesta` recibe el padre; el listado trae `respuesta_padre_id`. | D-12, D-17 |
| `api/publicacion_respuesta.php` | Si hay padre: existe, es del mismo comentario y es de nivel 1. | D-13, D-14, D-15 |
| `api/consulta_conversacion.php` | Arma el segundo nivel dentro de cada respuesta. | D-17 |
| `js/conversacion.js` | Botón «Responder» solo en el nivel 1; dibuja el nivel 2 dentro de su respuesta. | RF-ANI-007, ADR-002 |

## 3. Contrato de la API (cambios)

**POST** `publicar_respuesta` acepta un campo opcional:
```json
{ "accion": "publicar_respuesta", "comentario_id": 7, "respuesta_padre_id": 12, "autor": "Sol", "contenido": "¡Coincido!" }
```

| Caso | Resultado |
|---|---|
| Sin `respuesta_padre_id`, o `null` | Igual que antes: nivel 1 |
| Padre de nivel 1, del mismo comentario | `201 { ok, id }`: nivel 2 |
| Padre de nivel 2 | `400 NIVEL_MAXIMO` |
| Padre inexistente o de otro comentario | `404 NO_ENCONTRADO`, `campo = respuesta_padre_id` |
| `respuesta_padre_id` mal formado | `400 VALIDACION`, `campo = respuesta_padre_id` |

**GET**: cada respuesta trae `respuesta_padre_id` y su propia lista `respuestas` (vacía en el nivel 2).
```json
{ "id": 12, "comentario_id": 7, "respuesta_padre_id": null, "autor": "Leo", "contenido": "…", "creado_en": "…",
  "respuestas": [ { "id": 15, "comentario_id": 7, "respuesta_padre_id": 12, "autor": "Sol", "contenido": "…", "creado_en": "…", "respuestas": [] } ] }
```
