# ADR-001 · Las respuestas van en una tabla propia

- **Estado:** Aceptada · 2026-12-14 · **Reemplazada parcialmente por [ADR-005](ADR-005-segundo-nivel-de-respuestas.md)**: la tabla propia se mantiene, pero ahora hay dos niveles.
- **Origen:** RF-RES-001, RN-005 · Decisión D-01 de `design.md`

## Contexto
Hay que guardar respuestas a comentarios. La spec pide un solo nivel (RN-005) y que una respuesta
siempre pertenezca a un comentario existente. En el sprint de la S1, sin esta decisión escrita, el
agente propuso cada vez un modelo distinto.

## Alternativas
1. **Tabla `respuesta` con `comentario_id` y clave foránea.**
2. Una sola tabla con `padre_id` que se apunte a sí misma.
3. Guardar las respuestas como un JSON dentro del comentario.

## Decisión
Opción 1. La base garantiza que el comentario exista (clave foránea) y que haya un solo nivel: una
respuesta no puede apuntar a otra respuesta porque `comentario_id` solo referencia a `comentario`.

## Consecuencias
- (+) RN-005 la cumple la estructura y no depende de una validación que alguien pueda olvidar.
- (+) Las consultas son simples: dos `SELECT` ordenados (D-08).
- (−) Si un día se piden respuestas a respuestas, hay que migrar. Eso pasa por una spec nueva y un
  ADR que reemplace a este (duda DA-01).
- La clave foránea usa `ON DELETE RESTRICT`: si alguna vez se agrega el borrado, la decisión de qué
  pasa con las respuestas tiene que tomarse a propósito.
