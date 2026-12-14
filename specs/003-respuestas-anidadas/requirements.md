# Requisitos · 003 Respuestas anidadas (segundo nivel)

> **Fase 1 del método · Especificar (S3).** Resuelve la duda **DA-01** de la spec 001
> («¿se va a necesitar responder a respuestas?»). Modifica la regla **RN-005** de la spec 001.

| Campo | Valor |
|---|---|
| Estado | Aprobada para implementar |
| Versión | 1.0 |
| Depende de | [`specs/001-conversacion`](../001-conversacion/requirements.md) |
| Formato | Requisitos EARS · criterios Dado / Cuando / Entonces con ID y test |

## 1. Contexto

Hoy se puede responder a un comentario, pero no a una respuesta. En una conversación real, la gente
contesta a lo que dijo otra persona dentro del hilo. Esta spec agrega **un segundo nivel**: se puede
responder a una respuesta, pero no a la respuesta de una respuesta.

```
Comentario                     ← spec 001
 └─ Respuesta (nivel 1)        ← spec 001
     └─ Respuesta (nivel 2)    ← esta spec
         └─ (no se permite)
```

## 2. Alcance

**Dentro**
- F-ANI-001 · Responder a una respuesta de nivel 1.
- F-ANI-002 · Mostrar las respuestas de nivel 2 dentro de la respuesta a la que contestan.

**Fuera**
- Un tercer nivel o anidación sin límite.
- Mencionar a otra persona (@usuario), citar texto, notificar a quien recibe la respuesta.
- Todo lo que sigue fuera de la spec 001 (borrar, editar, usuarios).

## 3. Reglas de negocio

| ID | Regla |
|---|---|
| RN-ANI-001 | Hay **dos niveles** de respuesta. Nivel 1: responde a un comentario. Nivel 2: responde a una respuesta de nivel 1. **Reemplaza a RN-005** de la spec 001. |
| RN-ANI-002 | Una respuesta de nivel 2 pertenece **al mismo comentario** que la respuesta a la que contesta. |
| RN-ANI-003 | Las respuestas de nivel 2 siguen las mismas reglas de texto que todo lo demás (RN-001 a RN-004 y RN-006 de la spec 001). |
| RN-ANI-004 | Dentro de una respuesta, sus respuestas se ordenan **de la más antigua a la más reciente**, igual que en RN-007. |
| RN-ANI-005 | Un pedido rechazado **no guarda nada** (igual que RN-008). |

## 4. Requisitos (EARS)

### F-ANI-001 · Responder a una respuesta

| ID | Tipo EARS | Requisito |
|---|---|---|
| RF-ANI-001 | Por evento | Cuando un usuario envía una respuesta válida a una respuesta de nivel 1, el sistema deberá guardarla como respuesta de nivel 2 vinculada a esa respuesta y a su mismo comentario. |
| RF-ANI-002 | No deseado | Si la respuesta a la que se contesta ya es de nivel 2, el sistema deberá rechazar el pedido indicando que se alcanzó el nivel máximo, sin guardar nada. |
| RF-ANI-003 | No deseado | Si la respuesta a la que se contesta no existe o pertenece a otro comentario, el sistema deberá rechazar el pedido sin guardar nada e informar el error. |
| RF-ANI-004 | No deseado | Si el identificador de la respuesta a la que se contesta no es un entero positivo, el sistema deberá rechazar el pedido indicando el campo con error. |
| RF-ANI-005 | Ubicuo | El sistema deberá seguir aceptando las respuestas a comentarios (nivel 1) igual que en la spec 001. |

### F-ANI-002 · Mostrar el segundo nivel

| ID | Tipo EARS | Requisito |
|---|---|---|
| RF-ANI-006 | Por evento | Cuando se consulta la conversación, el sistema deberá devolver cada respuesta de nivel 1 con sus respuestas de nivel 2 adentro, en el orden de RN-ANI-004. |
| RF-ANI-007 | Por estado | Mientras una respuesta sea de nivel 2, la interfaz deberá no ofrecer la opción de responderla. |

## 5. Criterios de aceptación

| ID | Dado | Cuando | Entonces |
|---|---|---|---|
| CA-ANI-01 | un comentario C con una respuesta R1 | se responde a R1 | la respuesta es 201 y en la conversación aparece **dentro de R1**, no como respuesta directa de C |
| CA-ANI-02 | una respuesta R1 con dos respuestas publicadas en orden S1, S2 | se consulta la conversación | dentro de R1 aparecen en orden S1, S2 |
| CA-ANI-03 | una respuesta de nivel 2 S1 | se intenta responder a S1 | la respuesta es 400 con código `NIVEL_MAXIMO` y no se guarda nada |
| CA-ANI-04 | ninguna respuesta con id 999999 | se responde a la respuesta 999999 | la respuesta es 404 con `campo = respuesta_padre_id` y no se guarda nada |
| CA-ANI-05 | dos comentarios A y B, y una respuesta RA dentro de A | se responde a RA indicando el comentario B | la respuesta es 404 con `campo = respuesta_padre_id` y no se guarda nada |
| CA-ANI-06 | un comentario con una respuesta | se envía `respuesta_padre_id` = «abc», 0 o -1 | la respuesta es 400 con `campo = respuesta_padre_id` |
| CA-ANI-07 | una respuesta R1 | se le responde con contenido vacío | la respuesta es 400 con `campo = contenido` y no se guarda nada |
| CA-ANI-08 | un comentario C | se responde a C sin `respuesta_padre_id` (o con `null`) | se guarda como nivel 1, igual que en la spec 001 |
| CA-ANI-09 | dos comentarios A y B, y una respuesta RA dentro de A | se intenta insertar **directo en la base** una respuesta de B con padre RA | la base la rechaza (segunda barrera de RN-ANI-002) |
| CA-ANI-10 | una respuesta R1 con una respuesta S1 | se consulta la conversación | S1 no aparece en la lista de respuestas directas del comentario |
| CA-ANI-11 | en pantalla, un comentario con una respuesta R1 y una respuesta de nivel 2 S1 | se dibuja la conversación | R1 tiene el botón «Responder» y S1 no; S1 aparece dentro de R1 |

> CA-ANI-11 lo verifica el test de navegador `tests/frontend/interfaz.spec.js` (job `frontend`),
> porque el evaluador de PHP no ejecuta JavaScript.

## 6. Dudas abiertas

| ID | Duda | Estado |
|---|---|---|
| DA-ANI-01 | ¿Hace falta un tercer nivel? | No. Si se pide, se escribe otra spec. La estructura (ADR-005) admite subir el límite sin migrar los datos. |
