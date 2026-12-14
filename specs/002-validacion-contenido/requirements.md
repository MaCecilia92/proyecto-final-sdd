# Requisitos · 002 Validación y control del contenido

> **Fase 1 del método · Especificar (S3).** Define con precisión qué es un texto **vacío** y qué
> caracteres no se aceptan. Vale para comentarios, respuestas de nivel 1 y de nivel 2, y para el
> nombre del autor. Modifica la regla **RN-003** de la spec 001.

| Campo | Valor |
|---|---|
| Estado | Aprobada para implementar |
| Versión | 1.0 |
| Depende de | [`specs/001-conversacion`](../001-conversacion/requirements.md), [`specs/003-respuestas-anidadas`](../003-respuestas-anidadas/requirements.md) |
| Formato | Requisitos EARS · criterios Dado / Cuando / Entonces con ID y test |

## 1. Contexto: el hueco que encontramos

La spec 001 ya rechaza un texto vacío o hecho solo de espacios (RN-003, CA-COM-02). Pero «espacio»
quedó definido de forma implícita como lo que entiende `trim()` de PHP: espacio, tabulación y salto
de línea ASCII. Probamos la API con textos que **se ven vacíos** y estos se guardaban:

| Texto enviado | Qué es | Antes |
|---|---|---|
| `U+00A0 U+00A0` | Espacio duro (NBSP), el que pegan Word y muchas webs | **201: se guardaba** |
| `U+200B U+200B` | Espacio de ancho cero | **201: se guardaba** |
| `U+3000` | Espacio ideográfico | **201: se guardaba** |
| `U+FEFF` | BOM / espacio de ancho cero sin corte | **201: se guardaba** |
| `U+0007` | Carácter de control (campana) | **201: se guardaba** |
| `U+0301 U+0301` | Tildes sueltas, sin letra | **201: se guardaba** |

En la interfaz, cada uno de estos aparece como una tarjeta de comentario **en blanco**.

## 2. Alcance

**Dentro**
- F-VAL-001 · Rechazar textos que no tienen ningún carácter visible.
- F-VAL-002 · Rechazar caracteres de control.
- F-VAL-003 · Avisar en la interfaz antes de enviar, con la misma regla.

**Fuera**
- Filtro de malas palabras, spam o enlaces. Es moderación, no validación.
- Detectar texto «sin sentido» («asdf», «.....»): un texto visible es válido.
- Normalizar Unicode (NFC). Requiere la extensión `intl`, que XAMPP no trae activada por defecto.

## 3. Reglas de negocio

| ID | Regla |
|---|---|
| RN-VAL-001 | Un texto es **vacío** si, después de recortar, no tiene **ningún carácter visible**. Visible = letra, número, signo de puntuación o símbolo (los emojis son símbolos). **Reemplaza la noción de vacío de RN-003** (spec 001). |
| RN-VAL-002 | Al recortar los extremos se quitan **todos** los espacios Unicode y los caracteres invisibles de formato (espacio duro, de ancho cero, ideográfico, BOM, marcas de dirección), no solo los ASCII. |
| RN-VAL-003 | Un texto con **caracteres de control** se rechaza. Se permiten solo el salto de línea, el retorno de carro y la tabulación, que el usuario sí puede escribir. |
| RN-VAL-004 | Las reglas valen igual para el **autor** y el **contenido**, en comentarios y en respuestas de los dos niveles. Hay una sola implementación (D-05 de la spec 001). |
| RN-VAL-005 | Los caracteres invisibles **dentro** de un texto visible se conservan tal cual («ho‌la» es válido). La app no reescribe lo que escribió el usuario, salvo los extremos. |
| RN-VAL-006 | Un pedido rechazado **no guarda nada** (RN-008 de la spec 001). |

## 4. Requisitos (EARS)

### F-VAL-001 · Texto sin caracteres visibles

