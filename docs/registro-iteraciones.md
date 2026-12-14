# Registro de iteraciones (S6)

> Criterio y evaluador escritos **antes** de implementar. Tope: 5 iteraciones por criterio.
> Terminado = `php tests/run.php` en PASA **y** `php tests/auditoria_trazabilidad.php` en PASA.

## Entrega 1 · F-COM-001 + F-RES-001 + F-CON-001 · 2026-12-14

| # | Qué se hizo | Evaluador | Auditoría | Nota |
|---|---|---|---|---|
| 0 | Andamiaje: módulos de `design.md` §3 vacíos; `conversacion.php` responde 501. | **FALLA 21/21** | — | Esperado: confirma que los tests fallan donde no hay código. |
| 1 | Lógica de `validacion.php`, `acceso_datos.php`, publicación, consulta y punto de entrada. | **PASA 21/21** | — | Pasó en la primera iteración: hubo que comprobar que el evaluador no era débil (ver abajo). |
| 2 | Se agregó la auditoría de trazabilidad. | PASA | **FALLA** (1) | Falso positivo: el control D-06 detectaba `empty()` dentro de un *comentario* de `validacion.php`. |
| 3 | La auditoría ignora los comentarios de PHP (`token_get_all`). | PASA | **PASA** | Cambio en `tests/`, hecho y revisado por una persona, no por el agente. |

### ¿El evaluador detecta errores reales? (prueba de mutación)

Como pasó en la primera iteración, se reintrodujeron a propósito los bugs de la versión base, de a
uno, y se volvió a correr el evaluador. Cada mutación se revirtió después.

| Mutación | Origen | Criterios que fallaron |
|---|---|---|
| `strlen` en vez de `mb_strlen` | Diagnóstico #3 | CA-COM-05 |
| `empty()` antes de recortar | Diagnóstico #1 y #2 | CA-COM-02, CA-COM-08, CA-RES-05 |
| No comprobar que el comentario exista | RF-RES-002 | CA-RES-04 |
| Respuestas en orden inverso | RN-007 | CA-RES-02 |
| Aceptar DELETE | ADR-003 | CA-API-01 |

| Infracción plantada | Control de la auditoría que la detectó |
|---|---|
| `x.innerHTML = comentario.autor` en `js/` | 4 · ADR-002 |
| SQL en un archivo de `api/` distinto de `acceso_datos.php` | 5 · D-07 |
| Un criterio sin test y un test sin criterio | 1 |

### Prueba de la interfaz en un navegador
Con Chromium sin pantalla (Playwright): se publicaron dos comentarios, uno con
`<img src=x onerror=alert(1)>`, y dos respuestas a otro comentario.
- El HTML se mostró como texto: 0 elementos `<img>` creados, ningún diálogo abierto.
- Las respuestas aparecieron dentro de su comentario y en orden (R1, R2).
- El formulario vacío mostró «El nombre es obligatorio.».
- La CSP de `index.html` bloqueó el `eval` de la herramienta de pruebas: hubo que usar esperas
  sin evaluar código. Confirma que la política está activa.
- Sin errores en la consola.

## Entrega 2 · Spec 003 Respuestas anidadas (segundo nivel) · 2026-12-14

| # | Qué se hizo | Evaluador | Auditoría | Nota |
|---|---|---|---|---|
| 0 | Spec 003, ADR-005, migración, `schema.sql` y `tests/casos_anidadas.php`, **sin tocar `api/`**. | **FALLA 8/31** | FALLA (falta trazabilidad 003) | Esperado. Los 21 de la entrega 1 siguen en PASA: el cambio de esquema no rompió nada. CA-ANI-07 y CA-ANI-09 ya pasan: los cubren la validación existente y la nueva clave foránea. |
| 1 | `validacion.php`, `acceso_datos.php`, `publicacion_respuesta.php`, `consulta_conversacion.php`. | **PASA 31/31** | FALLA (falta trazabilidad 003) | — |
| 2 | `specs/003-…/trazabilidad.md`; la auditoría ahora recorre todas las specs. | PASA | **PASA** | 2 specs · 31 criterios · 17 requisitos. |
| 3 | `tests/verificar_migraciones.sh` + paso nuevo en el gate. | PASA | PASA | Migración: PASA. |
| 4 | La limpieza entre casos desactiva las claves foráneas (solo en la base `_test`). | PASA | PASA | Lo mostró la prueba de mutación (abajo). Cambio en `tests/` hecho y revisado por una persona. |

### Prueba de mutación (entrega 2)

| Mutación | Criterios que fallaron |
|---|---|
| Sin control de profundidad (se puede crear un nivel 3) | CA-ANI-03. **Antes del paso 4** fallaban además los 28 casos siguientes, porque la limpieza no podía borrar el nivel 3. Se detectaba el bug, pero el informe quedaba lleno de ruido. |
| No comparar el comentario del padre | CA-ANI-05 (la clave foránea igual frena el guardado: el código devuelve 500 en vez de 404) |
| Mostrar el nivel 2 como nivel 1 | CA-ANI-10 |
| `schema.sql` sin la clave foránea nueva | `verificar_migraciones.sh`: «la base migrada no quedó igual a sql/schema.sql» |

### Migración sobre una base real de la entrega 1
La base de desarrollo, creada con el esquema anterior, se actualizó con
`sql/migraciones/20261214_003_respuestas_anidadas.sql`, sin reinstalar. La migración corrió dos
veces sin error y las respuestas existentes quedaron como nivel 1.

### Prueba de la interfaz en un navegador (RF-ANI-007)
Comentario → respuesta de Juan → dos respuestas a Juan (Ana, y Leo con `<b>Gracias!</b>`):
- Las dos respuestas de nivel 2 quedaron **dentro** de la de Juan, en orden; el comentario tiene una
  sola respuesta directa.
