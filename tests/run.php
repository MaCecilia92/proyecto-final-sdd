<?php
// Evaluador externo (ADR-004). Uso:  php tests/run.php
// 1) recrea la base de pruebas desde sql/schema.sql
// 2) levanta la app con el servidor integrado de PHP
// 3) corre cada caso con la base vacía y termina en PASA o FALLA (código de salida 0 / 1)

declare(strict_types=1);
require __DIR__ . '/lib.php';

$raiz = dirname(__DIR__);

// Configuración de la base de pruebas: nunca la base real (AGENTS.md).
$entorno = [
    'DB_HOST' => getenv('DB_HOST') ?: '127.0.0.1',
    'DB_PORT' => getenv('DB_PORT') ?: '3306',
    'DB_NAME' => getenv('DB_NAME_TEST') ?: 'app_comentarios_test',
    'DB_USER' => getenv('DB_USER') ?: 'root',
    'DB_PASS' => getenv('DB_PASS') ?: '',
];
if (!str_ends_with($entorno['DB_NAME'], '_test')) {
    fwrite(STDERR, "La base de pruebas tiene que terminar en _test (se recrea en cada corrida).\n");
    exit(2);
}
foreach ($entorno as $k => $v) {
    putenv("{$k}={$v}");
}

// 1) Base limpia
try {
    $admin = new PDO(
        "mysql:host={$entorno['DB_HOST']};port={$entorno['DB_PORT']};charset=utf8mb4",
        $entorno['DB_USER'],
        $entorno['DB_PASS'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    $admin->exec("DROP DATABASE IF EXISTS `{$entorno['DB_NAME']}`");
    $admin->exec("CREATE DATABASE `{$entorno['DB_NAME']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $admin->exec("USE `{$entorno['DB_NAME']}`");
    $admin->exec((string) file_get_contents("{$raiz}/sql/schema.sql"));
} catch (PDOException $e) {
    fwrite(STDERR, "No se pudo preparar la base de pruebas: {$e->getMessage()}\n");
    exit(2);
}

// 2) Servidor
$puerto = (int) (getenv('PUERTO_TEST') ?: 8765);
putenv("URL_API=http://127.0.0.1:{$puerto}/api/conversacion.php");
$servidor = proc_open(
    [PHP_BINARY, '-S', "127.0.0.1:{$puerto}", '-t', $raiz],
    [0 => ['pipe', 'r'], 1 => ['file', sys_get_temp_dir() . '/servidor_test.log', 'w'], 2 => ['file', sys_get_temp_dir() . '/servidor_test.log', 'a']],
    $tuberias,
    $raiz,
    array_merge(getenv(), $entorno)
);
register_shutdown_function(function () use ($servidor) {
    proc_terminate($servidor);
});
for ($i = 0; $i < 50; $i++) {
    if (@fsockopen('127.0.0.1', $puerto)) {
        break;
    }
    usleep(100000);
}

// 3) Casos
foreach (glob(__DIR__ . '/casos_*.php') as $archivo) {
    require $archivo;
}

$fallas = 0;
echo "Evaluador · spec 001-conversacion\n" . str_repeat('-', 60) . "\n";
foreach ($GLOBALS['casos'] as $c) {
    try {
        vaciar_base();
        ($c['prueba'])();
        echo "  ok    {$c['id']}  {$c['descripcion']}\n";
    } catch (Throwable $e) {
        $fallas++;
        echo "  FALLA {$c['id']}  {$c['descripcion']}\n        → {$e->getMessage()}\n";
    }
}
$total = count($GLOBALS['casos']);
echo str_repeat('-', 60) . "\n";
echo $fallas === 0 ? "PASA  ({$total}/{$total})\n" : "FALLA ({$fallas} de {$total} casos fallan)\n";
exit($fallas === 0 ? 0 : 1);
