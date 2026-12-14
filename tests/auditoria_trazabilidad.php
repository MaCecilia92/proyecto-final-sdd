<?php
// Auditoría de trazabilidad (S11–S12). Uso:  php tests/auditoria_trazabilidad.php
// No necesita base de datos. Revisa que spec, tests, código y decisiones sigan conectados.

declare(strict_types=1);

$raiz = dirname(__DIR__);
$problemas = [];
$controles = 0;

function leer(string $ruta): string
{
    return is_file($ruta) ? (string) file_get_contents($ruta) : '';
}

/** Código PHP sin comentarios, para no confundir una explicación con una infracción. */
function codigo_sin_comentarios(string $ruta): string
{
    $salida = '';
    foreach (token_get_all(leer($ruta)) as $t) {
        if (is_array($t) && in_array($t[0], [T_COMMENT, T_DOC_COMMENT], true)) {
            continue;
        }
        $salida .= is_array($t) ? $t[1] : $t;
    }
    return $salida;
}

function ids(string $patron, string $texto): array
{
    preg_match_all($patron, $texto, $m);
    return array_values(array_unique($m[0]));
}

// Todas las specs: specs/NNN-nombre/{requirements,design,trazabilidad}.md
$specs = glob("{$raiz}/specs/*", GLOB_ONLYDIR);
$requisitos = '';
$diseno = '';
foreach ($specs as $dir) {
    $requisitos .= leer("{$dir}/requirements.md");
    $diseno     .= leer("{$dir}/design.md");
}
$tests = '';
foreach (glob("{$raiz}/tests/casos_*.php") as $f) {
    $tests .= leer($f);
}

// 1. Cada criterio de la spec tiene su test, y cada test verifica un criterio de la spec.
$controles++;
$ca_spec  = ids('/CA-[A-Z]{3}-\d{2}/', $requisitos);
preg_match_all("/caso\('(CA-[A-Z]{3}-\d{2})'/", $tests, $m);
// ADR-007: los tests de navegador del front también verifican criterios: test('CA-… ') o test(`CA-… `)
$tests_front = '';
foreach (glob("{$raiz}/tests/frontend/*.spec.js") as $f) {
    $tests_front .= leer($f);
}
preg_match_all("/\btest\(\s*['`](CA-[A-Z]{3}-\d{2})\s/", $tests_front, $mf);
$ca_tests = array_values(array_unique(array_merge($m[1], $mf[1])));
foreach (array_diff($ca_spec, $ca_tests) as $id) {
    $problemas[] = "{$id} está en requirements.md pero no tiene test.";
}
foreach (array_diff($ca_tests, $ca_spec) as $id) {
    $problemas[] = "{$id} tiene test pero no está en requirements.md.";
}

// 2. Cada requisito RF y cada criterio CA aparece en la matriz de trazabilidad de SU spec.
$controles++;
foreach ($specs as $dir) {
    $req_spec = leer("{$dir}/requirements.md");
    $traza    = leer("{$dir}/trazabilidad.md");
    $nombre   = basename($dir);
    if ($traza === '') {
        $problemas[] = "specs/{$nombre} no tiene trazabilidad.md.";
        continue;
    }
    // Solo los IDs que esta spec DEFINE (primera columna de sus tablas), no los que menciona de otras.
    preg_match_all('/^\|\s*((?:RF|CA)-[A-Z]{3}-\d{2,3})\s*\|/m', $req_spec, $definidos);
    foreach (array_unique($definidos[1]) as $id) {
        if (strpos($traza, $id) === false) {
            $problemas[] = "{$id} no aparece en specs/{$nombre}/trazabilidad.md.";
        }
    }
}

// 3. Cada ADR citado en el diseño existe como archivo.
$controles++;
foreach (ids('/ADR-\d{3}/', $diseno) as $adr) {
    if (glob("{$raiz}/docs/adr/{$adr}-*.md") === []) {
        $problemas[] = "{$adr} se cita en design.md pero no existe en docs/adr/.";
    }
}

// 4. ADR-002: en js/ el texto se asigna con textContent, nunca como HTML.
$controles++;
foreach (glob("{$raiz}/js/*.js") as $f) {
    foreach (file($f) as $n => $linea) {
        if (preg_match('/\.(innerHTML|outerHTML)\s*[+]?=|insertAdjacentHTML|document\.write/', $linea)) {
            $problemas[] = sprintf('ADR-002: %s:%d asigna HTML: %s', basename($f), $n + 1, trim($linea));
        }
    }
}

// 5. D-07: no hay SQL fuera de api/acceso_datos.php.
$controles++;
foreach (glob("{$raiz}/api/*.php") as $f) {
    if (basename($f) === 'acceso_datos.php') {
        continue;
    }
    if (preg_match('/\b(SELECT\s.+\sFROM|INSERT\s+INTO|UPDATE\s+\w+\s+SET|DELETE\s+FROM)\b/i', codigo_sin_comentarios($f))) {
        $problemas[] = 'D-07: ' . basename($f) . ' tiene SQL; tiene que estar en acceso_datos.php.';
    }
}

// 6. D-06: no se usa empty() ni strlen() para validar textos.
$controles++;
if (preg_match('/\b(empty|strlen)\s*\(/', codigo_sin_comentarios("{$raiz}/api/validacion.php"))) {
    $problemas[] = 'D-06: validacion.php usa empty() o strlen(); usar trim + === \'\' y mb_strlen.';
}

// 6b. ADR-006: validacion.php no usa trim() (solo conoce espacios ASCII).
if (preg_match('/(?<![\w>])trim\s*\(/', codigo_sin_comentarios("{$raiz}/api/validacion.php"))) {
    $problemas[] = 'ADR-006: validacion.php usa trim(); usar recortar_texto() (recorte Unicode).';
}

// 7. ADR-003: la API no ofrece borrado.
$controles++;
if (preg_match('/\bDELETE\b/', codigo_sin_comentarios("{$raiz}/api/acceso_datos.php"))) {
    $problemas[] = 'ADR-003: acceso_datos.php tiene un DELETE; el borrado está fuera de alcance.';
}

echo "Auditoría de trazabilidad · {$controles} controles\n" . str_repeat('-', 60) . "\n";
if ($problemas === []) {
    printf("  %d specs · %d criterios con test · %d requisitos trazados\n", count($specs), count($ca_spec), count(ids('/RF-[A-Z]{3}-\d{3}/', $requisitos)));
    echo "PASA\n";
    exit(0);
}
foreach ($problemas as $p) {
    echo "  FALLA {$p}\n";
}
echo "FALLA (" . count($problemas) . " problemas)\n";
exit(1);
