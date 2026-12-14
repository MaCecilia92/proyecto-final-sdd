<?php
// Spec 002 · Validación y control del contenido

const NBSP = "\u{00A0}";   // espacio duro
const ZWSP = "\u{200B}";   // espacio de ancho cero
const ZWNJ = "\u{200C}";   // no unión de ancho cero
const BOM  = "\u{FEFF}";   // BOM / espacio de ancho cero sin corte
const IDEO = "\u{3000}";   // espacio ideográfico
const TILDE_SUELTA = "\u{0301}"; // acento agudo combinante, sin letra
const CAMPANA = "\x07";    // carácter de control

caso('CA-VAL-01', 'Un comentario de espacios duros (NBSP) se rechaza', function () {
    $r = publicar_comentario('Ana', NBSP . NBSP . NBSP);
    afirmar_error($r, 400, 'VALIDACION', 'contenido');
    afirmar_igual(0, contar('comentario'), 'Comentarios guardados');
});

caso('CA-VAL-02', 'Un comentario de espacios de ancho cero y BOM se rechaza', function () {
    $r = publicar_comentario('Ana', ZWSP . BOM . ZWSP);
    afirmar_error($r, 400, 'VALIDACION', 'contenido');
    afirmar_igual(0, contar('comentario'), 'Comentarios guardados');
});

caso('CA-VAL-03', 'Espacio ideográfico mezclado con espacios y saltos se rechaza', function () {
    $r = publicar_comentario('Ana', " \n" . IDEO . "\t" . NBSP . "\r\n");
    afirmar_error($r, 400, 'VALIDACION', 'contenido');
});

caso('CA-VAL-04', 'Tildes sueltas sin letra se rechazan', function () {
    $r = publicar_comentario('Ana', TILDE_SUELTA . TILDE_SUELTA);
    afirmar_error($r, 400, 'VALIDACION', 'contenido');
});

caso('CA-VAL-05', 'Una respuesta de espacios duros se rechaza', function () {
    $c = crear_comentario();
    $r = publicar_respuesta($c, 'Leo', NBSP . NBSP);
    afirmar_error($r, 400, 'VALIDACION', 'contenido');
    afirmar_igual(0, contar('respuesta'), 'Respuestas guardadas');
});

caso('CA-VAL-06', 'Una respuesta de nivel 2 de espacios de ancho cero se rechaza', function () {
    $c = crear_comentario();
    $r1 = publicar_respuesta($c, 'Leo', 'Nivel 1');
    afirmar_igual(201, $r1['estado'], 'Estado HTTP al crear la respuesta de apoyo');
    $r = http('POST', json_encode([
        'accion' => 'publicar_respuesta', 'comentario_id' => $c, 'respuesta_padre_id' => $r1['json']['id'],
        'autor' => 'Sol', 'contenido' => ZWSP . ZWSP,
    ], JSON_UNESCAPED_UNICODE));
    afirmar_error($r, 400, 'VALIDACION', 'contenido');
    afirmar_igual(1, contar('respuesta'), 'Respuestas guardadas');
});

caso('CA-VAL-07', 'Un autor de espacios duros se rechaza', function () {
    $r = publicar_comentario(NBSP . NBSP, 'Hola');
    afirmar_error($r, 400, 'VALIDACION', 'autor');
    afirmar_igual(0, contar('comentario'), 'Comentarios guardados');
});

caso('CA-VAL-08', 'Los invisibles de los extremos se recortan', function () {
    $r = publicar_comentario(BOM . 'Ana' . NBSP, NBSP . ' Hola ' . ZWSP);
    afirmar_igual(201, $r['estado'], 'Estado HTTP (' . $r['crudo'] . ')');
    $c = conversacion()[0];
    afirmar_igual('Ana', $c['autor'], 'Autor');
    afirmar_igual('Hola', $c['contenido'], 'Contenido');
});

caso('CA-VAL-09', 'Un emoji solo y unos signos solos son válidos', function () {
    afirmar_igual(201, publicar_comentario('Ana', '👍')['estado'], 'Estado HTTP de «👍»');
    afirmar_igual(201, publicar_comentario('Ana', '...')['estado'], 'Estado HTTP de «...»');
});

caso('CA-VAL-10', 'Un carácter de control se rechaza', function () {
    $r = publicar_comentario('Ana', 'Hola' . CAMPANA);
    afirmar_error($r, 400, 'VALIDACION', 'contenido');
    afirmar_igual(0, contar('comentario'), 'Comentarios guardados');
});

caso('CA-VAL-11', 'Saltos de línea y tabulaciones internos se conservan', function () {
    $texto = "Línea 1\nLínea 2\tfin";
    $r = publicar_comentario('Ana', $texto);
    afirmar_igual(201, $r['estado'], 'Estado HTTP');
    afirmar_igual($texto, conversacion()[0]['contenido'], 'Contenido');
});

caso('CA-VAL-12', 'Un invisible en el medio del texto se conserva', function () {
    $texto = 'ho' . ZWNJ . 'la';
    $r = publicar_comentario('Ana', $texto);
    afirmar_igual(201, $r['estado'], 'Estado HTTP');
    afirmar_igual($texto, conversacion()[0]['contenido'], 'Contenido');
});

caso('CA-VAL-13', 'Se recorta antes de medir el largo', function () {
    $texto = str_repeat('a', 1000);
    $r = publicar_comentario('Ana', NBSP . NBSP . $texto . ZWSP . ZWSP);
    afirmar_igual(201, $r['estado'], 'Estado HTTP (' . $r['crudo'] . ')');
    afirmar_igual($texto, conversacion()[0]['contenido'], 'Contenido');
});
