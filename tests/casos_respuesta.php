<?php
// F-RES-001 · Responder a un comentario

caso('CA-RES-01', 'Una respuesta válida queda dentro de su comentario', function () {
    $id = crear_comentario('Ana', '¿Alguien probó la app?');
    $r = publicar_respuesta($id, 'Leo', 'Sí, anda bien');
    afirmar_igual(201, $r['estado'], 'Estado HTTP (' . $r['crudo'] . ')');
    afirmar(is_int($r['json']['id'] ?? null), 'Falta el id de la respuesta');
    $lista = conversacion();
    afirmar_igual(1, count($lista), 'La respuesta no debe aparecer como comentario suelto');
    afirmar_igual(1, count($lista[0]['respuestas']), 'Respuestas del comentario');
    $resp = $lista[0]['respuestas'][0];
    afirmar_igual($r['json']['id'], $resp['id'], 'Id de la respuesta');
    afirmar_igual($id, $resp['comentario_id'], 'comentario_id');
    afirmar_igual('Leo', $resp['autor'], 'Autor');
    afirmar_igual('Sí, anda bien', $resp['contenido'], 'Contenido');
});

caso('CA-RES-02', 'Las respuestas se muestran en orden cronológico', function () {
    $id = crear_comentario();
    publicar_respuesta($id, 'Leo', 'R1');
    publicar_respuesta($id, 'Sol', 'R2');
    $respuestas = conversacion()[0]['respuestas'];
    afirmar_igual(['R1', 'R2'], array_column($respuestas, 'contenido'), 'Orden de las respuestas');
});

caso('CA-RES-03', 'Responder a A no agrega respuestas a B', function () {
    $a = crear_comentario('Ana', 'A');
    $b = crear_comentario('Beto', 'B');
    publicar_respuesta($a, 'Leo', 'Para A');
    $por_id = array_column(conversacion(), null, 'id');
    afirmar_igual(1, count($por_id[$a]['respuestas']), 'Respuestas de A');
    afirmar_igual([], $por_id[$b]['respuestas'], 'Respuestas de B');
});

caso('CA-RES-04', 'Responder a un comentario inexistente da 404 sin guardar', function () {
    $r = publicar_respuesta(999999, 'Leo', 'Hola');
    afirmar_error($r, 404, 'NO_ENCONTRADO');
    afirmar_igual(0, contar('respuesta'), 'Respuestas guardadas');
});

caso('CA-RES-05', 'Una respuesta vacía se rechaza sin guardar', function () {
    $id = crear_comentario();
    $r = publicar_respuesta($id, 'Leo', "  \t ");
    afirmar_error($r, 400, 'VALIDACION', 'contenido');
    afirmar_igual(0, contar('respuesta'), 'Respuestas guardadas');
});

caso('CA-RES-06', 'Un comentario_id que no es entero positivo se rechaza', function () {
    $id = crear_comentario();
    foreach (['abc', 0, -1, '1.5', null] as $malo) {
        $r = publicar_respuesta($malo, 'Leo', 'Hola');
        afirmar_error($r, 400, 'VALIDACION', 'comentario_id');
    }
    afirmar_igual(0, contar('respuesta'), 'Respuestas guardadas');
});

caso('CA-RES-07', 'Un autor de respuesta de 101 caracteres se rechaza', function () {
    $id = crear_comentario();
    $r = publicar_respuesta($id, str_repeat('x', 101), 'Hola');
    afirmar_error($r, 400, 'VALIDACION', 'autor');
});
