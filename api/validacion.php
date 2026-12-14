<?php
// Único punto de validación (D-05). Funciones puras: no tocan la base.
// Reglas: RN-001 a RN-004 (spec 001) y RN-VAL-001 a RN-VAL-003 (spec 002).
// Decisiones: D-06 (recortar antes de validar, mb_strlen, nunca empty()), D-18 a D-21 / ADR-006.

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

// ---------- Spec 002 · ADR-006: «vacío» en términos de Unicode ----------

/** D-19: quita en los extremos espacios ASCII y Unicode (\p{Z}) e invisibles de formato (\p{Cf}). */
function recortar_texto(string $texto): string
{
    return (string) preg_replace('/^[\s\p{Z}\p{Cf}]+|[\s\p{Z}\p{Cf}]+$/u', '', $texto);
}

/** D-18: al menos una letra, número, signo de puntuación o símbolo (los emojis son símbolos). */
function tiene_caracter_visible(string $texto): bool
{
    return preg_match('/[\p{L}\p{N}\p{P}\p{S}]/u', $texto) === 1;
}

/** D-20: caracteres de control, salvo salto de línea, retorno de carro y tabulación. */
function tiene_control_no_permitido(string $texto): bool
{
    return preg_match('/[^\P{Cc}\n\r\t]/u', $texto) === 1;
}

/** Recorta y valida un texto obligatorio con largo máximo en caracteres. */
function validar_texto($valor, string $campo, string $nombre_visible, int $largo_maximo): array
{
    if (!is_string($valor) || preg_match('//u', $valor) !== 1) {   // ausente o UTF-8 inválido
        return validacion_error($campo, "El {$nombre_visible} es obligatorio.");
    }
    $normalizado = recortar_texto($valor);                          // RN-003, RN-VAL-002
    if (preg_match('/^[ \t\n\r\x0B]*$/', $valor) === 1) {             // D-21: vacío o solo espacios ASCII
        return validacion_error($campo, "El {$nombre_visible} es obligatorio.");
    }
    if (!tiene_caracter_visible($normalizado)) {                    // RN-VAL-001 (D-06: no empty())
        return validacion_error($campo, "El {$nombre_visible} no puede tener solo espacios o caracteres invisibles.");
    }
    if (tiene_control_no_permitido($normalizado)) {                 // RN-VAL-003
        return validacion_error($campo, "El {$nombre_visible} tiene caracteres no permitidos.");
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
