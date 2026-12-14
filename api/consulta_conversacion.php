<?php
// F-CON-001 · Consultar la conversación (RF-CON-001, RF-CON-002, RN-007) · D-08. Solo lectura.

declare(strict_types=1);

require_once __DIR__ . '/acceso_datos.php';

/** @return array{estado:int, cuerpo:array} */
function consultar_conversacion(): array
{
    $comentarios = [];
    foreach (bd_listar_comentarios() as $fila) {
        $comentarios[(int) $fila['id']] = [
            'id'         => (int) $fila['id'],
            'autor'      => $fila['autor'],        // RF-CON-002: el texto va tal cual
            'contenido'  => $fila['contenido'],
            'creado_en'  => $fila['creado_en'],
            'respuestas' => [],
        ];
    }
    foreach (bd_listar_respuestas() as $fila) {
        $cid = (int) $fila['comentario_id'];
        if (isset($comentarios[$cid])) {
            $comentarios[$cid]['respuestas'][] = [
                'id'            => (int) $fila['id'],
                'comentario_id' => $cid,
                'autor'         => $fila['autor'],
                'contenido'     => $fila['contenido'],
                'creado_en'     => $fila['creado_en'],
            ];
        }
    }
    // array_values conserva el orden de bd_listar_comentarios (RN-007).
    return ['estado' => 200, 'cuerpo' => ['ok' => true, 'comentarios' => array_values($comentarios)]];
}
