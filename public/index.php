<?php
/** Único punto de entrada web: todas las URLs pasan por acá (ver .htaccess). */

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Router;

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: SAMEORIGIN');

$r = new Router();
require RAIZ . '/app/rutas.php';

try {
    $r->despachar($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
} catch (PDOException $e) {
    $codigo = (int)($e->errorInfo[1] ?? 0);
    $uri = $_SERVER['REQUEST_URI'] ?? '';
    // 1049: la base no existe → instalar.
    // 1146: falta una tabla → o no se instaló, o hay una migración nueva sin aplicar.
    if ($codigo === 1049 && !str_contains($uri, '/instalar')) {
        redirigir('instalar');
    }
    if ($codigo === 1146) {
        if (!App\Controllers\Admin\InstalarController::estaInstalado()) {
            if (!str_contains($uri, '/instalar')) redirigir('instalar');
        } elseif (rtrim(parse_url($uri, PHP_URL_PATH) ?: '', '/') !== rtrim(url('admin'), '/')) {
            flash('warn', 'Hay una actualización de la base pendiente: aplicala desde el panel para usar esta sección.');
            redirigir('admin');
        }
    }
    throw $e;
}
