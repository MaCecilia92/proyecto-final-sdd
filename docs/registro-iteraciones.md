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
