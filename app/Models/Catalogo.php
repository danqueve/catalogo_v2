<?php

namespace App\Models;

use App\Core\Db;
use App\Services\Financiacion;

/**
 * Consultas del sitio público. Solo muestra lo visible:
 * productos fuera de la papelera, en categorías activas (y con su principal activa).
 * Los productos sin stock se muestran marcados y al final.
 */
final class Catalogo
{
    private const VISIBLE = 'p.eliminado_en IS NULL AND c.activo = 1 AND (cp.id IS NULL OR cp.activo = 1)';

    private const SELECT = 'SELECT p.id, p.nombre, p.slug, p.codigo, p.descripcion, p.costo, p.contado_manual,
                p.en_stock, p.destacado, p.categoria_id, p.actualizado_en,
                c.nombre AS categoria_nombre, c.slug AS categoria_slug,
                cp.id AS padre_id, cp.nombre AS categoria_padre, cp.slug AS padre_slug,
                COALESCE(cp.orden, c.orden) AS orden_principal, COALESCE(cp.nombre, c.nombre) AS nombre_principal,
                IF(cp.id IS NULL, -1, c.orden) AS orden_sub,
                (SELECT f.archivo   FROM producto_fotos f WHERE f.producto_id = p.id ORDER BY f.orden, f.id LIMIT 1) AS foto,
                (SELECT f.miniatura FROM producto_fotos f WHERE f.producto_id = p.id ORDER BY f.orden, f.id LIMIT 1) AS miniatura
           FROM productos p
           JOIN categorias c ON c.id = p.categoria_id
      LEFT JOIN categorias cp ON cp.id = c.padre_id';

