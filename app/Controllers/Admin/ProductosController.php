<?php

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Db;
use App\Core\Vista;
use App\Models\Categoria;
use App\Models\FinParametros;
use App\Models\Producto;
use App\Services\Financiacion;
use App\Services\Historial;
use App\Services\Imagenes;

/**
 * Productos. Admin y cargador cargan y editan (incluido el costo);
 * solo el admin puede fijar cuotas a mano y ve ganancia y neto de tarjeta.
 */
final class ProductosController
{
    private const POR_PAGINA = 50;

    public function index(): void
    {
        Auth::requerir();
        $f = [
            'q'         => trim((string)($_GET['q'] ?? '')),
            'categoria' => (int)($_GET['categoria'] ?? 0),
            'stock'     => ($_GET['stock'] ?? '') === 'sin' ? 'sin' : '',
            'papelera'  => !empty($_GET['papelera']),
        ];
        $pagina = max(1, (int)($_GET['pagina'] ?? 1));
        $res = Producto::listar($f, self::POR_PAGINA, $pagina);
        $motor = FinParametros::motor();
        $manuales = Producto::manualesDe(array_column($res['filas'], 'id'));
        foreach ($res['filas'] as &$p) {
            $p['calc'] = $motor->calcular($p, $manuales[(int)$p['id']] ?? []);
        }
        unset($p);

        Vista::render('admin/productos/index', [
            'titulo'     => $f['papelera'] ? 'Papelera de productos' : 'Productos',
            'productos'  => $res['filas'],
            'total'      => $res['total'],
            'pagina'     => $pagina,
            'paginas'    => max(1, (int)ceil($res['total'] / self::POR_PAGINA)),
            'filtros'    => $f,
            'categorias' => Categoria::opciones(),
        ]);
    }

    public function nuevo(): void
    {
        Auth::requerir();
        if (!Categoria::opciones(true)) {
            flash('warn', 'Primero creá al menos una categoría.');
            redirigir('admin/categorias/nueva');
        }
        $this->form(['en_stock' => 1, 'destacado' => 0, 'categoria_id' => (int)($_GET['categoria'] ?? 0)], [], [], []);
    }

    public function editar(string $id): void
    {
        Auth::requerir();
        $p = Producto::buscar((int)$id) ?? $this->noExiste();
        $this->form($p, Producto::fotos((int)$id), Producto::manuales((int)$id), [], null, Producto::ocultos((int)$id));
    }

