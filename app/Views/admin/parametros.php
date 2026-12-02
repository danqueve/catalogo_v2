<?php
use App\Models\FinParametros;
use App\Services\Financiacion as F;

$limpio = fn(float $v) => rtrim(rtrim(number_format($v, 4, '.', ''), '0'), '.');
$sim = $motor->calcular(['costo' => $ejemplo]);
$i = 0;

/** Una tabla editable de planes (semanal o mensual). */
$tablaPlanes = function (string $tipo, array $filas, string $unidad) use (&$i, $limpio, $motor) { ?>
  <div class="adm-table-wrap">
    <table class="adm-table adm-table--form">
      <thead><tr><th><?= $unidad ?></th><th>% adicional</th><th>Multiplicador</th><th>Ganancia s/costo</th><th>Por <?= $tipo === 'semanal' ? 'semana' : 'mes' ?></th><th>Visible</th><th>Quitar</th></tr></thead>
      <tbody>
      <?php foreach ($filas as $p): $m = $motor->multiplicador((float)$p['pct_adicional']); ?>
        <tr>
          <td><input type="hidden" name="plan[<?= $i ?>][tipo]" value="<?= $tipo ?>">
              <input type="number" min="1" step="1" name="plan[<?= $i ?>][cantidad]" value="<?= (int)$p['cantidad'] ?>" class="adm-input-sm"></td>
          <td><input type="number" min="0" step="any" name="plan[<?= $i ?>][pct]" value="<?= e($limpio((float)$p['pct_adicional'] * 100)) ?>" class="adm-input-sm"></td>
          <td>×<?= number_format($m, 2, ',', '.') ?></td>
          <td><?= F::porcentaje($m - 1) ?></td>
          <td><?= F::porcentaje(($m - 1) / max(1, (int)$p['cantidad']), 1) ?></td>
          <td><input type="checkbox" name="plan[<?= $i ?>][activo]" value="1" <?= $p['activo'] ? 'checked' : '' ?>></td>
          <td><input type="checkbox" name="plan[<?= $i ?>][borrar]" value="1"></td>
        </tr>
      <?php $i++; endforeach; ?>
      <?php for ($k = 0; $k < 2; $k++, $i++): ?>
        <tr class="adm-row-new">
          <td><input type="hidden" name="plan[<?= $i ?>][tipo]" value="<?= $tipo ?>">
              <input type="number" min="1" step="1" name="plan[<?= $i ?>][cantidad]" placeholder="Nuevo" class="adm-input-sm"></td>
          <td><input type="number" min="0" step="any" name="plan[<?= $i ?>][pct]" placeholder="%" class="adm-input-sm"></td>
          <td colspan="3" class="adm-muted">Plan nuevo</td>
          <td><input type="checkbox" name="plan[<?= $i ?>][activo]" value="1" checked></td>
          <td></td>
        </tr>
      <?php endfor; ?>
      </tbody>
    </table>
  </div>
<?php };
?>
<div class="adm-head">
  <h1 class="adm-h1">Parámetros financieros</h1>
</div>

<?= App\Core\Vista::capturar('admin/partials/errores', ['errores' => $errores]) ?>

<?php if ($resumen['cuotas'] || $resumen['contados']): ?>
  <div class="adm-alert adm-alert--warn">
    Hay <?= $resumen['cuotas'] ?> cuota(s) en <?= $resumen['productos'] ?> producto(s) y <?= $resumen['contados'] ?> contado(s) fijados a mano:
    si cambiás los parámetros, esos valores no se recalculan.
  </div>
<?php endif; ?>

