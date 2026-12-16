<?php

namespace App\Services;

use App\Core\Db;

/**
 * Revisión automática de costos contra DPtuc.
 * La corre bin/revisar_dptuc.php (cron) o el botón «Revisar ahora» del panel;
 * guarda el resultado en dptuc_revisiones y el panel muestra la última.
 */
final class RevisionDptuc
{
    /** Revisiones que se conservan (las más viejas se borran). */
    private const CONSERVAR = 90;

    /** Si la última revisión correcta tiene más de estas horas, el panel avisa que está vieja. */
    public const HORAS_VIEJA = 36;

    /**
     * Compara y guarda el resultado. Si DPtuc no responde, guarda la revisión como fallida
     * (para que el panel lo muestre) y devuelve el registro igual; no lanza la excepción.
     */
    public static function ejecutar(): array
    {
        try {
            $r = ComparadorDptuc::comparar();
        } catch (\Throwable $e) {
            Db::q('INSERT INTO dptuc_revisiones (ejecutada_en, ok, error) VALUES (?, 0, ?)', [date('Y-m-d H:i:s'), mb_substr($e->getMessage(), 0, 500)]);
            self::podar();
            return self::ultima();
        }

        $distintas = array_values(array_filter($r['filas'] ?? [], fn($f) => ($f['estado'] ?? '') === 'distinto'));
        // Primero las diferencias más grandes (en %).
        usort($distintas, fn($a, $b) => abs((float)($b['pct'] ?? 0)) <=> abs((float)($a['pct'] ?? 0)));
        $detalle = array_map(fn($f) => [
            'id'          => (int)$f['id'],
            'nombre'      => (string)$f['nombre'],
            'codigo'      => (string)$f['codigo'],
            'costo'       => (float)$f['costo'],
            'dptuc_costo' => $f['dptuc_costo'] === null ? null : (float)$f['dptuc_costo'],
            'pct'         => $f['pct'] === null ? null : (float)$f['pct'],
        ], $distintas);

        $res = $r['resumen'] ?? [];
        Db::q(
            'INSERT INTO dptuc_revisiones (ejecutada_en, ok, distintos, sin_coincidencia, comparados, tolerancia, dptuc_generado, dptuc_sync_ok, dptuc_sync_estado, detalle)
             VALUES (?, 1, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                date('Y-m-d H:i:s'),
                count($detalle),
                (int)($res['sin_coincidencia'] ?? 0),
                (int)($res['distinto'] ?? 0) + (int)($res['igual'] ?? 0),
                isset($r['tolerancia']) ? (float)$r['tolerancia'] : null,
                isset($r['generado']) ? mb_substr((string)$r['generado'], 0, 40) : null,
                isset($r['ultimo_sync_ok']) ? mb_substr((string)$r['ultimo_sync_ok'], 0, 40) : null,
                isset($r['ultimo_sync_estado']) ? mb_substr((string)$r['ultimo_sync_estado'], 0, 255) : null,
                json_encode($detalle, JSON_UNESCAPED_UNICODE),
            ]
        );
        self::podar();
        return self::ultima();
    }

    /**
     * Estado para el cartel del panel: la última revisión y, si falló, cuándo fue la última correcta.
     * null si nunca se corrió.
     */
    public static function estadoPanel(): ?array
    {
        $ultima = self::ultima();
        if (!$ultima) {
            return null;
        }
        $correcta = $ultima['ok'] ? $ultima
            : Db::fila('SELECT * FROM dptuc_revisiones WHERE ok = 1 ORDER BY id DESC LIMIT 1');
        if ($correcta && !$ultima['ok']) {
            $correcta = self::decodificar($correcta);
        }
        if ($correcta) {
            $correcta = self::sacarCorregidos($correcta);
        }
        $refFecha = $correcta['ejecutada_en'] ?? null;
        return [
            'ultima'   => $ultima,
            'correcta' => $correcta,
            'vieja'    => $refFecha === null || strtotime($refFecha) < time() - self::HORAS_VIEJA * 3600,
            // DPtuc respondió, pero sus precios pueden estar desactualizados porque su sincronización con Odoo falló.
            'sync_mal' => $correcta !== null && self::syncDesactualizado($correcta),
        ];
    }

    /**
     * Quita del aviso los productos que ya se corrigieron (o se borraron) después de la revisión,
     * para que el cartel no siga mostrándolos hasta la próxima corrida del cron.
     */
    private static function sacarCorregidos(array $rev): array
    {
        if (!$rev['detalle']) {
            return $rev;
        }
        $ids = array_column($rev['detalle'], 'id');
        $marcas = implode(',', array_fill(0, count($ids), '?'));
        $actuales = Db::q("SELECT id, costo FROM productos WHERE eliminado_en IS NULL AND id IN ({$marcas})", $ids)
            ->fetchAll(\PDO::FETCH_KEY_PAIR);
        $rev['detalle'] = array_values(array_filter(
            $rev['detalle'],
            fn($f) => isset($actuales[$f['id']]) && abs((float)$actuales[$f['id']] - $f['costo']) < 0.005
        ));
        $rev['distintos'] = count($rev['detalle']);
        return $rev;
    }

    private static function syncDesactualizado(array $rev): bool
    {
        $estado = (string)($rev['dptuc_sync_estado'] ?? '');
        if (str_starts_with(strtolower($estado), 'error')) {
            return true;
        }
        $ok = $rev['dptuc_sync_ok'] ?? null;
        $t = $ok ? strtotime((string)$ok) : false;
        // Sin dato de sync (endpoint viejo) no se avisa; con dato, se avisa si es más viejo que HORAS_VIEJA.
        return $ok !== null && ($t === false || $t < strtotime((string)$rev['ejecutada_en']) - self::HORAS_VIEJA * 3600);
    }

    public static function ultima(): ?array
    {
        $f = Db::fila('SELECT * FROM dptuc_revisiones ORDER BY id DESC LIMIT 1');
        return $f ? self::decodificar($f) : null;
    }

    private static function decodificar(array $f): array
    {
        $f['ok'] = (bool)$f['ok'];
        $f['detalle'] = $f['detalle'] ? (json_decode($f['detalle'], true) ?: []) : [];
        return $f;
    }

    private static function podar(): void
    {
        $corte = Db::valor('SELECT id FROM dptuc_revisiones ORDER BY id DESC LIMIT 1 OFFSET ' . self::CONSERVAR);
        if ($corte !== null) {
            Db::q('DELETE FROM dptuc_revisiones WHERE id <= ?', [$corte]);
        }
    }
}