    public function guardar(): void
    {
        $yo = Auth::requerir();
        Csrf::verificar();
        $esAdmin = Auth::esAdmin();
        $motor = FinParametros::motor();
        $num = [Financiacion::class, 'numero'];

        $id    = (int)($_POST['id'] ?? 0) ?: null;
        $antes = $id ? (Producto::buscar($id) ?? $this->noExiste()) : null;
        $fotosActuales = $id ? Producto::fotos($id) : [];
        $manualesAntes = $id ? Producto::manuales($id) : [];
        $ocultosAntes  = $id ? Producto::ocultos($id) : [];

        $d = [
            'nombre'       => trim((string)($_POST['nombre'] ?? '')),
            'categoria_id' => (int)($_POST['categoria_id'] ?? 0),
            'codigo'       => trim((string)($_POST['codigo'] ?? '')) ?: null,
            'descripcion'  => trim((string)($_POST['descripcion'] ?? '')) ?: null,
            'costo'        => $num($_POST['costo'] ?? ''),
            'contado'      => $num($_POST['contado'] ?? ''),
            'en_stock'     => isset($_POST['en_stock']) ? 1 : 0,
            'destacado'    => isset($_POST['destacado']) ? 1 : 0,
        ];

        // ── Validación ──
        $e = [];
        if ($d['nombre'] === '' || mb_strlen($d['nombre']) > 160) $e[] = 'Ingresá el nombre (hasta 160 caracteres).';
        $opciones = Categoria::opciones(true);
        if (!isset($opciones[$d['categoria_id']]) && (int)($antes['categoria_id'] ?? 0) !== $d['categoria_id']) {
            $e[] = 'Elegí una categoría (si la principal tiene subcategorías, elegí la subcategoría).';
        }
        if ($d['codigo'] !== null && mb_strlen($d['codigo']) > 60) $e[] = 'El código puede tener hasta 60 caracteres.';
        if ($d['descripcion'] !== null && mb_strlen($d['descripcion']) > 5000) $e[] = 'La descripción es demasiado larga.';
        if ($d['costo'] === null || $d['costo'] <= 0) $e[] = 'El costo es obligatorio y tiene que ser mayor a cero.';
        if ($d['contado'] !== null && $d['contado'] < 0) $e[] = 'El contado no puede ser negativo.';

        $quitar    = array_map('intval', (array)($_POST['fotos_quitar'] ?? []));
        $quedan    = array_values(array_filter($fotosActuales, fn($f) => !in_array((int)$f['id'], $quitar, true)));
        $subidas   = Imagenes::listaSubida($_FILES['fotos'] ?? null);
        if (count($quedan) + count($subidas) > Producto::MAX_FOTOS) {
            $e[] = 'Cada producto puede tener hasta ' . Producto::MAX_FOTOS . ' fotos. Quitá alguna antes de subir más.';
        }

        // Las fotos se procesan antes de tocar la base: si una falla, no se guarda nada.
        $nuevas = [];
        if (!$e) {
            foreach ($subidas as $archivo) {
                try {
                    $nuevas[] = Imagenes::procesar($archivo);
                } catch (\RuntimeException $ex) {
                    $e[] = $ex->getMessage();
                }
            }
        }
        if ($e) {
            array_map([Imagenes::class, 'borrar'], $nuevas);
            if ($subidas) $e[] = 'Volvé a elegir las fotos nuevas (el navegador no las conserva al mostrar un error).';
            $this->form(array_merge($antes ?? [], $d, ['contado_manual' => $d['contado']]), $fotosActuales, $manualesAntes, $e, $_POST, $ocultosAntes);
            return;
        }

        // ── Precios ──
        $contadoAuto = $motor->contadoAuto($d['costo']);
        $d['contado_manual'] = ($d['contado'] !== null && $d['contado'] > 0 && abs($d['contado'] - $contadoAuto) >= 0.005) ? $d['contado'] : null;
        $contadoFinal = $d['contado_manual'] ?? $contadoAuto;
        $manuales = $esAdmin ? $this->leerManuales($motor, $d['costo'], $contadoFinal, $manualesAntes) : $manualesAntes;
        $ocultos  = $this->leerOcultos($motor, $ocultosAntes);

        $d['slug'] = $antes['slug'] ?? Producto::slugDisponible(slug($d['nombre']));

        try {
            $id = Db::transaccion(function () use ($id, $d, $yo, $manuales, $ocultos, $quitar, $quedan, $nuevas) {
                $pid = Producto::guardar($id, $d, (int)$yo['id']);
                Producto::guardarManuales($pid, $manuales);
                Producto::guardarOcultos($pid, $ocultos);
                foreach ($quitar as $fid) {
                    if ($f = Producto::quitarFoto($pid, $fid)) Imagenes::borrar($f);
                }
                // Orden: la principal elegida primero, después el resto como estaban, después las nuevas.
                $principal = (int)($_POST['foto_principal'] ?? 0);
                usort($quedan, fn($a, $b) => ((int)$b['id'] === $principal) <=> ((int)$a['id'] === $principal));
                Producto::ordenarFotos($pid, array_column($quedan, 'id'));
                foreach ($nuevas as $i => $foto) {
                    Producto::agregarFoto($pid, $foto, count($quedan) + $i);
                }
                return $pid;
            });
        } catch (\Throwable $ex) {
            array_map([Imagenes::class, 'borrar'], $nuevas);
            throw $ex;
        }

        $this->registrarHistorial($id, $antes, $d, $manualesAntes, $manuales, count($quitar), count($nuevas), $ocultosAntes, $ocultos);
        flash('ok', $antes ? 'Producto actualizado.' : 'Producto creado.');
        redirigir(isset($_POST['guardar_y_nuevo']) ? 'admin/productos/nuevo?categoria=' . $d['categoria_id'] : 'admin/productos/' . $id . '/editar');
    }

    public function stock(string $id): void
    {
        $yo = Auth::requerir();
        Csrf::verificar();
        $p = Producto::buscar((int)$id) ?? $this->noExiste();
        $nuevo = !$p['en_stock'];
        Producto::cambiarStock((int)$id, $nuevo, (int)$yo['id']);
        Historial::registrar('producto', (int)$id, $p['nombre'], 'edicion', 'Stock', $p['en_stock'] ? 'En stock' : 'Sin stock', $nuevo ? 'En stock' : 'Sin stock');
        flash('ok', "«{$p['nombre']}» ahora está " . ($nuevo ? 'en stock.' : 'sin stock.'));
        $this->volverAlListado();
    }

