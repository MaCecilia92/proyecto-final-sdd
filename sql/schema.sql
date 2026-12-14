-- Esquema de la App de Comentarios · spec 001-conversacion
-- Decisiones: D-01 / ADR-001 (tabla respuesta), D-09 (CHECK y claves foráneas como 2.ª barrera),
--             D-12 / ADR-005 (segundo nivel de respuestas, spec 003).
-- Una base creada con la versión anterior se actualiza con sql/migraciones/ (no reinstalar).
-- Crea las tablas vacías. La base la elige quien ejecuta el script:
--   XAMPP:  CREATE DATABASE app_comentarios_sdd CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
--           USE app_comentarios_sdd;  y después este archivo.
--   Tests:  tests/run.php crea app_comentarios_test y ejecuta este archivo.

CREATE TABLE IF NOT EXISTS comentario (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    autor      VARCHAR(100)  NOT NULL,                                -- RN-001
    contenido  VARCHAR(1000) NOT NULL,                                -- RN-002
    creado_en  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_comentario_creado (creado_en, id),                      -- RN-007
    CONSTRAINT chk_comentario_autor     CHECK (CHAR_LENGTH(TRIM(autor)) > 0),
    CONSTRAINT chk_comentario_contenido CHECK (CHAR_LENGTH(TRIM(contenido)) > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS respuesta (
    id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    comentario_id       INT UNSIGNED NOT NULL,
    respuesta_padre_id  INT UNSIGNED NULL,                            -- spec 003: NULL = nivel 1
    autor               VARCHAR(100)  NOT NULL,
    contenido           VARCHAR(1000) NOT NULL,
    creado_en           DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_respuesta_hilo (comentario_id, creado_en, id),          -- RN-007
    UNIQUE KEY uq_respuesta_comentario_id (comentario_id, id),        -- D-12
    CONSTRAINT fk_respuesta_comentario FOREIGN KEY (comentario_id)
        REFERENCES comentario (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    -- D-12 / ADR-005: el padre existe y es del mismo comentario (RN-ANI-002)
    CONSTRAINT fk_respuesta_padre FOREIGN KEY (comentario_id, respuesta_padre_id)
        REFERENCES respuesta (comentario_id, id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT chk_respuesta_autor     CHECK (CHAR_LENGTH(TRIM(autor)) > 0),
    CONSTRAINT chk_respuesta_contenido CHECK (CHAR_LENGTH(TRIM(contenido)) > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
