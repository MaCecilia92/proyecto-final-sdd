# Plan de conexión MCP · datos reales en solo lectura (S7)

> **Fase 4 del método · Planificar y ejecutar con datos reales.** Problema que ataca: *«el agente
> inventa tablas y columnas que no existen en la base»*. Con MCP, el agente consulta el esquema real
> en vez de suponerlo.

## Configuración
- Servidor: `mysql-lectura` en [`.mcp.json`](../.mcp.json).
- Usuario: `mcp_lectura`, solo `SELECT` ([`sql/usuario_mcp_lectura.sql`](../sql/usuario_mcp_lectura.sql)).
- Dos barreras: el servidor MCP tiene las escrituras desactivadas, **y** el usuario de la base no
  tiene permiso para escribir. Si una falla, la otra frena.
- La contraseña va en la variable de entorno `MCP_LECTURA_PASS`, nunca en el repo.

## Qué hace el agente con esto
1. Antes de escribir SQL, lista tablas y columnas reales (`SHOW COLUMNS FROM comentario`, etc.).
2. Compara con `sql/schema.sql` y `design.md`.
3. Si hay diferencias, las **registra como brecha** en la tabla de abajo. **No corrige solo**: el
   cambio de esquema pasa por el Skill `migracion-sql` y lo aprueba una persona.

## Comprobación de que el bloqueo bloquea
| Prueba | Resultado esperado |
|---|---|
| `SELECT COUNT(*) FROM comentario` con `mcp_lectura` | Funciona |
| `INSERT INTO comentario …` con `mcp_lectura` | Falla: `INSERT command denied` |
| `DROP TABLE respuesta` con `mcp_lectura` | Falla: `DROP command denied` |

## Registro de brechas spec ↔ base
| ID | Brecha | Requisito | Acción propuesta | Estado |
|---|---|---|---|---|
| B-01 | La base de la S1 tiene la tabla `comments` (inglés, sin respuestas); la spec pide `comentario` + `respuesta`. | RF-RES-001, D-01 | Instalación nueva con `sql/schema.sql`. Los datos viejos no se migran (eran de ejemplo). | Resuelta |
| B-02 | `comments.content` es `TEXT` sin límite; la spec fija 1000 caracteres. | RN-002 | `VARCHAR(1000)` + `CHECK` (D-09). | Resuelta |
