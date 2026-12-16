<?php

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Db;
use App\Core\Vista;
use App\Models\Producto;
use App\Services\ComparadorDptuc;
use App\Services\Dptuc;
use App\Services\Financiacion;
use App\Services\Historial;

/**
 * Comparación del costo del catálogo con el costo con impuestos de DPtuc
 * (productos.codigo ↔ sku). Solo administradores: muestra y cambia costos.
 */
final class DptucController
{
    /** Estados que se pueden pasar al costo de DPtuc con un clic. */
    private const ACTUALIZABLES = ['distinto', 'codigo_repetido'];

    public function index(): void
    {
        Auth::requerir('admin');
        $estado = (string)($_GET['estado'] ?? '');
        if ($estado !== 'todos' && !isset(ComparadorDptuc::ESTADOS[$estado])) {
            $estado = ''; // por defecto: todo lo que no coincide
        }
        $q = trim((string)($_GET['q'] ?? ''));

        $datos = ['titulo' => 'Comparar con DPtuc', 'estado' => $estado, 'q' => $q, 'error' => null, 'cmp' => null, 'filas' => []];
        try {
            $cmp = ComparadorDptuc::comparar();
            $filas = array_filter($cmp['filas'], function (array $f) use ($estado, $q): bool {
                if ($estado === '' && $f['estado'] === 'igual') return false;
                if ($estado !== '' && $estado !== 'todos' && $f['estado'] !== $estado) return false;
                if ($q !== '') {
                    $texto = mb_strtolower($f['nombre'] . ' ' . $f['codigo'] . ' ' . $f['dptuc_nombre']);
                    if (!str_contains($texto, mb_strtolower($q))) return false;
                }
                return true;
            });
            // Primero las diferencias más grandes (en %), después el resto por nombre.
            $orden = array_flip(array_keys(ComparadorDptuc::ESTADOS));
            usort($filas, fn($a, $b) => [$orden[$a['estado']], -abs($a['pct'] ?? 0), $a['nombre']] <=> [$orden[$b['estado']], -abs($b['pct'] ?? 0), $b['nombre']]);
            $datos['cmp'] = $cmp;
            $datos['filas'] = $filas;
        } catch (\RuntimeException $e) {
            $datos['error'] = $e->getMessage();
        }
        $datos['configurado'] = Dptuc::configurado();
        $datos['actualizables'] = self::ACTUALIZABLES;
        Vista::render('admin/dptuc/index', $datos);
    }

    /** Pasa al catálogo el costo de DPtuc de los productos tildados. */
    public function actualizar(): void
    {
        $yo = Auth::requerir('admin');
        Csrf::verificar();
        $volver = 'admin/dptuc' . (!empty($_POST['volver']) ? '?' . http_build_query(['estado' => (string)$_POST['volver']]) : '');

        $ids = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['ids'] ?? [])))));
        if (!$ids) {
            flash('error', 'No tildaste ningún producto.');
            redirigir($volver);
        }

        // Se vuelve a consultar DPtuc: se aplica el costo vigente, no el que quedó en la pantalla.
        try {
            $cmp = ComparadorDptuc::comparar();
        } catch (\RuntimeException $e) {
            flash('error', $e->getMessage());
            redirigir($volver);
        }
        $porId = array_column($cmp['filas'], null, 'id');

        $cambiados = 0;
        $saltados = 0;
        Db::transaccion(function () use ($ids, $porId, $yo, &$cambiados, &$saltados) {
            foreach ($ids as $id) {
                $f = $porId[$id] ?? null;
                if (!$f || !in_array($f['estado'], self::ACTUALIZABLES, true) || !$f['dptuc_costo'] || $f['dptuc_costo'] <= 0
                    || abs($f['dptuc_costo'] - $f['costo']) < 0.005) {
                    $saltados++;
                    continue;
                }
                Producto::actualizarCosto($id, $f['dptuc_costo'], (int)$yo['id']);
                Historial::registrar('producto', $id, $f['nombre'], 'precio', 'Costo (desde DPtuc)', Financiacion::pesos($f['costo']), Financiacion::pesos($f['dptuc_costo']));
                $cambiados++;
            }
        });

        $msg = "Costo actualizado desde DPtuc en {$cambiados} producto(s).";
        if ($saltados) {
            $msg .= " {$saltados} no se tocaron (ya coincidían o dejaron de tener una única coincidencia).";
        }
        flash($cambiados ? 'ok' : 'warn', $msg);
        redirigir($volver);
    }
}
