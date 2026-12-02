<?php
/**
 * Deja la base configurada VACÍA (borra todas sus tablas y vistas) para empezar el catálogo v3 de cero.
 * ES IRREVERSIBLE: antes exportá una copia desde phpMyAdmin (Exportar → Rápido → SQL).
 *
 * Uso:  php bin/vaciar_base.php
 * Pide escribir el nombre de la base para confirmar. Después abrí /instalar en el navegador.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Config;
use App\Core\Db;

$base = (string)Config::get('db.nombre');
$pdo  = Db::pdo();

$tablas = $pdo->query("SELECT TABLE_NAME, TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() ORDER BY TABLE_NAME")->fetchAll();
if (!$tablas) {
    echo "La base «{$base}» ya está vacía. Abrí /instalar en el navegador.\n";
    exit(0);
}

echo "Base: {$base}  ({$tablas[0]['TABLE_NAME']} … {$tablas[count($tablas) - 1]['TABLE_NAME']})\n";
echo "Se van a BORRAR " . count($tablas) . " tablas con todo su contenido:\n";
foreach ($tablas as $t) {
    echo "  - {$t['TABLE_NAME']}\n";
}
echo "\n¿Exportaste una copia de seguridad? Para confirmar, escribí el nombre de la base ({$base}): ";
$resp = trim((string)fgets(STDIN));
if ($resp !== $base) {
    echo "No coincide. No se borró nada.\n";
    exit(1);
}

$pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
foreach ($tablas as $t) {
    $quoted = '`' . str_replace('`', '``', $t['TABLE_NAME']) . '`';
    $pdo->exec(($t['TABLE_TYPE'] === 'VIEW' ? 'DROP VIEW ' : 'DROP TABLE ') . $quoted);
}
$pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
echo "Listo: la base quedó vacía. Ahora abrí /instalar en el navegador.\n";
