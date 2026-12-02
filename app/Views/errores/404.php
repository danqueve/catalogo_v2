<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title>Página no encontrada · Imperio Comercial</title>
  <link rel="icon" type="image/png" sizes="32x32" href="<?= asset('img/favicon-32.png') ?>">
  <link rel="stylesheet" href="<?= asset('css/sitio.css') ?>">
</head>
<body>
  <main class="envoltura vacio" style="min-height: 100vh; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 12px">
    <img src="<?= asset('img/logo-marca.png') ?>" alt="Imperio Comercial" width="72" height="64">
    <h1 style="font-size: 32px; color: var(--tinta)">No encontramos esta página</h1>
    <p>Puede que el producto ya no esté disponible o que el link esté incompleto.</p>
    <p style="display: flex; gap: 10px; flex-wrap: wrap; justify-content: center">
      <a class="btn btn-azul" href="<?= url('/') ?>">Ir al inicio</a>
      <a class="btn btn-borde" href="<?= url('lista') ?>">Ver lista de precios</a>
    </p>
  </main>
</body>
</html>
