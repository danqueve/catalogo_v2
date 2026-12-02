<?php $editando = !empty($c['id']); ?>
<div class="adm-head">
  <h1 class="adm-h1"><?= e($titulo) ?></h1>
  <a href="<?= url('admin/categorias') ?>" class="adm-link">← Volver</a>
</div>

<section class="adm-card adm-card--narrow">
  <?= App\Core\Vista::capturar('admin/partials/errores', ['errores' => $errores]) ?>
  <form method="post" action="<?= url('admin/categorias/guardar') ?>" class="adm-form">
    <?= campo_csrf() ?>
    <?php if ($editando): ?><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><?php endif; ?>

    <label class="adm-field"><span>Nombre</span>
      <input type="text" name="nombre" value="<?= e($c['nombre'] ?? '') ?>" required maxlength="100" autofocus></label>

    <div class="adm-row">
      <label class="adm-field"><span>Es subcategoría de</span>
        <select name="padre_id">
          <option value="">— Ninguna (categoría principal) —</option>
          <?php foreach ($principales as $pr): ?>
            <option value="<?= (int)$pr['id'] ?>" <?= (int)($c['padre_id'] ?? 0) === (int)$pr['id'] ? 'selected' : '' ?>><?= e($pr['nombre']) ?></option>
          <?php endforeach; ?>
        </select></label>
      <label class="adm-field"><span>Orden <small>(más bajo = primero)</small></span>
        <input type="number" name="orden" min="0" step="1" value="<?= (int)($c['orden'] ?? 0) ?>"></label>
    </div>

    <label class="adm-check">
      <input type="checkbox" name="activo" value="1" <?= ($c['activo'] ?? 1) ? 'checked' : '' ?>>
      <span>Visible en el sitio</span>
    </label>

    <div class="adm-actions">
      <button type="submit" class="adm-btn adm-btn--primary"><?= $editando ? 'Guardar cambios' : 'Crear categoría' ?></button>
      <a href="<?= url('admin/categorias') ?>" class="adm-btn adm-btn--ghost">Cancelar</a>
    </div>
  </form>

  <?php if ($editando): ?>
    <form method="post" action="<?= url('admin/categorias/' . (int)$c['id'] . '/eliminar') ?>" class="adm-danger-zone">
      <?= campo_csrf() ?>
      <button type="submit" class="adm-btn adm-btn--danger adm-btn--sm" data-confirmar="¿Eliminar la categoría «<?= e($c['nombre']) ?>»?">Eliminar categoría</button>
      <span class="adm-muted">Solo si no tiene productos ni subcategorías.</span>
    </form>
  <?php endif; ?>
</section>
