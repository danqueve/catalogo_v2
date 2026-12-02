<?php

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Vista;

final class AuthController
{
    public function form(): void
    {
        if (!InstalarController::estaInstalado()) {
            redirigir('instalar');
        }
        if (Auth::usuario()) {
            redirigir('admin');
        }
        Vista::render('admin/login', ['titulo' => 'Ingresar', 'error' => null], 'admin/layout_simple');
    }

    public function login(): void
    {
        Csrf::verificar();
        $usuario = trim($_POST['usuario'] ?? '');
        $error = Auth::intentarLogin($usuario, (string)($_POST['clave'] ?? ''));
        if ($error !== null) {
            recordar_formulario(['usuario' => $usuario]);
            Vista::render('admin/login', ['titulo' => 'Ingresar', 'error' => $error], 'admin/layout_simple');
            return;
        }
        olvidar_formulario();
        $volver = $_SESSION['_volver_a'] ?? null;
        unset($_SESSION['_volver_a']);
        // Solo vuelve a rutas internas del panel.
        if (is_string($volver) && str_starts_with($volver, url('admin'))) {
            header('Location: ' . $volver);
            exit;
        }
        redirigir('admin');
    }

    public function logout(): void
    {
        Csrf::verificar();
        Auth::cerrarSesion();
        redirigir('admin/login');
    }
}
