<?php
// F-CON-001 · Consultar la conversación · y requisitos de la interfaz HTTP

caso('CA-CON-01', 'Los comentarios aparecen del más reciente al más antiguo', function () {
    crear_comentario('Ana', 'C1');
    crear_comentario('Beto', 'C2');
    afirmar_igual(['C2', 'C1'], array_column(conversacion(), 'contenido'), 'Orden de los comentarios');
});

caso('CA-CON-02', 'El HTML se devuelve tal cual, como texto', function () {
    $texto = '<script>alert(1)</script> & <b>"hola"</b>';
    crear_comentario('<i>Ana</i>', $texto);
    $c = conversacion()[0];
    afirmar_igual($texto, $c['contenido'], 'Contenido');
    afirmar_igual('<i>Ana</i>', $c['autor'], 'Autor');
    // La parte de la interfaz (textContent, nunca innerHTML) la verifica auditoria_trazabilidad.php.
});

caso('CA-CON-03', 'Una conversación vacía devuelve una lista vacía', function () {
    afirmar_igual([], conversacion(), 'Comentarios');
});

caso('CA-API-01', 'DELETE responde 405', function () {
    crear_comentario();
    $r = http('DELETE');
    afirmar_error($r, 405, 'METODO_NO_PERMITIDO');
    afirmar_igual(1, contar('comentario'), 'Comentarios (no se borra nada)');
});

caso('CA-API-02', 'Un cuerpo que no es JSON responde 400', function () {
    $r = http('POST', 'no es json');
    afirmar_error($r, 400, 'PEDIDO_INVALIDO');
    afirmar_igual(0, contar('comentario'), 'Comentarios guardados');
});

caso('CA-API-03', 'Una acción desconocida responde 400', function () {
    $r = http('POST', json_encode(['accion' => 'borrar_todo']));
    afirmar_error($r, 400, 'PEDIDO_INVALIDO');
});
