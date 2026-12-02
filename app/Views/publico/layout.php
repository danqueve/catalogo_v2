<?php
/**
 * Layout del sitio público (diseño "A · Azul Imperio").
 * Variables: $titulo, $contenido; opcionales $descripcion, $canonica, $imagenOg, $noIndexar, $q.
 * Los píxeles de Google y Meta se cargan solo con app.analytics = true (por defecto: cuando debug está apagado).
 */
$descripcion ??= 'Muebles, electrodomésticos y más en cuotas semanales, mensuales o con tarjeta.';
$imagenOg    ??= url_absoluta('assets/img/og-imperio.jpg');
$esLista      = str_ends_with(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '', '/lista');
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titulo) ?></title>
  <meta name="description" content="<?= e($descripcion) ?>">
  <?php if (!empty($noIndexar)): ?><meta name="robots" content="noindex, follow"><?php endif ?>
  <?php if (!empty($canonica)): ?><link rel="canonical" href="<?= e($canonica) ?>"><?php endif ?>
  <meta name="theme-color" content="#1F5FA6">

  <meta property="og:type"        content="website">
  <meta property="og:site_name"   content="Imperio Comercial">
  <meta property="og:locale"      content="es_AR">
  <meta property="og:title"       content="<?= e($titulo) ?>">
  <meta property="og:description" content="<?= e($descripcion) ?>">
  <meta property="og:image"       content="<?= e($imagenOg) ?>">
  <?php if (!empty($canonica)): ?><meta property="og:url" content="<?= e($canonica) ?>"><?php endif ?>
  <meta name="twitter:card"       content="summary_large_image">

  <link rel="icon" type="image/png" sizes="32x32" href="<?= asset('img/favicon-32.png') ?>">
  <link rel="icon" type="image/png" sizes="192x192" href="<?= asset('img/icono-192.png') ?>">
  <link rel="apple-touch-icon" href="<?= asset('img/apple-touch-icon.png') ?>">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@62..125,700..800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('css/sitio.css') ?>">

  <?php if (App\Core\Config::get('app.analytics', !App\Core\Config::get('app.debug', false))): ?>
  <?php require RAIZ . '/app/Views/publico/partials/analytics.php' ?>
  <?php endif ?>
</head>
<body>
  <a class="saltar" href="#contenido">Saltar al contenido</a>

  <header class="cab">
    <div class="cab-in">
      <a class="marca" href="<?= url('/') ?>" aria-label="Imperio Comercial, inicio">
        <img src="<?= asset('img/logo-marca.png') ?>" alt="" width="40" height="35">
        <span class="marca-txt"><b>IMPERIO</b><small>COMERCIAL</small></span>
      </a>
      <form class="cab-buscar" action="<?= url('buscar') ?>" method="get" role="search">
        <label class="campo-buscar">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
          <input type="search" name="q" value="<?= e($q ?? '') ?>" placeholder="¿Qué estás buscando?" aria-label="Buscar productos" enterkeyhint="search">
        </label>
      </form>
      <a class="btn-precios<?= $esLista ? ' activo' : '' ?>" href="<?= url('lista') ?>">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h10"/></svg>
        Precios
      </a>
    </div>
  </header>

  <main id="contenido">
    <?= $contenido ?>
  </main>

  <footer class="pie">
    <div class="pie-in">
      <img src="<?= asset('img/logo-oscuro.png') ?>" alt="Imperio Comercial" width="84" height="99" loading="lazy">
      <nav class="pie-links" aria-label="Pie">
        <a href="<?= url('/') ?>">Inicio</a>
        <a href="<?= url('lista') ?>">Lista de precios</a>
      </nav>
      <p>Tucumán · Santiago del Estero · Catamarca</p>
      <p class="pie-chico">Precios sujetos a modificación sin previo aviso.</p>
    </div>
  </footer>

  <div class="aviso" id="aviso" role="status" aria-live="polite" hidden></div>
  <script src="<?= asset('js/sitio.js') ?>" defer></script>
</body>
</html>
