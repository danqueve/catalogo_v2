<?php

namespace App\Models;

use App\Core\Db;

final class Producto
{
    public const MAX_FOTOS = 4;

    public static function buscar(int $id, bool $incluirEliminados = false): ?array
    {
        return Db::fila(
            'SELECT p.*, c.nombre AS categoria_nombre FROM productos p JOIN categorias c ON c.id = p.categoria_id
             WHERE p.id = ?' . ($incluirEliminados ? '' : ' AND p.eliminado_en IS NULL'),
            [$id]
        );
    }

    /**
     * Listado del admin con filtros y paginado.
     * @return array{filas:array,total:int}
     */
    public static function listar(array $f, int $porPagina = 50, int $pagina = 1): array
    {
        $where = [($f['papelera'] ?? false) ? 'p.eliminado_en IS NOT NULL' : 'p.eliminado_en IS NULL'];
        $args  = [];
        if (!empty($f['q'])) {
            $where[] = '(p.nombre LIKE ? OR p.codigo LIKE ?)';
            $args[] = '%' . $f['q'] . '%';
            $args[] = '%' . $f['q'] . '%';
        }
        if (!empty($f['categoria'])) {
            // Una principal incluye sus subcategorías.
            $where[] = '(p.categoria_id = ? OR c.padre_id = ?)';
            $args[] = (int)$f['categoria'];
            $args[] = (int)$f['categoria'];
        }
        if (($f['stock'] ?? '') === 'sin') {
            $where[] = 'p.en_stock = 0';
        }
        $w = implode(' AND ', $where);
        $from = 'FROM productos p JOIN categorias c ON c.id = p.categoria_id LEFT JOIN categorias cp ON cp.id = c.padre_id';

        $total = (int)Db::valor("SELECT COUNT(*) $from WHERE $w", $args);
        $offset = max(0, ($pagina - 1) * $porPagina);
        $filas = Db::q(
            "SELECT p.*, c.nombre AS categoria_nombre, cp.nombre AS categoria_padre,
                    (SELECT f.miniatura FROM producto_fotos f WHERE f.producto_id = p.id ORDER BY f.orden, f.id LIMIT 1) AS miniatura
             $from WHERE $w ORDER BY p.nombre LIMIT $porPagina OFFSET $offset",
            $args
        )->fetchAll();

        return ['filas' => $filas, 'total' => $total];
    }

