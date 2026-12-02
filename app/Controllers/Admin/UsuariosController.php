<?php

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Vista;
use App\Models\Usuario;
use App\Services\Historial;

/** ABM de usuarios del panel (solo administradores). */
final class UsuariosController
{
    private const CAMPOS_HISTORIAL = ['nombre' => 'Nombre', 'usuario' => 'Usuario', 'email' => 'Email', 'rol' => 'Rol', 'activo' => 'Activo'];

    public function index(): void
    {
        Auth::requerir('admin');
        Vista::render('admin/usuarios/index', ['titulo' => 'Usuarios', 'usuarios' => Usuario::todos()]);
    }

    public function nuevo(): void
    {
        Auth::requerir('admin');
        Vista::render('admin/usuarios/form', ['titulo' => 'Nuevo usuario', 'u' => null, 'errores' => []]);
    }

    public function editar(string $id): void
    {
        Auth::requerir('admin');
        $u = Usuario::buscar((int)$id) ?? $this->noExiste();
        Vista::render('admin/usuarios/form', ['titulo' => 'Editar usuario', 'u' => $u, 'errores' => []]);
    }

    public function guardar(): void
    {
        $yo = Auth::requerir('admin');
        Csrf::verificar();

        $id    = (int)($_POST['id'] ?? 0) ?: null;
        $antes = $id ? (Usuario::buscar($id) ?? $this->noExiste()) : null;
        $d = [
            'nombre'  => trim($_POST['nombre'] ?? ''),
            'usuario' => mb_strtolower(trim($_POST['usuario'] ?? '')),
            'email'   => trim($_POST['email'] ?? ''),
            'rol'     => $_POST['rol'] ?? 'cargador',
            'activo'  => isset($_POST['activo']) ? 1 : 0,
            'clave'   => (string)($_POST['clave'] ?? ''),
            'clave2'  => (string)($_POST['clave2'] ?? ''),
        ];

        $errores = self::validar($d, $id, $id === null);
        // Nadie puede sacarse a sí mismo el acceso de admin, y siempre tiene que quedar un admin activo.
        if ($id && $id === (int)$yo['id'] && ($d['rol'] !== 'admin' || !$d['activo'])) {
            $errores[] = 'No podés quitarte el rol de administrador ni desactivarte a vos mismo.';
        } elseif ($antes && $antes['rol'] === 'admin' && ($d['rol'] !== 'admin' || !$d['activo']) && Usuario::adminsActivos($id) === 0) {
            $errores[] = 'Tiene que quedar al menos un administrador activo.';
        }

        if ($errores) {
            Vista::render('admin/usuarios/form', [
                'titulo' => $id ? 'Editar usuario' : 'Nuevo usuario',
                'u' => $antes ? array_merge($antes, $d) : $d, 'errores' => $errores,
            ]);
            return;
        }

        if ($id) {
            Usuario::actualizar($id, $d);
            $despues = Usuario::buscar($id);
            Historial::cambios('usuario', $id, $d['nombre'], self::legible($antes), self::legible($despues), self::CAMPOS_HISTORIAL);
            if ($d['clave'] !== '') {
                Usuario::cambiarClave($id, $d['clave']);
                Historial::registrar('usuario', $id, $d['nombre'], 'clave', 'Contraseña', null, 'cambiada');
            }
            flash('ok', 'Usuario actualizado.');
        } else {
            $id = Usuario::crear($d);
            Historial::registrar('usuario', $id, $d['nombre'], 'alta', 'Rol', null, Auth::ROLES[$d['rol']]);
            flash('ok', 'Usuario creado.');
        }
        redirigir('admin/usuarios');
    }

    /** Reglas compartidas con el instalador. */
    public static function validar(array $d, ?int $id, bool $claveObligatoria): array
    {
        $e = [];
        if ($d['nombre'] === '' || mb_strlen($d['nombre']) > 100) {
            $e[] = 'Ingresá el nombre (hasta 100 caracteres).';
        }
        if (!preg_match('/^[a-z0-9._-]{3,50}$/', mb_strtolower($d['usuario']))) {
            $e[] = 'El usuario lleva de 3 a 50 caracteres: letras, números, punto, guion o guion bajo, sin espacios.';
        } elseif (Usuario::existeUsuario($d['usuario'], $id)) {
            $e[] = 'Ese nombre de usuario ya existe.';
        }
        if ($d['email'] !== '' && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
            $e[] = 'El email no es válido.';
        }
        if (!array_key_exists($d['rol'], Auth::ROLES)) {
            $e[] = 'Elegí un rol válido.';
        }
        if ($claveObligatoria || $d['clave'] !== '') {
            if (mb_strlen($d['clave']) < 8) {
                $e[] = 'La contraseña tiene que tener al menos 8 caracteres.';
            } elseif ($d['clave'] !== $d['clave2']) {
                $e[] = 'Las contraseñas no coinciden.';
            }
        }
        return $e;
    }

    /** Valores como se leen en el historial (rol y activo en palabras). */
    private static function legible(?array $u): array
    {
        if (!$u) return [];
        $u['rol']    = Auth::ROLES[$u['rol']] ?? $u['rol'];
        $u['activo'] = $u['activo'] ? 'Sí' : 'No';
        return $u;
    }

    private function noExiste(): never
    {
        flash('error', 'Ese usuario no existe.');
        redirigir('admin/usuarios');
    }
}
