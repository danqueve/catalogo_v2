<div class="adm-head">
  <h1 class="adm-h1">Historial de cambios</h1>
  <form method="get" class="adm-filters">
    <select name="entidad" aria-label="Tipo">
      <option value="">Todo</option>
      <?php foreach (['producto' => 'Productos', 'categoria' => 'Categorías', 'parametro' => 'Parámetros', 'usuario' => 'Usuarios', 'sistema' => 'Sistema'] as $k => $v): ?>
        <option value="<?= $k ?>" <?= $filtros['entidad'] === $k ? 'selected' : '' ?>><?= $v ?></option>
      <?php endforeach; ?>
    </select>
    <select name="usuario" aria-label="Usuario">
      <option value="">Todos los usuarios</option>
      <?php foreach ($usuarios as $u): ?>
        <option value="<?= (int)$u['id'] ?>" <?= (int)$filtros['usuario_id'] === (int)$u['id'] ? 'selected' : '' ?>><?= e($u['nombre']) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="adm-btn adm-btn--ghost adm-btn--sm" type="submit">Filtrar</button>
  </form>
</div>
<section class="adm-card">
  <?= App\Core\Vista::capturar('admin/partials/tabla_historial', ['registros' => $registros]) ?>
  <?php if (count($registros) >= 300): ?><p class="adm-muted">Se muestran los últimos 300.</p><?php endif; ?>
</section>