    public function eliminar(string $id): void
    {
        $yo = Auth::requerir();
        Csrf::verificar();
        $p = Producto::buscar((int)$id) ?? $this->noExiste();
        Producto::enviarAPapelera((int)$id, (int)$yo['id']);
        Historial::registrar('producto', (int)$id, $p['nombre'], 'baja', null, null, 'a la papelera');
        flash('ok', "«{$p['nombre']}» se movió a la papelera. Se puede restaurar desde ahí.");
        redirigir('admin/productos');
    }

    public function restaurar(string $id): void
    {
        $yo = Auth::requerir();
        Csrf::verificar();
        $p = Producto::buscar((int)$id, true) ?? $this->noExiste();
        Producto::restaurar((int)$id, (int)$yo['id']);
        Historial::registrar('producto', (int)$id, $p['nombre'], 'alta', null, null, 'restaurado de la papelera');
        flash('ok', "«{$p['nombre']}» se restauró.");
        redirigir('admin/productos?papelera=1');
    }

    /* ───────────────────────────────────────────── */

    private function form(array $p, array $fotos, array $manuales, array $errores, ?array $post = null, array $ocultos = []): void
    {
        $motor = FinParametros::motor();
        $opciones = Categoria::opciones(true);
        if (!empty($p['categoria_id']) && !isset($opciones[(int)$p['categoria_id']])) {
            $todas = Categoria::opciones();
            $opciones[(int)$p['categoria_id']] = $todas[(int)$p['categoria_id']] ?? 'Categoría actual';
        }
        // Con un error de validación se vuelve a mostrar lo que el usuario había tildado.
        if ($post !== null && isset($post['planes_enviado'])) {
            $ocultos = $this->leerOcultos($motor, $ocultos);
        }
        $calc = !empty($p['costo']) ? $motor->calcular($p, $manuales, $ocultos) : null;
        Vista::render('admin/productos/form', [
            'titulo'     => !empty($p['id']) ? 'Editar producto' : 'Nuevo producto',
            'p'          => $p,
            'fotos'      => $fotos,
            'calc'       => $calc,
            'ocultos'    => $ocultos,
            'motor'      => $motor,
            'categorias' => $opciones,
            'errores'    => $errores,
            'esAdmin'    => Auth::esAdmin(),
            'post'       => $post,
        ]);
    }

    /**
     * Cuotas que el admin marcó como manuales y que difieren del cálculo.
     * Conserva las de planes hoy desactivados para no perderlas.
     */
    private function leerManuales(Financiacion $motor, float $costo, float $contado, array $previos): array
    {
        $num = [Financiacion::class, 'numero'];
        $r = ['semanal' => [], 'mensual' => [], 'tarjeta' => []];
        $activos = [];
        foreach (['semanal', 'mensual', 'tarjeta'] as $tipo) {
            foreach ($motor->planes($tipo) as $plan) {
                $n = (int)($plan['cantidad'] ?? $plan['cuotas']);
                $activos[$tipo][] = $n;
                $auto = $tipo === 'tarjeta'
                    ? $motor->cuotaTarjetaAuto($contado, $n, (float)$plan['coeficiente'])
                    : $motor->cuotaPlanAuto($tipo, $costo, $n, (float)$plan['pct_adicional']);
                $valor = $num($_POST['cuota'][$tipo][$n] ?? '');
                if (!empty($_POST['manual'][$tipo][$n]) && $valor !== null && $valor > 0 && abs($valor - $auto) >= 0.005) {
                    $r[$tipo][$n] = $valor;
                }
            }
        }
        foreach ($previos as $tipo => $planes) {
            foreach ($planes as $n => $monto) {
                if (!in_array($n, $activos[$tipo] ?? [], true)) $r[$tipo][$n] = $monto;
            }
        }
        return array_filter($r);
    }

