<?php
// F-COM-001 · Publicar un comentario (RF-COM-001 a RF-COM-003)

declare(strict_types=1);

require_once __DIR__ . '/validacion.php';
require_once __DIR__ . '/acceso_datos.php';

/** @return array{estado:int, cuerpo:array} */
function publicar_comentario(array $datos): array
{
    $v = validacion_combinar([
        'autor'     => validar_autor($datos['autor'] ?? null),
        'contenido' => validar_contenido($datos['contenido'] ?? null),
    ]);
    if ($v['ok'] === false) {
        return error_validacion($v);                                // RF-COM-002/003, RN-008
    }

    $id = bd_insertar_comentario($v['valor']['autor'], $v['valor']['contenido']);
    return ['estado' => 201, 'cuerpo' => ['ok' => true, 'id' => $id]]; // RF-COM-001
}

/** Arma la respuesta 400 de design.md §4 a partir de un error de validación. */
function error_validacion(array $error): array
{
    return ['estado' => 400, 'cuerpo' => ['ok' => false, 'error' => [
        'codigo'  => 'VALIDACION',
        'campo'   => $error['campo'],
        'mensaje' => $error['mensaje'],
    ]]];
}
