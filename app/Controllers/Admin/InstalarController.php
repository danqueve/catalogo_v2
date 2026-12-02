<?php

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Db;
use App\Core\Migrador;
use App\Core\Vista;
use App\Models\Usuario;

/**
 * Primer arranque: crea la base, aplica las migraciones y da de alta el
 * primer administrador. Solo funciona mientras no exista ningún usuario.
 */
final class InstalarController
{
    public function form(): void
    {
        if ($this->yaInstalado()) {
            redirigir('admin/login');
        }
        Vista::render('admin/instalar', ['titulo' => 'Instalación', 'errores' => []], 'admin/layout_simple');
    }

    public function instalar(): void
    {
        Csrf::verificar();
        if ($this->yaInstalado()) {
            redirigir('admin/login');
        }

        $d = [
            'nombre'  => trim($_POST['nombre'] ?? ''),
            'usuario' => trim($_POST['usuario'] ?? ''),
            'email'   => trim($_POST['email'] ?? ''),
            'clave'   => (string)($_POST['clave'] ?? ''),
            'clave2'  => (string)($_POST['clave2'] ?? ''),
            'rol'     => 'admin',
            'activo'  => 1,
        ];
        // La base y las tablas se crean primero (es idempotente): la validación consulta `usuarios`.
        try {
            Migrador::prepararBase()->aplicarPendientes();
        } catch (\PDOException $e) {
            Vista::render('admin/instalar', [
                'titulo'  => 'Instalación',
                'errores' => ['No se pudo crear la base. Revisá los datos de conexión en config/config.php. (' . $e->getMessage() . ')'],
            ], 'admin/layout_simple');
            return;
        }

        $errores = UsuariosController::validar($d, null, true);
        if ($errores) {
            recordar_formulario($_POST);
            Vista::render('admin/instalar', ['titulo' => 'Instalación', 'errores' => $errores], 'admin/layout_simple');
            return;
        }

        $id = Usuario::crear($d);
        olvidar_formulario();
        Auth::intentarLogin($d['usuario'], $d['clave']);
        \App\Services\Historial::registrar('usuario', $id, $d['nombre'], 'alta', 'Rol', null, 'Administrador');
        flash('ok', 'Sistema instalado. Ya podés cargar el resto de los usuarios.');
        redirigir('admin');
    }

    /** true si la base existe y tiene al menos un usuario. */
    public static function estaInstalado(): bool
    {
        return (new self())->yaInstalado();
    }

    private function yaInstalado(): bool
    {
        try {
            return Db::baseExiste() && Usuario::cantidad() > 0;
        } catch (\PDOException $e) {
            return false; // base sin tablas todavía
        }
    }
}
