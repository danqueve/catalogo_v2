<?php

namespace App\Controllers\Publico;

use App\Models\Catalogo;

/**
 * Links del catálogo anterior (cat2) que ya circulan por WhatsApp y redes.
 * Los que tienen equivalente se redirigen con 301; el resto va a la lista con 302
 * (los productos se recargan a mano, así que sus ids viejos no existen en la base nueva).
 */
final class AntiguosController
{
    /** /categoria.php?slug=living → /categoria/living */
    public function categoria(): void
    {
        $slug = trim((string)($_GET['slug'] ?? ''));
        if ($slug !== '' && Catalogo::categoria($slug)) {
            $this->ir('categoria/' . rawurlencode($slug), 301);
        }
        $this->ir('lista', 302);
    }

    /** /producto.php?id=12 → no hay equivalente por id: a la lista. */
    public function producto(): void
    {
        $this->ir('lista', 302);
    }

    /** /index.php?q=mesa → /buscar?q=mesa */
    public function inicio(): void
    {
        $q = trim((string)($_GET['q'] ?? ''));
        $this->ir($q !== '' ? 'buscar?q=' . rawurlencode($q) : '', 301);
    }

    /** /promociones.php: la sección de promociones no existe en el sitio nuevo. */
    public function promociones(): void
    {
        $this->ir('', 302);
    }

    /** /lista.php → /lista */
    public function lista(): void
    {
        $this->ir('lista', 301);
    }

    private function ir(string $ruta, int $codigo): never
    {
        header('Location: ' . url($ruta), true, $codigo);
        exit;
    }
}
