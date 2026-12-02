<?php

namespace App\Services;

use App\Core\Auth;
use App\Core\Db;

/**
 * Registro de cambios. Guarda quién (usuario y su nombre), qué entidad,
 * qué acción, y los valores anterior y nuevo de cada campo que cambió.
 */
final class Historial
{
    public static function registrar(
        string $entidad,
        ?int $entidadId,
        ?string $entidadNombre,
        string $accion,
        ?string $campo = null,
        mixed $anterior = null,
        mixed $nuevo = null
    ): void {
        $u = Auth::usuario();
        Db::q(
            'INSERT INTO historial (usuario_id, usuario_nombre, entidad, entidad_id, entidad_nombre, accion, campo, valor_anterior, valor_nuevo)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $u['id'] ?? null, $u['nombre'] ?? 'Sistema',
                $entidad, $entidadId, $entidadNombre, $accion, $campo,
                self::texto($anterior), self::texto($nuevo),
            ]
        );
    }

    /**
     * Registra un cambio por cada campo que difiere entre $antes y $despues.
     *
     * @param array<string,string> $campos  clave => etiqueta legible
     */
    public static function cambios(string $entidad, int $id, string $nombre, array $antes, array $despues, array $campos): int
    {
        $n = 0;
        foreach ($campos as $clave => $etiqueta) {
            $a = $antes[$clave] ?? null;
            $d = $despues[$clave] ?? null;
            if ((string)$a !== (string)$d) {
                self::registrar($entidad, $id, $nombre, 'edicion', $etiqueta, $a, $d);
                $n++;
            }
        }
        return $n;
    }

    /** Últimos movimientos, con filtros opcionales. */
    public static function listar(array $filtros = [], int $limite = 200): array
    {
        $where = [];
        $args  = [];
        foreach (['entidad', 'usuario_id'] as $f) {
            if (!empty($filtros[$f])) {
                $where[] = "$f = ?";
                $args[]  = $filtros[$f];
            }
        }
        $sql = 'SELECT * FROM historial' . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
             . ' ORDER BY id DESC LIMIT ' . max(1, min(1000, $limite));
        return Db::q($sql, $args)->fetchAll();
    }

    private static function texto(mixed $v): ?string
    {
        if ($v === null) return null;
        if (is_bool($v)) return $v ? 'Sí' : 'No';
        return (string)$v;
    }
}
