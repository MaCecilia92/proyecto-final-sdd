# Plan de orquestación (S9) · dos agentes por capa

> Cómo se reparte el trabajo de una feature entre dos agentes en paralelo: uno de **backend** y
> otro de **frontend**. Los worktrees aíslan archivos, no supuestos: la independencia se prueba en
> los efectos.

## Workers

| Worker | Definición | Reglas | Worktree / rama | Archivos | Contrato (qué entrega) | Listo cuando | Se detiene si |
|---|---|---|---|---|---|---|---|
| W-B · Backend | [`.claude/agents/backend.md`](../.claude/agents/backend.md) | `api/AGENTS.md` | `wt-back` · `feat/NNN-back` | `api/`, `sql/`, `config.php` | La API responde exactamente lo que dice `design.md` (campos, códigos HTTP, códigos de error) | Job `backend` en verde | Tiene que cambiar el contrato o la regla de validación |
| W-F · Frontend | [`.claude/agents/frontend.md`](../.claude/agents/frontend.md) | `js/AGENTS.md` | `wt-front` · `feat/NNN-front` | `js/`, `css/`, `index.html` | La interfaz consume ese mismo contrato y aplica la misma validación | Job `frontend` en verde | Le falta un dato que la API no da |

**Antes de repartir** (una persona o un solo agente, en secuencia): la spec, el diseño con el
**contrato de la API** y los tests de los dos lados. Es lo que los dos comparten y no puede cambiar
uno solo.

## Prueba de independencia

| Pregunta | W-B · Backend | W-F · Frontend | ¿Choque? |
|---|---|---|---|
| ¿Tocan los mismos archivos? | `api/`, `sql/` | `js/`, `css/`, `index.html` | **No** |
| ¿Comparten un formato de datos? | Produce el JSON de la API | Lo consume | **Sí.** Si el back renombra un campo, el front se rompe aunque no compartan archivos. Por eso el contrato se congela en `design.md` antes de repartir, y los tests del front lo simulan con esas mismas respuestas. |
| ¿Comparten una regla? | `api/validacion.php` | `validarTexto()` en `js/conversacion.js` | **Sí.** Es la misma regla escrita dos veces (D-22). Si cambia de un lado y no del otro, el front deja pasar algo que el back rechaza, o al revés. |
| ¿Comparten datos? | Escribe en la base | No toca la base | No |

> Ejemplo real: en la entrega 3 (spec 002) la regla de «vacío» cambió en `validacion.php` **y** en
> `validarTexto()`. Repartida entre dos agentes, esa tarea necesita que el backend termine primero
> y que el frontend replique la regla. No son independientes, y el plan lo tiene que decir.

## Gate de integración

Un mismo workflow ([`.github/workflows/gate.yml`](../.github/workflows/gate.yml)) con tres jobs:

| Job | Qué verifica | Dueño |
|---|---|---|
| `backend` | Sintaxis PHP, evaluador de caja negra contra MySQL 8, migraciones | W-B |
| `frontend` | Sintaxis JS y tests de navegador con la API simulada (Playwright) | W-F |
| `integracion` | Auditoría: spec ↔ tests ↔ código ↔ ADR, y las reglas de seguridad de las dos capas | Los dos |

Orden de fusión:
1. Se fusiona W-B y corre el gate completo.
2. Se fusiona W-F sobre el resultado y corre el gate completo otra vez.
3. Solo con los tres jobs en verde se integra a `main`. La fusión la aprueba una persona.

## Límite conocido
Las definiciones de agente indican qué carpetas puede tocar cada uno, pero esa restricción es una
**instrucción**, no un control técnico: Claude Code no limita los permisos por carpeta y por
agente. La barrera real es el gate (cada job tiene que quedar en verde) y la revisión del PR.
