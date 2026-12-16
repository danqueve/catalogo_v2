<?php use App\Core\Auth; ?>
<div class="adm-head">
  <div>
    <p class="adm-muted adm-m0">Hola, <?= e($usuario['nombre']) ?></p>
    <h1 class="adm-h1">Panel</h1>
  </div>
</div>

<?php if (!$alDia && !$pendientes): ?>
  <div class="adm-alert adm-alert--warn">El sistema tiene una actualización de base pendiente. Pedile a un administrador que entre al panel y la aplique.</div>
<?php endif; ?>
<?php if ($pendientes): ?>
  <div class="adm-alert adm-alert--warn">
    <strong>Hay cambios nuevos para la base de datos</strong> (<?= e(implode(', ', $pendientes)) ?>).
    <form method="post" action="<?= url('admin/migrar') ?>" class="adm-inline">
      <?= campo_csrf() ?>
      <button type="submit" class="adm-btn adm-btn--primary adm-btn--sm">Aplicar ahora</button>
    </form>
  </div>
<?php endif; ?>

<?php if (Auth::esAdmin() && $alDia): ?>
  <?= App\Core\Vista::capturar('admin/partials/aviso_dptuc', ['dptuc' => $dptuc]) ?>
<?php endif; ?>

<div class="adm-grid-3">
  <section class="adm-card">
    <h2 class="adm-h2">Productos</h2>
    <?php if ($stats): ?>
      <p class="adm-muted"><?= (int)$stats['productos'] ?> cargados · <?= (int)$stats['sin_stock'] ?> sin stock · <?= (int)$stats['sin_foto'] ?> sin foto</p>
    <?php endif; ?>
    <a class="adm-btn adm-btn--primary adm-btn--sm" href="<?= url('admin/productos/nuevo') ?>">+ Nuevo producto</a>
  </section>
  <section class="adm-card">
    <h2 class="adm-h2">Lista de precios</h2>
    <p class="adm-muted">Todos los productos con todas sus cuotas, por categoría. Edición rápida del costo, aumento masivo y exportación.</p>
    <a class="adm-btn adm-btn--ghost adm-btn--sm" href="<?= url('admin/lista') ?>">Ver lista</a>
  </section>
  <?php if (Auth::esAdmin()): ?>
  <section class="adm-card">
    <h2 class="adm-h2">Usuarios</h2>
    <p class="adm-muted">Administradores y cargadores del panel.</p>
    <a class="adm-btn adm-btn--ghost adm-btn--sm" href="<?= url('admin/usuarios') ?>">Ver usuarios</a>
  </section>
  <?php endif; ?>
</div>

<?php if ($ultimos): ?>
<section class="adm-card">
  <div class="adm-head adm-head--sm">
    <h2 class="adm-h2">Últimos cambios</h2>
    <a href="<?= url('admin/historial') ?>" class="adm-link">Ver todo</a>
  </div>
  <?= App\Core\Vista::capturar('admin/partials/tabla_historial', ['registros' => $ultimos]) ?>
</section>
<?php endif; ?>
