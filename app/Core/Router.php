<?php

namespace App\Core;

/**
 * Router mínimo para URLs prolijas: /admin/usuarios/12/editar.
 * Los segmentos {nombre} se pasan al controlador como argumentos.
 */
final class Router
{
    /** @var array<int,array{metodo:string,patron:string,regex:string,accion:array|callable}> */
    private array $rutas = [];

    public function get(string $patron, array|callable $accion): void  { $this->agregar('GET', $patron, $accion); }
    public function post(string $patron, array|callable $accion): void { $this->agregar('POST', $patron, $accion); }

    private function agregar(string $metodo, string $patron, array|callable $accion): void
    {
        $patron = '/' . trim($patron, '/');
        $regex  = preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $patron);
        $this->rutas[] = ['metodo' => $metodo, 'patron' => $patron, 'regex' => '#^' . $regex . '$#', 'accion' => $accion];
    }

    public function despachar(string $metodo, string $uri): void
    {
        $ruta = $this->rutaRelativa($uri);
        $metodoPermitido = false;
        if ($metodo === 'HEAD') {
            $metodo = 'GET'; // monitores y vistas previas piden solo los encabezados
        }

        foreach ($this->rutas as $r) {
            if (!preg_match($r['regex'], $ruta, $m)) {
                continue;
            }
            if ($r['metodo'] !== $metodo) {
                $metodoPermitido = true;
                continue;
            }
            $args = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
            $accion = $r['accion'];
            if (is_array($accion)) {
                [$clase, $fn] = $accion;
                (new $clase())->$fn(...array_values($args));
            } else {
                $accion(...array_values($args));
            }
            return;
        }

        if ($metodoPermitido) {
            http_response_code(405);
            echo 'Método no permitido';
            return;
        }
        Vista::error404();
    }

    /** Quita el base_path y la query: /cat3/admin/usuarios?x=1 → /admin/usuarios */
    private function rutaRelativa(string $uri): string
    {
        $ruta = parse_url($uri, PHP_URL_PATH) ?: '/';
        $base = rtrim((string)Config::get('app.base_path', ''), '/');
        if ($base !== '' && str_starts_with($ruta, $base)) {
            $ruta = substr($ruta, strlen($base));
        }
        $ruta = '/' . trim(rawurldecode($ruta), '/');
        return ($ruta === '/index.php' && empty($_GET['q'])) ? '/' : $ruta;
    }
}
