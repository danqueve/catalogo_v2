<?php

namespace App\Services;

/**
 * Motor de cálculo de precios. No toca la base: recibe parámetros y devuelve números.
 *
 *   contado       = ⌈costo × mult_contado⌉
 *   cuota semanal = ⌈costo × mult_base × (1 + %) ÷ semanas⌉
 *   cuota mensual = ⌈costo × mult_base × (1 + %) ÷ meses⌉
 *   cuota tarjeta = ⌈contado × (1 + recargo) × coeficiente ÷ cuotas⌉
 *
 * ⌈ ⌉ redondea para arriba al múltiplo configurado. La misma lógica está espejada en
 * public/assets/js/financiacion.js para el cálculo en vivo: si cambia una fórmula acá, cambiarla allá.
 */
final class Financiacion
{
    /** IVA que Payway cobra sobre la tasa del plan de cuotas con tarjeta. */
    public const IVA_TASA = 0.21;

    public const TIPOS = ['semanal' => 'Plan semanal', 'mensual' => 'Plan mensual', 'tarjeta' => 'Tarjeta'];

    /**
     * @param array<string,float> $param   ver FinParametros::CLAVES
     * @param array<int,array>    $planes  filas de fin_planes (tipo, cantidad, pct_adicional)
     * @param array<int,array>    $tarjeta filas de fin_tarjeta (cuotas, coeficiente, tasa)
     */
    public function __construct(
        private array $param,
        private array $planes,
        private array $tarjeta
    ) {}

    public function param(string $clave): float { return (float)($this->param[$clave] ?? 0); }

    /** @return array<int,array> planes del tipo pedido, ordenados por cantidad */
    public function planes(string $tipo): array
    {
        if ($tipo === 'tarjeta') {
            return $this->tarjeta;
        }
        return array_values(array_filter($this->planes, fn($p) => $p['tipo'] === $tipo));
    }

    public static function redondearArriba(float $valor, float $paso): float
    {
        if ($paso <= 0) {
            return round($valor, 2);
        }
        // El round() evita que un error de coma flotante suba un escalón de más.
        return ceil(round($valor / $paso, 6)) * $paso;
    }

    public function multiplicador(float $pct): float
    {
        return $this->param('mult_base') * (1 + $pct);
    }

    public function contadoAuto(float $costo): float
    {
        return self::redondearArriba($costo * $this->param('mult_contado'), $this->param('redondeo_contado'));
    }

    public function cuotaPlanAuto(string $tipo, float $costo, int $cantidad, float $pct): float
    {
        if ($cantidad <= 0) return 0;
        $paso = $tipo === 'mensual' ? $this->param('redondeo_cuota_mensual') : $this->param('redondeo_cuota');
        return self::redondearArriba($costo * $this->multiplicador($pct) / $cantidad, $paso);
    }

    public function listaTarjeta(float $contado): float
    {
        return $contado * (1 + $this->param('tarjeta_recargo'));
    }

    public function cuotaTarjetaAuto(float $contado, int $cuotas, float $coeficiente): float
    {
        if ($cuotas <= 0) return 0;
        return self::redondearArriba($this->listaTarjeta($contado) * $coeficiente / $cuotas, $this->param('redondeo_tarjeta'));
    }

