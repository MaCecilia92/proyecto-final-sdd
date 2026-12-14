<?php
// Mini framework del evaluador (ADR-004). Sin dependencias.
// El agente NO modifica nada en tests/ (AGENTS.md, .claude/settings.json).

$GLOBALS['casos'] = [];

/** Registra un caso. $id es el criterio de aceptación que verifica (CA-…). */
function caso(string $id, string $descripcion, callable $prueba): void
{
    $GLOBALS['casos'][] = ['id' => $id, 'descripcion' => $descripcion, 'prueba' => $prueba];
}

final class FallaEsperada extends Exception {}

function afirmar(bool $condicion, string $mensaje): void
{
    if (!$condicion) {
        throw new FallaEsperada($mensaje);
    }
}

function afirmar_igual($esperado, $obtenido, string $que): void
{
    if ($esperado !== $obtenido) {
        throw new FallaEsperada(sprintf(
            '%s: se esperaba %s y llegó %s',
            $que,
            json_encode($esperado, JSON_UNESCAPED_UNICODE),
            json_encode($obtenido, JSON_UNESCAPED_UNICODE)
        ));
    }
}

/** Conexión directa a la base de pruebas, para preparar datos y contar filas. */
function bd(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(
            sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', getenv('DB_HOST'), getenv('DB_PORT'), getenv('DB_NAME')),
            getenv('DB_USER'),
            getenv('DB_PASS') ?: '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
    }
    return $pdo;
}

function vaciar_base(): void
{
    // Solo en la base _test. Sin claves foráneas durante la limpieza: si un bug dejó crear una
    // respuesta de nivel 3, el borrado no debe fallar y arrastrar a los casos siguientes.
    bd()->exec('SET FOREIGN_KEY_CHECKS = 0');
    bd()->exec('DELETE FROM respuesta');
    bd()->exec('DELETE FROM comentario');
    bd()->exec('SET FOREIGN_KEY_CHECKS = 1');
}

function contar(string $tabla): int
{
    return (int) bd()->query("SELECT COUNT(*) FROM {$tabla}")->fetchColumn();
}

/**
 * Pedido HTTP a la API levantada por run.php.
 * @return array{estado:int, json:mixed, crudo:string}
 */
function http(string $metodo, ?string $cuerpo = null): array
{
    $url = getenv('URL_API');
    $contexto = stream_context_create(['http' => [
        'method'        => $metodo,
        'header'        => "Content-Type: application/json\r\n",
        'content'       => $cuerpo ?? '',
        'ignore_errors' => true,
        'timeout'       => 10,
    ]]);
    $crudo = @file_get_contents($url, false, $contexto);
    if ($crudo === false) {
        throw new FallaEsperada("No se pudo conectar con la API en {$url}");
    }
    $estado = 0;
    foreach ($http_response_header ?? [] as $linea) {
        if (preg_match('#^HTTP/\S+\s+(\d{3})#', $linea, $m)) {
            $estado = (int) $m[1];
        }
    }
    return ['estado' => $estado, 'json' => json_decode($crudo, true), 'crudo' => $crudo];
}

function publicar_comentario(string $autor, string $contenido): array
{
    return http('POST', json_encode(
        ['accion' => 'publicar_comentario', 'autor' => $autor, 'contenido' => $contenido],
        JSON_UNESCAPED_UNICODE
    ));
}

function publicar_respuesta($comentario_id, string $autor, string $contenido): array
{
    return http('POST', json_encode(
        ['accion' => 'publicar_respuesta', 'comentario_id' => $comentario_id, 'autor' => $autor, 'contenido' => $contenido],
        JSON_UNESCAPED_UNICODE
    ));
}

function conversacion(): array
{
    $r = http('GET');
    afirmar_igual(200, $r['estado'], 'Estado HTTP de la consulta');
    afirmar(is_array($r['json']) && ($r['json']['ok'] ?? null) === true, 'La consulta no devolvió ok=true: ' . $r['crudo']);
    afirmar(isset($r['json']['comentarios']) && is_array($r['json']['comentarios']), 'Falta la lista "comentarios"');
    return $r['json']['comentarios'];
}

/** Publica un comentario válido y devuelve su id (o falla). */
function crear_comentario(string $autor = 'Ana', string $contenido = 'Hola'): int
{
    $r = publicar_comentario($autor, $contenido);
    afirmar_igual(201, $r['estado'], 'Estado HTTP al crear un comentario de apoyo');
    return (int) $r['json']['id'];
}

function afirmar_error(array $r, int $estado, string $codigo, ?string $campo = null): void
{
    afirmar_igual($estado, $r['estado'], 'Estado HTTP');
    afirmar(is_array($r['json']) && ($r['json']['ok'] ?? null) === false, 'Se esperaba ok=false: ' . $r['crudo']);
    afirmar_igual($codigo, $r['json']['error']['codigo'] ?? null, 'Código de error');
    if ($campo !== null) {
        afirmar_igual($campo, $r['json']['error']['campo'] ?? null, 'Campo con error');
    }
}
