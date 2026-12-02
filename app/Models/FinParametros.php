<?php

namespace App\Models;

use App\Core\Db;
use App\Services\Financiacion;

/** Parámetros de financiación: valores generales, planes semanales/mensuales y tarjeta. */
final class FinParametros
{
    /** clave => [etiqueta, ¿se carga como porcentaje?] */
    public const CLAVES = [
        'mult_base'              => ['Multiplicador base (planes en cuotas)', false],
        'mult_contado'           => ['Multiplicador contado', false],
        'redondeo_contado'       => ['Redondeo contado ($)', false],
        'redondeo_cuota'         => ['Redondeo cuota semanal ($)', false],
        'redondeo_cuota_mensual' => ['Redondeo cuota mensual ($)', false],
        'tarjeta_recargo'        => ['Recargo lista tarjeta (%)', true],
        'redondeo_tarjeta'       => ['Redondeo cuota tarjeta ($)', false],
    ];

    private static ?Financiacion $motor = null;

    /** @return array<string,float> */
    public static function valores(): array
    {
        $v = [];
        foreach (Db::q('SELECT clave, valor FROM fin_parametros')->fetchAll() as $f) {
            $v[$f['clave']] = (float)$f['valor'];
        }
        return $v;
    }

    public static function planes(?string $tipo = null, bool $soloActivos = false): array
    {
        $where = [];
        $args  = [];
        if ($tipo) { $where[] = 'tipo = ?'; $args[] = $tipo; }
        if ($soloActivos) { $where[] = 'activo = 1'; }
        return Db::q('SELECT * FROM fin_planes' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY tipo, cantidad', $args)->fetchAll();
    }

    public static function tarjeta(bool $soloActivos = false): array
    {
        return Db::q('SELECT * FROM fin_tarjeta' . ($soloActivos ? ' WHERE activo = 1' : '') . ' ORDER BY cuotas')->fetchAll();
    }

    /** Motor con los planes activos (se arma una vez por petición). */
    public static function motor(): Financiacion
    {
        return self::$motor ??= new Financiacion(self::valores(), self::planes(null, true), self::tarjeta(true));
    }

    /**
     * Guarda todo en una transacción y deja registro en el historial de cada valor que cambió.
     *
     * @param array<string,float> $valores
     * @param array<int,array>    $planes   [tipo, cantidad, pct_adicional, activo]
     * @param array<int,array>    $tarjeta  [cuotas, coeficiente, tasa, activo]
     */
    public static function guardar(array $valores, array $planes, array $tarjeta): int
    {
        $antes = ['valores' => self::valores(), 'planes' => self::planes(), 'tarjeta' => self::tarjeta()];

        Db::transaccion(function () use ($valores, $planes, $tarjeta) {
            $st = Db::pdo()->prepare('INSERT INTO fin_parametros (clave, valor) VALUES (?, ?) ON DUPLICATE KEY UPDATE valor = VALUES(valor)');
            foreach ($valores as $k => $v) {
                if (isset(self::CLAVES[$k])) $st->execute([$k, $v]);
            }
            Db::pdo()->exec('DELETE FROM fin_planes');
            $st = Db::pdo()->prepare('INSERT INTO fin_planes (tipo, cantidad, pct_adicional, activo) VALUES (?, ?, ?, ?)');
            foreach ($planes as $p) {
                $st->execute([$p['tipo'], $p['cantidad'], $p['pct_adicional'], $p['activo']]);
            }
            Db::pdo()->exec('DELETE FROM fin_tarjeta');
            $st = Db::pdo()->prepare('INSERT INTO fin_tarjeta (cuotas, coeficiente, tasa, activo) VALUES (?, ?, ?, ?)');
            foreach ($tarjeta as $t) {
                $st->execute([$t['cuotas'], $t['coeficiente'], $t['tasa'], $t['activo']]);
            }
            // Fecha de "precios actualizados al" de la lista pública.
            Db::pdo()->exec('UPDATE fin_parametros SET actualizado_en = NOW()');
        });
        self::$motor = null;

        return self::registrarCambios($antes, $valores, $planes, $tarjeta);
    }

    private static function registrarCambios(array $antes, array $valores, array $planes, array $tarjeta): int
    {
        $H = \App\Services\Historial::class;
        $n = 0;
        foreach ($valores as $k => $v) {
            $a = $antes['valores'][$k] ?? null;
            if ($a === null || abs($a - $v) > 0.00001) {
                $H::registrar('parametro', null, 'General', 'edicion', self::CLAVES[$k][0], self::fmt($a), self::fmt($v));
                $n++;
            }
        }
        $clavePlan = fn($p) => $p['tipo'] . ' ' . $p['cantidad'];
        $describir = fn($p) => '+' . self::fmt((float)$p['pct_adicional'] * 100) . '%' . ((int)$p['activo'] ? '' : ' (oculto)');
        $a = array_column(array_map(fn($p) => ['k' => $clavePlan($p), 'd' => $describir($p)], $antes['planes']), 'd', 'k');
        $d = array_column(array_map(fn($p) => ['k' => $clavePlan($p), 'd' => $describir($p)], $planes), 'd', 'k');
        foreach (array_unique(array_merge(array_keys($a), array_keys($d))) as $k) {
            if (($a[$k] ?? null) !== ($d[$k] ?? null)) {
                [$tipo, $cant] = explode(' ', $k);
                $H::registrar('parametro', null, 'Plan ' . $tipo, 'edicion', $cant . ($tipo === 'semanal' ? ' semanas' : ' meses'), $a[$k] ?? '—', $d[$k] ?? 'quitado');
                $n++;
            }
        }
        $describirT = fn($t) => '×' . self::fmt((float)$t['coeficiente']) . ' · tasa ' . self::fmt((float)$t['tasa'] * 100) . '%' . ((int)$t['activo'] ? '' : ' (oculto)');
        $a = array_column(array_map(fn($t) => ['k' => (int)$t['cuotas'], 'd' => $describirT($t)], $antes['tarjeta']), 'd', 'k');
        $d = array_column(array_map(fn($t) => ['k' => (int)$t['cuotas'], 'd' => $describirT($t)], $tarjeta), 'd', 'k');
        foreach (array_unique(array_merge(array_keys($a), array_keys($d))) as $k) {
            if (($a[$k] ?? null) !== ($d[$k] ?? null)) {
                $H::registrar('parametro', null, 'Tarjeta', 'edicion', $k . ' cuotas', $a[$k] ?? '—', $d[$k] ?? 'quitado');
                $n++;
            }
        }
        return $n;
    }

    /**
     * Valores fijados a mano que no se recalculan si cambian los parámetros
     * (solo cuentan los de planes que existen).
     *
     * @return array{cuotas:int,productos:int,contados:int}
     */
    public static function resumenManuales(): array
    {
        $f = Db::fila(
            "SELECT COUNT(*) AS cuotas, COUNT(DISTINCT m.producto_id) AS productos
               FROM producto_cuotas_manuales m
               JOIN productos pr ON pr.id = m.producto_id AND pr.eliminado_en IS NULL
          LEFT JOIN fin_planes p  ON m.tipo IN ('semanal','mensual') AND p.tipo = m.tipo AND p.cantidad = m.plan
          LEFT JOIN fin_tarjeta t ON m.tipo = 'tarjeta' AND t.cuotas = m.plan
              WHERE p.id IS NOT NULL OR t.id IS NOT NULL"
        );
        return [
            'cuotas'    => (int)$f['cuotas'],
            'productos' => (int)$f['productos'],
            'contados'  => (int)Db::valor('SELECT COUNT(*) FROM productos WHERE contado_manual IS NOT NULL AND eliminado_en IS NULL'),
        ];
    }

    private static function fmt(?float $v): string
    {
        if ($v === null) return '—';
        return rtrim(rtrim(number_format($v, 4, ',', '.'), '0'), ',');
    }
}
