# Memoria y control humano (S10)

> Problemas que ataca: *«una decisión de diseño importante se pierde al cerrar la sesión»* (memoria)
> y *«el agente hace algo que no se puede deshacer»* (HITL y controles técnicos).

## 1. Memoria con Engram

Servidor `engram` en [`.mcp.json`](../.mcp.json), con la memoria separada por proyecto.

**Protocolo** (está en `AGENTS.md`, porque una memoria que nada obliga a consultar no sirve):

| Cuándo | Qué hace el agente |
|---|---|
| Al empezar una tarea | Busca en la memoria el módulo y el requisito que va a tocar. |
| Al tomar una decisión que no está en `design.md` | La guarda **y** propone agregarla como D-xx: la memoria no reemplaza a la spec. |
| Al resolver un bug | Guarda el síntoma, la causa y el test que lo cubre. |
| Al abandonar un camino | Guarda el callejón sin salida y por qué, para no repetirlo. |
| Si una memoria contradice la spec | Gana la spec; avisa la contradicción. |

**Memorias iniciales de este proyecto**

| Tipo | Memoria |
|---|---|
| Decisión | Respuestas en tabla propia, un nivel (ADR-001). No volver a proponer `padre_id`. |
| Bug | `empty()` + `trim()` en ese orden dejaba pasar comentarios vacíos (diagnóstico #1). |
| Callejón | Escapar el HTML al guardar: rompe el texto original y no protege la interfaz (ADR-002). |

## 2. Matriz de autonomía

| Acción | ¿Reversible? | Nivel | Control técnico |
|---|---|---|---|
| Leer código, spec y docs | Sí | Autónomo | — |
| Leer la base | Sí | Autónomo | Usuario `mcp_lectura` (solo `SELECT`) |
| Editar `api/`, `js/`, `css/`, `index.html` | Sí (git) | Autónomo, dentro de una tarea con ID | Gate de CI |
| Correr los tests | Sí | Autónomo | `allow` en `.claude/settings.json` |
| Editar `sql/` | Parcial | **Pregunta** | `ask: Edit(sql/**)` |
| `git commit` / `merge` | Sí | **Pregunta** | `ask` |
| Editar `tests/` | Sí, pero invalida la verificación | **Prohibido** | `deny: Edit(tests/**)` |
| Cambiar `.github/` o los permisos | Sí | **Prohibido** | `deny` |
| `git push` | No (público) | **Prohibido**: lo hace una persona | `deny: Bash(git push:*)` |
| `DROP` / `DELETE` en una base real | No | **Prohibido** | `deny: mysql -uroot`; MCP sin escritura |
| Borrar un comentario publicado | No | Lo decide y hace una persona | No existe en la API (ADR-003) |

## 3. Lecciones (del curso, aplicadas acá)
- **Aprobar no es verificar.** Después de aprobar una acción, se relee lo que efectivamente se
  ejecutó.
- **Los bloqueos por texto tienen límites en los dos sentidos.** `deny: mysql -uroot` se esquiva
  con `mysql --user=root`; por eso la barrera real para la base es el usuario de solo lectura, no la
  regla de texto.
