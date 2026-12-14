-- Usuario de SOLO LECTURA para que el agente lea el esquema real por MCP (S7).
-- Lo ejecuta una persona, no el agente. Cambiá la contraseña antes de usarlo
-- y guardala en la variable de entorno MCP_LECTURA_PASS (nunca en el repo).

CREATE USER IF NOT EXISTS 'mcp_lectura'@'localhost' IDENTIFIED BY 'cambiar-esta-clave';
CREATE USER IF NOT EXISTS 'mcp_lectura'@'127.0.0.1' IDENTIFIED BY 'cambiar-esta-clave';

GRANT SELECT ON app_comentarios_sdd.* TO 'mcp_lectura'@'localhost';
GRANT SELECT ON app_comentarios_sdd.* TO 'mcp_lectura'@'127.0.0.1';

FLUSH PRIVILEGES;

-- Comprobación: con este usuario, esto tiene que FALLAR por permisos.
--   INSERT INTO app_comentarios_sdd.comentario (autor, contenido) VALUES ('x', 'x');
