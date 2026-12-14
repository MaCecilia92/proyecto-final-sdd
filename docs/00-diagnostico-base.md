# 00 · Diagnóstico de la versión base (S1–S2)

> **Por qué falla el vibe coding.** Antes de especificar, revisamos la app base de la Semana 1
> (`api/comments.php`, `js/app.js`, `sql/schema.sql`). No había spec: el código «funcionaba», pero
> cada decisión quedó implícita. Estos son los síntomas concretos y a qué parte del método nos
> llevó cada uno.

| # | Síntoma en la base | Dónde | Consecuencia | Lo resuelve |
|---|---|---|---|---|
| 1 | Valida vacío **antes** de recortar espacios: `empty($input['content'])` y después `trim()`. | `api/comments.php` | Un comentario «   » pasa la validación y se guarda vacío. | RN-003, CA-COM-02 |
| 2 | `empty()` trata `"0"` como vacío. | `api/comments.php` | El comentario «0» se rechaza sin motivo. | RN-003, `api/validacion.php` |
| 3 | Mide el largo con `strlen` (bytes). | `api/comments.php` | Un texto con «ñ» o tildes se rechaza antes de los 1000 caracteres. | RN-004, CA-COM-05 |
| 4 | Existe `DELETE ?id=` **sin ningún control de autoría**, con CORS abierto a cualquier origen. | `api/comments.php` | Cualquiera, desde cualquier sitio, puede borrar cualquier comentario. | ADR-003 (se quita), CA-API-01 |
| 5 | El HTML se arma con plantillas y `innerHTML`, confiando en no olvidarse nunca de `escapeHtml`. | `js/app.js` | Basta un campo nuevo sin escapar para abrir un XSS. | RN-006, ADR-002 |
| 6 | No hay respuestas, y nada dice cómo deberían guardarse. | `sql/schema.sql` | Al pedírselo sin spec, el agente inventa columnas o tablas distintas cada vez. | F-RES-001, ADR-001 |
| 7 | Un solo archivo mezcla HTTP, validación y SQL. | `api/comments.php` | No se puede probar una regla sin levantar todo; los cambios rompen lo existente. | `design.md` (módulos) |
| 8 | No hay tests ni criterio de «terminado». | — | El agente decide solo cuándo terminó. | `tests/`, gate de CI (S11) |

**Idea que queda:** sin spec, el agente completa con suposiciones. Cada fila de esta tabla se
convirtió en una regla, un criterio con ID o una decisión registrada.
