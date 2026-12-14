# Plan de orquestación (S9)

> Cómo se repartiría esta entrega entre dos agentes que trabajan en paralelo. Los worktrees aíslan
> archivos, no supuestos: la independencia se prueba en los efectos.

## Workers

| Worker | Worktree / rama | Contrato (qué entrega) | Archivos | Listo cuando | Se detiene si |
|---|---|---|---|---|---|
| W1 · Comentarios | `wt-comentario` · `feat/f-com-001` | F-COM-001 | `api/publicacion_comentario.php` | CA-COM-01..07 en PASA | necesita cambiar `validacion.php` o `schema.sql` |
| W2 · Respuestas | `wt-respuesta` · `feat/f-res-001` | F-RES-001 | `api/publicacion_respuesta.php` | CA-RES-01..06 en PASA | ídem |

Trabajo **secuencial previo** (una persona o un solo agente): `schema.sql`, `validacion.php`,
`acceso_datos.php`, `conversacion.php` y los tests. Son lo que ambos comparten.

## Prueba de independencia
| Pregunta | W1 | W2 | ¿Choque? |
|---|---|---|---|
| ¿Tocan los mismos archivos? | No | No | No |
| ¿Comparten un supuesto? | Reglas de largo de `validacion.php` | Las mismas | **Sí**: si un worker «arregla» una regla, rompe al otro. Por eso `validacion.php` se congela antes de repartir. |
| ¿Comparten datos? | Escribe `comentario` | Lee `comentario`, escribe `respuesta` | **Sí**: W2 depende de que exista un comentario. Sus tests crean su propio comentario y no usan los de W1. |

## Gate de integración
1. Se fusiona W1, se corre el gate completo.
2. Se fusiona W2 sobre el resultado, se corre el gate completo otra vez.
3. Solo con los dos en PASA se integra a `main`. La fusión la aprueba una persona.

> En esta entrega el trabajo se hizo en secuencia (ver `docs/registro-iteraciones.md`); este plan
> queda listo para la siguiente feature.
