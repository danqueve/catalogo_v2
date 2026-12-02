<?php

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Vista;
use App\Models\Categoria;
use App\Models\FinParametros;
use App\Models\Producto;
use App\Services\Financiacion;
use App\Services\Historial;
use App\Services\Xlsx;

/**
 * Lista de precios del panel: todos los productos con todas sus cuotas,
 * agrupados por categoría. Edición rápida del costo (admin y cargador),
 * aumento masivo y exportación (admin).
 */
final class ListaController
{
    public function index(): void
    {
        Auth::requerir();
        $f = $this->filtros();
        $motor = FinParametros::motor();
        $productos = $this->conPrecios(Producto::paraLista($f), $motor);

        Vista::render('admin/lista/index', [
            'titulo'     => 'Lista de precios',
            'grupos'     => $this->agrupar($productos),
            'total'      => count($productos),
            'motor'      => $motor,
            'filtros'    => $f,
            'categorias' => Categoria::opciones(),
            'principales'=> Categoria::principales(),
            'esAdmin'    => Auth::esAdmin(),
            'resumen'    => FinParametros::resumenManuales(),
        ]);
    }

    /** Cambio rápido del costo desde la tabla (fetch). Devuelve la fila recalculada. */
    public function costo(string $id): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $yo = Auth::usuario();
        if (!$yo) {
            http_response_code(401);
            echo json_encode(['error' => 'La sesión venció. Volvé a entrar.']);
            return;
        }
        if (!Csrf::valido($_POST['_csrf'] ?? null)) {
            http_response_code(419);
            echo json_encode(['error' => 'La página quedó vieja. Recargala.']);
            return;
        }
        $p = Producto::buscar((int)$id);
        $costo = Financiacion::numero($_POST['costo'] ?? '');
        if (!$p) {
            http_response_code(404);
            echo json_encode(['error' => 'El producto no existe.']);
            return;
        }
        if ($costo === null || $costo <= 0) {
            http_response_code(422);
            echo json_encode(['error' => 'El costo tiene que ser mayor a cero.']);
            return;
        }
        if (abs($costo - (float)$p['costo']) >= 0.005) {
            Producto::actualizarCosto((int)$id, $costo, (int)$yo['id']);
            Historial::registrar('producto', (int)$id, $p['nombre'], 'precio', 'Costo (edición rápida)', Financiacion::pesos((float)$p['costo']), Financiacion::pesos($costo));
            $p['costo'] = $costo;
        }
        $calc = FinParametros::motor()->calcular($p, Producto::manuales((int)$id), Producto::ocultos((int)$id));
        echo json_encode(['ok' => true, 'fila' => $this->filaJson($calc, Auth::esAdmin())]);
    }

    public function ajustar(): void
    {
        $yo = Auth::requerir('admin');
        Csrf::verificar();
        $pct = Financiacion::numero($_POST['pct'] ?? '');
        $categoria = (int)($_POST['categoria'] ?? 0) ?: null;
        if ($pct === null || $pct == 0 || $pct <= -90 || $pct > 500) {
            flash('error', 'Ingresá un porcentaje válido (ej.: 8 para subir 8 %, -5 para bajar 5 %).');
            redirigir('admin/lista');
        }
        $incluir = !empty($_POST['incluir_manuales']);
        $n = Producto::ajustarCostos($pct / 100, $categoria, $incluir, FinParametros::motor(), (int)$yo['id']);
        $donde = $categoria ? ' de «' . (Categoria::buscar($categoria)['nombre'] ?? '') . '»' : '';
        $msg = sprintf('Costos %s %s %% en %d producto(s)%s.', $pct > 0 ? 'subidos' : 'bajados', number_format(abs($pct), 2, ',', '.'), $n, $donde);
        if (!$incluir) {
            $r = FinParametros::resumenManuales();
            if ($r['cuotas'] || $r['contados']) {
                $msg .= " No se tocaron los valores fijados a mano ({$r['cuotas']} cuota(s), {$r['contados']} contado(s)).";
            }
        }
        flash('ok', $msg);
        redirigir('admin/lista');
    }

    /** Excel con costo, contado y todas las cuotas (solo admin: lleva costos). */
    public function exportar(): void
    {
        Auth::requerir('admin');
        if (!Xlsx::disponible()) {
            flash('error', 'El servidor no tiene la extensión zip de PHP, necesaria para generar el Excel.');
            redirigir('admin/lista');
        }
        $motor = FinParametros::motor();
        $productos = $this->conPrecios(Producto::paraLista($this->filtros()), $motor);

        $enc = ['Categoría', 'Producto', 'Código', 'Stock', 'Costo', 'Contado'];
        $planes = [];
        foreach (['semanal' => 'sem', 'mensual' => 'meses', 'tarjeta' => 'cuotas tarjeta'] as $tipo => $unidad) {
            foreach ($motor->planes($tipo) as $pl) {
                $n = (int)($pl['cantidad'] ?? $pl['cuotas']);
                $planes[] = [$tipo, $n];
                $enc[] = "{$n} {$unidad}";
            }
        }
        $filas = [['Lista de precios · ' . date('d/m/Y H:i')], $enc];
        foreach ($productos as $p) {
            $c = $p['calc'];
            $fila = [
                $p['categoria_padre'] ? $p['categoria_padre'] . ' › ' . $p['categoria_nombre'] : $p['categoria_nombre'],
                $p['nombre'], $p['codigo'] ?? '', $p['en_stock'] ? 'En stock' : 'Sin stock', $c['costo'], $c['contado'],
            ];
            foreach ($planes as [$tipo, $n]) {
                $fila[] = $c[$tipo][$n]['cuota'] ?? null;
            }
            $filas[] = $fila;
        }
        $formatos = [0 => 'texto', 1 => 'texto', 2 => 'texto', 3 => 'texto'];
        for ($i = 4; $i < count($enc); $i++) $formatos[$i] = 'pesos';

        $ruta = Xlsx::escribir(['Lista de precios' => [
            'filas' => $filas, 'encabezado' => 2, 'titulos' => [1], 'formatos' => $formatos,
            'anchos' => array_merge([26, 38, 12, 11], array_fill(0, count($enc) - 4, 13)),
        ]]);
        Xlsx::descargar($ruta, 'lista_precios_' . date('Y-m-d') . '.xlsx');
        exit;
    }

    /* ───────────────────────────────────────────── */

    private function filtros(): array
    {
        return [
            'q'          => trim((string)($_GET['q'] ?? '')),
            'categoria'  => (int)($_GET['categoria'] ?? 0),
            'solo_stock' => !empty($_GET['solo_stock']),
        ];
    }

    private function conPrecios(array $productos, Financiacion $motor): array
    {
        $ids = array_column($productos, 'id');
        $manuales = Producto::manualesDe($ids);
        $ocultos  = Producto::ocultosDe($ids);
        foreach ($productos as &$p) {
            $p['calc'] = $motor->calcular($p, $manuales[(int)$p['id']] ?? [], $ocultos[(int)$p['id']] ?? []);
        }
        unset($p);
        return $productos;
    }

    /** Agrupa por categoría: [['titulo' => 'Muebles › Comedor', 'productos' => [...]], ...] */
    private function agrupar(array $productos): array
    {
        $grupos = [];
        foreach ($productos as $p) {
            $titulo = $p['categoria_padre'] ? $p['categoria_padre'] . ' › ' . $p['categoria_nombre'] : $p['categoria_nombre'];
            $grupos[$p['categoria_id']] ??= ['titulo' => $titulo, 'productos' => []];
            $grupos[$p['categoria_id']]['productos'][] = $p;
        }
        return array_values($grupos);
    }

    /** Textos de la fila recalculada. La ganancia solo va para administradores. */
    private function filaJson(array $c, bool $conGanancia): array
    {
        $celdas = ['costo' => Financiacion::pesos($c['costo']), 'contado' => Financiacion::pesos($c['contado'])];
        foreach (['semanal', 'mensual', 'tarjeta'] as $tipo) {
            foreach ($c[$tipo] as $n => $x) {
                $celdas["{$tipo}-{$n}"] = Financiacion::pesos($x['cuota']);
                if ($conGanancia && isset($x['ganancia'])) {
                    $celdas["{$tipo}-{$n}-g"] = Financiacion::porcentaje($x['ganancia']);
                }
            }
        }
        return $celdas;
    }
}
