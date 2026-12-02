<section class="adm-box">
  <h1 class="adm-h1">Instalación</h1>
  <p class="adm-muted">
    Se va a crear la base <strong><?= e(App\Core\Config::get('db.nombre')) ?></strong> con sus tablas,
    y el primer usuario administrador. Esta pantalla solo aparece mientras no haya usuarios.
  </p>
  <?php if (!empty($errores)): ?>
    <div class="adm-alert adm-alert--error" role="alert">
      <ul><?php foreach ($errores as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
    </div>
  <?php endif; ?>
  <form method="post" action="<?= url('instalar') ?>" class="adm-form">
    <?= campo_csrf() ?>
    <label class="adm-field"><span>Tu nombre</span>
      <input type="text" name="nombre" value="<?= e(viejo('nombre')) ?>" required maxlength="100"></label>
    <label class="adm-field"><span>Usuario para entrar</span>
      <input type="text" name="usuario" value="<?= e(viejo('usuario')) ?>" required autocapitalize="none" placeholder="ej.: alejandro"></label>
    <label class="adm-field"><span>Email <small>(opcional)</small></span>
      <input type="email" name="email" value="<?= e(viejo('email')) ?>"></label>
    <label class="adm-field"><span>Contraseña <small>(mínimo 8 caracteres)</small></span>
      <input type="password" name="clave" required minlength="8" autocomplete="new-password"></label>
    <label class="adm-field"><span>Repetir contraseña</span>
      <input type="password" name="clave2" required minlength="8" autocomplete="new-password"></label>
    <button type="submit" class="adm-btn adm-btn--primary adm-btn--block">Instalar y entrar</button>
  </form>
</section>
