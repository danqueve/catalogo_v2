<?php
$acciones = ['alta' => 'alta', 'edicion' => 'edición', 'baja' => 'baja', 'clave' => 'contraseña', 'precio' => 'precio', 'migracion' => 'actualización de base'];
$entidades = ['producto' => 'Producto', 'categoria' => 'Categoría', 'parametro' => 'Parámetro', 'usuario' => 'Usuario', 'sistema' => 'Sistema'];
if (!$registros): ?>
  <p class="adm-muted">Todavía no hay cambios registrados.</p>
<?php else: ?>
<div class="adm-table-wrap">
  <table class="adm-table">
    <thead>
      <tr><th>Fecha</th><th>Usuario</th><th>Qué</th><th>Campo</th><th>Antes</th><th>Después</th></tr>
    </thead>
    <tbody>
      <?php foreach ($registros as $h): ?>
        <tr>
          <td class="adm-nowrap"><?= e(fecha_hora($h['creado_en'])) ?></td>
          <td><?= e($h['usuario_nombre']) ?></td>
          <td>
            <span class="adm-badge"><?= e($entidades[$h['entidad']] ?? ucfirst($h['entidad'])) ?></span>
            <?= e($h['entidad_nombre']) ?>
            <span class="adm-muted">· <?= e($acciones[$h['accion']] ?? $h['accion']) ?></span>
          </td>
          <td><?= e($h['campo']) ?></td>
          <td class="adm-old"><?= e($h['valor_anterior'] ?? '') ?></td>
          <td class="adm-new"><?= e($h['valor_nuevo'] ?? '') ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
