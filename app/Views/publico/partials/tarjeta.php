<?php
/** Tarjeta de producto para grillas. Espera $p (de Catalogo::productos). */
use App\Services\Financiacion as F;
use App\Services\Imagenes;
$sinStock = !(int)$p['en_stock'];
?>
<a class="tarjeta<?= $sinStock ? ' sin-stock' : '' ?>" href="<?= url('producto/' . $p['slug']) ?>">
  <span class="tarjeta-foto">
    <?php if ($p['miniatura']): ?>
      <img src="<?= e(Imagenes::url($p['miniatura'])) ?>" alt="" loading="lazy" decoding="async">
    <?php else: ?>
      <?php require __DIR__ . '/sin_foto.php' ?>
    <?php endif ?>
    <?php if ($sinStock): ?><span class="pill pill-gris">Sin stock</span><?php endif ?>
  </span>
  <span class="tarjeta-info">
    <span class="tarjeta-nombre"><?= e($p['nombre']) ?></span>
    <?php if ($p['desde']): ?>
      <span class="tarjeta-desde"><?= (int)$p['desde']['cantidad'] ?> cuotas de</span>
      <span class="precio"><?= F::pesos($p['desde']['cuota']) ?><small> /<?= e($p['desde']['abrev']) ?></small></span>
    <?php endif ?>
    <span class="tarjeta-contado">Contado <?= F::pesos($p['calc']['contado']) ?></span>
  </span>
</a>
