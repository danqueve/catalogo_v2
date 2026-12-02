<?php
use App\Services\Financiacion as F;
use App\Services\Imagenes;

$columnas = [];
foreach (['semanal' => ['Semanal', 'sem'], 'mensual' => ['Mensual', 'm'], 'tarjeta' => ['Tarjeta', 'c']] as $tipo => [$grupo, $abrev]) {
    $planes = $motor->planes($tipo);
    if ($planes) {
        $columnas[$tipo] = ['grupo' => $grupo, 'abrev' => $abrev, 'planes' => array_map(fn($p) => (int)($p['cantidad'] ?? $p['cuotas']), $planes)];
    }
}
$cantCols = 4 + array_sum(array_map(fn($c) => count($c['planes']), $columnas));
$qsExport = http_build_query(array_filter(['q' => $filtros['q'], 'categoria' => $filtros['categoria'] ?: null, 'solo_stock' => $filtros['solo_stock'] ? 1 : null]));
?>
<div class="adm-head adm-noprint">
  <h1 class="adm-h1">Lista de precios <span class="adm-muted">(<?= $total ?>)</span></h1>
  <div class="adm-actions">
    <?php if ($esAdmin): ?>
      <a href="<?= url('admin/lista/exportar' . ($qsExport ? '?' . $qsExport : '')) ?>" class="adm-btn adm-btn--ghost">Exportar Excel</a>
    <?php endif; ?>
    <button type="button" class="adm-btn adm-btn--ghost" data-imprimir>Imprimir / PDF</button>
  </div>
</div>
<h1 class="adm-solo-print">Lista de precios · <?= date('d/m/Y') ?></h1>

<form method="get" class="adm-filters adm-mb adm-noprint">
  <input type="search" name="q" value="<?= e($filtros['q']) ?>" placeholder="Buscar producto o código" aria-label="Buscar" data-filtro-rapido>
  <select name="categoria" aria-label="Categoría">
    <option value="">Todas las categorías</option>
    <?php foreach ($categorias as $id => $nombre): ?>
      <option value="<?= $id ?>" <?= $filtros['categoria'] === $id ? 'selected' : '' ?>><?= e($nombre) ?></option>
    <?php endforeach; ?>
  </select>
  <label class="adm-check adm-check--inline"><input type="checkbox" name="solo_stock" value="1" <?= $filtros['solo_stock'] ? 'checked' : '' ?>><span>Solo en stock</span></label>
  <button type="submit" class="adm-btn adm-btn--ghost adm-btn--sm">Filtrar</button>
  <span class="adm-filters-sep"></span>
  <?php if ($esAdmin): ?>
    <label class="adm-check adm-check--inline"><input type="checkbox" data-ver-ganancia><span>Ver ganancia</span></label>
  <?php endif; ?>
  <label class="adm-check adm-check--inline"><input type="checkbox" data-ocultar-costo><span>Ocultar costo</span></label>
</form>

<?php if (!$grupos): ?>
  <section class="adm-card"><p class="adm-muted">No hay productos<?= $filtros['q'] || $filtros['categoria'] ? ' con esos filtros' : ' cargados todavía' ?>.</p></section>
