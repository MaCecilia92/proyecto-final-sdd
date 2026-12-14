-- Migración · spec 003 Respuestas anidadas · D-12, D-16, ADR-005
-- Para bases creadas con la versión anterior de sql/schema.sql (un solo nivel).
-- Solo AGREGA: las respuestas existentes quedan como nivel 1, sin cambios.
-- Idempotente: se puede ejecutar más de una vez sin error.
-- Ejecutar sobre la base elegida, por ejemplo:  USE app_comentarios_sdd;  y después este archivo.

-- 1. Columna respuesta_padre_id (nula = nivel 1)
SET @falta := (SELECT COUNT(*) = 0 FROM information_schema.COLUMNS
               WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'respuesta' AND COLUMN_NAME = 'respuesta_padre_id');
SET @sql := IF(@falta,
    'ALTER TABLE respuesta ADD COLUMN respuesta_padre_id INT UNSIGNED NULL AFTER comentario_id',
    'DO 0');
PREPARE paso FROM @sql; EXECUTE paso; DEALLOCATE PREPARE paso;

-- 2. Índice único (comentario_id, id): lo necesita la clave foránea compuesta
SET @falta := (SELECT COUNT(*) = 0 FROM information_schema.STATISTICS
               WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'respuesta' AND INDEX_NAME = 'uq_respuesta_comentario_id');
SET @sql := IF(@falta,
    'ALTER TABLE respuesta ADD UNIQUE KEY uq_respuesta_comentario_id (comentario_id, id)',
    'DO 0');
PREPARE paso FROM @sql; EXECUTE paso; DEALLOCATE PREPARE paso;

-- 3. Clave foránea: el padre existe y es del MISMO comentario (RN-ANI-002)
SET @falta := (SELECT COUNT(*) = 0 FROM information_schema.TABLE_CONSTRAINTS
               WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'respuesta' AND CONSTRAINT_NAME = 'fk_respuesta_padre');
SET @sql := IF(@falta,
    'ALTER TABLE respuesta ADD CONSTRAINT fk_respuesta_padre FOREIGN KEY (comentario_id, respuesta_padre_id) REFERENCES respuesta (comentario_id, id) ON DELETE RESTRICT ON UPDATE RESTRICT',
    'DO 0');
PREPARE paso FROM @sql; EXECUTE paso; DEALLOCATE PREPARE paso;