    public static function guardar(?int $id, array $d, int $usuarioId): int
    {
        if ($id) {
            Db::q(
                'UPDATE productos SET categoria_id = ?, nombre = ?, slug = ?, codigo = ?, descripcion = ?, costo = ?,
                        contado_manual = ?, en_stock = ?, destacado = ?, actualizado_por = ? WHERE id = ?',
                [$d['categoria_id'], $d['nombre'], $d['slug'], $d['codigo'], $d['descripcion'], $d['costo'],
                 $d['contado_manual'], $d['en_stock'], $d['destacado'], $usuarioId, $id]
            );
            return $id;
        }
        Db::q(
            'INSERT INTO productos (categoria_id, nombre, slug, codigo, descripcion, costo, contado_manual, en_stock, destacado, creado_por, actualizado_por)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$d['categoria_id'], $d['nombre'], $d['slug'], $d['codigo'], $d['descripcion'], $d['costo'],
             $d['contado_manual'], $d['en_stock'], $d['destacado'], $usuarioId, $usuarioId]
        );
        return (int)Db::pdo()->lastInsertId();
    }

    public static function cambiarStock(int $id, bool $enStock, int $usuarioId): void
    {
        Db::q('UPDATE productos SET en_stock = ?, actualizado_por = ? WHERE id = ?', [(int)$enStock, $usuarioId, $id]);
    }

    public static function enviarAPapelera(int $id, int $usuarioId): void
    {
        Db::q('UPDATE productos SET eliminado_en = NOW(), actualizado_por = ? WHERE id = ?', [$usuarioId, $id]);
    }

    public static function restaurar(int $id, int $usuarioId): void
    {
        Db::q('UPDATE productos SET eliminado_en = NULL, actualizado_por = ? WHERE id = ?', [$usuarioId, $id]);
    }

    public static function slugDisponible(string $base, ?int $excepto = null): string
    {
        $slug = $base !== '' ? $base : 'producto';
        for ($i = 2; Db::valor('SELECT 1 FROM productos WHERE slug = ? AND id <> ?', [$slug, $excepto ?? 0]); $i++) {
            $slug = $base . '-' . $i;
        }
        return $slug;
    }

    /**
     * Todos los productos para la lista de precios, ordenados como el catálogo:
     * categoría principal, subcategoría y nombre.
     */
    public static function paraLista(array $f = []): array
    {
        $where = ['p.eliminado_en IS NULL'];
        $args  = [];
        if (!empty($f['q'])) {
            $where[] = '(p.nombre LIKE ? OR p.codigo LIKE ?)';
            $args[] = '%' . $f['q'] . '%';
            $args[] = '%' . $f['q'] . '%';
        }
        if (!empty($f['categoria'])) {
            $where[] = '(p.categoria_id = ? OR c.padre_id = ?)';
            $args[] = (int)$f['categoria'];
            $args[] = (int)$f['categoria'];
        }
        if (!empty($f['solo_stock'])) {
            $where[] = 'p.en_stock = 1';
        }
        return Db::q(
            'SELECT p.*, c.nombre AS categoria_nombre, cp.nombre AS categoria_padre,
                    COALESCE(cp.orden, c.orden) AS orden_principal, COALESCE(cp.nombre, c.nombre) AS nombre_principal,
                    IF(cp.id IS NULL, -1, c.orden) AS orden_sub,
                    (SELECT f.miniatura FROM producto_fotos f WHERE f.producto_id = p.id ORDER BY f.orden, f.id LIMIT 1) AS miniatura
               FROM productos p
               JOIN categorias c ON c.id = p.categoria_id
          LEFT JOIN categorias cp ON cp.id = c.padre_id
              WHERE ' . implode(' AND ', $where) . '
           ORDER BY orden_principal, nombre_principal, orden_sub, c.nombre, p.orden, p.nombre',
            $args
        )->fetchAll();
    }

    public static function actualizarCosto(int $id, float $costo, int $usuarioId): void
    {
        Db::q('UPDATE productos SET costo = ?, actualizado_por = ? WHERE id = ?', [$costo, $usuarioId, $id]);
    }

    /**
     * Aumento (o baja, con % negativo) masivo de costos.
     * Con $incluirManuales también ajusta los contados y cuotas fijados a mano,
     * redondeando para arriba con el mismo paso que el cálculo automático.
     * Deja un registro en el historial por producto.
     *
     * @return int productos ajustados
     */
    public static function ajustarCostos(float $pct, ?int $categoriaId, bool $incluirManuales, \App\Services\Financiacion $motor, int $usuarioId): int
    {
        $F = \App\Services\Financiacion::class;
        $H = \App\Services\Historial::class;
        $factor = 1 + $pct;
        $etiqueta = ($pct >= 0 ? '+' : '') . rtrim(rtrim(number_format($pct * 100, 2, ',', ''), '0'), ',') . '%';

        $sql  = 'SELECT p.id, p.nombre, p.costo, p.contado_manual FROM productos p JOIN categorias c ON c.id = p.categoria_id WHERE p.eliminado_en IS NULL';
        $args = [];
        if ($categoriaId) {
            $sql .= ' AND (p.categoria_id = ? OR c.padre_id = ?)';
            $args = [$categoriaId, $categoriaId];
        }
        $productos = Db::q($sql, $args)->fetchAll();
        if (!$productos) return 0;

        $pasos = ['semanal' => $motor->param('redondeo_cuota'), 'mensual' => $motor->param('redondeo_cuota_mensual'), 'tarjeta' => $motor->param('redondeo_tarjeta')];
        $manuales = self::manualesDe(array_column($productos, 'id'));

        Db::transaccion(function () use ($productos, $factor, $incluirManuales, $motor, $pasos, $manuales, $usuarioId, $F, $H, $etiqueta) {
            $updCosto   = Db::pdo()->prepare('UPDATE productos SET costo = ?, contado_manual = ?, actualizado_por = ? WHERE id = ?');
            $updManual  = Db::pdo()->prepare('UPDATE producto_cuotas_manuales SET monto = ? WHERE producto_id = ? AND tipo = ? AND plan = ?');
            foreach ($productos as $p) {
                $id = (int)$p['id'];
                $costoNuevo = round((float)$p['costo'] * $factor, 2);
                $contadoNuevo = $p['contado_manual'];
                if ($incluirManuales && $p['contado_manual'] !== null) {
                    $contadoNuevo = $F::redondearArriba((float)$p['contado_manual'] * $factor, $motor->param('redondeo_contado'));
                }
                $updCosto->execute([$costoNuevo, $contadoNuevo, $usuarioId, $id]);
                $H::registrar('producto', $id, $p['nombre'], 'precio', "Costo (ajuste {$etiqueta})", $F::pesos((float)$p['costo']), $F::pesos($costoNuevo));
                if ($contadoNuevo !== $p['contado_manual']) {
                    $H::registrar('producto', $id, $p['nombre'], 'precio', "Contado (ajuste {$etiqueta})", $F::pesos((float)$p['contado_manual']), $F::pesos((float)$contadoNuevo));
                }
                if ($incluirManuales) {
                    foreach ($manuales[$id] ?? [] as $tipo => $planes) {
                        foreach ($planes as $plan => $monto) {
                            $nuevo = $F::redondearArriba($monto * $factor, $pasos[$tipo]);
                            $updManual->execute([$nuevo, $id, $tipo, $plan]);
                        }
                    }
                }
            }
        });
        return count($productos);
    }

    /* ── Fotos ─────────────────────────────────── */

    public static function fotos(int $productoId): array
    {
        return Db::q('SELECT * FROM producto_fotos WHERE producto_id = ? ORDER BY orden, id', [$productoId])->fetchAll();
    }

    public static function agregarFoto(int $productoId, array $foto, int $orden): void
    {
        Db::q('INSERT INTO producto_fotos (producto_id, archivo, miniatura, ancho, alto, orden) VALUES (?, ?, ?, ?, ?, ?)',
            [$productoId, $foto['archivo'], $foto['miniatura'], $foto['ancho'], $foto['alto'], $orden]);
    }

    public static function quitarFoto(int $productoId, int $fotoId): ?array
    {
        $f = Db::fila('SELECT * FROM producto_fotos WHERE id = ? AND producto_id = ?', [$fotoId, $productoId]);
        if ($f) {
            Db::q('DELETE FROM producto_fotos WHERE id = ?', [$fotoId]);
        }
        return $f;
    }

    /** Reordena según la lista de ids recibida; la primera queda como principal. */
    public static function ordenarFotos(int $productoId, array $ids): void
    {
        $st = Db::pdo()->prepare('UPDATE producto_fotos SET orden = ? WHERE id = ? AND producto_id = ?');
        foreach (array_values($ids) as $i => $id) {
            $st->execute([$i, (int)$id, $productoId]);
        }
    }

    /* ── Cuotas manuales ───────────────────────── */

    /** @return array<string,array<int,float>> ['semanal' => [10 => 25000], ...] */
    public static function manuales(int $productoId): array
    {
        $r = [];
        foreach (Db::q('SELECT tipo, plan, monto FROM producto_cuotas_manuales WHERE producto_id = ?', [$productoId]) as $f) {
            $r[$f['tipo']][(int)$f['plan']] = (float)$f['monto'];
        }
        return $r;
    }

    /** Manuales de varios productos a la vez: id => [...] */
    public static function manualesDe(array $ids): array
    {
        if (!$ids) return [];
        $marcas = implode(',', array_fill(0, count($ids), '?'));
        $r = [];
        foreach (Db::q("SELECT producto_id, tipo, plan, monto FROM producto_cuotas_manuales WHERE producto_id IN ($marcas)", array_map('intval', $ids)) as $f) {
            $r[(int)$f['producto_id']][$f['tipo']][(int)$f['plan']] = (float)$f['monto'];
        }
        return $r;
    }

    public static function guardarManuales(int $productoId, array $manuales): void
    {
        Db::q('DELETE FROM producto_cuotas_manuales WHERE producto_id = ?', [$productoId]);
        $st = Db::pdo()->prepare('INSERT INTO producto_cuotas_manuales (producto_id, tipo, plan, monto) VALUES (?, ?, ?, ?)');
        foreach ($manuales as $tipo => $planes) {
            foreach ($planes as $plan => $monto) {
                $st->execute([$productoId, $tipo, (int)$plan, $monto]);
            }
        }
    }

    /* ── Planes ocultos (financiaciones que este producto no muestra) ── */

    /** @return array<string,array<int,true>> ['semanal' => [22 => true, 24 => true], ...] */
    public static function ocultos(int $productoId): array
    {
        return self::ocultosDe([$productoId])[$productoId] ?? [];
    }

    /**
     * Ocultos de varios productos a la vez: id => ['semanal' => [24 => true]].
     * Si la migración 004 todavía no se aplicó, no hay ocultos (el sitio sigue funcionando).
     */
    public static function ocultosDe(array $ids): array
    {
        if (!$ids) return [];
        $marcas = implode(',', array_fill(0, count($ids), '?'));
        $r = [];
        try {
            foreach (Db::q("SELECT producto_id, tipo, plan FROM producto_planes_ocultos WHERE producto_id IN ($marcas)", array_map('intval', $ids)) as $f) {
                $r[(int)$f['producto_id']][$f['tipo']][(int)$f['plan']] = true;
            }
        } catch (\PDOException $e) {
            if (($e->errorInfo[1] ?? 0) !== 1146) throw $e; // tabla inexistente: migración pendiente
        }
        return $r;
    }

    /** @param array<string,array<int,true>> $ocultos */
    public static function guardarOcultos(int $productoId, array $ocultos): void
    {
        Db::q('DELETE FROM producto_planes_ocultos WHERE producto_id = ?', [$productoId]);
        $st = Db::pdo()->prepare('INSERT INTO producto_planes_ocultos (producto_id, tipo, plan) VALUES (?, ?, ?)');
        foreach ($ocultos as $tipo => $planes) {
            foreach (array_keys($planes) as $plan) {
                $st->execute([$productoId, $tipo, (int)$plan]);
            }
        }
    }
}
