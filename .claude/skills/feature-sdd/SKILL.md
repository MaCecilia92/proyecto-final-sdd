---
name: feature-sdd
description: Agregar una funcionalidad nueva a la App de Comentarios siguiendo el método SDD del curso (spec EARS, decisión, test antes del código, gate). Usalo cuando piden algo que la app todavía no hace. No lo uses para corregir un bug de algo ya especificado: ahí alcanza con agregar el criterio que faltaba y su test.
---

# Feature con SDD

1. **Especificar.** En `specs/NNN-nombre/requirements.md`: features `F-XXX-NNN`, requisitos EARS
   (`RF-…`: «Cuando…, el sistema deberá…» o «Si…, el sistema deberá…»), reglas `RN-…`, al menos 3
   criterios `CA-…` en Dado/Cuando/Entonces, alcance y fuera de alcance. Sin código.
2. **Diseñar.** En `design.md`: decisiones `D-xx` con alternativas y origen. Si la decisión es
   difícil de revertir, escribí un ADR en `docs/adr/`.
3. **Contexto.** ¿Aparece una regla que vale para toda tarea? Va a `AGENTS.md` con su origen. Si
   vale solo para una situación, va a un Skill.
4. **Test primero.** Agregá en `tests/` un caso por criterio, con el ID `CA-…` en el nombre. Correlo:
   **tiene que fallar**. Este paso lo hace o aprueba una persona; el agente no edita `tests/`.
5. **Implementar.** Estructura primero, después lógica. Máximo 5 iteraciones por criterio,
   registradas en `docs/registro-iteraciones.md`.
6. **Verificar.** `php tests/run.php` en PASA y `php tests/auditoria_trazabilidad.php` en PASA.
7. **Trazar.** Agregá las filas en `specs/…/trazabilidad.md` (RF → CA → test → código → D/ADR).

## Ejemplo real
F-RES-001 (responder) siguió estos pasos: RF-RES-001..003 → D-01 + ADR-001 → CA-RES-01..06 en
`tests/casos_respuesta.php` (fallaron en la iteración 0) → `api/publicacion_respuesta.php` →
gate en PASA.
