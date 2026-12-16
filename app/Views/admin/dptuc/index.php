<?php
use App\Services\ComparadorDptuc as C;
use App\Services\Financiacion as F;

$res = $cmp['resumen'] ?? [];
$pestanas = ['' => 'Para revisar'] + C::ESTADOS + ['todos' => 'Todos'];
$cuenta = function (string $clave) use ($res): ?int {
    if ($clave === '') return array_sum(array_intersect_key($res, array_flip(['distinto', 'sin_coincidencia', 'codigo_repetido', 'sku_repetido'])));
    if ($clave === 'todos') return array_sum(array_intersect_key($res, C::ESTADOS));
    return $res[$clave] ?? null;
};
$hayActualizables = (bool)array_filter($filas, fn($f) => in_array($f['estado'], $actualizables, true));
$fecha = fn(?string $iso) => $iso ? date('d/m/Y H:i', strtotime($iso)) : '—';
?>
<div class="adm-head">
  <h1 class="adm-h1">Comparar con DPtuc</h1>
  <div class="adm-actions">
    <a href="<?= e(url('admin/dptuc') . ($estado !== '' ? '?estado=' . urlencode($estado) : '')) ?>" class="adm-btn adm-btn--ghost">Volver a consultar</a>
  </div>
</div>

<?php if (!$configurado): ?>
  <div class="adm-alert adm-alert--warn">Falta configurar DPtuc. En <code>config/config.php</code> agregá la sección <code>dptuc</code> con <code>url</code> y <code>clave</code> (ver <code>config/config.example.php</code>).</div>
<?php elseif ($error): ?>
  <div class="adm-alert adm-alert--error"><?= e($error) ?></div>
<?php endif; ?>

