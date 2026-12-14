# Diseño · 002 Validación y control del contenido

> **Fase 2 del método · Diseñar (S4).** Se apoya en la spec 001: la validación ya está centralizada
> en `api/validacion.php` (D-05), así que el cambio se hace **en un solo lugar** y alcanza a
> comentarios, respuestas y respuestas de nivel 2.

## 1. Decisiones

| ID | Decisión | Alternativas descartadas | Origen | ADR |
|---|---|---|---|---|
| D-18 | «Visible» = tiene al menos un carácter de las categorías Unicode **L** (letras), **N** (números), **P** (puntuación) o **S** (símbolos, incluidos los emojis). Se comprueba con la expresión regular `/[\p{L}\p{N}\p{P}\p{S}]/u`. | Lista negra de caracteres invisibles (siempre falta uno); exigir al menos una letra (rechaza «👍» y «2026»). | RN-VAL-001, RF-VAL-004 | [ADR-006](../../docs/adr/ADR-006-texto-visible-unicode.md) |
| D-19 | El recorte de extremos quita espacios Unicode (`\p{Z}`), espacios ASCII (`\s`) y caracteres invisibles de formato (`\p{Cf}`). Se reemplaza el `trim()` de PHP por una función propia. | `trim()` con una lista de caracteres extra (no cubre `\p{Cf}` completo). | RN-VAL-002, RF-VAL-003 | ADR-006 |
| D-20 | Un carácter de control (`\p{Cc}`) que no sea `\n`, `\r` ni `\t` **rechaza** el texto. No se borra en silencio. | Quitarlo sin avisar: cambia lo que escribió el usuario y oculta pedidos armados a mano. | RN-VAL-003, RF-VAL-005 | ADR-006 |
| D-21 | Los mensajes de error distinguen «está vacío» de «solo tiene espacios o caracteres invisibles», para que el usuario entienda por qué se rechaza algo que «parece tener algo». | Un único mensaje «es obligatorio». | RF-VAL-001 | — |
| D-22 | La interfaz usa **la misma regla** con expresiones regulares Unicode de JavaScript (flag `u`) y no envía el pedido si falla. El servidor sigue siendo la autoridad. | Validar solo en el servidor (el usuario espera la respuesta para enterarse). | RF-VAL-006 | — |
| D-23 | La base **no** suma un `CHECK` con `REGEXP` para esta regla: las clases `\p{…}` se comportan distinto en MySQL 8 (ICU) y en MariaDB (PCRE). La segunda barrera sigue siendo el `CHECK (CHAR_LENGTH(TRIM(…)) > 0)` de D-09. | `CHECK (contenido REGEXP '[[:alnum:]]')`: rechaza emojis y signos. | Portabilidad (design 001 §1) | ADR-006 |

## 2. Módulos que cambian

| Módulo | Cambio | Decisiones |
|---|---|---|
| `api/validacion.php` | `recortar_texto()`, `tiene_caracter_visible()`, `tiene_control_no_permitido()`; `validar_texto()` las usa. | D-18 a D-21 |
| `js/conversacion.js` | `validarCampos()` aplica la misma regla. | D-22 |
| `AGENTS.md` | La regla «recortar con `trim`» pasa a «recortar con `recortar_texto()`». | D-19 |

No cambian la base, la API ni los demás módulos: los tres puntos de publicación ya llaman a
`validar_autor()` y `validar_contenido()`.

## 3. Mensajes

| Caso | Campo | Mensaje |
|---|---|---|
| Vacío o solo espacios ASCII | autor / contenido | «El nombre es obligatorio.» / «El texto es obligatorio.» (sin cambios) |
| Solo caracteres invisibles o espacios especiales | autor / contenido | «El nombre no puede tener solo espacios o caracteres invisibles.» / «El texto no puede tener solo espacios o caracteres invisibles.» |
| Carácter de control | autor / contenido | «El nombre tiene caracteres no permitidos.» / «El texto tiene caracteres no permitidos.» |
