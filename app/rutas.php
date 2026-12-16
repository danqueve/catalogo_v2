<?php
/** Todas las URLs del sitio. Cada etapa agrega las suyas acá. */

use App\Controllers\Admin\AuthController;
use App\Controllers\Admin\CategoriasController;
use App\Controllers\Admin\DptucController;
use App\Controllers\Admin\HistorialController;
use App\Controllers\Admin\InstalarController;
use App\Controllers\Admin\ListaController;
use App\Controllers\Admin\PanelController;
use App\Controllers\Admin\ParametrosController;
use App\Controllers\Admin\ProductosController;
use App\Controllers\Admin\UsuariosController;
use App\Controllers\Publico\AntiguosController;
use App\Controllers\Publico\CatalogoController;

/** @var App\Core\Router $r */

// Público (etapa 6)
$r->get('/',                   [CatalogoController::class, 'inicio']);
$r->get('/categoria/{slug}',   [CatalogoController::class, 'categoria']);
$r->get('/producto/{slug}',    [CatalogoController::class, 'producto']);
$r->get('/buscar',             [CatalogoController::class, 'buscar']);
$r->get('/lista',              [CatalogoController::class, 'lista']);

// Links del catálogo anterior (etapa 8)
$r->get('/categoria.php',   [AntiguosController::class, 'categoria']);
$r->get('/producto.php',    [AntiguosController::class, 'producto']);
$r->get('/index.php',       [AntiguosController::class, 'inicio']);
$r->get('/promociones.php', [AntiguosController::class, 'promociones']);
$r->get('/lista.php',       [AntiguosController::class, 'lista']);

// Instalación (solo funciona sin usuarios cargados)
$r->get('/instalar',  [InstalarController::class, 'form']);
$r->post('/instalar', [InstalarController::class, 'instalar']);

// Panel
$r->get('/admin/login',   [AuthController::class, 'form']);
$r->post('/admin/login',  [AuthController::class, 'login']);
$r->post('/admin/logout', [AuthController::class, 'logout']);

$r->get('/admin',         [PanelController::class, 'inicio']);
$r->post('/admin/migrar', [PanelController::class, 'migrar']);
$r->post('/admin/dptuc/revisar', [PanelController::class, 'revisarDptuc']);

$r->get('/admin/usuarios',               [UsuariosController::class, 'index']);
$r->get('/admin/usuarios/nuevo',         [UsuariosController::class, 'nuevo']);
$r->get('/admin/usuarios/{id}/editar',   [UsuariosController::class, 'editar']);
$r->post('/admin/usuarios/guardar',      [UsuariosController::class, 'guardar']);

$r->get('/admin/historial', [HistorialController::class, 'index']);

// Catálogo (etapa 3)
$r->get('/admin/categorias',                [CategoriasController::class, 'index']);
$r->get('/admin/categorias/nueva',          [CategoriasController::class, 'nueva']);
$r->get('/admin/categorias/{id}/editar',    [CategoriasController::class, 'editar']);
$r->post('/admin/categorias/guardar',       [CategoriasController::class, 'guardar']);
$r->post('/admin/categorias/{id}/eliminar', [CategoriasController::class, 'eliminar']);

$r->get('/admin/productos',                  [ProductosController::class, 'index']);
$r->get('/admin/productos/nuevo',            [ProductosController::class, 'nuevo']);
$r->get('/admin/productos/{id}/editar',      [ProductosController::class, 'editar']);
$r->post('/admin/productos/guardar',         [ProductosController::class, 'guardar']);
$r->post('/admin/productos/{id}/stock',      [ProductosController::class, 'stock']);
$r->post('/admin/productos/{id}/eliminar',   [ProductosController::class, 'eliminar']);
$r->post('/admin/productos/{id}/restaurar',  [ProductosController::class, 'restaurar']);

$r->get('/admin/parametros',  [ParametrosController::class, 'form']);
$r->post('/admin/parametros', [ParametrosController::class, 'guardar']);

// Lista de precios del panel (etapa 4)
$r->get('/admin/lista',              [ListaController::class, 'index']);
$r->get('/admin/lista/exportar',     [ListaController::class, 'exportar']);
$r->post('/admin/lista/ajustar',     [ListaController::class, 'ajustar']);
$r->post('/admin/lista/{id}/costo',  [ListaController::class, 'costo']);

// Comparación de costos con DPtuc
$r->get('/admin/dptuc',              [DptucController::class, 'index']);
$r->post('/admin/dptuc/actualizar',  [DptucController::class, 'actualizar']);
