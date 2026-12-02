<section class="adm-box">
  <h1 class="adm-h1">Ingresar</h1>
  <?php if (!empty($error)): ?>
    <div class="adm-alert adm-alert--error" role="alert"><?= e($error) ?></div>
  <?php endif; ?>
  <form method="post" action="<?= url('admin/login') ?>" class="adm-form">
    <?= campo_csrf() ?>
    <label class="adm-field">
      <span>Usuario</span>
      <input type="text" name="usuario" value="<?= e(viejo('usuario')) ?>" autocomplete="username" autocapitalize="none" required autofocus>
    </label>
    <label class="adm-field">
      <span>Contraseña</span>
      <input type="password" name="clave" autocomplete="current-password" required>
    </label>
    <button type="submit" class="adm-btn adm-btn--primary adm-btn--block">Entrar</button>
  </form>
</section>
