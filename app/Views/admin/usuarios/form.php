<?php use App\Core\Auth;
$editando = !empty($u['id']); ?>
<div class="adm-head">
  <h1 class="adm-h1"><?= $editando ? 'Editar usuario' : 'Nuevo usuario' ?></h1>
  <a href="<?= url('admin/usuarios') ?>" class="adm-link">← Volver</a>
</div>

<section class="adm-card adm-card--narrow">
  <?php if (!empty($errores)): ?>
    <div class="adm-alert adm-alert--error" role="alert">
      <ul><?php foreach ($errores as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
    </div>
  <?php endif; ?>

  <form method="post" action="<?= url('admin/usuarios/guardar') ?>" class="adm-form" autocomplete="off">
    <?= campo_csrf() ?>
    <?php if ($editando): ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><?php endif; ?>

    <label class="adm-field"><span>Nombre</span>
      <input type="text" name="nombre" value="<?= e($u['nombre'] ?? '') ?>" required maxlength="100"></label>

    <div class="adm-row">
      <label class="adm-field"><span>Usuario para entrar</span>
        <input type="text" name="usuario" value="<?= e($u['usuario'] ?? '') ?>" required autocapitalize="none" pattern="[a-zA-Z0-9._\-]{3,50}"></label>
      <label class="adm-field"><span>Email <small>(opcional)</small></span>
        <input type="email" name="email" value="<?= e($u['email'] ?? '') ?>"></label>
    </div>

    <div class="adm-row">
      <label class="adm-field"><span>Rol</span>
        <select name="rol">
          <?php foreach (Auth::ROLES as $k => $v): ?>
            <option value="<?= $k ?>" <?= ($u['rol'] ?? 'cargador') === $k ? 'selected' : '' ?>><?= $v ?></option>
          <?php endforeach; ?>
        </select></label>
      <label class="adm-check">
        <input type="checkbox" name="activo" value="1" <?= ($u['activo'] ?? 1) ? 'checked' : '' ?>>
        <span>Activo (puede entrar al panel)</span>
      </label>
    </div>

    <fieldset class="adm-fieldset">
      <legend><?= $editando ? 'Cambiar contraseña' : 'Contraseña' ?></legend>
      <?php if ($editando): ?><p class="adm-muted adm-m0">Dejalo vacío para no cambiarla.</p><?php endif; ?>
      <div class="adm-row">
        <label class="adm-field"><span>Contraseña <small>(mínimo 8)</small></span>
          <input type="password" name="clave" minlength="8" autocomplete="new-password" <?= $editando ? '' : 'required' ?>></label>
        <label class="adm-field"><span>Repetir</span>
          <input type="password" name="clave2" minlength="8" autocomplete="new-password" <?= $editando ? '' : 'required' ?>></label>
      </div>
    </fieldset>

    <div class="adm-actions">
      <button type="submit" class="adm-btn adm-btn--primary"><?= $editando ? 'Guardar cambios' : 'Crear usuario' ?></button>
      <a href="<?= url('admin/usuarios') ?>" class="adm-btn adm-btn--ghost">Cancelar</a>
    </div>
  </form>
</section>
