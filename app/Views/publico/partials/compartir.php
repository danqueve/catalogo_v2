<?php
/** Botón "Compartir con foto". Espera $p (con calc y foto). Ver sitio.js → compartir(). */
use App\Services\Compartir;
$claseBoton ??= 'btn btn-azul';
?>
<button type="button" class="<?= e($claseBoton) ?>" data-compartir="<?= e(Compartir::datos($p)) ?>">
  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.6 13.5 6.8 4M15.4 6.5l-6.8 4"/></svg>
  <?= $p['foto'] ? 'Compartir con foto' : 'Compartir' ?>
</button>
