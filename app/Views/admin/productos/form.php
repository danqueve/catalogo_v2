<?php
use App\Models\Producto;
use App\Services\Financiacion as F;
use App\Services\Imagenes;

$editando = !empty($p['id']);
$val = fn(string $k) => $p[$k] ?? '';
$num = fn($v) => $v === null || $v === '' ? '' : rtrim(rtrim(number_format((float)$v, 2, '.', ''), '0'), '.');

// Si volvió con error, se respetan las cuotas que el admin había tipeado.
$cuotaPost  = fn(string $t, int $n) => $post['cuota'][$t][$n] ?? null;
$manualPost = fn(string $t, int $n) => isset($post) ? !empty($post['manual'][$t][$n]) : null;

$secciones = [
    'semanal' => ['Plan semanal', 'semanas', 'se calcula sobre el costo'],
    'mensual' => ['Plan mensual', 'meses', 'se calcula sobre el costo'],
    'tarjeta' => ['Tarjeta Visa / Mastercard', 'cuotas', 'sobre el contado + ' . F::porcentaje($motor->param('tarjeta_recargo')) . ' de recargo'],
];
?>
<div class="adm-head">
  <h1 class="adm-h1"><?= e($titulo) ?></h1>
  <a href="<?= url('admin/productos') ?>" class="adm-link">← Productos</a>
</div>

<?= App\Core\Vista::capturar('admin/partials/errores', ['errores' => $errores]) ?>

