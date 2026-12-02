<?php
use App\Services\Financiacion as F;
use App\Services\Imagenes;

$qs = fn(array $cambios) => '?' . http_build_query(array_filter(array_merge([
    'q' => $filtros['q'], 'categoria' => $filtros['categoria'] ?: null, 'stock' => $filtros['stock'] ?: null,
    'papelera' => $filtros['papelera'] ? 1 : null,
], $cambios), fn($v) => $v !== null && $v !== ''));
?>
<div class="adm-head">
  <h1 class="adm-h1"><?= e($titulo) ?> <span class="adm-muted">(<?= $total ?>)</span></h1>
  <div class="adm-actions">
    <?php if ($filtros['papelera']): ?>
      <a href="<?= url('admin/productos') ?>" class="adm-btn adm-btn--ghost">← Volver a productos</a>
    <?php else: ?>
      <a href="<?= url('admin/productos?papelera=1') ?>" class="adm-btn adm-btn--ghost">Papelera</a>
      <a href="<?= url('admin/productos/nuevo') ?>" class="adm-btn adm-btn--primary">+ Nuevo producto</a>
    <?php endif; ?>
  </div>
</div>

<form method="get" class="adm-filters adm-mb">
  <?php if ($filtros['papelera']): ?><input type="hidden" name="papelera" value="1"><?php endif; ?>
  <input type="search" name="q" value="<?= e($filtros['q']) ?>" placeholder="Buscar por nombre o código" aria-label="Buscar">
  <select name="categoria" aria-label="Categoría">
    <option value="">Todas las categorías</option>
    <?php foreach ($categorias as $id => $nombre): ?>
      <option value="<?= $id ?>" <?= $filtros['categoria'] === $id ? 'selected' : '' ?>><?= e($nombre) ?></option>
    <?php endforeach; ?>
  </select>
  <select name="stock" aria-label="Stock">
    <option value="">Con y sin stock</option>
    <option value="sin" <?= $filtros['stock'] === 'sin' ? 'selected' : '' ?>>Solo sin stock</option>
  </select>
  <button type="submit" class="adm-btn adm-btn--ghost adm-btn--sm">Filtrar</button>
  <?php if ($filtros['q'] || $filtros['categoria'] || $filtros['stock']): ?>
    <a href="<?= url('admin/productos' . ($filtros['papelera'] ? '?papelera=1' : '')) ?>" class="adm-link">Limpiar</a>
  <?php endif; ?>
</form>

<section class="adm-card">
  <?php if (!$productos): ?>
    <p class="adm-muted"><?= $filtros['papelera'] ? 'La papelera está vacía.' : 'No hay productos con esos filtros.' ?></p>
  <?php else: ?>
  <div class="adm-table-wrap">
    <table class="adm-table">
      <thead>
        <tr><th></th><th>Producto</th><th>Categoría</th><th class="adm-num">Costo</th><th class="adm-num">Contado</th><th>Stock</th><th></th></tr>
      </thead>
      <tbody>
        <?php foreach ($productos as $p): ?>
          <tr>
            <td class="adm-thumb-cell">
              <?php if ($p['miniatura']): ?>
                <img src="<?= e(Imagenes::url($p['miniatura'])) ?>" alt="" class="adm-thumb" loading="lazy">
              <?php else: ?>
                <span class="adm-thumb adm-thumb--vacia" title="Sin foto">Sin foto</span>
              <?php endif; ?>
            </td>
            <td>
              <a href="<?= url('admin/productos/' . (int)$p['id'] . '/editar') ?>" class="adm-link-strong"><?= e($p['nombre']) ?></a>
              <?php if ($p['codigo']): ?><br><span class="adm-muted">Cód. <?= e($p['codigo']) ?></span><?php endif; ?>
              <?php if ($p['destacado']): ?> <span class="adm-badge">Destacado</span><?php endif; ?>
            </td>
            <td><?= e($p['categoria_padre'] ? $p['categoria_padre'] . ' › ' . $p['categoria_nombre'] : $p['categoria_nombre']) ?></td>
            <td class="adm-num adm-muted"><?= F::pesos((float)$p['costo']) ?></td>
            <td class="adm-num"><strong><?= F::pesos($p['calc']['contado']) ?></strong></td>
            <td>
              <?php if ($filtros['papelera']): ?>
                <span class="adm-muted">En papelera</span>
              <?php else: ?>
                <form method="post" action="<?= url('admin/productos/' . (int)$p['id'] . '/stock') ?>">
                  <?= campo_csrf() ?>
                  <button type="submit" class="adm-stock <?= $p['en_stock'] ? 'is-on' : 'is-off' ?>" title="Cambiar stock">
                    <?= $p['en_stock'] ? 'En stock' : 'Sin stock' ?>
                  </button>
                </form>
              <?php endif; ?>
            </td>
            <td class="adm-right adm-nowrap">
              <?php if ($filtros['papelera']): ?>
                <form method="post" action="<?= url('admin/productos/' . (int)$p['id'] . '/restaurar') ?>">
                  <?= campo_csrf() ?>
                  <button type="submit" class="adm-btn adm-btn--ghost adm-btn--sm">Restaurar</button>
                </form>
              <?php else: ?>
                <a href="<?= url('admin/productos/' . (int)$p['id'] . '/editar') ?>" class="adm-btn adm-btn--ghost adm-btn--sm">Editar</a>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php if ($paginas > 1): ?>
    <nav class="adm-pager">
      <?php if ($pagina > 1): ?><a href="<?= e($qs(['pagina' => $pagina - 1])) ?>" class="adm-btn adm-btn--ghost adm-btn--sm">‹ Anterior</a><?php endif; ?>
      <span class="adm-muted">Página <?= $pagina ?> de <?= $paginas ?></span>
      <?php if ($pagina < $paginas): ?><a href="<?= e($qs(['pagina' => $pagina + 1])) ?>" class="adm-btn adm-btn--ghost adm-btn--sm">Siguiente ›</a><?php endif; ?>
    </nav>
  <?php endif; ?>
  <?php endif; ?>
</section>
