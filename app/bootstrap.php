<?php
/**
 * Arranque común: configuración, autoload, sesión y manejo de errores.
 * Lo incluyen public/index.php y los scripts de bin/.
 */

declare(strict_types=1);

define('RAIZ', dirname(__DIR__));

$rutaConfig = RAIZ . '/config/config.php';
if (!is_file($rutaConfig)) {
    http_response_code(500);
    exit('Falta config/config.php. Copiá config/config.example.php como config.php y completalo.');
}

spl_autoload_register(function (string $clase): void {
    if (!str_starts_with($clase, 'App\\')) {
        return;
    }
    $archivo = RAIZ . '/app/' . str_replace('\\', '/', substr($clase, 4)) . '.php';
    if (is_file($archivo)) {
        require $archivo;
    }
});

require RAIZ . '/app/Core/helpers.php';

App\Core\Config::cargar(require $rutaConfig);

date_default_timezone_set(App\Core\Config::get('app.zona_horaria', 'America/Argentina/Tucuman'));

if (App\Core\Config::get('app.debug')) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}

if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    session_name('IMPERIO_V3');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => App\Core\Config::get('app.base_path') ?: '/',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();
}
