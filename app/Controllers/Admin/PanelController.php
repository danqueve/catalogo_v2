<?php

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Db;
use App\Core\Migrador;
use App\Core\Vista;
use App\Services\Historial;
use App\Services\RevisionDptuc;

final class PanelController
{
    public function inicio(): void
    {
        $u = Auth::requerir();
        $pendientes = (new Migrador(Db::pdo()))->pendientes();
        // Con migraciones pendientes puede faltar alguna tabla: solo se muestran los datos cuando la base está al día.
        $alDia = !$pendientes;
        Vista::render('admin/panel', [
            'titulo'     => 'Panel',
            'usuario'    => $u,
            'pendientes' => Auth::esAdmin() ? $pendientes : [],
            'alDia'      => $alDia,
            'ultimos'    => Auth::esAdmin() && $alDia ? Historial::listar([], 8) : [],
            'dptuc'      => Auth::esAdmin() && $alDia ? RevisionDptuc::estadoPanel() : null,
            'stats'      => !$alDia ? null : [
                'productos' => Db::valor('SELECT COUNT(*) FROM productos WHERE eliminado_en IS NULL') ?? 0,
                'sin_stock' => Db::valor('SELECT COUNT(*) FROM productos WHERE eliminado_en IS NULL AND en_stock = 0') ?? 0,
                'sin_foto'  => Db::valor('SELECT COUNT(*) FROM productos p WHERE eliminado_en IS NULL AND NOT EXISTS (SELECT 1 FROM producto_fotos f WHERE f.producto_id = p.id)') ?? 0,
            ],
        ]);
    }

    /** Corre la revisión de costos contra DPtuc en el momento (la misma que hace el cron). */
    public function revisarDptuc(): void
    {
        Auth::requerir('admin');
        Csrf::verificar();
        $r = RevisionDptuc::ejecutar();
        if ($r['ok']) {
            flash('ok', $r['distintos'] ? "Revisión hecha: {$r['distintos']} producto(s) con costo distinto a DPtuc." : 'Revisión hecha: todos los costos coinciden con DPtuc.');
        } else {
            flash('error', 'No se pudo revisar contra DPtuc: ' . $r['error']);
        }
        redirigir('admin');
    }

    /** Aplica migraciones nuevas (cuando una etapa trae cambios en la base). */
    public function migrar(): void
    {
        Auth::requerir('admin');
        Csrf::verificar();
        $hechas = (new Migrador(Db::pdo()))->aplicarPendientes();
        Historial::registrar('sistema', null, null, 'migracion', null, null, implode(', ', $hechas));
        flash('ok', $hechas ? 'Base actualizada: ' . implode(', ', $hechas) : 'La base ya estaba al día.');
        redirigir('admin');
    }
}
