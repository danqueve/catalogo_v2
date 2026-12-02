<?php
/** Categoría. Variables: $cat, $principal (del menú, con hijas), $productos. */
$tarjeta = RAIZ . '/app/Views/publico/partials/tarjeta.php';
$principalSlug = $cat['padre_slug'] ?: $cat['slug'];
?>
<div class="envoltura">
  <nav class="migas" aria-label="Ubicación">
    <a href="<?= url('/') ?>">Inicio</a>
    <?php if ($cat['padre_id']): ?>
      <span aria-hidden="true">›</span><a href="<?= url('categoria/' . $cat['padre_slug']) ?>"><?= e($cat['padre_nombre']) ?></a>
    <?php endif ?>
  </nav>

  <div class="titulo-pagina">
    <h1><?= e($cat['nombre']) ?></h1>
    <span><?= count($productos) ?> <?= count($productos) === 1 ? 'producto' : 'productos' ?></span>
  </div>

  <?php if ($principal && $principal['hijas']): ?>
    <nav class="chips" aria-label="Subcategorías">
      <a class="chip<?= $cat['slug'] === $principalSlug ? ' activo' : '' ?>" href="<?= url('categoria/' . $principalSlug) ?>"<?= $cat['slug'] === $principalSlug ? ' aria-current="page"' : '' ?>>Todo</a>
      <?php foreach ($principal['hijas'] as $h): $activa = $h['slug'] === $cat['slug']; ?>
        <a class="chip<?= $activa ? ' activo' : '' ?>" href="<?= url('categoria/' . $h['slug']) ?>"<?= $activa ? ' aria-current="page"' : '' ?>><?= e($h['nombre']) ?></a>
      <?php endforeach ?>
    </nav>
  <?php endif ?>

  <?php if ($productos): ?>
    <div class="grilla bloque">
      <?php foreach ($productos as $p) require $tarjeta ?>
    </div>
  <?php else: ?>
    <section class="vacio">
      <h2>Todavía no hay productos acá</h2>
      <p><a href="<?= url('/') ?>">Volver al inicio</a></p>
    </section>
  <?php endif ?>
</div>
