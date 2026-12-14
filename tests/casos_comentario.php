<?php
// F-COM-001 · Publicar un comentario

caso('CA-COM-01', 'Publicar un comentario válido lo guarda y aparece sin respuestas', function () {
    $r = publicar_comentario('Ana', 'Hola');
    afirmar_igual(201, $r['estado'], 'Estado HTTP');
    afirmar(is_int($r['json']['id'] ?? null) && $r['json']['id'] > 0, 'Falta un id entero positivo: ' . $r['crudo']);
    $lista = conversacion();
    afirmar_igual(1, count($lista), 'Cantidad de comentarios');
    afirmar_igual($r['json']['id'], $lista[0]['id'], 'Id del comentario');
    afirmar_igual('Ana', $lista[0]['autor'], 'Autor');
    afirmar_igual('Hola', $lista[0]['contenido'], 'Contenido');
    afirmar_igual([], $lista[0]['respuestas'], 'Respuestas');
    afirmar(preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', (string) ($lista[0]['creado_en'] ?? '')) === 1, 'Falta la fecha de publicación');
});

caso('CA-COM-02', 'Un contenido de solo espacios se rechaza sin guardar', function () {
    $r = publicar_comentario('Ana', '   ');
    afirmar_error($r, 400, 'VALIDACION', 'contenido');
    afirmar_igual(0, contar('comentario'), 'Comentarios guardados');
});

caso('CA-COM-03', 'Sin autor se rechaza sin guardar', function () {
    $r = http('POST', json_encode(['accion' => 'publicar_comentario', 'contenido' => 'Hola']));
    afirmar_error($r, 400, 'VALIDACION', 'autor');
    afirmar_igual(0, contar('comentario'), 'Comentarios guardados');
});

caso('CA-COM-04', 'Un contenido de 1001 caracteres se rechaza sin guardar', function () {
    $r = publicar_comentario('Ana', str_repeat('a', 1001));
    afirmar_error($r, 400, 'VALIDACION', 'contenido');
    afirmar_igual(0, contar('comentario'), 'Comentarios guardados');
});

caso('CA-COM-05', '1000 caracteres con ñ y tildes se aceptan (límite en caracteres)', function () {
    $texto = str_repeat('ñá', 500); // 1000 caracteres, 2000 bytes
    $r = publicar_comentario('Ana', $texto);
    afirmar_igual(201, $r['estado'], 'Estado HTTP (' . $r['crudo'] . ')');
    afirmar_igual($texto, conversacion()[0]['contenido'], 'Contenido guardado');
});

caso('CA-COM-06', 'Un autor de 101 caracteres se rechaza', function () {
    $r = publicar_comentario(str_repeat('b', 101), 'Hola');
    afirmar_error($r, 400, 'VALIDACION', 'autor');
    afirmar_igual(0, contar('comentario'), 'Comentarios guardados');
});

caso('CA-COM-07', 'Se recortan los espacios de los extremos', function () {
    $r = publicar_comentario('  Ana  ', "  Hola  \n");
    afirmar_igual(201, $r['estado'], 'Estado HTTP');
    $c = conversacion()[0];
    afirmar_igual('Ana', $c['autor'], 'Autor');
    afirmar_igual('Hola', $c['contenido'], 'Contenido');
});

caso('CA-COM-08', 'El comentario «0» no cuenta como vacío', function () {
    $r = publicar_comentario('Ana', '0');
    afirmar_igual(201, $r['estado'], 'Estado HTTP');
});