| ID | Tipo EARS | Requisito |
|---|---|---|
| RF-VAL-001 | No deseado | Si el contenido de un comentario o de una respuesta no tiene ningún carácter visible, el sistema deberá rechazarlo con el campo `contenido` y un mensaje que explique por qué, sin guardar nada. |
| RF-VAL-002 | No deseado | Si el nombre del autor no tiene ningún carácter visible, el sistema deberá rechazarlo con el campo `autor`, sin guardar nada. |
| RF-VAL-003 | Por evento | Cuando un texto tiene espacios o caracteres invisibles en los extremos, el sistema deberá guardarlo sin ellos. |
| RF-VAL-004 | Ubicuo | El sistema deberá aceptar como válido cualquier texto con al menos un carácter visible, incluidos los que son solo un emoji o solo signos. |

### F-VAL-002 · Caracteres de control

| ID | Tipo EARS | Requisito |
|---|---|---|
| RF-VAL-005 | No deseado | Si un texto tiene un carácter de control distinto de salto de línea, retorno de carro o tabulación, el sistema deberá rechazarlo indicando el campo, sin guardar nada. |

### F-VAL-003 · Aviso en la interfaz

| ID | Tipo EARS | Requisito |
|---|---|---|
| RF-VAL-006 | Por evento | Cuando el usuario intenta enviar un texto sin caracteres visibles, la interfaz deberá mostrar el aviso y marcar el campo **sin enviar el pedido**. |

## 5. Criterios de aceptación

| ID | Dado | Cuando | Entonces |
|---|---|---|---|
| CA-VAL-01 | cualquier conversación | se publica un comentario con contenido de espacios duros (NBSP) | 400 con `campo = contenido` y no se guarda nada |
| CA-VAL-02 | cualquier conversación | se publica un comentario con contenido de espacios de ancho cero y BOM | 400 con `campo = contenido` y no se guarda nada |
| CA-VAL-03 | cualquier conversación | se publica un comentario con contenido de espacio ideográfico mezclado con espacios y saltos de línea | 400 con `campo = contenido` |
| CA-VAL-04 | cualquier conversación | se publica un comentario con contenido de tildes sueltas (marcas combinantes sin letra) | 400 con `campo = contenido` |
| CA-VAL-05 | un comentario existente | se le responde con contenido de espacios duros | 400 con `campo = contenido` y no se guarda nada |
| CA-VAL-06 | una respuesta de nivel 1 | se le responde (nivel 2) con contenido de espacios de ancho cero | 400 con `campo = contenido` y no se guarda nada |
| CA-VAL-07 | cualquier conversación | se publica con autor de espacios duros y contenido válido | 400 con `campo = autor` |
| CA-VAL-08 | cualquier conversación | se publica «`NBSP` Hola `ZWSP`» | 201, y se guarda «Hola» |
| CA-VAL-09 | cualquier conversación | se publica «👍» y, aparte, «...» | los dos 201 |
| CA-VAL-10 | cualquier conversación | se publica «Hola`U+0007`» | 400 con `campo = contenido` y no se guarda nada |
| CA-VAL-11 | cualquier conversación | se publica «Línea 1`\n`Línea 2`\t`fin» | 201, y se guarda con el salto de línea y la tabulación |
| CA-VAL-12 | cualquier conversación | se publica «ho`ZWNJ`la» | 201, y se guarda igual, con el carácter invisible interno |
| CA-VAL-13 | cualquier conversación | se publican 1000 caracteres visibles rodeados de espacios duros | 201: los extremos se recortan **antes** de medir el largo |
| CA-VAL-14 | el formulario de comentario, o el de una respuesta | se intenta enviar un texto de espacios duros, de espacios de ancho cero o con un carácter de control | se muestra el aviso, se marca el campo y **no sale ningún pedido** al servidor |

> CA-VAL-14 lo verifica el test de navegador `tests/frontend/interfaz.spec.js` (job `frontend`),
> porque el evaluador de PHP no ejecuta JavaScript.

## 6. Dudas abiertas

| ID | Duda | Estado |
|---|---|---|
| DA-VAL-01 | ¿Hay que limitar los saltos de línea seguidos («Hola» + 400 líneas en blanco)? | Fuera de esta versión. Es visible y está dentro del largo máximo. |
| DA-VAL-02 | ¿Hay que normalizar a NFC? | Fuera: depende de `intl`. Hoy una «á» descompuesta cuenta 2 caracteres para el largo máximo. |