- **0 botones «Responder»** dentro del nivel 2 (RF-ANI-007).
- `<b>` mostrado como texto: 0 elementos creados. Sin errores en la consola.

## Entrega 3 · Spec 002 Validación y control del contenido · 2026-12-14

**Cómo empezó:** antes de escribir la spec se probó la API con textos que *se ven* vacíos. Los vacíos
ASCII ya se rechazaban, pero se guardaban (201) textos hechos de espacio duro, espacio de ancho cero,
espacio ideográfico, BOM, un carácter de control y tildes sueltas. Esa tabla es la sección 1 de la
spec 002.

| # | Qué se hizo | Evaluador | Auditoría | Nota |
|---|---|---|---|---|
| 0 | Spec 002, ADR-006, `tests/casos_validacion.php` y control 6b de la auditoría, **sin tocar `api/`**. | **FALLA 10/44** | FALLA (falta trazabilidad; `trim()` en `validacion.php`) | Esperado. Ya pasaban CA-VAL-09, 11 y 12: son los que comprueban que la regla nueva **no rechace de más** (emoji, saltos internos, invisible en el medio). |
| 1 | `recortar_texto()`, `tiene_caracter_visible()`, `tiene_control_no_permitido()` en `validacion.php`. | **PASA 44/44** | FALLA | Quedaba un `trim()` usado solo para elegir el mensaje (D-21). La auditoría lo marcó. |
| 2 | Ese `trim()` se reemplazó por una comprobación explícita de espacios ASCII. | PASA | FALLA (falta trazabilidad 002) | — |
| 3 | `specs/002-…/trazabilidad.md`. | PASA | **FALLA** (1) | Falso positivo: la auditoría exigía trazar en la 002 el CA-COM-02, que la spec 002 solo **menciona**. |
| 4 | La auditoría cuenta solo los IDs que cada spec **define** en sus tablas. | PASA | **PASA** | 3 specs · 44 criterios · 23 requisitos. Se comprobó que sigue detectando un criterio sin trazar. Cambio en `tests/` revisado por una persona. |

Al ser una regla centralizada (D-05), **un solo cambio** en `validacion.php` cubrió comentarios,
respuestas de nivel 1 y de nivel 2, y el nombre del autor.

### Prueba de mutación (entrega 3)

| Mutación | Lo detectó |
|---|---|
| Volver a `trim()` (como en la entrega 1) | CA-VAL-08, CA-VAL-13 y el control 6b de la auditoría |
| Vacío = cadena vacía, sin comprobar caracteres visibles | CA-VAL-04 (tildes sueltas) |
| No rechazar caracteres de control | CA-VAL-10 |
| Visible = solo letras y números (sin signos ni símbolos) | CA-VAL-09 (rechazaba «👍» y «...») |

La regla de JavaScript (D-22) se probó en Node con los mismos 12 casos que la de PHP, y dio el mismo
resultado en todos.

### Prueba de la interfaz en un navegador (RF-VAL-006)
Se interceptaron los pedidos de red mientras se intentaba publicar:

| Intento | Pedidos enviados | Campo marcado | Aviso |
|---|---|---|---|
| Contenido de espacios duros | 0 | contenido | «El texto no puede tener solo espacios o caracteres invisibles.» |
| Contenido de espacio de ancho cero + BOM | 0 | contenido | ídem |
| Autor de espacios duros | 0 | autor | «El nombre no puede tener solo espacios o caracteres invisibles.» |
| Texto con carácter de control | 0 | contenido | «El texto tiene caracteres no permitidos.» |
| Respuesta de nivel 2 de espacios de ancho cero | 0 | contenido | ídem al primero |
| «␣¡Esto sí se publica!␣» con invisibles en los extremos | 1 | — | Publicado como «¡Esto sí se publica!» |

Sin errores en la consola.

## Separación por capa · CI y agentes front/back · 2026-12-14

**Por qué:** el gate era un solo job, y tres criterios que solo se cumplen en el navegador
(RF-ANI-007, RF-VAL-006 y la parte de interfaz de RF-CON-002) se probaban **a mano**. Si alguien
los rompía, el CI seguía en verde. Además, el paso 4 del método pide reglas por carpeta, y las del
front estaban mezcladas en el `AGENTS.md` de la raíz.

| # | Qué se hizo | Resultado | Nota |
|---|---|---|---|
| 1 | `js/AGENTS.md`; agentes `.claude/agents/backend.md` y `frontend.md`; `plan-orquestacion.md` repartido por capa. | — | El plan marca lo que los dos agentes comparten aunque no compartan archivos: el contrato de la API y la regla de validación. |
| 2 | CA-ANI-11 y CA-VAL-14 en las specs; `tests/frontend/` con Playwright y la API simulada (ADR-007). | **FALLA 2/9** | Problema del test, no de la app: la etiqueta «Respuesta» también coincidía con la lista «Respuestas a Juan». |
| 3 | Búsqueda por etiqueta exacta. | **PASA 9/9** | — |
| 4 | La auditoría cuenta los IDs de `tests/frontend/*.spec.js`. | PASA | 46 criterios con test. Se comprobó que detecta un criterio del front sin test. |
| 5 | `gate.yml` con tres jobs: `backend`, `frontend` e `integracion`. | — | Ver el resultado del CI en el PR. |

### Prueba de mutación del front

| Mutación en `js/conversacion.js` | Lo detectó |
|---|---|
| Botón «Responder» también en el nivel 2 | CA-ANI-11 |
| Sin validación en el cliente | CA-VAL-14 (los 5 casos inválidos) |
| `innerHTML` en vez de `textContent` | CA-CON-02 (test de navegador) y control 4 de la auditoría |
