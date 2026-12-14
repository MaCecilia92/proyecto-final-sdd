<?php
// Punto de entrada único (D-04). Solo traduce HTTP ↔ funciones; sin reglas de negocio ni SQL.

declare(strict_types=1);

require_once __DIR__ . '/publicacion_comentario.php';
require_once __DIR__ . '/publicacion_respuesta.php';
require_once __DIR__ . '/consulta_conversacion.php';

const ACCIONES = [
    'publicar_comentario' => 'publicar_comentario',
    'publicar_respuesta'  => 'publicar_respuesta',
];

function responder(array $resultado): void
{
    http_response_code($resultado['estado']);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($resultado['cuerpo'], JSON_UNESCAPED_UNICODE);
}

function error_http(int $estado, string $codigo, string $mensaje): array
{
    return ['estado' => $estado, 'cuerpo' => ['ok' => false, 'error' => ['codigo' => $codigo, 'mensaje' => $mensaje]]];
}

function atender(string $metodo, string $cuerpo): array
{
    if ($metodo === 'GET') {
        return consultar_conversacion();
    }
    if ($metodo !== 'POST') {                                       // RF-API-001, ADR-003
        return error_http(405, 'METODO_NO_PERMITIDO', 'Método no permitido.');
    }

    $datos = json_decode($cuerpo, true);
    if (!is_array($datos)) {                                         // RF-API-002
        return error_http(400, 'PEDIDO_INVALIDO', 'El pedido no es un JSON válido.');
    }
    $accion = $datos['accion'] ?? null;
    if (!is_string($accion) || !isset(ACCIONES[$accion])) {         // RF-API-002
        return error_http(400, 'PEDIDO_INVALIDO', 'Acción desconocida.');
    }
    return (ACCIONES[$accion])($datos);
}

try {
    $metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $resultado = atender($metodo, (string) file_get_contents('php://input'));
    if ($resultado['estado'] === 405) {
        header('Allow: GET, POST');
    }
    responder($resultado);
} catch (Throwable $e) {
    error_log('[conversacion] ' . $e->getMessage());                // design.md §4: detalle al log
    responder(error_http(500, 'ERROR_INTERNO', 'Ocurrió un error. Probá de nuevo en un rato.'));
}
