<?php

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Vista;
use App\Models\Usuario;
use App\Services\Historial;

final class HistorialController
{
    public function index(): void
    {
        Auth::requerir('admin');
        $filtros = [
            'entidad'    => preg_replace('/[^a-z_]/', '', (string)($_GET['entidad'] ?? '')),
            'usuario_id' => (int)($_GET['usuario'] ?? 0) ?: null,
        ];
        Vista::render('admin/historial', [
            'titulo'    => 'Historial de cambios',
            'registros' => Historial::listar($filtros, 300),
            'usuarios'  => Usuario::todos(),
            'filtros'   => $filtros,
        ]);
    }
}
