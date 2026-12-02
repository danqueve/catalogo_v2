<?php

namespace App\Core;

use App\Models\Usuario;

/**
 * Sesión del panel. Roles:
 *  - admin:    todo (usuarios, parámetros, costos, márgenes).
 *  - cargador: productos y fotos; no ve parámetros, márgenes ni usuarios.
 */
final class Auth
{
    public const ROLES = ['admin' => 'Administrador', 'cargador' => 'Cargador'];

    /** Intentos fallidos permitidos por usuario+IP antes de bloquear. */
    private const MAX_INTENTOS = 5;
    private const MINUTOS_BLOQUEO = 15;

    private static ?array $usuario = null;
    private static bool $cargado = false;

    /** Usuario logueado (se relee de la base: si lo desactivan, pierde el acceso al instante). */
    public static function usuario(): ?array
    {
        if (!self::$cargado) {
            self::$cargado = true;
            $id = (int)($_SESSION['usuario_id'] ?? 0);
            if ($id) {
                $u = Usuario::buscar($id);
                if ($u && $u['activo']) {
                    self::$usuario = $u;
                } else {
                    self::cerrarSesion();
                }
            }
        }
        return self::$usuario;
    }

    public static function id(): ?int
    {
        return self::usuario()['id'] ?? null;
    }

    public static function esAdmin(): bool
    {
        return (self::usuario()['rol'] ?? null) === 'admin';
    }

    /** Exige sesión (y opcionalmente rol admin). Si no, redirige al login o corta. */
    public static function requerir(?string $rol = null): array
    {
        $u = self::usuario();
        if (!$u) {
            $_SESSION['_volver_a'] = $_SERVER['REQUEST_URI'] ?? null;
            redirigir('admin/login');
        }
        if ($rol === 'admin' && $u['rol'] !== 'admin') {
            http_response_code(403);
            Vista::render('admin/sin_permiso', ['titulo' => 'Sin permiso']);
            exit;
        }
        return $u;
    }

    /**
     * @return string|null  null si entró; si no, el mensaje de error.
     */
    public static function intentarLogin(string $usuario, string $clave): ?string
    {
        $ip    = $_SERVER['REMOTE_ADDR'] ?? 'cli';
        $clave_ = mb_strtolower(trim($usuario)) . '|' . $ip;

        $bloqueo = Db::fila('SELECT intentos, bloqueado_hasta FROM login_intentos WHERE clave = ?', [$clave_]);
        if ($bloqueo && $bloqueo['bloqueado_hasta'] && strtotime($bloqueo['bloqueado_hasta']) > time()) {
            $min = (int)ceil((strtotime($bloqueo['bloqueado_hasta']) - time()) / 60);
            return "Demasiados intentos. Probá de nuevo en {$min} min.";
        }

        $u = Usuario::buscarPorUsuario($usuario);
        if (!$u || !$u['activo'] || !password_verify($clave, $u['password_hash'])) {
            self::registrarFallo($clave_);
            return 'Usuario o contraseña incorrectos.';
        }

        Db::q('DELETE FROM login_intentos WHERE clave = ?', [$clave_]);
        if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
            Usuario::cambiarClave((int)$u['id'], $clave);
        }
        session_regenerate_id(true);
        $_SESSION['usuario_id'] = (int)$u['id'];
        Usuario::marcarAcceso((int)$u['id']);
        self::$cargado = false;
        return null;
    }

    private static function registrarFallo(string $clave): void
    {
        Db::q(
            'INSERT INTO login_intentos (clave, intentos, ultimo_intento) VALUES (?, 1, NOW())
             ON DUPLICATE KEY UPDATE
               intentos = IF(ultimo_intento < NOW() - INTERVAL ? MINUTE, 1, intentos + 1),
               ultimo_intento = NOW()',
            [$clave, self::MINUTOS_BLOQUEO]
        );
        Db::q(
            'UPDATE login_intentos SET bloqueado_hasta = NOW() + INTERVAL ? MINUTE, intentos = 0
             WHERE clave = ? AND intentos >= ?',
            [self::MINUTOS_BLOQUEO, $clave, self::MAX_INTENTOS]
        );
    }

    public static function cerrarSesion(): void
    {
        unset($_SESSION['usuario_id']);
        self::$usuario = null;
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }
}
