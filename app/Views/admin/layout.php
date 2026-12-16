<?php
use App\Core\Auth;

$yo = Auth::usuario();
$rutaActual = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
$activo = fn(string $ruta) => str_starts_with($rutaActual, url($ruta)) ? 'is-active' : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title><?= e($titulo ?? 'Panel') ?> · Panel Imperio</title>
  <link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
</head>
<body class="adm">

<header class="adm-top">
  <button class="adm-menu-btn" type="button" aria-label="Abrir menú" data-menu-toggle>
    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
  </button>
  <a href="<?= url('admin') ?>" class="adm-brand">Imperio <span>Panel</span></a>
  <?php if ($yo): ?>
    <div class="adm-user">
      <span class="adm-user-name"><?= e($yo['nombre']) ?></span>
      <span class="adm-badge adm-badge--<?= e($yo['rol']) ?>"><?= e(Auth::ROLES[$yo['rol']] ?? $yo['rol']) ?></span>
      <form method="post" action="<?= url('admin/logout') ?>">
        <?= campo_csrf() ?>
        <button type="submit" class="adm-btn adm-btn--ghost adm-btn--sm">Salir</button>
      </form>
    </div>
  <?php endif; ?>
</header>

<div class="adm-shell">
  <nav class="adm-nav" data-menu>
    <a href="<?= url('admin') ?>" class="<?= $rutaActual === url('admin') ? 'is-active' : '' ?>">Panel</a>
    <span class="adm-nav-sep">Catálogo</span>
    <a href="<?= url('admin/productos') ?>" class="<?= $activo('admin/productos') ?>">Productos</a>
    <a href="<?= url('admin/categorias') ?>" class="<?= $activo('admin/categorias') ?>">Categorías</a>
    <a href="<?= url('admin/lista') ?>" class="<?= $activo('admin/lista') ?>">Lista de precios</a>
    <?php if (Auth::esAdmin()): ?>
      <span class="adm-nav-sep">Administración</span>
      <a href="<?= url('admin/dptuc') ?>" class="<?= $activo('admin/dptuc') ?>">Comparar con DPtuc</a>
      <a href="<?= url('admin/parametros') ?>" class="<?= $activo('admin/parametros') ?>">Parámetros financieros</a>
      <a href="<?= url('admin/usuarios') ?>" class="<?= $activo('admin/usuarios') ?>">Usuarios</a>
      <a href="<?= url('admin/historial') ?>" class="<?= $activo('admin/historial') ?>">Historial</a>
    <?php endif; ?>
    <span class="adm-nav-sep"></span>
    <a href="<?= url('/') ?>" target="_blank" rel="noopener">Ver sitio ↗</a>
  </nav>

  <main class="adm-main">
    <?php foreach (flashes() as $f): ?>
      <div class="adm-alert adm-alert--<?= e($f['tipo']) ?>" role="status"><?= e($f['mensaje']) ?></div>
    <?php endforeach; ?>
    <?= $contenido ?>
  </main>
</div>

<script src="<?= asset('js/admin.js') ?>" defer></script>
</body>
</html>
