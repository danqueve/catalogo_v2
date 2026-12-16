<?php
/**
 * Compara los costos del catálogo con los de DPtuc y guarda el resultado para el cartel del panel.
 * Pensado para cron, una vez por día después de la sincronización de DPtuc con Odoo:
 *
 *   30 6 * * *  php /ruta/al/catalogo/bin/revisar_dptuc.php >> /ruta/al/catalogo/revisar_dptuc.log 2>&1
 *
 * Sale con código 0 si la revisión se hizo (haya o no diferencias) y 1 si DPtuc no respondió.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require dirname(__DIR__) . '/app/bootstrap.php';

$pend = (new App\Core\Migrador(App\Core\Db::pdo()))->pendientes();
if ($pend) {
    fwrite(STDERR, date('Y-m-d H:i') . ' Hay migraciones pendientes (' . implode(', ', $pend) . "). Aplicalas antes: php bin/migrar.php\n");
    exit(1);
}

$r = App\Services\RevisionDptuc::ejecutar();
if (!$r['ok']) {
    fwrite(STDERR, date('Y-m-d H:i') . " Falló la revisión: {$r['error']}\n");
    exit(1);
}
echo date('Y-m-d H:i') . " Revisión hecha: {$r['distintos']} con costo distinto, {$r['sin_coincidencia']} sin coincidencia en DPtuc.\n";