    /**
     * Planes que quedaron sin tildar en «Mostrar». Si el formulario no los mandó, se dejan como estaban.
     * Conserva los de planes hoy desactivados en los parámetros para no perderlos.
     *
     * @return array<string,array<int,true>>
     */
    private function leerOcultos(Financiacion $motor, array $previos): array
    {
        if (!isset($_POST['planes_enviado'])) return $previos;
        $r = [];
        $activos = [];
        foreach (['semanal', 'mensual', 'tarjeta'] as $tipo) {
            foreach ($motor->planes($tipo) as $plan) {
                $n = (int)($plan['cantidad'] ?? $plan['cuotas']);
                $activos[$tipo][$n] = true;
                if (empty($_POST['mostrar'][$tipo][$n])) $r[$tipo][$n] = true;
            }
        }
        foreach ($previos as $tipo => $planes) {
            foreach ($planes as $n => $_) {
                if (!isset($activos[$tipo][$n])) $r[$tipo][$n] = true;
            }
        }
        return $r;
    }

    private function registrarHistorial(int $id, ?array $antes, array $d, array $manAntes, array $manDespues, int $fotosQuitadas, int $fotosNuevas, array $ocAntes = [], array $ocDespues = []): void
    {
        $pesos = fn($v) => $v === null ? 'automático' : Financiacion::pesos((float)$v);
        if (!$antes) {
            Historial::registrar('producto', $id, $d['nombre'], 'alta', 'Costo', null, Financiacion::pesos($d['costo']));
        } else {
            $cats = Categoria::opciones();
            $leer = fn(array $x) => [
                'nombre'    => $x['nombre'],
                'categoria' => $cats[(int)$x['categoria_id']] ?? $x['categoria_id'],
                'codigo'    => $x['codigo'] ?? '',
                'desc'      => mb_strimwidth((string)($x['descripcion'] ?? ''), 0, 80, '…'),
                'costo'     => Financiacion::pesos((float)$x['costo']),
                'contado'   => $pesos($x['contado_manual'] ?? null),
                'stock'     => $x['en_stock'] ? 'En stock' : 'Sin stock',
                'destacado' => $x['destacado'] ? 'Sí' : 'No',
            ];
            Historial::cambios('producto', $id, $d['nombre'], $leer($antes), $leer($d), [
                'nombre' => 'Nombre', 'categoria' => 'Categoría', 'codigo' => 'Código', 'desc' => 'Descripción',
                'costo' => 'Costo', 'contado' => 'Contado', 'stock' => 'Stock', 'destacado' => 'Destacado',
            ]);
        }
        $nombres = ['semanal' => 'semanas', 'mensual' => 'meses', 'tarjeta' => 'cuotas tarjeta'];
        foreach ($nombres as $tipo => $etiqueta) {
            $planes = array_unique(array_merge(array_keys($manAntes[$tipo] ?? []), array_keys($manDespues[$tipo] ?? [])));
            foreach ($planes as $n) {
                $a = $manAntes[$tipo][$n] ?? null;
                $b = $manDespues[$tipo][$n] ?? null;
                if ($a !== $b) {
                    Historial::registrar('producto', $id, $d['nombre'], 'precio', "Cuota {$n} {$etiqueta}", $pesos($a), $pesos($b));
                }
            }
        }
        $resumen = function (array $oc) {
            $partes = [];
            foreach (['semanal' => 'sem', 'mensual' => 'meses', 'tarjeta' => 'tarjeta'] as $tipo => $u) {
                $ns = array_keys($oc[$tipo] ?? []);
                sort($ns);
                if ($ns) $partes[] = implode(', ', $ns) . ' ' . $u;
            }
            return $partes ? implode(' · ', $partes) : 'ninguno';
        };
        if ($resumen($ocAntes) !== $resumen($ocDespues)) {
            Historial::registrar('producto', $id, $d['nombre'], 'precio', 'Planes ocultos', $resumen($ocAntes), $resumen($ocDespues));
        }
        if ($fotosNuevas || $fotosQuitadas) {
            Historial::registrar('producto', $id, $d['nombre'], 'edicion', 'Fotos', null,
                trim(($fotosNuevas ? "+{$fotosNuevas} " : '') . ($fotosQuitadas ? "−{$fotosQuitadas}" : '')));
        }
    }

    private function volverAlListado(): never
    {
        $ref = $_SERVER['HTTP_REFERER'] ?? '';
        if ($ref !== '' && str_contains($ref, url('admin/productos'))) {
            header('Location: ' . $ref);
            exit;
        }
        redirigir('admin/productos');
    }

    private function noExiste(): never
    {
        flash('error', 'Ese producto no existe.');
        redirigir('admin/productos');
    }
}