    /**
     * Categorías principales activas que tienen algo para mostrar, con sus subcategorías.
     * Cada una trae `total` (productos visibles, sumando sus subcategorías).
     */
    public static function menu(): array
    {
        $cuenta = [];
        foreach (Db::q('SELECT p.categoria_id, COUNT(*) n FROM productos p
                          JOIN categorias c ON c.id = p.categoria_id LEFT JOIN categorias cp ON cp.id = c.padre_id
                         WHERE ' . self::VISIBLE . ' GROUP BY p.categoria_id') as $f) {
            $cuenta[(int)$f['categoria_id']] = (int)$f['n'];
        }
        $menu = [];
        foreach (Categoria::arbol(true) as $c) {
            $hijas = [];
            foreach ($c['hijas'] as $h) {
                $h['total'] = $cuenta[(int)$h['id']] ?? 0;
                if ($h['total'] > 0) $hijas[] = $h;
            }
            $c['hijas'] = $hijas;
            $c['total'] = ($cuenta[(int)$c['id']] ?? 0) + array_sum(array_column($hijas, 'total'));
            if ($c['total'] > 0) $menu[] = $c;
        }
        return $menu;
    }

    /** Categoría activa por slug, con su principal (si es subcategoría). */
    public static function categoria(string $slug): ?array
    {
        return Db::fila(
            'SELECT c.*, cp.nombre AS padre_nombre, cp.slug AS padre_slug
               FROM categorias c LEFT JOIN categorias cp ON cp.id = c.padre_id
              WHERE c.slug = ? AND c.activo = 1 AND (cp.id IS NULL OR cp.activo = 1)',
            [$slug]
        );
    }

    /**
     * Productos visibles con precios calculados.
     *
     * @param array{categoria?:int,q?:string,destacados?:bool,excepto?:int,limite?:int,orden?:string} $f
     *        orden 'catalogo' (por categoría, para la lista) o 'stock' (en stock primero; por defecto)
     */
    public static function productos(array $f = []): array
    {
        $where = [self::VISIBLE];
        $args  = [];
        if (!empty($f['categoria'])) {
            $where[] = '(p.categoria_id = ? OR c.padre_id = ?)';
            array_push($args, (int)$f['categoria'], (int)$f['categoria']);
        }
        if (isset($f['q']) && trim($f['q']) !== '') {
            foreach (preg_split('/\s+/', trim($f['q'])) as $palabra) {
                $where[] = '(p.nombre LIKE ? OR p.codigo LIKE ? OR c.nombre LIKE ? OR cp.nombre LIKE ?)';
                $like = '%' . addcslashes($palabra, '%_\\') . '%';
                array_push($args, $like, $like, $like, $like);
            }
        }
        if (!empty($f['destacados'])) {
            $where[] = 'p.destacado = 1';
        }
        if (!empty($f['excepto'])) {
            $where[] = 'p.id <> ?';
            $args[] = (int)$f['excepto'];
        }
        $orden = ($f['orden'] ?? 'stock') === 'catalogo'
            ? 'orden_principal, nombre_principal, orden_sub, c.nombre, p.orden, p.nombre'
            : 'p.en_stock DESC, p.orden, p.nombre';
        $limite = !empty($f['limite']) ? ' LIMIT ' . (int)$f['limite'] : '';

        $filas = Db::q(self::SELECT . ' WHERE ' . implode(' AND ', $where) . " ORDER BY $orden$limite", $args)->fetchAll();
        return self::conPrecios($filas);
    }

    /** Un producto visible por slug, con precios. */
    public static function producto(string $slug): ?array
    {
        $fila = Db::fila(self::SELECT . ' WHERE p.slug = ? AND ' . self::VISIBLE, [$slug]);
        return $fila ? self::conPrecios([$fila])[0] : null;
    }

    /** Rango de semanas de los planes activos, para los textos ("de 10 a 24 semanas"). */
    public static function rangoSemanal(): ?array
    {
        $f = Db::fila("SELECT MIN(cantidad) min, MAX(cantidad) max FROM fin_planes WHERE tipo = 'semanal' AND activo = 1");
        return $f && $f['min'] !== null ? ['min' => (int)$f['min'], 'max' => (int)$f['max']] : null;
    }

    /** Agrupa por categoría para la lista: [['titulo', 'slug', 'productos' => [...]], ...] */
    public static function agrupar(array $productos): array
    {
        $grupos = [];
        foreach ($productos as $p) {
            $id = (int)$p['categoria_id'];
            $grupos[$id] ??= [
                'titulo'    => $p['categoria_padre'] ? $p['categoria_padre'] . ' › ' . $p['categoria_nombre'] : $p['categoria_nombre'],
                'slug'      => $p['categoria_slug'],
                'productos' => [],
            ];
            $grupos[$id]['productos'][] = $p;
        }
        return array_values($grupos);
    }

    /** Agrega `calc` (solo los planes que el producto muestra) y `desde` (la cuota más baja para mostrar en tarjetas). */
    private static function conPrecios(array $filas): array
    {
        if (!$filas) return [];
        $motor = FinParametros::motor();
        $ids = array_column($filas, 'id');
        $manuales = Producto::manualesDe($ids);
        $ocultos  = Producto::ocultosDe($ids);
        foreach ($filas as &$p) {
            $id = (int)$p['id'];
            $p['calc']  = Financiacion::visibles($motor->calcular($p, $manuales[$id] ?? [], $ocultos[$id] ?? []));
            $p['desde'] = self::desde($p['calc']);
        }
        unset($p);
        return $filas;
    }

    /** La cuota semanal más baja; si no hay planes semanales, la mensual; si no, nada. */
    private static function desde(array $calc): ?array
    {
        foreach (['semanal' => 'sem', 'mensual' => 'mes'] as $tipo => $abrev) {
            if ($calc[$tipo]) {
                $min = min(array_column($calc[$tipo], 'cuota'));
                $plan = array_values(array_filter($calc[$tipo], fn($x) => $x['cuota'] == $min))[0];
                return ['cuota' => $min, 'cantidad' => $plan['cantidad'], 'tipo' => $tipo, 'abrev' => $abrev];
            }
        }
        return null;
    }

    /** Fotos de un producto con sus URLs. */
    public static function fotos(int $productoId): array
    {
        return Producto::fotos($productoId);
    }

    /** Fecha del último cambio de precios (productos o parámetros), para "Precios al …". */
    public static function ultimaActualizacion(): ?string
    {
        return Db::valor('SELECT GREATEST(COALESCE((SELECT MAX(actualizado_en) FROM productos), 0),
                                          COALESCE((SELECT MAX(actualizado_en) FROM fin_parametros), 0))') ?: null;
    }
}
