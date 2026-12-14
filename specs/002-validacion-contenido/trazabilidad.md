# Matriz de trazabilidad · 002 Validación y control del contenido

> **Fase 6 del método · Trazabilidad (S12).** `tests/auditoria_trazabilidad.php` comprueba que cada
> requisito y criterio de esta spec aparezca acá y que cada criterio tenga su test. El control 6b
> comprueba además que `validacion.php` no vuelva a usar `trim()`.

| Requisito | Criterios | Test | Código | Decisión |
|---|---|---|---|---|
| RF-VAL-001 | CA-VAL-01, CA-VAL-02, CA-VAL-03, CA-VAL-04, CA-VAL-05, CA-VAL-06 | `tests/casos_validacion.php` | `api/validacion.php` (`tiene_caracter_visible`) | D-18, D-21, ADR-006 |
| RF-VAL-002 | CA-VAL-07 | `tests/casos_validacion.php` | `api/validacion.php` (`validar_autor`) | D-18 |
| RF-VAL-003 | CA-VAL-08, CA-VAL-13 | `tests/casos_validacion.php` | `api/validacion.php` (`recortar_texto`) | D-19 |
| RF-VAL-004 | CA-VAL-09, CA-VAL-11, CA-VAL-12 | `tests/casos_validacion.php` | `api/validacion.php` | D-18 |
| RF-VAL-005 | CA-VAL-10 | `tests/casos_validacion.php` | `api/validacion.php` (`tiene_control_no_permitido`) | D-20 |
| RF-VAL-006 | Prueba de navegador (`docs/registro-iteraciones.md`) | — (el evaluador no ejecuta JS) | `js/conversacion.js` (`validarTexto`) | D-22 |

## Reglas de negocio → dónde se cumplen

| Regla | Aplicación | Segunda barrera |
|---|---|---|
| RN-VAL-001 | `tiene_caracter_visible()` | `CHECK (CHAR_LENGTH(TRIM(…)) > 0)`: solo espacios ASCII (D-23) |
| RN-VAL-002 | `recortar_texto()` | — |
| RN-VAL-003 | `tiene_control_no_permitido()` | — |
| RN-VAL-004 | Un solo `validar_texto()` para autor y contenido, que usan comentario, respuesta y nivel 2 | — |
| RN-VAL-005 | El recorte solo toca los extremos (CA-VAL-12) | — |
| RN-VAL-006 | Se valida todo antes de insertar | `CHECK` de D-09 |
