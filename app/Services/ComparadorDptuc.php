<?php

namespace App\Services;

use App\Core\Config;
use App\Core\Db;

/**
 * Cruza productos.codigo del catálogo con el sku de DPtuc y compara
 * productos.costo contra el costo con impuestos de DPtuc.
 * Sin dependencias de vista, sesión ni HTTP: lo usan el panel y los scripts de bin/.
 */
final class ComparadorDptuc
{
    public const ESTADOS = [
        'distinto'         => 'Costo distinto',
        'sin_coincidencia' => 'Sin coincidencia en DPtuc',
        'codigo_repetido'  => 'Código repetido en el catálogo',
        'sku_repetido'     => 'Código repetido en DPtuc',
        'igual'            => 'Coincide',
    ];

    /** " ab 12-x " → "AB12-X": sin espacios y en mayúsculas. */
    public static function normalizar(?string $codigo): string
    {
        return mb_strtoupper(preg_replace('/\s+/u', '', (string)$codigo) ?? '', 'UTF-8');
    }

    /**
     * @param array|null $remoto      resultado de Dptuc::costos(); null = lo descarga
     * @param float|null $tolerancia  en %; diferencias menores o iguales cuentan como iguales
     */
    public static function comparar(?array $remoto = null, ?float $tolerancia = null): array
    {
        $remoto ??= Dptuc::costos();
        $tolerancia ??= (float)Config::get('dptuc.tolerancia', 0.5);
        $tolerancia = max(0.0, $tolerancia);

        // Índice de DPtuc por código normalizado (puede haber más de uno por clave).
        $dptuc = [];
        foreach ($remoto['productos'] as $r) {
            $clave = self::normalizar($r['sku']);
            if ($clave !== '') $dptuc[$clave][] = $r;
        }

        $productos = Db::q(
            'SELECT id, nombre, codigo, costo, en_stock FROM productos WHERE eliminado_en IS NULL ORDER BY nombre'
        )->fetchAll();

        $porClave = [];
        $sinCodigo = 0;
        foreach ($productos as $p) {
            $clave = self::normalizar($p['codigo']);
            if ($clave === '') { $sinCodigo++; continue; }
            $porClave[$clave][] = $p;
        }

        $filas = [];
        $resumen = array_fill_keys(array_keys(self::ESTADOS), 0);
        foreach ($porClave as $clave => $grupo) {
            $remotos = $dptuc[$clave] ?? [];
            foreach ($grupo as $p) {
                $r = count($remotos) === 1 ? $remotos[0] : null;
                $costo = (float)$p['costo'];
                $fila = [
                    'id' => (int)$p['id'], 'nombre' => $p['nombre'], 'codigo' => $p['codigo'], 'clave' => $clave,
                    'costo' => $costo, 'en_stock' => (bool)$p['en_stock'],
                    'dptuc_sku' => $remotos[0]['sku'] ?? null, 'dptuc_nombre' => $remotos[0]['nombre'] ?? null,
                    'dptuc_costo' => $r['costo_iva'] ?? null, 'dptuc_actualizado' => $r['actualizado'] ?? null,
                    'diferencia' => null, 'pct' => null,
                ];
                if (!$remotos) {
                    $estado = 'sin_coincidencia';
                } elseif (count($remotos) > 1) {
                    $estado = 'sku_repetido';
                } else {
                    $fila['diferencia'] = round($r['costo_iva'] - $costo, 2);
                    $fila['pct'] = $costo > 0 ? $fila['diferencia'] / $costo : null;
                    if (count($grupo) > 1) {
                        $estado = 'codigo_repetido';
                    } else {
                        $igual = abs($fila['diferencia']) < 0.005
                            || ($fila['pct'] !== null && abs($fila['pct']) * 100 <= $tolerancia);
                        $estado = $igual ? 'igual' : 'distinto';
                    }
                }
                $fila['estado'] = $estado;
                $resumen[$estado]++;
                $filas[] = $fila;
            }
        }

        $resumen['sin_codigo'] = $sinCodigo;
        $resumen['solo_dptuc'] = count(array_diff_key($dptuc, $porClave));

        return [
            'generado' => $remoto['generado'] ?? null,
            'ultimo_sync_ok' => $remoto['ultimo_sync_ok'] ?? null, 'ultimo_sync_estado' => $remoto['ultimo_sync_estado'] ?? null,
            'tolerancia' => $tolerancia, 'filas' => $filas, 'resumen' => $resumen,
        ];
    }
}
