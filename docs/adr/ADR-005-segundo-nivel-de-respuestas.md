# ADR-005 · Segundo nivel de respuestas con `respuesta_padre_id`

- **Estado:** Aceptada · 2026-12-14 · **Reemplaza a [ADR-001](ADR-001-tabla-respuesta.md)** en lo
  que se refiere a la cantidad de niveles. La tabla propia `respuesta` se mantiene.
- **Origen:** spec 003 (RN-ANI-001, RN-ANI-002, RF-ANI-001 a RF-ANI-003) · duda DA-01 de la spec 001

## Contexto
ADR-001 fijó un solo nivel: `respuesta.comentario_id` solo puede apuntar a un comentario. La spec 003
pide responder a una respuesta, con un máximo de dos niveles, y que la respuesta de nivel 2 quede en
el mismo comentario que su respuesta padre.

## Alternativas
1. **Agregar `respuesta_padre_id` (nulo en el nivel 1) a la tabla `respuesta`, con una clave
   foránea compuesta `(comentario_id, respuesta_padre_id)` → `respuesta (comentario_id, id)`.**
2. Una tabla nueva `respuesta_nivel2`: duplica columnas, validación y consultas.
3. Volver a una sola tabla de mensajes con `padre_id` (la opción que ADR-001 descartó): obligaría a
   migrar los comentarios y permite anidar sin límite.
4. Como la opción 1, pero que la base también controle la profundidad, con columnas `nivel` y
   `nivel_padre` en la clave foránea. Es más seguro, pero difícil de leer y de explicar para lo que
   aporta.

## Decisión
Opción 1.
- La **clave foránea compuesta** garantiza en la base que la respuesta padre exista **y** sea del
  mismo comentario (RN-ANI-002). Es la segunda barrera que verifica CA-ANI-09.
- La **profundidad máxima** (RN-ANI-001) la controla `publicacion_respuesta.php`: el padre tiene que
  tener `respuesta_padre_id` nulo. La verifica CA-ANI-03.
- La migración solo **agrega** una columna nula, un índice único y una clave foránea: los datos
  existentes quedan como respuestas de nivel 1, sin cambios.

## Consecuencias
- (+) Las respuestas de la spec 001 siguen funcionando sin cambios (RF-ANI-005, CA-ANI-08).
- (+) Subir el límite a tres niveles no requiere migrar: alcanza con cambiar la regla en PHP y su spec.
- (−) La profundidad depende del código, no de la base. Lo compensan el test CA-ANI-03 en el gate y
  la regla en `api/AGENTS.md`.
- La consulta sigue siendo de dos `SELECT`, y el armado del árbol se hace en PHP (D-08).
