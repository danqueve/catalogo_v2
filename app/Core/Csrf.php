<?php

namespace App\Core;

/** Token anti-CSRF por sesión. */
final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    public static function valido(?string $token): bool
    {
        return is_string($token) && !empty($_SESSION['_csrf']) && hash_equals($_SESSION['_csrf'], $token);
    }

    /** Corta la petición si el token no coincide. */
    public static function verificar(): void
    {
        if (!self::valido($_POST['_csrf'] ?? null)) {
            http_response_code(419);
            flash('error', 'La sesión del formulario venció. Volvé a intentarlo.');
            $volver = $_SERVER['HTTP_REFERER'] ?? url();
            header('Location: ' . $volver);
            exit;
        }
    }
}
