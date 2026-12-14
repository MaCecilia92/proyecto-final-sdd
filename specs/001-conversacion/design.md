# Diseño · 001 Conversación

> **Fase 2 del método · Diseñar y registrar la decisión (S4).** Acá va el **cómo**. Cada decisión
> (D-xx) dice de qué requisito sale, qué alternativas se miraron y qué se eligió. Las decisiones
> con más consecuencias tienen su ADR en [`docs/adr/`](../../docs/adr/).

## 1. Restricciones del curso

- PHP 8 + MySQL 8 + HTML/CSS/JS **sin frameworks, sin bundlers, sin librerías externas**.
- Debe correr en XAMPP en la máquina de cada estudiante y en CI sin cambiar código.

## 2. Decisiones

| ID | Decisión | Alternativas descartadas | Origen | ADR |
|---|---|---|---|---|
| D-01 | Las respuestas van en una **tabla propia `respuesta`** con `comentario_id` y clave foránea a `comentario`. | Una sola tabla con `padre_id` (permite anidar sin límite y no la pide la spec); guardar respuestas como JSON en el comentario. | RF-RES-001, RN-005 | [ADR-001](../../docs/adr/ADR-001-tabla-respuesta.md) (segundo nivel: D-12, ADR-005) |
| D-02 | La interfaz **crea nodos y asigna `textContent`**; nunca asigna texto de usuario a `innerHTML`. | Plantillas con `innerHTML` + `escapeHtml` (lo que tenía la base: depende de no olvidarse). | RN-006, RF-CON-002 | [ADR-002](../../docs/adr/ADR-002-render-como-texto.md) |
| D-03 | **No hay borrado** en esta versión: la API no acepta DELETE. | Mantener el DELETE de la base; borrar «con el nombre del autor» (cualquiera puede escribir cualquier nombre). | Diagnóstico #4, alcance | [ADR-003](../../docs/adr/ADR-003-sin-borrado-sin-autenticacion.md) |
| D-04 | **Un único punto de entrada** `api/conversacion.php`: GET consulta, POST con `accion` publica comentario o respuesta. | Un archivo por operación (multiplica headers, conexión y manejo de errores). | RF-API-001, RF-API-002 | — |
| D-05 | **Un único módulo de validación** `api/validacion.php`, usado por comentario y respuesta. | Validar en cada módulo (las reglas se separan con el tiempo: diagnóstico #1 y #2). | RN-001 a RN-004, RF-RES-003 | — |
| D-06 | Largos con `mb_strlen(…, 'UTF-8')`; recorte con `trim` **antes** de validar; vacío = cadena vacía tras recortar (no `empty()`). **Precisada por D-18 y D-19 (spec 002, ADR-006):** recorte Unicode y vacío = sin caracteres visibles. | `strlen` y `empty()` de la base. | RN-003, RN-004 | — |
| D-07 | Todo acceso a la base pasa por `api/acceso_datos.php` con **consultas preparadas** (PDO). | SQL armado con concatenación. | Seguridad, AGENTS.md | — |
| D-08 | La conversación se arma con **dos consultas** (comentarios y respuestas) y se agrupa en PHP. | Una consulta por comentario (N+1); `JSON_ARRAYAGG` (depende del motor). | RF-CON-001, RN-007 | — |
| D-09 | La base se valida **también** con `CHECK` y claves foráneas, como segunda barrera. | Confiar solo en PHP. | RN-001, RN-002, RN-005, RN-008 | — |
| D-10 | La configuración de la base sale de **variables de entorno** con valores por defecto de XAMPP. | Credenciales fijas en `config.php` (CI y tests no pueden usar otra base). | Gate de CI | — |
| D-11 | El evaluador es **de caja negra**: habla con la API por HTTP contra una base real descartable, y el agente no puede modificarlo. | Tests unitarios con dobles de la base (no detectan errores de SQL ni de esquema). | Bucle del agente (S6), gate (S11) | [ADR-004](../../docs/adr/ADR-004-evaluador-caja-negra.md) |

## 3. Módulos

| Módulo | Responsabilidad | Decisiones | Requisitos |
|---|---|---|---|
| `api/conversacion.php` | Punto de entrada HTTP: método, JSON, `accion`, códigos de estado. No tiene reglas de negocio. | D-04 | RF-API-001, RF-API-002 |
| `api/validacion.php` | Normaliza y valida autor, contenido y `comentario_id`. Funciones puras, sin base. | D-05, D-06 | RN-001 a RN-004, RF-COM-002/003, RF-RES-003 |
| `api/publicacion_comentario.php` | Valida y guarda un comentario. | D-05 | RF-COM-001 |
| `api/publicacion_respuesta.php` | Valida, comprueba que el comentario exista y guarda la respuesta. | D-01, D-05 | RF-RES-001, RF-RES-002 |
| `api/consulta_conversacion.php` | Arma la conversación ordenada. Solo lectura. | D-08 | RF-CON-001, RN-007 |
| `api/acceso_datos.php` | Conexión PDO y consultas preparadas. Único lugar con SQL. | D-07, D-10 | — |
| `config.php` | Lee variables de entorno. | D-10 | — |
| `sql/schema.sql` | Crea las tablas `comentario` y `respuesta`. | D-01, D-09 | RN-005 |
| `js/conversacion.js` | Formularios, llamadas a la API y dibujo de la conversación. | D-02 | RF-CON-002, RN-006 |
| `tests/` | Evaluador externo y auditoría de trazabilidad. | D-11 | Todos los CA |
| `tests/frontend/` | Tests de navegador del front con la API simulada (Playwright). | [ADR-007](../../docs/adr/ADR-007-tests-de-navegador.md) | CA-CON-02, CA-ANI-11, CA-VAL-14 |

## 4. Contrato de la API

Todas las respuestas son JSON con `ok: true|false`.

**GET `api/conversacion.php`** → `200`
```json
{ "ok": true, "comentarios": [
  { "id": 2, "autor": "Ana", "contenido": "Hola", "creado_en": "2026-12-14 15:00:00",
    "respuestas": [ { "id": 1, "comentario_id": 2, "autor": "Leo", "contenido": "¡Hola!", "creado_en": "…" } ] }
] }
```

**POST `api/conversacion.php`**

| `accion` | Cuerpo | Éxito | Errores |
|---|---|---|---|
| `publicar_comentario` | `{ autor, contenido }` | `201 { ok, id }` | `400` validación |
| `publicar_respuesta` | `{ comentario_id, autor, contenido }` | `201 { ok, id }` | `400` validación, `404` comentario inexistente |

**Error** → `{ "ok": false, "error": { "codigo": "VALIDACION", "campo": "contenido", "mensaje": "…" } }`

| Código | HTTP | Cuándo |
|---|---|---|
| `VALIDACION` | 400 | Un campo no cumple RN-001 a RN-004, o `comentario_id` no es entero positivo. |
| `PEDIDO_INVALIDO` | 400 | JSON inválido o `accion` desconocida. |
| `NO_ENCONTRADO` | 404 | El comentario a responder no existe, o la respuesta padre no existe en ese comentario (spec 003, D-15). |
| `NIVEL_MAXIMO` | 400 | Se intenta responder a una respuesta de nivel 2 (spec 003, D-14). |
| `METODO_NO_PERMITIDO` | 405 | Método distinto de GET y POST. |
| `ERROR_INTERNO` | 500 | Falla de base; el detalle va al log, nunca al cliente. |

## 5. Fuera del diseño

- Borrado y edición (D-03).
- Más de un nivel de respuestas (D-01). → Agregado en `specs/003-respuestas-anidadas` (D-12).
- Autenticación, paginación, CORS abierto: la app se sirve desde el mismo origen.