<form method="post" action="<?= url('admin/parametros') ?>">
  <?= campo_csrf() ?>

  <section class="adm-card">
    <h2 class="adm-h2">Generales</h2>
    <div class="adm-grid-params">
      <?php foreach (FinParametros::CLAVES as $clave => [$etiqueta, $esPct]): ?>
        <label class="adm-field"><span><?= e($etiqueta) ?></span>
          <input type="number" step="any" min="0" name="param[<?= $clave ?>]" value="<?= e($limpio((float)($valores[$clave] ?? 0) * ($esPct ? 100 : 1))) ?>"></label>
      <?php endforeach; ?>
    </div>
    <p class="adm-muted adm-mt">
      Contado = costo × multiplicador contado. Planes en cuotas = costo × multiplicador base × (1 + % adicional) ÷ cantidad de cuotas.
      Tarjeta = contado × (1 + recargo) × coeficiente ÷ cuotas. Todos los redondeos son para arriba.
    </p>
  </section>

  <section class="adm-card">
    <h2 class="adm-h2">Plan semanal</h2>
    <?php $tablaPlanes('semanal', $semanal, 'Semanas'); ?>
  </section>

  <section class="adm-card">
    <h2 class="adm-h2">Plan mensual</h2>
    <?php $tablaPlanes('mensual', $mensual, 'Meses'); ?>
    <p class="adm-muted adm-mt">La ganancia de estas tablas es teórica: no incluye el redondeo de la cuota, que suma a favor.</p>
  </section>

  <section class="adm-card">
    <h2 class="adm-h2">Tarjeta Visa / Mastercard <span class="adm-muted">(Cuotas MiPyME – Payway)</span></h2>
    <div class="adm-table-wrap">
      <table class="adm-table adm-table--form">
        <thead><tr><th>Cuotas</th><th>Coeficiente</th><th>Tasa % (sin IVA)</th><th>Visible</th><th>Quitar</th></tr></thead>
        <tbody>
          <?php $j = 0; foreach ($tarjeta as $t): ?>
            <tr>
              <td><input type="number" min="1" step="1" name="tarjeta[<?= $j ?>][cuotas]" value="<?= (int)$t['cuotas'] ?>" class="adm-input-sm"></td>
              <td><input type="number" min="1" step="any" name="tarjeta[<?= $j ?>][coeficiente]" value="<?= e($limpio((float)$t['coeficiente'])) ?>" class="adm-input-sm"></td>
              <td><input type="number" min="0" step="any" name="tarjeta[<?= $j ?>][tasa]" value="<?= e($limpio((float)$t['tasa'] * 100)) ?>" class="adm-input-sm"></td>
              <td><input type="checkbox" name="tarjeta[<?= $j ?>][activo]" value="1" <?= $t['activo'] ? 'checked' : '' ?>></td>
              <td><input type="checkbox" name="tarjeta[<?= $j ?>][borrar]" value="1"></td>
            </tr>
          <?php $j++; endforeach; ?>
          <tr class="adm-row-new">
            <td><input type="number" min="1" step="1" name="tarjeta[<?= $j ?>][cuotas]" placeholder="Nuevo" class="adm-input-sm"></td>
            <td><input type="number" min="1" step="any" name="tarjeta[<?= $j ?>][coeficiente]" placeholder="1,0000" class="adm-input-sm"></td>
            <td><input type="number" min="0" step="any" name="tarjeta[<?= $j ?>][tasa]" placeholder="%" class="adm-input-sm"></td>
            <td><input type="checkbox" name="tarjeta[<?= $j ?>][activo]" value="1" checked></td>
            <td></td>
          </tr>
        </tbody>
      </table>
    </div>
    <p class="adm-muted adm-mt">La tasa solo se usa para calcular lo que cobrás neto; al cliente se le aplica el coeficiente.</p>
  </section>

  <div class="adm-actions adm-mb">
    <button type="submit" class="adm-btn adm-btn--primary">Guardar parámetros</button>
  </div>
</form>

<section class="adm-card">
  <div class="adm-head adm-head--sm">
    <h2 class="adm-h2">Simulación con los parámetros guardados</h2>
    <form method="get" class="adm-filters">
      <input type="number" name="ejemplo" min="1" step="1" value="<?= (int)$ejemplo ?>" aria-label="Costo de ejemplo">
      <button type="submit" class="adm-btn adm-btn--ghost adm-btn--sm">Simular costo</button>
    </form>
  </div>
  <p>Costo <?= F::pesos($sim['costo']) ?> → <strong>Contado <?= F::pesos($sim['contado']) ?></strong></p>
  <div class="adm-table-wrap">
    <table class="adm-table">
      <thead><tr><th>Plan</th><th class="adm-num">Cuota</th><th class="adm-num">Total</th><th class="adm-num">Ganancia s/costo</th><th class="adm-num">Por período / neto</th></tr></thead>
      <tbody>
        <?php foreach (['semanal' => 'semanas', 'mensual' => 'meses'] as $tipo => $unidad): ?>
          <?php foreach ($sim[$tipo] as $c): ?>
            <tr>
              <td><?= $c['cantidad'] ?> <?= $unidad ?></td>
              <td class="adm-num"><?= F::pesos($c['cuota']) ?></td>
              <td class="adm-num"><?= F::pesos($c['total']) ?></td>
              <td class="adm-num"><?= F::porcentaje($c['ganancia']) ?></td>
              <td class="adm-num"><?= F::porcentaje($c['ganancia_periodo'], 1) ?> por <?= $tipo === 'semanal' ? 'semana' : 'mes' ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endforeach; ?>
        <?php foreach ($sim['tarjeta'] as $c): ?>
          <tr>
            <td><?= $c['cantidad'] ?> cuotas tarjeta</td>
            <td class="adm-num"><?= F::pesos($c['cuota']) ?></td>
            <td class="adm-num"><?= F::pesos($c['total']) ?></td>
            <td class="adm-num"><?= F::porcentaje($c['total'] / $sim['costo'] - 1) ?></td>
            <td class="adm-num">Neto <?= F::pesos($c['neto']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
