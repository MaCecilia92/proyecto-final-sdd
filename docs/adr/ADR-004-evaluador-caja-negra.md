# ADR-004 · El evaluador es de caja negra y el agente no lo toca

- **Estado:** Aceptada · 2026-12-14
- **Origen:** Bucle del agente (S6), gates (S11) · Decisión D-11

## Contexto
El agente no puede decidir solo si terminó. Hace falta un evaluador escrito **antes** de
implementar, que falle donde todavía no hay código, y que corra igual en la máquina del estudiante y
en CI.

## Alternativas
1. **Evaluador en PHP puro que levanta la API con `php -S` y le habla por HTTP contra una base
   descartable.**
2. Tests unitarios con dobles de la base.
3. PHPUnit (agrega Composer y una dependencia, contra la restricción del curso).

## Decisión
Opción 1. Cada test tiene el ID del criterio que verifica (`CA-…`). El evaluador borra y recrea la
base de pruebas desde `sql/schema.sql` en cada corrida, así que también detecta errores del
esquema.

## Consecuencias
- (+) Verifica lo que ve el usuario: códigos HTTP, JSON y lo que queda guardado.
- (+) Sin dependencias: alcanza con PHP y MySQL.
- (+) `.claude/settings.json` niega al agente editar `tests/`, y el gate de CI lo corre en cada push.
- (−) Necesita una base MySQL/MariaDB disponible. En CI la da un contenedor de servicio.
