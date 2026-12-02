<?php
/** Ficha de producto. Variables: $p (con calc), $fotos, $relacionados. */
use App\Services\Financiacion as F;
use App\Services\Imagenes;
$tarjeta = RAIZ . '/app/Views/publico/partials/tarjeta.php';
$sinStock = !(int)$p['en_stock'];
?>
<div class="envoltura ficha">
  <nav class="migas" aria-label="Ubicación">
    <a href="<?= url('/') ?>">Inicio</a>
    <?php if ($p['padre_id']): ?>
      <span aria-hidden="true">›</span><a href="<?= url('categoria/' . $p['padre_slug']) ?>"><?= e($p['categoria_padre']) ?></a>
    <?php endif ?>
    <span aria-hidden="true">›</span><a href="<?= url('categoria/' . $p['categoria_slug']) ?>"><?= e($p['categoria_nombre']) ?></a>
  </nav>

  <div class="ficha-cols">
    <div class="galeria" data-galeria>
      <div class="galeria-fotos" tabindex="0" aria-label="Fotos del producto">
        <?php if ($fotos): foreach ($fotos as $i => $f): ?>
          <img src="<?= e(Imagenes::url($f['archivo'])) ?>" alt="<?= e($p['nombre']) ?><?= count($fotos) > 1 ? ' – foto ' . ($i + 1) : '' ?>"
               <?= $f['ancho'] ? 'width="' . (int)$f['ancho'] . '" height="' . (int)$f['alto'] . '"' : '' ?>
               <?= $i ? 'loading="lazy"' : 'fetchpriority="high"' ?> decoding="async">
        <?php endforeach; else: ?>
          <?php require RAIZ . '/app/Views/publico/partials/sin_foto.php' ?>
        <?php endif ?>
      </div>
      <?php if (count($fotos) > 1): ?>
        <div class="galeria-minis" role="group" aria-label="Elegir foto">
          <?php foreach ($fotos as $i => $f): ?>
            <button type="button" data-ir="<?= $i ?>" aria-label="Ver foto <?= $i + 1 ?>"<?= $i ? '' : ' aria-current="true"' ?>>
              <img src="<?= e(Imagenes::url($f['miniatura'])) ?>" alt="" loading="lazy">
            </button>
          <?php endforeach ?>
        </div>
      <?php endif ?>
    </div>

    <div class="ficha-info">
      <span class="pill <?= $sinStock ? 'pill-gris' : 'pill-verde' ?>"><?= $sinStock ? 'Sin stock por el momento' : 'En stock' ?></span>
      <h1><?= e($p['nombre']) ?></h1>
      <?php if ($p['codigo']): ?><p class="ficha-codigo">Código <?= e($p['codigo']) ?></p><?php endif ?>
      <?php if (trim((string)$p['descripcion']) !== ''): ?>
        <div class="ficha-desc"><?= nl2br(e(trim($p['descripcion']))) ?></div>
      <?php endif ?>

      <div class="contado">
        <span>Contado</span>
        <strong><?= F::pesos($p['calc']['contado']) ?></strong>
      </div>

      <?php require RAIZ . '/app/Views/publico/partials/planes.php' ?>

      <p class="nota">Precios sujetos a modificación sin previo aviso.</p>

      <div class="barra-accion">
        <?php $claseBoton = 'btn btn-azul btn-ancho'; require RAIZ . '/app/Views/publico/partials/compartir.php' ?>
      </div>
    </div>
  </div>

  <?php if ($relacionados): ?>
    <section class="bloque">
      <div class="bloque-cab">
        <h2>También en <?= e($p['categoria_nombre']) ?></h2>
        <a href="<?= url('categoria/' . $p['categoria_slug']) ?>">Ver todo</a>
      </div>
      <div class="grilla">
        <?php foreach ($relacionados as $p) require $tarjeta ?>
      </div>
    </section>
  <?php endif ?>
</div>
