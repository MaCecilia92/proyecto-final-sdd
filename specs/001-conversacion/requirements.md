# Requisitos · 001 Conversación (publicar y responder comentarios)

> **Fase 1 del método · Especificar (S3).** Acá se escribe el **qué**, sin código.
> Esta spec es la fuente de verdad: si el código, una regla de `AGENTS.md` o una memoria la
> contradicen, gana la spec.

| Campo | Valor |
|---|---|
| Estado | Aprobada para implementar |
| Versión | 1.0 |
| Formato de requisitos | EARS («Cuando…, el sistema deberá…») |
| Formato de criterios | Dado / Cuando / Entonces, cada uno con ID y su test |

## 1. Contexto

La App de Comentarios permite que cualquier persona deje un comentario en una página y que otras
le respondan. La versión base (Semana 1) solo publicaba comentarios sueltos y tenía problemas que
detectamos en el diagnóstico ([`docs/00-diagnostico-base.md`](../../docs/00-diagnostico-base.md)).
Esta spec cubre la primera entrega del proyecto final: **publicar un comentario** y **responder a
un comentario**, más la consulta que los muestra juntos.

## 2. Alcance

**Dentro**
- F-COM-001 · Publicar un comentario.
- F-RES-001 · Responder a un comentario.
- F-CON-001 · Consultar la conversación (comentarios con sus respuestas).

**Fuera (próximas iteraciones, con su propia spec)**
- Borrar o editar comentarios y respuestas. Sin autenticación no hay forma de comprobar la
  autoría, así que el borrado queda fuera hasta que exista (ver ADR-003).
- Responder a una respuesta (más de un nivel de anidación). → Lo agrega la [spec 003](../003-respuestas-anidadas/requirements.md).
- Usuarios, sesiones, moderación, paginación, notificaciones.

## 3. Reglas de negocio

| ID | Regla |
|---|---|
| RN-001 | El **autor** es obligatorio y tiene como máximo **100 caracteres**. |
| RN-002 | El **contenido** es obligatorio y tiene como máximo **1000 caracteres**. |
| RN-003 | Antes de validar, se recortan los espacios del principio y del final. Un texto que solo tiene espacios cuenta como vacío. **Precisada por la spec 002** ([RN-VAL-001, RN-VAL-002](../002-validacion-contenido/requirements.md)): «espacio» incluye los espacios Unicode y los caracteres invisibles, y vacío = sin ningún carácter visible. |
| RN-004 | Los largos se cuentan en **caracteres**, no en bytes («ñ», tildes y emojis cuentan como uno). |
| RN-005 | Una respuesta pertenece a **un solo comentario existente**. ~~Hay un único nivel: no se responde a una respuesta.~~ **Modificada por la spec 003** ([RN-ANI-001](../003-respuestas-anidadas/requirements.md)): hay dos niveles. |
| RN-006 | Todo texto ingresado por un usuario se muestra **como texto**: nunca se interpreta como HTML ni se ejecuta. |
| RN-007 | El orden de la conversación es: comentarios del **más reciente al más antiguo**; dentro de cada comentario, respuestas del **más antiguo al más reciente** (se leen como un hilo). Si dos tienen la misma fecha, desempata el orden de alta. |
| RN-008 | Un pedido rechazado **no guarda nada**. |

## 4. Requisitos (EARS)

### F-COM-001 · Publicar un comentario

| ID | Tipo EARS | Requisito |
|---|---|---|
| RF-COM-001 | Por evento | Cuando un usuario envía un comentario con autor y contenido válidos, el sistema deberá guardarlo con su fecha de publicación y devolver su identificador. |
| RF-COM-002 | No deseado | Si el autor o el contenido están vacíos, el sistema deberá rechazar el comentario indicando el campo con error, sin guardarlo. |
| RF-COM-003 | No deseado | Si el autor supera los 100 caracteres o el contenido supera los 1000, el sistema deberá rechazar el comentario indicando el campo con error, sin guardarlo. |

**Criterios de aceptación**

