<?php

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Vista;
use App\Models\Categoria;
use App\Services\Historial;

/** Categorías y subcategorías. Las usan admin y cargador. */
final class CategoriasController
{
    public function index(): void
    {
        Auth::requerir();
        Vista::render('admin/categorias/index', ['titulo' => 'Categorías', 'arbol' => Categoria::arbol()]);
    }

    public function nueva(): void
    {
        Auth::requerir();
        $padre = (int)($_GET['padre'] ?? 0) ?: null;
        Vista::render('admin/categorias/form', [
            'titulo' => 'Nueva categoría', 'c' => ['padre_id' => $padre, 'activo' => 1, 'orden' => 0],
            'principales' => Categoria::principales(), 'errores' => [],
        ]);
    }

    public function editar(string $id): void
    {
        Auth::requerir();
        $c = Categoria::buscar((int)$id) ?? $this->noExiste();
        Vista::render('admin/categorias/form', [
            'titulo' => 'Editar categoría', 'c' => $c,
            'principales' => Categoria::principales((int)$id), 'errores' => [],
        ]);
    }

    public function guardar(): void
    {
        Auth::requerir();
        Csrf::verificar();
        $id    = (int)($_POST['id'] ?? 0) ?: null;
        $antes = $id ? (Categoria::buscar($id) ?? $this->noExiste()) : null;

        $d = [
            'nombre'   => trim($_POST['nombre'] ?? ''),
            'padre_id' => (int)($_POST['padre_id'] ?? 0) ?: null,
            'orden'    => max(0, min(65535, (int)($_POST['orden'] ?? 0))),
            'activo'   => isset($_POST['activo']) ? 1 : 0,
        ];
        $e = [];
        if ($d['nombre'] === '' || mb_strlen($d['nombre']) > 100) {
            $e[] = 'Ingresá el nombre (hasta 100 caracteres).';
        }
        if ($d['padre_id']) {
            $padre = Categoria::buscar($d['padre_id']);
            if (!$padre || $padre['padre_id'] !== null || $d['padre_id'] === $id) {
                $e[] = 'Solo se puede elegir una categoría principal como padre (un nivel de subcategoría).';
            } elseif ($id && Categoria::tieneHijas($id)) {
                $e[] = 'Esta categoría tiene subcategorías: no puede pasar a ser subcategoría de otra.';
            } elseif (Categoria::cantidadProductos($d['padre_id']) > 0) {
                $e[] = "«{$padre['nombre']}» ya tiene productos cargados directamente. Movelos a una subcategoría antes de agregarle subcategorías.";
            }
        }
        if ($e) {
            Vista::render('admin/categorias/form', [
                'titulo' => $id ? 'Editar categoría' : 'Nueva categoría', 'c' => array_merge($antes ?? [], $d),
                'principales' => Categoria::principales($id), 'errores' => $e,
            ]);
            return;
        }

        $d['slug'] = Categoria::slugDisponible(slug($d['nombre']), $id);
        $nuevoId = Categoria::guardar($id, $d);
        if ($antes) {
            Historial::cambios('categoria', $nuevoId, $d['nombre'], $antes, $d, ['nombre' => 'Nombre', 'padre_id' => 'Categoría padre', 'activo' => 'Visible', 'orden' => 'Orden']);
        } else {
            Historial::registrar('categoria', $nuevoId, $d['nombre'], 'alta');
        }
        flash('ok', $id ? 'Categoría actualizada.' : 'Categoría creada.');
        redirigir('admin/categorias');
    }

    public function eliminar(string $id): void
    {
        Auth::requerir();
        Csrf::verificar();
        $c = Categoria::buscar((int)$id) ?? $this->noExiste();
        if (Categoria::tieneHijas((int)$id)) {
            flash('error', "«{$c['nombre']}» tiene subcategorías: eliminá o mové esas primero.");
        } elseif (($n = Categoria::cantidadProductos((int)$id)) > 0) {
            flash('error', "«{$c['nombre']}» tiene {$n} producto(s) (contando la papelera). Movelos a otra categoría primero.");
        } else {
            Categoria::eliminar((int)$id);
            Historial::registrar('categoria', (int)$id, $c['nombre'], 'baja');
            flash('ok', 'Categoría eliminada.');
        }
        redirigir('admin/categorias');
    }

    private function noExiste(): never
    {
        flash('error', 'Esa categoría no existe.');
        redirigir('admin/categorias');
    }
}
