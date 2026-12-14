# Matriz de trazabilidad · 001 Conversación

> **Fase 6 del método · Registrar y entregar con trazabilidad (S12).** Cada fila conecta requisito
> → criterio → test → código → decisión. `tests/auditoria_trazabilidad.php` comprueba en el gate
> que ningún requisito ni criterio quede fuera de esta tabla.

| Requisito | Criterios | Test | Código | Decisión |
|---|---|---|---|---|
| RF-COM-001 | CA-COM-01, CA-COM-05, CA-COM-07, CA-COM-08 | `tests/casos_comentario.php` | `api/publicacion_comentario.php`, `api/acceso_datos.php` | D-04, D-07 |
| RF-COM-002 | CA-COM-02, CA-COM-03 | `tests/casos_comentario.php` | `api/validacion.php` | D-05, D-06 |
| RF-COM-003 | CA-COM-04, CA-COM-06 | `tests/casos_comentario.php` | `api/validacion.php`, `sql/schema.sql` | D-06, D-09 |
| RF-RES-001 | CA-RES-01, CA-RES-02, CA-RES-03 | `tests/casos_respuesta.php` | `api/publicacion_respuesta.php`, `sql/schema.sql` | D-01, ADR-001 |
| RF-RES-002 | CA-RES-04 | `tests/casos_respuesta.php` | `api/publicacion_respuesta.php`, FK `fk_respuesta_comentario` | D-01, D-09 |
| RF-RES-003 | CA-RES-05, CA-RES-06, CA-RES-07 | `tests/casos_respuesta.php` | `api/validacion.php` | D-05, D-06 |
| RF-CON-001 | CA-CON-01, CA-CON-03 | `tests/casos_conversacion.php` | `api/consulta_conversacion.php`, `api/acceso_datos.php` | D-08 |
| RF-CON-002 | CA-CON-02 | `tests/casos_conversacion.php` (API) + `tests/frontend/interfaz.spec.js` (interfaz) + auditoría (control 4) | `js/conversacion.js` | D-02, ADR-002 |
| RF-API-001 | CA-API-01 | `tests/casos_conversacion.php` | `api/conversacion.php` | D-03, ADR-003 |
| RF-API-002 | CA-API-02, CA-API-03 | `tests/casos_conversacion.php` | `api/conversacion.php` | D-04 |

## Reglas de negocio → dónde se cumplen

| Regla | Aplicación | Segunda barrera |
|---|---|---|
| RN-001, RN-002 | `validacion.php` (`LARGO_MAXIMO_*`) | `VARCHAR(100)` / `VARCHAR(1000)` |
| RN-003 | `validacion.php` (`trim` antes de validar) | `CHECK (CHAR_LENGTH(TRIM(…)) > 0)` |
| RN-004 | `mb_strlen(…, 'UTF-8')` | `VARCHAR` cuenta caracteres en utf8mb4 |
| RN-005 | `publicacion_respuesta.php` comprueba que exista | Clave foránea a `comentario` |
| RN-006 | `textContent` en `js/conversacion.js` | CSP `script-src 'self'` en `index.html` |
| RN-007 | `ORDER BY` en `acceso_datos.php` | — |
| RN-008 | Se valida todo antes de insertar | `CHECK` + clave foránea |
