<?php

namespace App\Models;

use App\Core\Db;

final class Usuario
{
    private const CAMPOS = 'id, nombre, usuario, email, rol, activo, ultimo_acceso, creado_en';

    public static function buscar(int $id): ?array
    {
        return Db::fila('SELECT ' . self::CAMPOS . ' FROM usuarios WHERE id = ?', [$id]);
    }

    /** Incluye el hash: solo para el login. */
    public static function buscarPorUsuario(string $usuario): ?array
    {
        return Db::fila('SELECT ' . self::CAMPOS . ', password_hash FROM usuarios WHERE usuario = ?', [mb_strtolower(trim($usuario))]);
    }

    public static function todos(): array
    {
        return Db::q('SELECT ' . self::CAMPOS . ' FROM usuarios ORDER BY activo DESC, nombre')->fetchAll();
    }

    public static function cantidad(): int
    {
        return (int)Db::valor('SELECT COUNT(*) FROM usuarios');
    }

    public static function adminsActivos(?int $excepto = null): int
    {
        return (int)Db::valor(
            "SELECT COUNT(*) FROM usuarios WHERE rol = 'admin' AND activo = 1 AND id <> ?",
            [$excepto ?? 0]
        );
    }

    public static function existeUsuario(string $usuario, ?int $excepto = null): bool
    {
        return (bool)Db::valor('SELECT 1 FROM usuarios WHERE usuario = ? AND id <> ?', [mb_strtolower(trim($usuario)), $excepto ?? 0]);
    }

    public static function crear(array $d): int
    {
        Db::q(
            'INSERT INTO usuarios (nombre, usuario, email, password_hash, rol, activo) VALUES (?, ?, ?, ?, ?, ?)',
            [$d['nombre'], mb_strtolower(trim($d['usuario'])), $d['email'] ?: null,
             password_hash($d['clave'], PASSWORD_DEFAULT), $d['rol'], (int)$d['activo']]
        );
        return (int)Db::pdo()->lastInsertId();
    }

    public static function actualizar(int $id, array $d): void
    {
        Db::q(
            'UPDATE usuarios SET nombre = ?, usuario = ?, email = ?, rol = ?, activo = ? WHERE id = ?',
            [$d['nombre'], mb_strtolower(trim($d['usuario'])), $d['email'] ?: null, $d['rol'], (int)$d['activo'], $id]
        );
    }

    public static function cambiarClave(int $id, string $clave): void
    {
        Db::q('UPDATE usuarios SET password_hash = ? WHERE id = ?', [password_hash($clave, PASSWORD_DEFAULT), $id]);
    }

    public static function marcarAcceso(int $id): void
    {
        Db::q('UPDATE usuarios SET ultimo_acceso = NOW() WHERE id = ?', [$id]);
    }
}
