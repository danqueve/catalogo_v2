<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title><?= e($titulo ?? 'Panel') ?> · Panel Imperio</title>
  <link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
</head>
<body class="adm adm--simple">
  <main class="adm-card-center">
    <p class="adm-brand adm-brand--big">Imperio <span>Panel</span></p>
    <?php foreach (flashes() as $f): ?>
      <div class="adm-alert adm-alert--<?= e($f['tipo']) ?>" role="status"><?= e($f['mensaje']) ?></div>
    <?php endforeach; ?>
    <?= $contenido ?>
  </main>
</body>
</html>
