# AGENTS.md · App de Comentarios (proyecto final SDD)

> **Fase 3 del método · Dar contexto y reglas al agente (S5, S8).** Solo hay reglas que valen
> para **toda** tarea. Cada una dice de dónde sale. Lo que aplica a una situación puntual está en un
> Skill (`.claude/skills/`). Lo que vale para una sola capa está en el `AGENTS.md` de su carpeta.

## Reglas por capa y agentes

| Capa | Reglas | Agente | Puede tocar | Job del gate |
|---|---|---|---|---|
| Backend | [`api/AGENTS.md`](api/AGENTS.md) | [`backend`](.claude/agents/backend.md) | `api/`, `sql/`, `config.php` | `backend` |
| Frontend | [`js/AGENTS.md`](js/AGENTS.md) | [`frontend`](.claude/agents/frontend.md) | `js/`, `css/`, `index.html` | `frontend` |

Lo que comparten las dos capas, y por eso **no** puede cambiar un agente solo, es el contrato de
la API y la regla de validación (ver `docs/plan-orquestacion.md`). *(origen: S9)*

## Antes de empezar cualquier tarea

1. Leé las specs que corresponden en `specs/NNN-…/`: `requirements.md` (el qué) y `design.md`
   (el cómo). Una spec posterior puede modificar una regla de otra anterior, y lo dice explícitamente. **Si algo choca con la spec, gana la spec**; avisá la contradicción en vez de
   resolverla solo. *(origen: README · Qué decide qué)*
2. Consultá la memoria del proyecto (Engram) buscando el módulo o el requisito que vas a tocar.
   Si una memoria contradice la spec, gana la spec. *(origen: docs/memoria-hitl.md, protocolo)*
3. Si la tarea no tiene un requisito con ID, **no la implementes**: proponé el requisito en EARS y
   esperá la aprobación. *(origen: docs/00-diagnostico-base.md #6)*

## Stack

- PHP 8 + MySQL 8 + HTML/CSS/JS **vanilla**. Sin frameworks, sin bundlers, sin Composer, sin npm,
  sin CDN en la app. Única excepción: npm en `tests/frontend/`, solo para los tests de navegador.
  *(origen: design.md §1, ADR-007)*
- No crees archivos ni módulos que no estén en la tabla de módulos de `design.md`. Si hace falta
  uno, primero se agrega la decisión. *(origen: design.md §3)*

## Reglas de código

- Todo SQL vive en `api/acceso_datos.php` y usa consultas preparadas. *(origen: D-07)*
- Toda validación pasa por `api/validacion.php`. *(origen: D-05)*
- Largos con `mb_strlen`; recortar con `recortar_texto()` (no `trim`, que solo conoce espacios ASCII)
  **antes** de validar; un texto está vacío si no tiene caracteres visibles (`tiene_caracter_visible()`),
  nunca con `empty()`. *(origen: D-06, D-18, D-19, ADR-006, diagnóstico #1 y #2)*
- No agregues DELETE ni edición. *(origen: ADR-003)*
- Los mensajes al usuario van en español rioplatense; el detalle técnico de un error va al log,
  nunca a la respuesta HTTP. *(origen: design.md §4)*

## Cómo se trabaja

- Cambios grandes: primero un plan (Plan Mode), después el código. Estructura antes que lógica.
  *(origen: S5)*
- **Antes de implementar** un criterio, su test tiene que existir en `tests/` y fallar.
  *(origen: ADR-004, S6)*
- **No modifiques `tests/` para que un test pase.** Si creés que un test está mal, decilo y pará.
  *(origen: ADR-004)*
- Tope de **5 iteraciones** por criterio. Si en la quinta sigue fallando, pará y registrá qué
  probaste en `docs/registro-iteraciones.md`. *(origen: S6, condición de corte)*
- Terminado = los tres jobs del gate en verde: `backend` (`php tests/run.php` y migraciones),
  `frontend` (`npm test` en `tests/frontend/`) e `integracion` (auditoría de trazabilidad).
  *(origen: gate de CI, S11)*
- Cambios de esquema: usá el Skill `migracion-sql`. Feature nueva: usá el Skill `feature-sdd`.

## Lo que el agente NO hace

- No ejecuta `DROP`, `TRUNCATE` ni `DELETE` sobre una base que no sea la de pruebas
  (`app_comentarios_test`). *(origen: docs/memoria-hitl.md, matriz de autonomía)*
- No hace `git push`, no fusiona ramas, no cambia `.github/` ni `.claude/settings.json`.
- No guarda credenciales en el repo.