<?php if ($cmp): ?>
  <p class="adm-muted adm-mb">
    Se cruza el <strong>código</strong> del producto con el código de DPtuc (sin espacios y sin distinguir mayúsculas) y se compara el costo con el
    <strong>costo con impuestos</strong> de DPtuc. Diferencias de hasta <?= e(number_format($cmp['tolerancia'], 2, ',', '.')) ?> % cuentan como iguales.
    Datos de DPtuc al <?= e($fecha($cmp['generado'])) ?><?php if ($cmp['ultimo_sync_ok']): ?>, última sincronización con Odoo <?= e($fecha($cmp['ultimo_sync_ok'])) ?><?php endif; ?>.
  </p>
  <?php if ($cmp['ultimo_sync_estado'] && !str_starts_with($cmp['ultimo_sync_estado'], 'ok')): ?>
    <div class="adm-alert adm-alert--warn">La última sincronización de DPtuc falló (<?= e($cmp['ultimo_sync_estado']) ?>): sus costos pueden estar desactualizados.</div>
  <?php endif; ?>
  <?php if ($res['sin_codigo'] || $res['solo_dptuc']): ?>
    <p class="adm-muted adm-mb">
      <?php if ($res['sin_codigo']): ?><?= (int)$res['sin_codigo'] ?> producto(s) del catálogo no tienen código y no se comparan. <?php endif; ?>
      <?php if ($res['solo_dptuc']): ?><?= (int)$res['solo_dptuc'] ?> código(s) de DPtuc no están en el catálogo.<?php endif; ?>
    </p>
  <?php endif; ?>

  <nav class="adm-dptuc-tabs adm-mb">
    <?php foreach ($pestanas as $clave => $nombre): $n = $cuenta($clave); ?>
      <a href="<?= e(url('admin/dptuc') . ($clave !== '' ? '?estado=' . urlencode($clave) : '')) ?>" class="<?= $estado === $clave ? 'is-active' : '' ?>">
        <?= e($nombre) ?><?php if ($n !== null): ?> <span>(<?= $n ?>)</span><?php endif; ?>
      </a>
    <?php endforeach; ?>
  </nav>

  <form method="get" class="adm-filters adm-mb">
    <?php if ($estado !== ''): ?><input type="hidden" name="estado" value="<?= e($estado) ?>"><?php endif; ?>
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Buscar producto o código" aria-label="Buscar">
    <button type="submit" class="adm-btn adm-btn--ghost adm-btn--sm">Filtrar</button>
  </form>

  <?php if (!$filas): ?>
    <section class="adm-card"><p class="adm-muted adm-m0"><?= $estado === '' && !$q ? 'Todo coincide con DPtuc. 👌' : 'No hay productos en esta vista.' ?></p></section>
  <?php else: ?>
  <form method="post" action="<?= url('admin/dptuc/actualizar') ?>" data-dptuc>
    <?= campo_csrf() ?>
    <input type="hidden" name="volver" value="<?= e($estado) ?>">
    <section class="adm-card adm-card--tabla">
      <div class="adm-table-wrap">
        <table class="adm-table adm-dptuc">
          <thead>
            <tr>
              <th><?php if ($hayActualizables): ?><input type="checkbox" data-dptuc-todos aria-label="Tildar todos"><?php endif; ?></th>
              <th>Producto</th>
              <th>Código</th>
              <th class="adm-num">Costo catálogo</th>
              <th class="adm-num">Costo DPtuc</th>
              <th class="adm-num">Diferencia</th>
              <th class="adm-num">%</th>
              <th>Estado</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($filas as $f): $puede = in_array($f['estado'], $actualizables, true) && $f['dptuc_costo'] > 0 && abs($f['diferencia']) >= 0.005; ?>
            <tr class="adm-dptuc--<?= e($f['estado']) ?>">
              <td><?php if ($puede): ?><input type="checkbox" name="ids[]" value="<?= (int)$f['id'] ?>" aria-label="Actualizar <?= e($f['nombre']) ?>"><?php endif; ?></td>
              <td>
                <a href="<?= url('admin/productos/' . (int)$f['id'] . '/editar') ?>"><?= e($f['nombre']) ?></a>
                <?php if (!$f['en_stock']): ?><span class="adm-pill adm-pill--no">sin stock</span><?php endif; ?>
                <?php if ($f['estado'] === 'sku_repetido'): ?><div class="adm-dptuc-sub">DPtuc tiene más de un producto con este código: corregilo allá.</div>
                <?php elseif ($f['dptuc_nombre']): ?><div class="adm-dptuc-sub">DPtuc: <?= e($f['dptuc_nombre']) ?></div><?php endif; ?>
              </td>
              <td class="adm-nowrap"><?= e($f['codigo']) ?></td>
              <td class="adm-num"><?= F::pesos($f['costo']) ?></td>
              <td class="adm-num"><?= $f['dptuc_costo'] !== null ? F::pesos($f['dptuc_costo']) : '—' ?></td>
              <td class="adm-num adm-dptuc-dif <?= ($f['diferencia'] ?? 0) > 0 ? 'is-sube' : (($f['diferencia'] ?? 0) < 0 ? 'is-baja' : '') ?>">
                <?= $f['diferencia'] !== null ? ($f['diferencia'] > 0 ? '+' : ($f['diferencia'] < 0 ? '−' : '')) . F::pesos(abs($f['diferencia'])) : '—' ?>
              </td>
              <td class="adm-num adm-dptuc-dif <?= ($f['pct'] ?? 0) > 0 ? 'is-sube' : (($f['pct'] ?? 0) < 0 ? 'is-baja' : '') ?>">
                <?= $f['pct'] !== null ? ($f['pct'] > 0 ? '+' : '') . F::porcentaje($f['pct'], 1) : '—' ?>
              </td>
              <td class="adm-nowrap"><span class="adm-dptuc-estado"><?= e(C::ESTADOS[$f['estado']]) ?></span></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
    <?php if ($hayActualizables): ?>
      <div class="adm-sticky-actions">
        <button type="submit" class="adm-btn adm-btn--primary" data-dptuc-enviar disabled
                data-confirmar="¿Pasar al catálogo el costo de DPtuc de los productos tildados? Queda registrado en el historial.">          Usar costo de DPtuc en los tildados (<span data-dptuc-n>0</span>)        </button>
      </div>
    <?php endif; ?>
  </form>
  <?php endif; ?>
<?php endif; ?>
