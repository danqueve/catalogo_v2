<?php
/**
 * Cartel del panel con la última revisión automática de costos contra DPtuc.
 * @var array|null $dptuc  RevisionDptuc::estadoPanel()
 */
$pesos = fn(?float $v) => $v === null ? '—' : '$' . number_format($v, 0, ',', '.');
$pct   = fn(?float $v) => $v === null ? '' : ($v > 0 ? '+' : '') . number_format($v * 100, 1, ',', '.') . '%';
$botonRevisar = '<form method="post" action="' . url('admin/dptuc/revisar') . '" class="adm-inline">' . campo_csrf()
    . '<button type="submit" class="adm-btn adm-btn--ghost adm-btn--sm">Revisar ahora</button></form>';
?>
<?php if ($dptuc === null): ?>
  <div class="adm-alert adm-alert--warn">
    Todavía no se revisaron los costos contra DPtuc. Programá <code>bin/revisar_dptuc.php</code> en el cron o revisá a mano.
    <?= $botonRevisar ?>
  </div>
<?php else:
  $u = $dptuc['ultima'];
  $c = $dptuc['correcta'];
?>
  <?php if (!$u['ok']): ?>
    <div class="adm-alert adm-alert--error">
      <strong>La última revisión contra DPtuc falló</strong> (<?= e(fecha_hora($u['ejecutada_en'])) ?>): <?= e(rtrim((string)$u['error'], '. ')) ?>.
      <?= $c ? 'Abajo se muestra la última que funcionó, del ' . e(fecha_hora($c['ejecutada_en'])) . '.' : '' ?>
      <?= $botonRevisar ?>
    </div>
  <?php elseif ($dptuc['vieja']): ?>
    <div class="adm-alert adm-alert--warn">
      La última revisión de costos contra DPtuc es del <?= e(fecha_hora($c['ejecutada_en'])) ?>. Revisá que el cron esté corriendo.
      <?= $botonRevisar ?>
    </div>
  <?php endif; ?>

  <?php if ($c && $dptuc['sync_mal']): ?>
    <div class="adm-alert adm-alert--warn">
      Ojo: DPtuc no se pudo sincronizar con Odoo
      (<?= e($c['dptuc_sync_estado'] ?: 'última sincronización correcta: ' . fecha_hora($c['dptuc_sync_ok'])) ?>),
      así que sus costos pueden estar desactualizados.
    </div>
  <?php endif; ?>

  <?php if ($c && $c['distintos'] > 0): ?>
    <section class="adm-card">
      <div class="adm-head adm-head--sm">
        <h2 class="adm-h2"><?= (int)$c['distintos'] ?> producto<?= $c['distintos'] == 1 ? '' : 's' ?> con costo distinto a DPtuc</h2>
        <a href="<?= url('admin/dptuc?estado=distinto') ?>" class="adm-link">Ver comparación</a>
      </div>
      <p class="adm-muted">Revisado el <?= e(fecha_hora($c['ejecutada_en'])) ?>. Costo del catálogo contra costo con impuestos de DPtuc.</p>
      <div class="adm-table-wrap"><table class="adm-table">
        <thead><tr><th>Código</th><th>Producto</th><th>Catálogo</th><th>DPtuc</th><th>Dif.</th></tr></thead>
        <tbody>
        <?php foreach (array_slice($c['detalle'], 0, 8) as $f): ?>
          <tr>
            <td><?= e($f['codigo']) ?></td>
            <td><a href="<?= url('admin/productos/' . (int)$f['id'] . '/editar') ?>"><?= e($f['nombre']) ?></a></td>
            <td><?= $pesos($f['costo']) ?></td>
            <td><?= $pesos($f['dptuc_costo']) ?></td>
            <td><?= e($pct($f['pct'])) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
      <?php if (count($c['detalle']) > 8): ?>
        <p class="adm-muted">Y <?= count($c['detalle']) - 8 ?> más en la comparación.</p>
      <?php endif; ?>
      <?php if ($u['ok']): ?>
        <p class="adm-dptuc-pie"><?= $botonRevisar ?></p>
      <?php endif; ?>
    </section>
  <?php elseif ($c && $u['ok'] && !$dptuc['vieja']): ?>
    <div class="adm-alert adm-alert--ok">
      Costos al día con DPtuc (revisado el <?= e(fecha_hora($c['ejecutada_en'])) ?>).
    </div>
  <?php endif; ?>
<?php endif; ?>
