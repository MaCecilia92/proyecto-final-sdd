<?php
// F-RES-001 · Responder a un comentario (RF-RES-001 a RF-RES-003) · ADR-001

declare(strict_types=1);

require_once __DIR__ . '/validacion.php';
require_once __DIR__ . '/acceso_datos.php';
require_once __DIR__ . '/publicacion_comentario.php'; // error_validacion()

/** @return array{estado:int, cuerpo:array} */
function publicar_respuesta(array $datos): array
{
    $v = validacion_combinar([
        'comentario_id' => validar_comentario_id($datos['comentario_id'] ?? null),
        'autor'         => validar_autor($datos['autor'] ?? null),
        'contenido'     => validar_contenido($datos['contenido'] ?? null),
    ]);
    if ($v['ok'] === false) {
        return error_validacion($v);                                // RF-RES-003, RN-008
    }
    $valores = $v['valor'];

    if (!bd_existe_comentario($valores['comentario_id'])) {         // RF-RES-002
        return ['estado' => 404, 'cuerpo' => ['ok' => false, 'error' => [
            'codigo'  => 'NO_ENCONTRADO',
            'campo'   => 'comentario_id',
            'mensaje' => 'El comentario al que querés responder no existe.',
        ]]];
    }

    $id = bd_insertar_respuesta($valores['comentario_id'], $valores['autor'], $valores['contenido']);
    return ['estado' => 201, 'cuerpo' => ['ok' => true, 'id' => $id]]; // RF-RES-001
}