<form method="post" action="<?= url('admin/productos/guardar') ?>" enctype="multipart/form-data" id="formProducto"
      class="adm-form" data-admin="<?= $esAdmin ? '1' : '0' ?>">
  <?= campo_csrf() ?>
  <?php if ($editando): ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><?php endif; ?>

  <div class="adm-producto">
    <!-- Datos -->
    <section class="adm-card">
      <h2 class="adm-h2">Datos</h2>
      <div class="adm-form">
        <label class="adm-field"><span>Nombre *</span>
          <input type="text" name="nombre" value="<?= e($val('nombre')) ?>" required maxlength="160" placeholder="Ej.: Heladera Samsung 300 L"></label>
        <div class="adm-row">
          <label class="adm-field"><span>Categoría *</span>
            <select name="categoria_id" required>
              <option value="">Elegir…</option>
              <?php foreach ($categorias as $id => $nombre): ?>
                <option value="<?= $id ?>" <?= (int)$val('categoria_id') === $id ? 'selected' : '' ?>><?= e($nombre) ?></option>
              <?php endforeach; ?>
            </select></label>
          <label class="adm-field"><span>Código <small>(opcional)</small></span>
            <input type="text" name="codigo" value="<?= e($val('codigo')) ?>" maxlength="60"></label>
        </div>
        <label class="adm-field"><span>Descripción <small>(opcional)</small></span>
          <textarea name="descripcion" rows="4" maxlength="5000"><?= e($val('descripcion')) ?></textarea></label>
        <div class="adm-row">
          <label class="adm-check"><input type="checkbox" name="en_stock" value="1" <?= ($p['en_stock'] ?? 1) ? 'checked' : '' ?>><span>En stock</span></label>
          <label class="adm-check"><input type="checkbox" name="destacado" value="1" <?= !empty($p['destacado']) ? 'checked' : '' ?>><span>Destacado en el inicio</span></label>
        </div>
      </div>
    </section>

    <!-- Fotos -->
    <section class="adm-card">
      <h2 class="adm-h2">Fotos <span class="adm-muted">(hasta <?= Producto::MAX_FOTOS ?>; la principal es la que se comparte)</span></h2>
      <?php if ($fotos): ?>
        <div class="adm-fotos">
          <?php foreach ($fotos as $i => $f): ?>
            <figure class="adm-foto">
              <img src="<?= e(Imagenes::url($f['miniatura'])) ?>" alt="">
              <label class="adm-foto-opt"><input type="radio" name="foto_principal" value="<?= (int)$f['id'] ?>" <?= $i === 0 ? 'checked' : '' ?>> Principal</label>
              <label class="adm-foto-opt adm-foto-opt--quitar"><input type="checkbox" name="fotos_quitar[]" value="<?= (int)$f['id'] ?>"> Quitar</label>
            </figure>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      <?php if (count($fotos) < Producto::MAX_FOTOS): ?>
        <label class="adm-field adm-mt">
          <span>Agregar fotos <small>(JPG, PNG o WebP; se achican solas antes de subir)</small></span>
          <input type="file" name="fotos[]" accept="image/jpeg,image/png,image/webp" multiple data-fotos data-max="<?= Producto::MAX_FOTOS - count($fotos) ?>">
        </label>
        <div class="adm-fotos adm-fotos--preview" data-fotos-preview></div>
      <?php else: ?>
        <p class="adm-muted adm-mt">Ya tiene <?= Producto::MAX_FOTOS ?> fotos. Para subir otra, marcá una para quitar y guardá.</p>
      <?php endif; ?>
    </section>
  </div>

  <!-- Precios -->
  <section class="adm-card" id="precios">
    <h2 class="adm-h2">Precios</h2>
    <div class="adm-row adm-row--precios">
      <label class="adm-field"><span>Costo *</span>
        <input type="number" name="costo" id="fCosto" min="0" step="0.01" required value="<?= e($num($p['costo'] ?? '')) ?>" placeholder="0"></label>
      <label class="adm-field"><span>Contado <small>(vacío = automático)</small></span>
        <input type="number" name="contado" id="fContado" min="0" step="1" value="<?= e($num($p['contado_manual'] ?? '')) ?>" placeholder="<?= $calc ? (int)$calc['contado_auto'] : 'Automático' ?>">
        <small class="adm-muted" id="fContadoInfo"></small></label>
    </div>

    <input type="hidden" name="planes_enviado" value="1">
    <p class="adm-muted adm-mt">Destildá <strong>Mostrar en el sitio</strong> en las financiaciones que este producto no tiene que ofrecer (por ejemplo, cuotas muy largas en un artículo barato). Siguen existiendo para el resto de los productos.</p>

    <?php foreach ($secciones as $tipo => [$tituloSec, $unidad, $ayuda]): ?>
      <?php $planes = $motor->planes($tipo); if (!$planes) continue; ?>
      <h3 class="adm-h3"><?= $tituloSec ?> <span class="adm-muted"><?= $ayuda ?><?= $esAdmin ? ' · tocá una cuota para fijarla a mano' : '' ?></span></h3>
      <div class="adm-planes">
        <?php foreach ($planes as $plan):
          $n = (int)($plan['cantidad'] ?? $plan['cuotas']);
          $c = $calc[$tipo][$n] ?? null;
          $manual = $manualPost($tipo, $n) ?? ($c['manual'] ?? false);
          $valor = $cuotaPost($tipo, $n) ?? ($c ? $num($c['cuota']) : '');
          $oculto = isset($ocultos[$tipo][$n]); ?>
          <div class="adm-plan <?= $tipo === 'tarjeta' ? 'adm-plan--tarjeta' : '' ?> <?= $manual ? 'is-manual' : '' ?> <?= $oculto ? 'is-oculto' : '' ?>" data-plan data-tipo="<?= $tipo ?>" data-n="<?= $n ?>">
            <div class="adm-plan-head">
              <span><?= $n ?> <?= $unidad ?></span>
              <?php if ($tipo === 'tarjeta'): ?>
                <span class="adm-muted">×<?= number_format((float)$plan['coeficiente'], 4, ',', '.') ?></span>
              <?php elseif ($esAdmin): ?>
                <span class="adm-muted">+<?= F::porcentaje((float)$plan['pct_adicional']) ?></span>
              <?php endif; ?>
            </div>
            <div class="adm-plan-input">
              <span class="adm-plan-moneda">$</span>
              <input type="number" min="0" step="1" name="cuota[<?= $tipo ?>][<?= $n ?>]" value="<?= e($valor) ?>" data-cuota
                     aria-label="Cuota de <?= $n ?> <?= $unidad ?>" <?= $esAdmin ? '' : 'readonly tabindex="-1"' ?>>
              <input type="hidden" name="manual[<?= $tipo ?>][<?= $n ?>]" value="<?= $manual ? 1 : 0 ?>" data-manual>
              <?php if ($esAdmin): ?><button type="button" class="adm-plan-revert" data-revert title="Volver al cálculo automático">↺</button><?php endif; ?>
            </div>
            <div class="adm-plan-meta" data-meta></div>
            <label class="adm-plan-mostrar" title="Destildá para que este producto no ofrezca este plan">
              <input type="checkbox" name="mostrar[<?= $tipo ?>][<?= $n ?>]" value="1" data-mostrar <?= $oculto ? '' : 'checked' ?>>
              <span>Mostrar en el sitio</span>
            </label>
            <span class="adm-plan-badge">Manual</span>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>

    <?php if ($esAdmin): ?>
      <div class="adm-actions adm-mt">
        <button type="button" class="adm-btn adm-btn--ghost adm-btn--sm" data-todo-auto>Todo automático</button>
        <button type="button" class="adm-btn adm-btn--ghost adm-btn--sm" data-mostrar-todos>Mostrar todos los planes</button>
      </div>
    <?php else: ?>
      <p class="adm-muted adm-mt">Las cuotas se calculan solas con el costo. Solo un administrador puede fijarlas a mano.</p>
      <div class="adm-actions adm-mt"><button type="button" class="adm-btn adm-btn--ghost adm-btn--sm" data-mostrar-todos>Mostrar todos los planes</button></div>
    <?php endif; ?>
  </section>

  <div class="adm-actions adm-sticky-actions">
    <button type="submit" class="adm-btn adm-btn--primary">Guardar</button>
    <button type="submit" name="guardar_y_nuevo" value="1" class="adm-btn adm-btn--ghost">Guardar y cargar otro</button>
    <a href="<?= url('admin/productos') ?>" class="adm-btn adm-btn--ghost">Cancelar</a>
  </div>
</form>

<?php if ($editando): ?>
  <form method="post" action="<?= url('admin/productos/' . (int)$p['id'] . '/eliminar') ?>" class="adm-danger-zone">
    <?= campo_csrf() ?>
    <button type="submit" class="adm-btn adm-btn--danger adm-btn--sm" data-confirmar="¿Mandar «<?= e($p['nombre']) ?>» a la papelera?">Mandar a la papelera</button>
    <span class="adm-muted">Se puede restaurar después.</span>
  </form>
<?php endif; ?>

<script type="application/json" id="finConfig"><?= json_encode($motor->configJs(), JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<script src="<?= asset('js/financiacion.js') ?>" defer></script>
<script src="<?= asset('js/producto-form.js') ?>" defer></script>
