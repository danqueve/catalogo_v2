<?php

namespace App\Core;

/** Renderiza plantillas PHP de app/Views dentro de un layout. */
final class Vista
{
    /**
     * @param string      $plantilla  ruta relativa a app/Views sin .php (ej.: 'admin/usuarios/index')
     * @param array       $datos      variables disponibles en la plantilla
     * @param string|null $layout     layout que envuelve el contenido ($contenido)
     */
    public static function render(string $plantilla, array $datos = [], ?string $layout = 'admin/layout'): void
    {
        $contenido = self::capturar($plantilla, $datos);
        if ($layout === null) {
            echo $contenido;
            return;
        }
        echo self::capturar($layout, $datos + ['contenido' => $contenido]);
    }

    public static function capturar(string $plantilla, array $datos = []): string
    {
        $archivo = RAIZ . '/app/Views/' . $plantilla . '.php';
        if (!is_file($archivo)) {
            throw new \RuntimeException("No existe la vista {$plantilla}");
        }
        extract($datos, EXTR_SKIP);
        ob_start();
        require $archivo;
        return (string)ob_get_clean();
    }

    public static function error404(): void
    {
        http_response_code(404);
        self::render('errores/404', ['titulo' => 'Página no encontrada'], null);
    }
}
