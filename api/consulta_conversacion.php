<?php
// F-CON-001 · Consultar la conversación (RF-CON-001, RF-CON-002, RN-007) · D-08. Solo lectura.
// Spec 003 · Segundo nivel dentro de cada respuesta (RF-ANI-006, RN-ANI-004) · D-17

declare(strict_types=1);

require_once __DIR__ . '/acceso_datos.php';

function fila_a_respuesta(array $fila): array
{
    return [
        'id'                 => (int) $fila['id'],
        'comentario_id'      => (int) $fila['comentario_id'],
        'respuesta_padre_id' => $fila['respuesta_padre_id'] === null ? null : (int) $fila['respuesta_padre_id'],
        'autor'              => $fila['autor'],      // RF-CON-002: el texto va tal cual
        'contenido'          => $fila['contenido'],
        'creado_en'          => $fila['creado_en'],
        'respuestas'         => [],
    ];
}

/** @return array{estado:int, cuerpo:array} */
function consultar_conversacion(): array
{
    $comentarios = [];
    foreach (bd_listar_comentarios() as $fila) {
        $comentarios[(int) $fila['id']] = [
            'id'         => (int) $fila['id'],
            'autor'      => $fila['autor'],
            'contenido'  => $fila['contenido'],
            'creado_en'  => $fila['creado_en'],
            'respuestas' => [],
        ];
    }

    // D-17: primero el nivel 1, después se cuelga el nivel 2 de su padre.
    // Las filas ya vienen en orden cronológico, así que cada lista queda ordenada (RN-007, RN-ANI-004).
    $filas = bd_listar_respuestas();
    $nivel1 = [];
    foreach ($filas as $fila) {
        if ($fila['respuesta_padre_id'] === null) {
            $nivel1[(int) $fila['id']] = fila_a_respuesta($fila);
        }
    }
    foreach ($filas as $fila) {
        $padre = $fila['respuesta_padre_id'];
        if ($padre !== null && isset($nivel1[(int) $padre])) {
            $nivel1[(int) $padre]['respuestas'][] = fila_a_respuesta($fila);
        }
    }
    foreach ($nivel1 as $respuesta) {
        $cid = $respuesta['comentario_id'];
        if (isset($comentarios[$cid])) {
            $comentarios[$cid]['respuestas'][] = $respuesta;
        }
    }

    // array_values conserva el orden de bd_listar_comentarios (RN-007).
    return ['estado' => 200, 'cuerpo' => ['ok' => true, 'comentarios' => array_values($comentarios)]];
}
