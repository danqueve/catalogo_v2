<?php
/** Lista de precios pública. Variables: $grupos, $total, $actualizado. */
use App\Services\Financiacion as F;
use App\Services\Imagenes;
$compacto = true;
?>
<div class="envoltura lista" data-lista>
  <div class="titulo-pagina">
    <h1>Lista de precios</h1>
    <span><?= (int)$total ?> productos<?= $actualizado ? ' · precios al ' . date('d/m/Y', strtotime($actualizado)) : '' ?></span>
  </div>

  <?php if ($grupos): ?>
    <div class="lista-filtros">
      <label class="campo-buscar">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 5h18l-7 8v6l-4 2v-8z"/></svg>
        <input type="search" placeholder="Filtrar por nombre o código" aria-label="Filtrar la lista" data-filtro>
      </label>
      <label class="interruptor">
        <input type="checkbox" data-solo-stock>
        <span>Solo en stock</span>
      </label>
    </div>

    <nav class="chips" aria-label="Ir a la categoría">
      <?php foreach ($grupos as $g): ?>
        <a class="chip" href="#cat-<?= e($g['slug']) ?>"><?= e($g['titulo']) ?></a>
      <?php endforeach ?>
    </nav>

    <p class="lista-vacia" data-sin-resultados hidden>No hay productos que coincidan con el filtro.</p>

    <?php foreach ($grupos as $g): ?>
      <section class="grupo" id="cat-<?= e($g['slug']) ?>" data-grupo>
        <h2 class="grupo-titulo"><?= e($g['titulo']) ?></h2>
        <?php foreach ($g['productos'] as $p): $sinStock = !(int)$p['en_stock']; ?>
          <details class="item<?= $sinStock ? ' sin-stock' : '' ?>" data-item
                   data-buscar="<?= e(mb_strtolower($p['nombre'] . ' ' . $p['codigo'], 'UTF-8')) ?>"
                   data-stock="<?= $sinStock ? 0 : 1 ?>">
            <summary>
              <span class="item-foto">
                <?php if ($p['miniatura']): ?>
                  <img src="<?= e(Imagenes::url($p['miniatura'])) ?>" alt="" loading="lazy" width="56" height="56">
                <?php else: require RAIZ . '/app/Views/publico/partials/sin_foto.php'; endif ?>
              </span>
              <span class="item-txt">
                <span class="item-nombre"><?= e($p['nombre']) ?></span>
                <span class="item-sub">
                  Contado <b><?= F::pesos($p['calc']['contado']) ?></b>
                  <?php if ($sinStock): ?> · <em>Sin stock</em><?php endif ?>
                </span>
              </span>
              <?php if ($p['desde']): ?>
                <span class="item-desde">
                  <span class="precio"><?= F::pesos($p['desde']['cuota']) ?></span>
                  <small><?= (int)$p['desde']['cantidad'] ?> <?= $p['desde']['tipo'] === 'semanal' ? 'sem.' : 'meses' ?></small>
                </span>
              <?php endif ?>
              <svg class="item-flecha" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
            </summary>
            <div class="item-cuerpo">
              <?php require RAIZ . '/app/Views/publico/partials/planes.php' ?>
              <div class="item-acciones">
                <?php $claseBoton = 'btn btn-azul'; require RAIZ . '/app/Views/publico/partials/compartir.php' ?>
                <a class="btn btn-borde" href="<?= url('producto/' . $p['slug']) ?>">Ver ficha</a>
              </div>
            </div>
          </details>
        <?php endforeach ?>
      </section>
    <?php endforeach ?>
  <?php else: ?>
    <section class="vacio">
      <h2>Estamos cargando la lista</h2>
      <p>Muy pronto vas a ver acá todos los productos con sus cuotas.</p>
    </section>
  <?php endif ?>

  <p class="nota">Precios sujetos a modificación sin previo aviso.</p>
</div>
