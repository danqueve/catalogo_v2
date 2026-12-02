<?php

namespace App\Controllers\Publico;

use App\Core\Vista;
use App\Models\Catalogo;

/** Sitio público: inicio, categorías, búsqueda, ficha de producto y lista de precios. */
final class CatalogoController
{
    private const LAYOUT = 'publico/layout';

    public function inicio(): void
    {
        $menu = Catalogo::menu();
        $destacados = Catalogo::productos(['destacados' => true, 'limite' => 8]);

        // Una fila de productos por cada categoría principal.
        $secciones = [];
        foreach ($menu as $c) {
            $secciones[] = ['categoria' => $c, 'productos' => Catalogo::productos(['categoria' => (int)$c['id'], 'limite' => 4])];
        }

        Vista::render('publico/inicio', [
            'titulo'      => 'Imperio Comercial | Muebles, electro y más en cuotas semanales',
            'descripcion' => 'Muebles, electrodomésticos y más en cuotas semanales, mensuales o con tarjeta. Tucumán, Santiago del Estero y Catamarca.',
            'menu'        => $menu,
            'destacados'  => $destacados,
            'secciones'   => $secciones,
            'rango'       => Catalogo::rangoSemanal(),
            'canonica'    => url_absoluta(''),
        ], self::LAYOUT);
    }

    public function categoria(string $slug): void
    {
        $cat = Catalogo::categoria($slug);
        if (!$cat) {
            Vista::error404();
            return;
        }
        $menu = Catalogo::menu();
        // Subcategorías para los chips: las de esta principal, o las hermanas si es subcategoría.
        $principalId = (int)($cat['padre_id'] ?? $cat['id']);
        $principal = null;
        foreach ($menu as $m) {
            if ((int)$m['id'] === $principalId) $principal = $m;
        }

        $nombre = $cat['padre_nombre'] ? $cat['padre_nombre'] . ' › ' . $cat['nombre'] : $cat['nombre'];
        Vista::render('publico/categoria', [
            'titulo'      => $cat['nombre'] . ' en cuotas | Imperio Comercial',
            'descripcion' => $nombre . ': precios de contado y en cuotas semanales, mensuales o con tarjeta.',
            'cat'         => $cat,
            'principal'   => $principal,
            'menu'        => $menu,
            'productos'   => Catalogo::productos(['categoria' => (int)$cat['id']]),
            'canonica'    => url_absoluta('categoria/' . $cat['slug']),
        ], self::LAYOUT);
    }

    public function buscar(): void
    {
        $q = trim((string)($_GET['q'] ?? ''));
        $q = mb_substr($q, 0, 80);
        Vista::render('publico/buscar', [
            'titulo'    => ($q !== '' ? 'Buscar: ' . $q : 'Buscar') . ' | Imperio Comercial',
            'q'         => $q,
            'menu'      => Catalogo::menu(),
            'productos' => $q !== '' ? Catalogo::productos(['q' => $q, 'limite' => 60]) : [],
            'noIndexar' => true,
        ], self::LAYOUT);
    }

    public function producto(string $slug): void
    {
        $p = Catalogo::producto($slug);
        if (!$p) {
            Vista::error404();
            return;
        }
        $fotos = Catalogo::fotos((int)$p['id']);
        $relacionados = Catalogo::productos(['categoria' => (int)$p['categoria_id'], 'excepto' => (int)$p['id'], 'limite' => 4]);

        $desc = $p['nombre'] . '. Contado ' . \App\Services\Financiacion::pesos($p['calc']['contado']);
        if ($p['desde']) {
            $desc .= ' o ' . $p['desde']['cantidad'] . ' cuotas de ' . \App\Services\Financiacion::pesos($p['desde']['cuota']);
        }

        Vista::render('publico/producto', [
            'titulo'       => $p['nombre'] . ' | Imperio Comercial',
            'descripcion'  => $desc . '.',
            'imagenOg'     => $p['foto'] ? url_absoluta(\App\Services\Imagenes::URL . rawurlencode($p['foto'])) : null,
            'p'            => $p,
            'fotos'        => $fotos,
            'relacionados' => $relacionados,
            'canonica'     => url_absoluta('producto/' . $p['slug']),
        ], self::LAYOUT);
    }

    public function lista(): void
    {
        $productos = Catalogo::productos(['orden' => 'catalogo']);
        Vista::render('publico/lista', [
            'titulo'      => 'Lista de precios | Imperio Comercial',
            'descripcion' => 'Todos los productos con precio de contado y todas las cuotas, por categoría.',
            'grupos'      => Catalogo::agrupar($productos),
            'total'       => count($productos),
            'actualizado' => Catalogo::ultimaActualizacion(),
            'canonica'    => url_absoluta('lista'),
        ], self::LAYOUT);
    }
}
