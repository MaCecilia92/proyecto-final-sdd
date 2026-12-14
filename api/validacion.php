<?php
// Único punto de validación (D-05). Funciones puras: no tocan la base.
// Reglas: RN-001 a RN-004 · Decisión D-06 (trim antes de validar, mb_strlen, nunca empty()).

declare(strict_types=1);

const LARGO_MAXIMO_AUTOR = 100;     // RN-001
const LARGO_MAXIMO_CONTENIDO = 1000; // RN-002

/**
 * Resultado de una validación.
 * @return array{ok:true, valor:mixed}|array{ok:false, campo:string, mensaje:string}
 */
function validacion_ok($valor): array
{
    return ['ok' => true, 'valor' => $valor];
}

function validacion_error(string $campo, string $mensaje): array
{
    return ['ok' => false, 'campo' => $campo, 'mensaje' => $mensaje];
}

/** Recorta y valida un texto obligatorio con largo máximo en caracteres. */
function validar_texto($valor, string $campo, string $nombre_visible, int $largo_maximo): array
{
    if (!is_string($valor)) {
        return validacion_error($campo, "El {$nombre_visible} es obligatorio.");
    }
    $normalizado = trim($valor);                                   // RN-003
    if ($normalizado === '') {                                     // D-06: no empty()
        return validacion_error($campo, "El {$nombre_visible} es obligatorio.");
    }
    if (mb_strlen($normalizado, 'UTF-8') > $largo_maximo) {        // RN-004
        return validacion_error($campo, "El {$nombre_visible} puede tener hasta {$largo_maximo} caracteres.");
    }
    return validacion_ok($normalizado);
}

function validar_autor($valor): array
{
    return validar_texto($valor, 'autor', 'nombre', LARGO_MAXIMO_AUTOR);
}

function validar_contenido($valor): array
{
    return validar_texto($valor, 'contenido', 'texto', LARGO_MAXIMO_CONTENIDO);
}

/** Acepta un entero positivo, o un string de solo dígitos que lo represente. */
function validar_comentario_id($valor): array
{
    if (is_int($valor) && $valor > 0) {
        return validacion_ok($valor);
    }
    if (is_string($valor) && preg_match('/^[1-9][0-9]{0,9}$/', $valor) === 1) {
        return validacion_ok((int) $valor);
    }
    return validacion_error('comentario_id', 'El comentario al que respondés no es válido.');
}

/** Spec 003 (RF-ANI-004): opcional. Ausente o null = nivel 1; si no, entero positivo. */
function validar_respuesta_padre_id($valor): array
{
    if ($valor === null) {
        return validacion_ok(null);
    }
    if (is_int($valor) && $valor > 0) {
        return validacion_ok($valor);
    }
    if (is_string($valor) && preg_match('/^[1-9][0-9]{0,9}$/', $valor) === 1) {
        return validacion_ok((int) $valor);
    }
    return validacion_error('respuesta_padre_id', 'La respuesta a la que contestás no es válida.');
}

/**
 * Valida varios campos y devuelve el primer error, o todos los valores normalizados.
 * @param array<string, array> $resultados  campo => resultado de un validar_*
 */
function validacion_combinar(array $resultados): array
{
    $valores = [];
    foreach ($resultados as $campo => $r) {
        if ($r['ok'] === false) {
            return $r;
        }
        $valores[$campo] = $r['valor'];
    }
    return validacion_ok($valores);
}
