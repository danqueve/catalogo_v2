<?php
/**
 * Aplica las migraciones pendientes desde la consola (alternativa al botón del panel).
 * Uso:  php bin/migrar.php
 * En WAMP: C:\wamp64\bin\php\php8.x.x\php.exe bin\migrar.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require dirname(__DIR__) . '/app/bootstrap.php';

$m = App\Core\Migrador::prepararBase();
$pend = $m->pendientes();
if (!$pend) {
    echo "La base ya está al día.\n";
    exit(0);
}
echo "Aplicando:\n";
foreach ($m->aplicarPendientes() as $archivo) {
    echo "  ✓ {$archivo}\n";
}
