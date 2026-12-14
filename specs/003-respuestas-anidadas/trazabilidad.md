# Matriz de trazabilidad · 003 Respuestas anidadas

> **Fase 6 del método · Trazabilidad (S12).** `tests/auditoria_trazabilidad.php` comprueba que cada
> requisito y criterio de esta spec aparezca acá y que cada criterio tenga su test.

| Requisito | Criterios | Test | Código | Decisión |
|---|---|---|---|---|
| RF-ANI-001 | CA-ANI-01 | `tests/casos_anidadas.php` | `api/publicacion_respuesta.php`, `api/acceso_datos.php` (`bd_insertar_respuesta`) | D-12, D-13, ADR-005 |
| RF-ANI-002 | CA-ANI-03 | `tests/casos_anidadas.php` | `api/publicacion_respuesta.php` (`NIVEL_MAXIMO_RESPUESTAS`) | D-14, ADR-005 |
| RF-ANI-003 | CA-ANI-04, CA-ANI-05, CA-ANI-09 | `tests/casos_anidadas.php` | `api/publicacion_respuesta.php`, FK `fk_respuesta_padre` | D-12, D-15 |
| RF-ANI-004 | CA-ANI-06 | `tests/casos_anidadas.php` | `api/validacion.php` (`validar_respuesta_padre_id`) | D-05 |
| RF-ANI-005 | CA-ANI-08 (+ todos los CA-RES de la spec 001) | `tests/casos_anidadas.php`, `tests/casos_respuesta.php` | `api/publicacion_respuesta.php` | D-13 |
| RF-ANI-006 | CA-ANI-02, CA-ANI-10 | `tests/casos_anidadas.php` | `api/consulta_conversacion.php`, `api/acceso_datos.php` | D-17 |
| RF-ANI-007 | Prueba de navegador (`docs/registro-iteraciones.md`) | — (el evaluador no ejecuta JS) | `js/conversacion.js` (`dibujarRespuesta`) | ADR-002 |

Las reglas de texto del nivel 2 (RN-ANI-003) se verifican con **CA-ANI-07** y usan la misma
`api/validacion.php` que la spec 001.

## Reglas de negocio → dónde se cumplen

| Regla | Aplicación | Segunda barrera |
|---|---|---|
| RN-ANI-001 | `publicacion_respuesta.php`: el padre debe tener `respuesta_padre_id` nulo | — (ADR-005: solo código; la cubre CA-ANI-03 en el gate) |
| RN-ANI-002 | `publicacion_respuesta.php` compara `comentario_id` | FK compuesta `fk_respuesta_padre` (CA-ANI-09) |
| RN-ANI-003 | `validacion.php` | `CHECK` y `VARCHAR` de `schema.sql` |
| RN-ANI-004 | `ORDER BY … creado_en, id` + armado en `consulta_conversacion.php` | — |
| RN-ANI-005 | Se valida todo antes de insertar | FK compuesta |

## Migración
| Archivo | Verificación |
|---|---|
| `sql/migraciones/20261214_003_respuestas_anidadas.sql` | Aplicada sobre una base con el esquema de la entrega 1 y con datos, dos veces seguidas (idempotente). Ver `docs/registro-iteraciones.md`. |
