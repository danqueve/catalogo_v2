<div class="adm-head">
  <h1 class="adm-h1">Categorías</h1>
  <a href="<?= url('admin/categorias/nueva') ?>" class="adm-btn adm-btn--primary">+ Nueva categoría</a>
</div>

<section class="adm-card">
  <?php if (!$arbol): ?>
    <p class="adm-muted">Todavía no hay categorías. Creá la primera para empezar a cargar productos.</p>
  <?php else: ?>
  <div class="adm-table-wrap">
    <table class="adm-table">
      <thead><tr><th>Categoría</th><th>Productos</th><th>Orden</th><th>Estado</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($arbol as $c): ?>
          <?php $filas = array_merge([$c + ['_nivel' => 0]], array_map(fn($h) => $h + ['_nivel' => 1], $c['hijas'])); ?>
          <?php foreach ($filas as $f): ?>
            <tr class="<?= $f['activo'] ? '' : 'is-off' ?>">
              <td class="<?= $f['_nivel'] ? 'adm-sub' : '' ?>">
                <?= $f['_nivel'] ? '<span class="adm-muted">↳</span> ' : '<strong>' ?><?= e($f['nombre']) ?><?= $f['_nivel'] ? '' : '</strong>' ?>
              </td>
              <td><?= (int)$f['productos'] ?></td>
              <td><?= (int)$f['orden'] ?></td>
              <td><?= $f['activo'] ? 'Visible' : 'Oculta' ?></td>
              <td class="adm-right adm-nowrap">
                <?php if (!$f['_nivel'] && !$f['productos']): ?>
                  <a href="<?= url('admin/categorias/nueva?padre=' . (int)$f['id']) ?>" class="adm-btn adm-btn--ghost adm-btn--sm">+ Subcategoría</a>
                <?php endif; ?>
                <a href="<?= url('admin/categorias/' . (int)$f['id'] . '/editar') ?>" class="adm-btn adm-btn--ghost adm-btn--sm">Editar</a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <p class="adm-muted adm-mt">
    Una categoría puede tener subcategorías <em>o</em> productos, no las dos cosas: si tiene subcategorías, los productos van en ellas.
    El orden más bajo aparece primero.
  </p>
  <?php endif; ?>
</section>
