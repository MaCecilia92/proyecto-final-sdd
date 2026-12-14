<?php
// Único lugar con SQL (D-07). Siempre consultas preparadas.

declare(strict_types=1);

require_once __DIR__ . '/../config.php';

function bd_conexion(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(
            sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME),
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
    }
    return $pdo;
}

function bd_insertar_comentario(string $autor, string $contenido): int
{
    $sql = 'INSERT INTO comentario (autor, contenido) VALUES (:autor, :contenido)';
    $st = bd_conexion()->prepare($sql);
    $st->execute([':autor' => $autor, ':contenido' => $contenido]);
    return (int) bd_conexion()->lastInsertId();
}

function bd_existe_comentario(int $id): bool
{
    $st = bd_conexion()->prepare('SELECT 1 FROM comentario WHERE id = :id');
    $st->execute([':id' => $id]);
    return $st->fetchColumn() !== false;
}

/** Spec 003: $respuesta_padre_id null = nivel 1. */
function bd_insertar_respuesta(int $comentario_id, ?int $respuesta_padre_id, string $autor, string $contenido): int
{
    $sql = 'INSERT INTO respuesta (comentario_id, respuesta_padre_id, autor, contenido)
            VALUES (:comentario_id, :respuesta_padre_id, :autor, :contenido)';
    $st = bd_conexion()->prepare($sql);
    $st->bindValue(':comentario_id', $comentario_id, PDO::PARAM_INT);
    $st->bindValue(':respuesta_padre_id', $respuesta_padre_id, $respuesta_padre_id === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
    $st->bindValue(':autor', $autor);
    $st->bindValue(':contenido', $contenido);
    $st->execute();
    return (int) bd_conexion()->lastInsertId();
}

/** Spec 003: la respuesta con ese id, o null si no existe. */
function bd_buscar_respuesta(int $id): ?array
{
    $st = bd_conexion()->prepare('SELECT id, comentario_id, respuesta_padre_id FROM respuesta WHERE id = :id');
    $st->execute([':id' => $id]);
    $fila = $st->fetch();
    return $fila === false ? null : $fila;
}

/** RN-007: más reciente primero; desempata el orden de alta. */
function bd_listar_comentarios(): array
{
    $sql = 'SELECT id, autor, contenido, creado_en FROM comentario ORDER BY creado_en DESC, id DESC';
    return bd_conexion()->query($sql)->fetchAll();
}

/** RN-007 y RN-ANI-004: dentro de cada comentario o respuesta, más antigua primero. */
function bd_listar_respuestas(): array
{
    $sql = 'SELECT id, comentario_id, respuesta_padre_id, autor, contenido, creado_en
            FROM respuesta ORDER BY comentario_id, creado_en ASC, id ASC';
    return bd_conexion()->query($sql)->fetchAll();
}
