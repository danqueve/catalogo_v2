<?php
/** Búsqueda. Variables: $q, $productos, $menu. */
$tarjeta = RAIZ . '/app/Views/publico/partials/tarjeta.php';
?>
<div class="envoltura">
  <div class="titulo-pagina">
    <h1><?= $q !== '' ? 'Resultados para “' . e($q) . '”' : 'Buscar' ?></h1>
    <?php if ($q !== ''): ?><span><?= count($productos) ?> <?= count($productos) === 1 ? 'producto' : 'productos' ?></span><?php endif ?>
  </div>

  <?php if ($productos): ?>
    <div class="grilla bloque">
      <?php foreach ($productos as $p) require $tarjeta ?>
    </div>
  <?php else: ?>
    <section class="vacio">
      <h2><?= $q !== '' ? 'No encontramos productos con esa búsqueda' : 'Escribí lo que estás buscando' ?></h2>
      <?php if ($menu): ?>
        <p>Probá con otra palabra o mirá las categorías:</p>
        <nav class="chips chips-centro" aria-label="Categorías">
          <?php foreach ($menu as $c): ?>
            <a class="chip" href="<?= url('categoria/' . $c['slug']) ?>"><?= e($c['nombre']) ?></a>
          <?php endforeach ?>
        </nav>
      <?php endif ?>
    </section>
  <?php endif ?>
</div>
