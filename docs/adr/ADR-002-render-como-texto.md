# ADR-002 · La interfaz muestra el texto de usuario con `textContent`

- **Estado:** Aceptada · 2026-12-14
- **Origen:** RN-006, RF-CON-002 · Decisión D-02 · Diagnóstico #5

## Contexto
La base armaba el HTML con plantillas y `innerHTML`, escapando cada campo con `escapeHtml`. Funciona
mientras nadie se olvide de escapar un campo nuevo, por ejemplo el autor de una respuesta.

## Alternativas
1. **Crear los nodos con `document.createElement` y asignar `textContent`.**
2. Plantillas con `innerHTML` + `escapeHtml` (la base).
3. Sanitizar el HTML en el servidor antes de guardarlo.

## Decisión
Opción 1. El navegador nunca interpreta como HTML un texto asignado con `textContent`, así que no
hay un paso que se pueda olvidar. El servidor guarda y devuelve el texto tal cual (CA-CON-02):
escapar al guardar rompería el texto original y no protege otros clientes.

## Consecuencias
- (+) Se elimina la clase de error, no solo un caso.
- (+) Es fácil de auditar: `AGENTS.md` prohíbe `innerHTML` con datos, y el gate busca `innerHTML`
  en `js/` (`tests/auditoria_trazabilidad.php`).
- (−) El código de la interfaz es un poco más largo que una plantilla.
