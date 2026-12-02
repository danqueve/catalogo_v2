<?php use App\Core\Auth; ?>
<div class="adm-head">
  <h1 class="adm-h1">Usuarios</h1>
  <a href="<?= url('admin/usuarios/nuevo') ?>" class="adm-btn adm-btn--primary">+ Nuevo usuario</a>
</div>

<section class="adm-card">
  <div class="adm-table-wrap">
    <table class="adm-table">
      <thead>
        <tr><th>Nombre</th><th>Usuario</th><th>Rol</th><th>Estado</th><th>Último acceso</th><th></th></tr>
      </thead>
      <tbody>
        <?php foreach ($usuarios as $u): ?>
          <tr class="<?= $u['activo'] ? '' : 'is-off' ?>">
            <td><strong><?= e($u['nombre']) ?></strong><?php if ($u['email']): ?><br><span class="adm-muted"><?= e($u['email']) ?></span><?php endif; ?></td>
            <td><?= e($u['usuario']) ?></td>
            <td><span class="adm-badge adm-badge--<?= e($u['rol']) ?>"><?= e(Auth::ROLES[$u['rol']] ?? $u['rol']) ?></span></td>
            <td><?= $u['activo'] ? 'Activo' : 'Inactivo' ?></td>
            <td class="adm-nowrap"><?= e(fecha_hora($u['ultimo_acceso'])) ?></td>
            <td class="adm-right"><a href="<?= url('admin/usuarios/' . (int)$u['id'] . '/editar') ?>" class="adm-btn adm-btn--ghost adm-btn--sm">Editar</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <p class="adm-muted adm-mt">
    <strong>Administrador:</strong> todo, incluidos costos, parámetros y usuarios.
    <strong>Cargador:</strong> productos y fotos; no ve parámetros, márgenes ni usuarios.
  </p>
</section>
