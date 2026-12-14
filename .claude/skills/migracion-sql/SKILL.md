---
name: migracion-sql
description: Cambiar el esquema de la base de la App de Comentarios (agregar o modificar una tabla, columna, índice o restricción). Usalo cuando una tarea requiere tocar sql/schema.sql. No lo uses para consultas de lectura, para cambiar datos ni para depurar un error de PHP.
---

# Migración SQL

## Cuándo sí / cuándo no
- **Sí:** una spec aprobada pide un dato que hoy no existe en la base, o una restricción nueva (D-09).
- **No:** para «arreglar» un test cambiando la base, ni para borrar datos. Eso lo decide una persona.

## Pasos
1. Identificá el requisito (RF/RN) y la decisión (D-xx) que piden el cambio. Si no hay decisión,
   proponé una en `design.md` y esperá la aprobación.
2. Leé el esquema real por MCP **de solo lectura** (`docs/plan-conexion-mcp.md`) y anotá
   diferencias con `sql/schema.sql` antes de tocar nada.
3. Escribí la migración en `sql/migraciones/AAAAMMDD_descripcion.sql`, idempotente (`IF NOT EXISTS`
   o comprobación previa). Nunca `DROP` de una tabla con datos.
4. Actualizá `sql/schema.sql` para que una instalación nueva quede igual que una migrada.
5. **Probala en una base descartable**: `DB_NAME=app_comentarios_test php tests/run.php`. Una
   sentencia que parece correcta puede no hacer nada (lección de la S10).
6. Actualizá la tabla de módulos de `design.md` si cambió y la matriz de trazabilidad.

## Ejemplo real
La clave foránea `fk_respuesta_comentario` (ADR-001) se agregó así: decisión D-01 → `schema.sql` →
CA-RES-04 verifica que responder a un comentario inexistente da 404 sin guardar.
