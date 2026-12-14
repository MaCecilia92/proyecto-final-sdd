<?php
// Configuración de la base (D-10). Valores por defecto: XAMPP local.
// En CI y en los tests se sobrescriben con variables de entorno.

function config_valor(string $nombre, string $por_defecto): string
{
    $valor = getenv($nombre);
    return ($valor === false || $valor === '') ? $por_defecto : $valor;
}

define('DB_HOST', config_valor('DB_HOST', '127.0.0.1'));
define('DB_PORT', config_valor('DB_PORT', '3306'));
define('DB_NAME', config_valor('DB_NAME', 'app_comentarios_sdd'));
define('DB_USER', config_valor('DB_USER', 'root'));
define('DB_PASS', getenv('DB_PASS') === false ? '' : (string) getenv('DB_PASS'));
