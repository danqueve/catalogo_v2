<?php
/** Inicio. Variables: $menu, $destacados, $secciones, $rango. */
$tarjeta = RAIZ . '/app/Views/publico/partials/tarjeta.php';
?>
<div class="envoltura">
  <section class="hero">
    <span class="hero-sup">Comprá hoy, pagá de a poco</span>
    <h1><?= $rango ? 'Cuotas semanales de ' . $rango['min'] . ' a ' . $rango['max'] . ' semanas' : 'Comprá en cuotas' ?></h1>
    <p>También en planes mensuales y con Visa o Mastercard.</p>
    <a class="btn btn-blanco" href="<?= url('lista') ?>">Ver lista de precios</a>
  </section>

  <?php if ($menu): ?>
    <nav class="chips" aria-label="Categorías">
      <?php foreach ($menu as $c): ?>
        <a class="chip" href="<?= url('categoria/' . $c['slug']) ?>"><?= e($c['nombre']) ?></a>
      <?php endforeach ?>
    </nav>
  <?php endif ?>

  <?php if ($destacados): ?>
    <section class="bloque">
      <div class="bloque-cab">
        <h2>Destacados</h2>
      </div>
      <div class="grilla">
        <?php foreach ($destacados as $p) require $tarjeta ?>
      </div>
    </section>
  <?php endif ?>

  <?php foreach ($secciones as $s): if (!$s['productos']) continue; ?>
    <section class="bloque">
      <div class="bloque-cab">
        <h2><?= e($s['categoria']['nombre']) ?></h2>
        <a href="<?= url('categoria/' . $s['categoria']['slug']) ?>">Ver todo (<?= (int)$s['categoria']['total'] ?>)</a>
      </div>
      <div class="grilla">
        <?php foreach ($s['productos'] as $p) require $tarjeta ?>
      </div>
    </section>
  <?php endforeach ?>

  <?php if (!$menu): ?>
    <section class="vacio">
      <h2>Estamos cargando el catálogo</h2>
      <p>Muy pronto vas a ver acá todos los productos con sus cuotas.</p>
    </section>
  <?php endif ?>

  <a class="aviso-lista" href="<?= url('lista') ?>">
    <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/></svg>
    <span>
      <strong>Lista de precios completa</strong>
      <span>Todos los productos y todas las cuotas, por categoría.</span>
    </span>
  </a>
</div>
