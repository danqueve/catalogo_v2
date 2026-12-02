<?php
/** Funciones cortas usadas en controladores y vistas. */

use App\Core\Config;
use App\Core\Csrf;

/** Escapa texto para HTML. */
function e(mixed $valor): string
{
    return htmlspecialchars((string)($valor ?? ''), ENT_QUOTES, 'UTF-8');
}

/** URL interna del sitio: url('admin/usuarios') → /cat3/admin/usuarios */
function url(string $ruta = ''): string
{
    $base = rtrim((string)Config::get('app.base_path', ''), '/');
    return $base . '/' . ltrim($ruta, '/');
}

/** URL absoluta (para compartir y metadatos). */
function url_absoluta(string $ruta = ''): string
{
    return rtrim((string)Config::get('app.url', ''), '/') . '/' . ltrim($ruta, '/');
}

/** Recurso estático versionado por fecha de modificación (evita caché vieja). */
function asset(string $ruta): string
{
    $archivo = RAIZ . '/public/assets/' . ltrim($ruta, '/');
    $v = is_file($archivo) ? '?v=' . filemtime($archivo) : '';
    return url('assets/' . ltrim($ruta, '/')) . $v;
}

function redirigir(string $ruta): never
{
    header('Location: ' . (str_starts_with($ruta, 'http') ? $ruta : url($ruta)));
    exit;
}

function campo_csrf(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(Csrf::token()) . '">';
}

/** Mensaje de una sola vez para mostrar después de redirigir. */
function flash(string $tipo, string $mensaje): void
{
    $_SESSION['_flash'][] = ['tipo' => $tipo, 'mensaje' => $mensaje];
}

function flashes(): array
{
    $f = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $f;
}

/** Valor enviado en el formulario anterior (para no perder lo tipeado si hubo error). */
function viejo(string $campo, mixed $porDefecto = ''): mixed
{
    return $_SESSION['_viejo'][$campo] ?? $porDefecto;
}

function recordar_formulario(array $datos): void
{
    unset($datos['_csrf'], $datos['clave'], $datos['clave2']);
    $_SESSION['_viejo'] = $datos;
}

function olvidar_formulario(): void
{
    unset($_SESSION['_viejo']);
}

/** "Heladera Samsung 300 L" → "heladera-samsung-300-l" */
function slug(string $texto, int $largo = 150): string
{
    $t = mb_strtolower(trim($texto), 'UTF-8');
    $t = strtr($t, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
    $t = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $t) ?: $t;
    $t = preg_replace('/[^a-z0-9]+/', '-', $t);
    return substr(trim($t, '-'), 0, $largo);
}

function fecha_hora(?string $fecha): string
{
    return $fecha ? date('d/m/Y H:i', strtotime($fecha)) : '—';
}
