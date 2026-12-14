# ADR-003 · No hay borrado hasta que exista autenticación

- **Estado:** Aceptada · 2026-12-14
- **Origen:** Diagnóstico #4, alcance de `requirements.md` · Decisión D-03

## Contexto
La base tenía `DELETE api/comments.php?id=N` sin ningún control y con CORS abierto: cualquiera podía
borrar cualquier comentario, incluso desde otro sitio. La regla «un usuario solo borra lo suyo»
necesita saber quién es el usuario, y la app no tiene cuentas.

## Alternativas
1. **Quitar el borrado en esta versión.**
2. Mantener el DELETE de la base.
3. Permitir borrar si el nombre de autor coincide (cualquiera puede escribir cualquier nombre).

## Decisión
Opción 1. La API responde 405 a DELETE (CA-API-01). El borrado se especifica cuando haya
autenticación, con su propio requisito EARS sobre la autoría (duda DA-02).

## Consecuencias
- (+) Se cierra una vulnerabilidad real de la base.
- (+) La regla de autoría no queda a medio hacer, con una apariencia de seguridad que no existe.
- (−) Un comentario publicado por error no se puede quitar desde la app. Por ahora lo hace un
  administrador en la base (acción de nivel «humano decide» en `docs/memoria-hitl.md`).
