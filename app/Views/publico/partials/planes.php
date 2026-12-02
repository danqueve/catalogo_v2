<?php
/**
 * Todos los planes de un producto en tarjetitas de 2 columnas.
 * Espera $p (con calc). Si $compacto es true, los títulos van más chicos (lista).
 */
use App\Services\Financiacion as F;
$compacto ??= false;
$bloques = [
    'semanal' => ['Plan semanal', 'semanas'],
    'mensual' => ['Plan mensual', 'meses'],
    'tarjeta' => ['Visa / Mastercard', 'cuotas'],
];
?>
<div class="planes<?= $compacto ? ' compacto' : '' ?>">
  <?php foreach ($bloques as $tipo => [$titulo, $unidad]): if (!$p['calc'][$tipo]) continue; ?>
    <section class="plan plan-<?= $tipo ?>">
      <h3><?= $titulo ?></h3>
      <ul>
        <?php foreach ($p['calc'][$tipo] as $n => $x): ?>
          <li><span><?= (int)$n ?> <?= $unidad ?> de</span><b><?= F::pesos($x['cuota']) ?></b></li>
        <?php endforeach ?>
      </ul>
    </section>
  <?php endforeach ?>
</div>
