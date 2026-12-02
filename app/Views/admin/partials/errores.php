<?php if (!empty($errores)): ?>
  <div class="adm-alert adm-alert--error" role="alert">
    <ul><?php foreach ($errores as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
  </div>
<?php endif; ?>