    /**
     * Todos los precios de un producto.
     *
     * @param array $producto  costo y contado_manual
     * @param array $manuales  ['semanal' => [semanas => monto], 'mensual' => [...], 'tarjeta' => [...]]
     * @param array $ocultos   ['semanal' => [semanas => true], ...] planes que el producto no muestra
     * @return array{costo:float,contado:float,contado_auto:float,contado_manual:bool,semanal:array,mensual:array,tarjeta:array}
     */
    public function calcular(array $producto, array $manuales = [], array $ocultos = []): array
    {
        $costo         = (float)$producto['costo'];
        $contadoAuto   = $this->contadoAuto($costo);
        $contadoManual = isset($producto['contado_manual']) && $producto['contado_manual'] !== null
            ? (float)$producto['contado_manual'] : null;
        $contado       = $contadoManual ?? $contadoAuto;

        $res = [
            'costo'          => $costo,
            'contado'        => $contado,
            'contado_auto'   => $contadoAuto,
            'contado_manual' => $contadoManual !== null,
            'semanal'        => [],
            'mensual'        => [],
            'tarjeta'        => [],
        ];

        foreach (['semanal', 'mensual'] as $tipo) {
            foreach ($this->planes($tipo) as $p) {
                $n      = (int)$p['cantidad'];
                $pct    = (float)$p['pct_adicional'];
                $auto   = $this->cuotaPlanAuto($tipo, $costo, $n, $pct);
                $manual = $manuales[$tipo][$n] ?? null;
                $cuota  = $manual !== null ? (float)$manual : $auto;
                $total  = $cuota * $n;
                $gan    = $costo > 0 ? $total / $costo - 1 : 0;
                $res[$tipo][$n] = [
                    'cantidad'        => $n,
                    'pct'             => $pct,
                    'cuota_auto'      => $auto,
                    'cuota'           => $cuota,
                    'manual'          => $manual !== null,
                    'oculto'          => isset($ocultos[$tipo][$n]),
                    'total'           => $total,
                    'ganancia'        => $gan,
                    'ganancia_periodo'=> $n > 0 ? $gan / $n : 0,
                ];
            }
        }

        foreach ($this->tarjeta as $t) {
            $n      = (int)$t['cuotas'];
            $coef   = (float)$t['coeficiente'];
            $auto   = $this->cuotaTarjetaAuto($contado, $n, $coef);
            $manual = $manuales['tarjeta'][$n] ?? null;
            $cuota  = $manual !== null ? (float)$manual : $auto;
            $total  = $cuota * $n;
            $neto   = $total - $total * (float)$t['tasa'] * (1 + self::IVA_TASA);
            $res['tarjeta'][$n] = [
                'cantidad'    => $n,
                'coeficiente' => $coef,
                'cuota_auto'  => $auto,
                'cuota'       => $cuota,
                'manual'      => $manual !== null,
                'oculto'      => isset($ocultos['tarjeta'][$n]),
                'total'       => $total,
                'neto'        => $neto,
                'dif_contado' => $neto - $contado,
            ];
        }

        return $res;
    }

    /** Deja solo los planes que el producto muestra (sitio público, lista y WhatsApp). */
    public static function visibles(array $calc): array
    {
        foreach (['semanal', 'mensual', 'tarjeta'] as $tipo) {
            $calc[$tipo] = array_filter($calc[$tipo], fn($x) => empty($x['oculto']));
        }
        return $calc;
    }

    /** Lo que necesita el cálculo en vivo del formulario (financiacion.js). */
    public function configJs(): array
    {
        return [
            'param'   => array_map('floatval', $this->param),
            'planes'  => array_values(array_map(fn($p) => [
                'tipo' => $p['tipo'], 'cantidad' => (int)$p['cantidad'], 'pct' => (float)$p['pct_adicional'],
            ], $this->planes)),
            'tarjeta' => array_values(array_map(fn($t) => [
                'cantidad' => (int)$t['cuotas'], 'coeficiente' => (float)$t['coeficiente'], 'tasa' => (float)$t['tasa'],
            ], $this->tarjeta)),
            'ivaTasa' => self::IVA_TASA,
        ];
    }

    /**
     * Número escrito a mano o pegado: "45000", "45000.5", "45.000,50", "$ 45.000", "1,0912".
     * Un punto sin coma se toma como decimal ("1.187" = 1,187), salvo $miles = true.
     */
    public static function numero(mixed $valor, bool $miles = false): ?float
    {
        if ($valor === null) return null;
        if (is_int($valor) || is_float($valor)) return (float)$valor;
        $t = trim(str_replace(['$', '%', ' ', "\u{00A0}"], '', (string)$valor));
        if ($t === '') return null;
        if (str_contains($t, ',')) {
            $t = str_replace(',', '.', str_replace('.', '', $t));
        } elseif ($miles && preg_match('/^-?\d{1,3}(\.\d{3})+$/', $t)) {
            $t = str_replace('.', '', $t);
        }
        return is_numeric($t) ? (float)$t : null;
    }

    public static function pesos(float $monto): string
    {
        return '$' . number_format($monto, 0, ',', '.');
    }

    public static function porcentaje(float $v, int $decimales = 0): string
    {
        return number_format($v * 100, $decimales, ',', '.') . '%';
    }
}
