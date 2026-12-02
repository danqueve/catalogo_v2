<?php

namespace App\Core;

use PDO;
use PDOException;

/** Conexión PDO única a la base del catálogo. */
final class Db
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            self::$pdo = self::conectar(Config::get('db.nombre'));
        }
        return self::$pdo;
    }

    /**
     * Conecta a MySQL. Con $base = null se conecta sin elegir base
     * (lo usa el instalador para crearla).
     */
    public static function conectar(?string $base): PDO
    {
        $dsn = 'mysql:host=' . Config::get('db.host') . ';charset=' . Config::get('db.charset', 'utf8mb4');
        if ($base !== null) {
            $dsn .= ';dbname=' . $base;
        }
        return new PDO($dsn, Config::get('db.usuario'), Config::get('db.clave'), [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }

    /** ¿Existe la base configurada? (para saber si hay que instalar). */
    public static function baseExiste(): bool
    {
        try {
            self::pdo();
            return true;
        } catch (PDOException $e) {
            // 1049 = Unknown database
            if ((int)($e->errorInfo[1] ?? 0) === 1049 || str_contains($e->getMessage(), '1049')) {
                return false;
            }
            throw $e;
        }
    }

    /** Ejecuta una consulta preparada y devuelve el statement. */
    public static function q(string $sql, array $params = []): \PDOStatement
    {
        $st = self::pdo()->prepare($sql);
        $st->execute($params);
        return $st;
    }

    public static function fila(string $sql, array $params = []): ?array
    {
        $f = self::q($sql, $params)->fetch();
        return $f === false ? null : $f;
    }

    public static function valor(string $sql, array $params = []): mixed
    {
        $v = self::q($sql, $params)->fetchColumn();
        return $v === false ? null : $v;
    }

    public static function transaccion(callable $fn): mixed
    {
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $r = $fn($pdo);
            $pdo->commit();
            return $r;
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}
