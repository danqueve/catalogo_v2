<?php

namespace App\Core;

use PDO;

/**
 * Aplica en orden los archivos database/migrations/NNN_nombre.sql que todavía
 * no se aplicaron, y los anota en la tabla `migraciones`.
 * Cada etapa del proyecto agrega su propio archivo; nunca se edita uno ya aplicado.
 */
final class Migrador
{
    public function __construct(private PDO $pdo) {}

    /** Crea la base configurada si no existe y devuelve un Migrador conectado a ella. */
    public static function prepararBase(): self
    {
        $nombre = (string)Config::get('db.nombre');
        if (!preg_match('/^[A-Za-z0-9_]+$/', $nombre)) {
            throw new \RuntimeException('Nombre de base inválido en config.php');
        }
        $servidor = Db::conectar(null);
        $servidor->exec("CREATE DATABASE IF NOT EXISTS `{$nombre}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        return new self(Db::pdo());
    }

    /** @return string[] nombres de archivo pendientes, en orden */
    public function pendientes(): array
    {
        $this->asegurarTabla();
        $aplicadas = $this->pdo->query('SELECT archivo FROM migraciones')->fetchAll(PDO::FETCH_COLUMN);
        $todas = array_map('basename', glob(RAIZ . '/database/migrations/*.sql') ?: []);
        sort($todas, SORT_STRING);
        return array_values(array_diff($todas, $aplicadas));
    }

    /** @return string[] archivos aplicados en esta corrida */
    public function aplicarPendientes(): array
    {
        $hechas = [];
        foreach ($this->pendientes() as $archivo) {
            $sql = (string)file_get_contents(RAIZ . '/database/migrations/' . $archivo);
            foreach (self::sentencias($sql) as $sentencia) {
                $this->pdo->exec($sentencia);
            }
            $st = $this->pdo->prepare('INSERT INTO migraciones (archivo) VALUES (?)');
            $st->execute([$archivo]);
            $hechas[] = $archivo;
        }
        return $hechas;
    }

    private function asegurarTabla(): void
    {
        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS migraciones (
               archivo     VARCHAR(190) NOT NULL PRIMARY KEY,
               aplicada_en DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
             ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }

    /** Separa un archivo .sql en sentencias (por ';' al final de línea), sin comentarios "--". */
    private static function sentencias(string $sql): array
    {
        $sql = preg_replace('/^\s*--.*$/m', '', $sql);
        $partes = preg_split('/;\s*(\r?\n|$)/', $sql);
        return array_values(array_filter(array_map('trim', $partes), fn($s) => $s !== ''));
    }
}
