<?php

namespace App\Models;

use App\Core\Db;

/** Categorías con un nivel de subcategoría. */
final class Categoria
{
    public static function buscar(int $id): ?array
    {
        return Db::fila('SELECT * FROM categorias WHERE id = ?', [$id]);
    }

    /** Principales con sus subcategorías debajo, en orden. Cada fila trae `productos` (cantidad). */
    public static function arbol(bool $soloActivas = false): array
    {
        $filas = Db::q(
            'SELECT c.*, (SELECT COUNT(*) FROM productos p WHERE p.categoria_id = c.id AND p.eliminado_en IS NULL) AS productos
               FROM categorias c' . ($soloActivas ? ' WHERE c.activo = 1' : '') . '
           ORDER BY c.orden, c.nombre'
        )->fetchAll();

        $principales = [];
        $hijas = [];
        foreach ($filas as $f) {
            if ($f['padre_id'] === null) {
                $principales[(int)$f['id']] = $f + ['hijas' => []];
            } else {
                $hijas[] = $f;
            }
        }
        foreach ($hijas as $h) {
            if (isset($principales[(int)$h['padre_id']])) {
                $principales[(int)$h['padre_id']]['hijas'][] = $h;
            }
        }
        return array_values($principales);
    }

    /**
     * Lista plana para un <select>: "Muebles", "Muebles › Living"…
     * Una principal con subcategorías no se ofrece para productos (van en la subcategoría).
     */
    public static function opciones(bool $paraProductos = false): array
    {
        $op = [];
        foreach (self::arbol() as $c) {
            if (!$paraProductos || !$c['hijas']) {
                $op[(int)$c['id']] = $c['nombre'] . ($c['activo'] ? '' : ' (oculta)');
            }
            foreach ($c['hijas'] as $h) {
                $op[(int)$h['id']] = $c['nombre'] . ' › ' . $h['nombre'] . ($h['activo'] ? '' : ' (oculta)');
            }
        }
        return $op;
    }

    public static function principales(?int $excepto = null): array
    {
        return Db::q('SELECT id, nombre FROM categorias WHERE padre_id IS NULL AND id <> ? ORDER BY orden, nombre', [$excepto ?? 0])->fetchAll();
    }

    public static function tieneHijas(int $id): bool
    {
        return (bool)Db::valor('SELECT 1 FROM categorias WHERE padre_id = ? LIMIT 1', [$id]);
    }

    public static function cantidadProductos(int $id): int
    {
        return (int)Db::valor('SELECT COUNT(*) FROM productos WHERE categoria_id = ?', [$id]);
    }

    public static function guardar(?int $id, array $d): int
    {
        if ($id) {
            Db::q('UPDATE categorias SET nombre = ?, slug = ?, padre_id = ?, orden = ?, activo = ? WHERE id = ?',
                [$d['nombre'], $d['slug'], $d['padre_id'], $d['orden'], $d['activo'], $id]);
            return $id;
        }
        Db::q('INSERT INTO categorias (nombre, slug, padre_id, orden, activo) VALUES (?, ?, ?, ?, ?)',
            [$d['nombre'], $d['slug'], $d['padre_id'], $d['orden'], $d['activo']]);
        return (int)Db::pdo()->lastInsertId();
    }

    public static function eliminar(int $id): void
    {
        Db::q('DELETE FROM categorias WHERE id = ?', [$id]);
    }

    public static function slugDisponible(string $base, ?int $excepto = null): string
    {
        $slug = $base !== '' ? $base : 'categoria';
        for ($i = 2; Db::valor('SELECT 1 FROM categorias WHERE slug = ? AND id <> ?', [$slug, $excepto ?? 0]); $i++) {
            $slug = $base . '-' . $i;
        }
        return $slug;
    }
}
