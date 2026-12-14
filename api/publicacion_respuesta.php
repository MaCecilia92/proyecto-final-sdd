<?php
// F-RES-001 · Responder a un comentario (RF-RES-001 a RF-RES-003) · ADR-001
// Spec 003 · Responder a una respuesta (RF-ANI-001 a RF-ANI-005) · ADR-005, D-13 a D-15

declare(strict_types=1);

require_once __DIR__ . '/validacion.php';
require_once __DIR__ . '/acceso_datos.php';
require_once __DIR__ . '/publicacion_comentario.php'; // error_validacion()

const NIVEL_MAXIMO_RESPUESTAS = 2; // RN-ANI-001

/** @return array{estado:int, cuerpo:array} */
function publicar_respuesta(array $datos): array
{
    $v = validacion_combinar([
        'comentario_id'      => validar_comentario_id($datos['comentario_id'] ?? null),
        'respuesta_padre_id' => validar_respuesta_padre_id($datos['respuesta_padre_id'] ?? null),
        'autor'              => validar_autor($datos['autor'] ?? null),
        'contenido'          => validar_contenido($datos['contenido'] ?? null),
    ]);
    if ($v['ok'] === false) {
        return error_validacion($v);                                // RF-RES-003, RF-ANI-004, RN-008
    }
    $valores = $v['valor'];

    if (!bd_existe_comentario($valores['comentario_id'])) {         // RF-RES-002
        return no_encontrado('comentario_id', 'El comentario al que querés responder no existe.');
    }

    $padre_id = $valores['respuesta_padre_id'];
    if ($padre_id !== null) {
        $padre = bd_buscar_respuesta($padre_id);
        // D-15: inexistente o de otro comentario → para este comentario, no existe (RF-ANI-003)
        if ($padre === null || (int) $padre['comentario_id'] !== $valores['comentario_id']) {
            return no_encontrado('respuesta_padre_id', 'La respuesta a la que querés contestar no existe.');
        }
        // RF-ANI-002: el padre tiene que ser de nivel 1 (sin padre propio)
        if ($padre['respuesta_padre_id'] !== null) {
            return ['estado' => 400, 'cuerpo' => ['ok' => false, 'error' => [
                'codigo'  => 'NIVEL_MAXIMO',
                'campo'   => 'respuesta_padre_id',
                'mensaje' => 'Solo se puede responder hasta ' . NIVEL_MAXIMO_RESPUESTAS . ' niveles.',
            ]]];
        }
    }

    $id = bd_insertar_respuesta($valores['comentario_id'], $padre_id, $valores['autor'], $valores['contenido']);
    return ['estado' => 201, 'cuerpo' => ['ok' => true, 'id' => $id]]; // RF-RES-001, RF-ANI-001
}

function no_encontrado(string $campo, string $mensaje): array
{
    return ['estado' => 404, 'cuerpo' => ['ok' => false, 'error' => [
        'codigo' => 'NO_ENCONTRADO', 'campo' => $campo, 'mensaje' => $mensaje,
    ]]];
}