<?php else: ?>
<section class="adm-card adm-card--tabla">
  <div class="adm-lista-wrap">
    <table class="adm-lista" id="tablaLista" data-csrf="<?= e(App\Core\Csrf::token()) ?>" data-url="<?= e(url('admin/lista')) ?>">
      <thead>
        <tr class="adm-lista-grupos">
          <th rowspan="2" class="adm-lista-prod">Producto</th>
          <th rowspan="2" class="adm-lista-costo">Costo</th>
          <th rowspan="2">Contado</th>
          <?php foreach ($columnas as $tipo => $c): ?>
            <th colspan="<?= count($c['planes']) ?>" class="adm-lista-g adm-lista-g--<?= $tipo ?>"><?= $c['grupo'] ?></th>
          <?php endforeach; ?>
          <th rowspan="2">Stock</th>
        </tr>
        <tr>
          <?php foreach ($columnas as $tipo => $c): ?>
            <?php foreach ($c['planes'] as $n): ?>
              <th class="adm-lista-col--<?= $tipo ?>"><?= $n ?> <?= $c['abrev'] ?></th>
            <?php endforeach; ?>
          <?php endforeach; ?>
        </tr>
      </thead>
      <?php foreach ($grupos as $g): ?>
        <tbody data-grupo>
          <tr class="adm-lista-cat"><th colspan="<?= $cantCols ?>"><?= e($g['titulo']) ?> <span class="adm-muted">(<?= count($g['productos']) ?>)</span></th></tr>
          <?php foreach ($g['productos'] as $p): $c = $p['calc']; ?>
            <tr data-id="<?= (int)$p['id'] ?>" data-nombre="<?= e(mb_strtolower($p['nombre'] . ' ' . ($p['codigo'] ?? ''))) ?>" class="<?= $p['en_stock'] ? '' : 'is-sin-stock' ?>">
              <th scope="row" class="adm-lista-prod">
                <?php if ($p['miniatura']): ?><img src="<?= e(Imagenes::url($p['miniatura'])) ?>" alt="" loading="lazy"><?php else: ?><span class="adm-lista-sinfoto"></span><?php endif; ?>
                <a href="<?= url('admin/productos/' . (int)$p['id'] . '/editar') ?>"><?= e($p['nombre']) ?></a>
              </th>
              <td class="adm-num adm-lista-costo">
                <button type="button" class="adm-lista-editar" data-editar-costo data-valor="<?= e((float)$p['costo']) ?>" title="Cambiar el costo">
                  <span data-celda="costo"><?= F::pesos($c['costo']) ?></span>
                </button>
              </td>
              <td class="adm-num <?= $c['contado_manual'] ? 'is-manual' : '' ?>" <?= $c['contado_manual'] ? 'title="Fijado a mano. Automático: ' . F::pesos($c['contado_auto']) . '"' : '' ?>>
                <strong data-celda="contado"><?= F::pesos($c['contado']) ?></strong>
              </td>
              <?php foreach ($columnas as $tipo => $col): ?>
                <?php foreach ($col['planes'] as $n): $x = $c[$tipo][$n]; ?>
                  <td class="adm-num adm-lista-col--<?= $tipo ?> <?= $x['manual'] ? 'is-manual' : '' ?> <?= !empty($x['oculto']) ? 'is-oculto' : '' ?>"
                      <?= !empty($x['oculto']) ? 'title="Oculta en el sitio para este producto"' : ($x['manual'] ? 'title="Fijada a mano. Automático: ' . F::pesos($x['cuota_auto']) . '"' : '') ?>>
                    <span data-celda="<?= $tipo ?>-<?= $n ?>"><?= F::pesos($x['cuota']) ?></span>
                    <?php if ($esAdmin && isset($x['ganancia'])): ?><small class="adm-lista-gan" data-celda="<?= $tipo ?>-<?= $n ?>-g"><?= F::porcentaje($x['ganancia']) ?></small><?php endif; ?>
                  </td>
                <?php endforeach; ?>
              <?php endforeach; ?>
              <td><span class="adm-pill <?= $p['en_stock'] ? 'adm-pill--ok' : 'adm-pill--no' ?>"><?= $p['en_stock'] ? 'En stock' : 'Sin stock' ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      <?php endforeach; ?>
    </table>
  </div>
  <p class="adm-muted adm-mt adm-noprint">
    <span class="adm-dot-manual"></span> Fijado a mano: no cambia aunque cambien el costo o los parámetros (pasá el mouse para ver el automático).
    Tocá un costo para cambiarlo: las cuotas se recalculan al instante y queda en el historial.
  </p>
</section>
<?php endif; ?>

<?php if ($esAdmin): ?>
<section class="adm-card adm-noprint">
  <h2 class="adm-h2">Aumento masivo de costos</h2>
  <p class="adm-muted">Cambia el costo de todos los productos (o de una categoría y sus subcategorías). Contado y cuotas automáticas se recalculan solos; cada cambio queda en el historial.</p>
  <form method="post" action="<?= url('admin/lista/ajustar') ?>" class="adm-ajuste">
    <?= campo_csrf() ?>
    <label class="adm-field"><span>Porcentaje <small>(negativo para bajar)</small></span>
      <input type="number" name="pct" step="0.01" min="-89" max="500" required placeholder="8"></label>
    <label class="adm-field"><span>A qué productos</span>
      <select name="categoria">
        <option value="">Todos</option>
        <?php foreach ($principales as $c): ?><option value="<?= (int)$c['id'] ?>">Solo <?= e($c['nombre']) ?></option><?php endforeach; ?>
      </select></label>
    <label class="adm-check"><input type="checkbox" name="incluir_manuales" value="1">
      <span>Ajustar también lo fijado a mano<?= ($resumen['cuotas'] || $resumen['contados']) ? " ({$resumen['cuotas']} cuota(s) y {$resumen['contados']} contado(s))" : '' ?></span></label>
    <button type="submit" class="adm-btn adm-btn--primary" data-confirmar="¿Aplicar el ajuste a los costos de los productos elegidos?">Aplicar ajuste</button>
  </form>
</section>
<?php endif; ?>

<script src="<?= asset('js/lista.js') ?>" defer></script>
