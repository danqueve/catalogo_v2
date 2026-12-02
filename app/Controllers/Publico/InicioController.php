<?php

namespace App\Controllers\Publico;

use App\Core\Vista;

/** Inicio público. Placeholder hasta la etapa 6 (sitio con el diseño elegido). */
final class InicioController
{
    public function inicio(): void
    {
        Vista::render('publico/proximamente', ['titulo' => 'Imperio Comercial'], null);
    }
}
