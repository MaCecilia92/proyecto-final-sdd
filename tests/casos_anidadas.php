<?php
// Spec 003 · Respuestas anidadas (segundo nivel)

function responder_a_respuesta($comentario_id, $respuesta_padre_id, string $autor, string $contenido): array
{
    return http('POST', json_encode([
        'accion'             => 'publicar_respuesta',
        'comentario_id'      => $comentario_id,
        'respuesta_padre_id' => $respuesta_padre_id,
        'autor'              => $autor,
        'contenido'          => $contenido,
    ], JSON_UNESCAPED_UNICODE));
}

/** Crea un comentario con una respuesta de nivel 1 y devuelve [comentario_id, respuesta_id]. */
function crear_hilo(string $contenido_comentario = 'Comentario'): array
{
    $c = crear_comentario('Ana', $contenido_comentario);
    $r = publicar_respuesta($c, 'Leo', 'Respuesta nivel 1');
    afirmar_igual(201, $r['estado'], 'Estado HTTP al crear la respuesta de apoyo');
    return [$c, (int) $r['json']['id']];
}

/** Busca una respuesta de nivel 1 por id dentro de la conversación. */
function respuesta_de_nivel1(int $id): array
{
    foreach (conversacion() as $c) {
        foreach ($c['respuestas'] as $r) {
            if ($r['id'] === $id) {
                return $r;
            }
        }
    }
    throw new FallaEsperada("No aparece la respuesta {$id} en el nivel 1");
}

caso('CA-ANI-01', 'Una respuesta a una respuesta queda dentro de ella (nivel 2)', function () {
    [$c, $r1] = crear_hilo();
    $r = responder_a_respuesta($c, $r1, 'Sol', 'Coincido con Leo');
    afirmar_igual(201, $r['estado'], 'Estado HTTP (' . $r['crudo'] . ')');
    $padre = respuesta_de_nivel1($r1);
    afirmar(isset($padre['respuestas']) && is_array($padre['respuestas']), 'La respuesta de nivel 1 no trae su lista "respuestas"');
    afirmar_igual(1, count($padre['respuestas']), 'Respuestas dentro de R1');
    $hija = $padre['respuestas'][0];
    afirmar_igual($r['json']['id'], $hija['id'], 'Id de la respuesta de nivel 2');
    afirmar_igual($r1, $hija['respuesta_padre_id'], 'respuesta_padre_id');
    afirmar_igual($c, $hija['comentario_id'], 'comentario_id');
    afirmar_igual('Coincido con Leo', $hija['contenido'], 'Contenido');
    afirmar_igual([], $hija['respuestas'], 'El nivel 2 no tiene respuestas');
});

caso('CA-ANI-02', 'Las respuestas de nivel 2 se ordenan de la más antigua a la más reciente', function () {
    [$c, $r1] = crear_hilo();
    responder_a_respuesta($c, $r1, 'Sol', 'S1');
    responder_a_respuesta($c, $r1, 'Tomi', 'S2');
    afirmar_igual(['S1', 'S2'], array_column(respuesta_de_nivel1($r1)['respuestas'], 'contenido'), 'Orden del nivel 2');
});

caso('CA-ANI-03', 'Responder a una respuesta de nivel 2 se rechaza con NIVEL_MAXIMO', function () {
    [$c, $r1] = crear_hilo();
    $s1 = responder_a_respuesta($c, $r1, 'Sol', 'Nivel 2');
    afirmar_igual(201, $s1['estado'], 'Estado HTTP al crear el nivel 2');
    $antes = contar('respuesta');
    $r = responder_a_respuesta($c, $s1['json']['id'], 'Tomi', 'Nivel 3');
    afirmar_error($r, 400, 'NIVEL_MAXIMO');
    afirmar_igual($antes, contar('respuesta'), 'Respuestas guardadas');
});

caso('CA-ANI-04', 'Responder a una respuesta inexistente da 404 sin guardar', function () {
    [$c] = crear_hilo();
    $antes = contar('respuesta');
    $r = responder_a_respuesta($c, 999999, 'Sol', 'Hola');
    afirmar_error($r, 404, 'NO_ENCONTRADO', 'respuesta_padre_id');
    afirmar_igual($antes, contar('respuesta'), 'Respuestas guardadas');
});

caso('CA-ANI-05', 'Responder a una respuesta de otro comentario da 404 sin guardar', function () {
    [$a, $ra] = crear_hilo('A');
    $b = crear_comentario('Beto', 'B');
    $antes = contar('respuesta');
    $r = responder_a_respuesta($b, $ra, 'Sol', 'Hola');
    afirmar_error($r, 404, 'NO_ENCONTRADO', 'respuesta_padre_id');
    afirmar_igual($antes, contar('respuesta'), 'Respuestas guardadas');
});

caso('CA-ANI-06', 'Un respuesta_padre_id mal formado se rechaza', function () {
    [$c] = crear_hilo();
    foreach (['abc', 0, -1, '2.5', true] as $malo) {
        $r = responder_a_respuesta($c, $malo, 'Sol', 'Hola');
        afirmar_error($r, 400, 'VALIDACION', 'respuesta_padre_id');
    }
    afirmar_igual(1, contar('respuesta'), 'Respuestas guardadas');
});

caso('CA-ANI-07', 'Una respuesta de nivel 2 vacía se rechaza sin guardar', function () {
    [$c, $r1] = crear_hilo();
    $r = responder_a_respuesta($c, $r1, 'Sol', '   ');
    afirmar_error($r, 400, 'VALIDACION', 'contenido');
    afirmar_igual(1, contar('respuesta'), 'Respuestas guardadas');
});

caso('CA-ANI-08', 'Sin respuesta_padre_id (o con null) se guarda como nivel 1', function () {
    $c = crear_comentario();
    $r = responder_a_respuesta($c, null, 'Leo', 'Con null');
    afirmar_igual(201, $r['estado'], 'Estado HTTP con null');
    $r2 = publicar_respuesta($c, 'Sol', 'Sin el campo');
    afirmar_igual(201, $r2['estado'], 'Estado HTTP sin el campo');
    $respuestas = conversacion()[0]['respuestas'];
    afirmar_igual(['Con null', 'Sin el campo'], array_column($respuestas, 'contenido'), 'Respuestas de nivel 1');
    afirmar_igual([null, null], array_column($respuestas, 'respuesta_padre_id'), 'respuesta_padre_id');
});

caso('CA-ANI-09', 'La base rechaza una respuesta cuyo padre es de otro comentario', function () {
    [$a, $ra] = crear_hilo('A');
    $b = crear_comentario('Beto', 'B');
    $rechazada = false;
    try {
        $st = bd()->prepare('INSERT INTO respuesta (comentario_id, respuesta_padre_id, autor, contenido) VALUES (?, ?, ?, ?)');
        $st->execute([$b, $ra, 'Sol', 'Directo a la base']);
    } catch (PDOException $e) {
        $rechazada = true;
    }
    afirmar($rechazada, 'La base aceptó una respuesta de B colgada de una respuesta de A');
});

caso('CA-ANI-10', 'El nivel 2 no aparece como respuesta directa del comentario', function () {
    [$c, $r1] = crear_hilo();
    responder_a_respuesta($c, $r1, 'Sol', 'Nivel 2');
    $directas = conversacion()[0]['respuestas'];
    afirmar_igual([$r1], array_column($directas, 'id'), 'Respuestas directas del comentario');
});
