# api/AGENTS.md · Reglas de la capa de aplicación

Complementa al `AGENTS.md` de la raíz. Vale solo para archivos dentro de `api/`.

- `conversacion.php` solo traduce HTTP ↔ funciones: método, JSON, `accion`, código de estado. No
  valida campos ni tiene SQL. *(origen: D-04)*
- Cada función de publicación devuelve un arreglo `['estado' => int, 'cuerpo' => array]`; no hace
  `echo` ni `header`. *(origen: design.md §3, para poder probarla)*
- Los errores tienen la forma de `design.md` §4 (`codigo`, `campo`, `mensaje`). No inventes códigos
  nuevos sin agregarlos a esa tabla. *(origen: design.md §4)*
- Las funciones de `validacion.php` son puras: reciben valores, devuelven el valor normalizado o
  un error. No tocan la base. *(origen: D-05)*
- Una respuesta solo se guarda después de comprobar que existe el comentario, y la clave foránea
  es la segunda barrera. *(origen: RF-RES-002, D-09)*
- Una respuesta de nivel 2 solo se guarda si su padre existe, es del mismo comentario y es de
  nivel 1. La base garantiza lo primero y lo segundo (clave foránea compuesta); **la profundidad
  la garantiza solo el código**, así que no la quites ni la muevas sin un ADR.
  *(origen: ADR-005, RF-ANI-002, CA-ANI-03)*
- Ante una excepción de PDO: `error_log` con el detalle y `500 ERROR_INTERNO` al cliente.
  *(origen: design.md §4)*
