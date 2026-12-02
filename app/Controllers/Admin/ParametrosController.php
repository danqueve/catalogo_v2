<?php

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Vista;
use App\Models\FinParametros;
use App\Services\Financiacion;

/** Parámetros de financiación (solo administradores). */
final class ParametrosController
{
    public function form(): void
    {
        Auth::requerir('admin');
        $this->mostrar([]);
    }

    public function guardar(): void
    {
        Auth::requerir('admin');
        Csrf::verificar();
        $num = [Financiacion::class, 'numero'];
        $e = [];

        $valores = [];
        foreach (FinParametros::CLAVES as $clave => [$etiqueta, $esPct]) {
            $v = $num($_POST['param'][$clave] ?? '');
            if ($v === null || $v < 0) {
                $e[] = "Revisá «{$etiqueta}».";
                continue;
            }
            $valores[$clave] = $esPct ? $v / 100 : $v;
        }
        if (($valores['mult_base'] ?? 0) <= 0 || ($valores['mult_contado'] ?? 0) <= 0) {
            $e[] = 'Los multiplicadores tienen que ser mayores a cero.';
        }

        $planes = [];
        foreach ($_POST['plan'] ?? [] as $fila) {
            $tipo = $fila['tipo'] ?? '';
            $cant = (int)($fila['cantidad'] ?? 0);
            if (!in_array($tipo, ['semanal', 'mensual'], true) || $cant <= 0 || !empty($fila['borrar'])) continue;
            $clave = $tipo . $cant;
            if (isset($planes[$clave])) {
                $e[] = "El plan {$tipo} de {$cant} está repetido.";
                continue;
            }
            $pct = $num($fila['pct'] ?? '') ?? 0;
            if ($pct < 0) { $e[] = "El % del plan {$tipo} de {$cant} no puede ser negativo."; continue; }
            $planes[$clave] = ['tipo' => $tipo, 'cantidad' => $cant, 'pct_adicional' => $pct / 100, 'activo' => !empty($fila['activo']) ? 1 : 0];
        }

        $tarjeta = [];
        foreach ($_POST['tarjeta'] ?? [] as $fila) {
            $cuotas = (int)($fila['cuotas'] ?? 0);
            if ($cuotas <= 0 || !empty($fila['borrar'])) continue;
            $coef = $num($fila['coeficiente'] ?? '');
            if ($coef === null || $coef < 1) { $e[] = "El coeficiente de {$cuotas} cuotas tiene que ser 1 o más (ej.: 1,0912)."; continue; }
            if (isset($tarjeta[$cuotas])) { $e[] = "El plan de {$cuotas} cuotas con tarjeta está repetido."; continue; }
            $tarjeta[$cuotas] = ['cuotas' => $cuotas, 'coeficiente' => $coef, 'tasa' => ($num($fila['tasa'] ?? '') ?? 0) / 100, 'activo' => !empty($fila['activo']) ? 1 : 0];
        }

        if ($e) {
            $this->mostrar($e);
            return;
        }
        uasort($planes, fn($a, $b) => [$a['tipo'], $a['cantidad']] <=> [$b['tipo'], $b['cantidad']]);
        ksort($tarjeta);
        $cambios = FinParametros::guardar($valores, array_values($planes), array_values($tarjeta));

        $msg = $cambios ? "Parámetros guardados ({$cambios} cambio(s)). Los precios automáticos ya están recalculados." : 'No había cambios.';
        $r = FinParametros::resumenManuales();
        if ($cambios && ($r['cuotas'] || $r['contados'])) {
            $msg .= " No cambiaron los valores fijados a mano: {$r['cuotas']} cuota(s) en {$r['productos']} producto(s) y {$r['contados']} contado(s).";
        }
        flash($cambios && ($r['cuotas'] || $r['contados']) ? 'warn' : 'ok', $msg);
        redirigir('admin/parametros');
    }

    private function mostrar(array $errores): void
    {
        $costoEjemplo = Financiacion::numero($_GET['ejemplo'] ?? '') ?: 100000;
        Vista::render('admin/parametros', [
            'titulo'   => 'Parámetros financieros',
            'errores'  => $errores,
            'valores'  => FinParametros::valores(),
            'semanal'  => FinParametros::planes('semanal'),
            'mensual'  => FinParametros::planes('mensual'),
            'tarjeta'  => FinParametros::tarjeta(),
            'motor'    => FinParametros::motor(),
            'resumen'  => FinParametros::resumenManuales(),
            'ejemplo'  => $costoEjemplo,
        ]);
    }
}