| ID | Dado | Cuando | Entonces |
|---|---|---|---|
| CA-COM-01 | una conversación vacía | se publica autor «Ana» y contenido «Hola» | la respuesta es 201 con un `id`, y la conversación muestra ese comentario sin respuestas |
| CA-COM-02 | cualquier conversación | se publica con contenido «   » (solo espacios) | la respuesta es 400 con `campo = contenido` y la cantidad de comentarios no cambia |
| CA-COM-03 | cualquier conversación | se publica sin autor | la respuesta es 400 con `campo = autor` y no se guarda nada |
| CA-COM-04 | cualquier conversación | se publica un contenido de 1001 caracteres | la respuesta es 400 con `campo = contenido` y no se guarda nada |
| CA-COM-05 | cualquier conversación | se publica un contenido de exactamente 1000 caracteres con «ñ» y tildes | se acepta (201): el límite es en caracteres, no en bytes |
| CA-COM-06 | cualquier conversación | se publica un autor de 101 caracteres | la respuesta es 400 con `campo = autor` |
| CA-COM-07 | cualquier conversación | se publica «  Ana  » como autor | se guarda «Ana», sin los espacios de los extremos |
| CA-COM-08 | cualquier conversación | se publica el contenido «0» | se acepta (201): «0» no es un texto vacío |

### F-RES-001 · Responder a un comentario

| ID | Tipo EARS | Requisito |
|---|---|---|
| RF-RES-001 | Por evento | Cuando un usuario envía una respuesta válida a un comentario existente, el sistema deberá guardarla vinculada a ese comentario y mostrarla debajo de él, en orden cronológico. |
| RF-RES-002 | No deseado | Si el comentario al que se responde no existe, el sistema deberá rechazar la respuesta sin guardarla e informar el error. |
| RF-RES-003 | No deseado | Si el autor o el contenido de la respuesta no cumplen RN-001 a RN-004, el sistema deberá rechazarla indicando el campo con error, sin guardarla. |

**Criterios de aceptación**

| ID | Dado | Cuando | Entonces |
|---|---|---|---|
| CA-RES-01 | un comentario existente | se publica una respuesta válida a ese comentario | la respuesta es 201 y en la conversación aparece **dentro** de ese comentario, no como comentario suelto |
| CA-RES-02 | un comentario con dos respuestas publicadas en orden R1, R2 | se consulta la conversación | las respuestas aparecen en orden R1, R2 |
| CA-RES-03 | dos comentarios A y B | se responde a A | B sigue sin respuestas |
| CA-RES-04 | ningún comentario con id 999999 | se responde al comentario 999999 | la respuesta es 404 y no se guarda nada |
| CA-RES-05 | un comentario existente | se responde con contenido vacío | la respuesta es 400 con `campo = contenido` y no se guarda nada |
| CA-RES-06 | un comentario existente | se responde con un `comentario_id` que no es un entero positivo («abc», 0, -1) | la respuesta es 400 con `campo = comentario_id` |
| CA-RES-07 | un comentario existente | se responde con un autor de 101 caracteres | la respuesta es 400 con `campo = autor` |

### F-CON-001 · Consultar la conversación

| ID | Tipo EARS | Requisito |
|---|---|---|
| RF-CON-001 | Por evento | Cuando se consulta la conversación, el sistema deberá devolver los comentarios con sus respuestas, en el orden de RN-007. |
| RF-CON-002 | Ubicuo | El sistema deberá devolver y mostrar los textos tal como se ingresaron, sin interpretarlos como HTML. |

**Criterios de aceptación**

| ID | Dado | Cuando | Entonces |
|---|---|---|---|
| CA-CON-01 | comentarios C1 y luego C2 | se consulta la conversación | aparece primero C2 y después C1 |
| CA-CON-02 | un comentario con contenido `<script>alert(1)</script>` | se consulta la conversación | la API devuelve el texto idéntico, y la interfaz lo muestra como texto (nunca lo asigna como HTML) |
| CA-CON-03 | una conversación vacía | se consulta | la respuesta es 200 con una lista vacía |

## 5. Requisitos de la interfaz HTTP

| ID | Requisito |
|---|---|
| RF-API-001 | Si llega un método distinto de GET o POST, el sistema deberá responder 405. |
| RF-API-002 | Si el cuerpo de un POST no es JSON válido o la `accion` no existe, el sistema deberá responder 400 sin guardar nada. |

| ID | Dado | Cuando | Entonces |
|---|---|---|---|
| CA-API-01 | — | se envía DELETE | la respuesta es 405 |
| CA-API-02 | — | se envía un POST con cuerpo «no es json» | la respuesta es 400 |
| CA-API-03 | — | se envía un POST con `accion = borrar_todo` | la respuesta es 400 |

## 6. Dudas abiertas

| ID | Duda | Estado |
|---|---|---|
| DA-01 | ¿Se va a necesitar responder a respuestas? | **Resuelta** por la [spec 003](../003-respuestas-anidadas/requirements.md) y el ADR-005: hasta dos niveles. |
| DA-02 | ¿Cómo se comprueba la autoría para borrar? | Bloqueado hasta tener autenticación (ADR-003). |
