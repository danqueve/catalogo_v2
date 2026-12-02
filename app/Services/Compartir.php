<?php

namespace App\Services;

use App\Services\Financiacion as F;

/**
 * Datos para el botón "Compartir con foto" (ficha y lista pública).
 * No lleva ningún número del negocio: quien comparte elige el contacto o su estado.
 */
final class Compartir
{
    /** Texto del mensaje con todos los planes, en formato de WhatsApp (*negrita*). */
    public static function texto(array $p, string $url): string
    {
        $c = $p['calc'];
        $l = ['*' . $p['nombre'] . '*'];
        if (!(int)$p['en_stock']) {
            $l[] = '(Sin stock por el momento)';
        }
        $l[] = '';
        $l[] = 'Contado: *' . F::pesos($c['contado']) . '*';

        $bloques = [
            'semanal' => ['Plan semanal', 'semanas'],
            'mensual' => ['Plan mensual', 'meses'],
            'tarjeta' => ['Visa / Mastercard', 'cuotas'],
        ];
        foreach ($bloques as $tipo => [$titulo, $unidad]) {
            if (!$c[$tipo]) continue;
            $l[] = '';
            $l[] = $titulo . ':';
            foreach ($c[$tipo] as $n => $x) {
                $l[] = '• ' . $n . ' ' . $unidad . ' de ' . F::pesos($x['cuota']);
            }
        }
        $l[] = '';
        $l[] = 'Ver producto: ' . $url;
        return implode("\n", $l);
    }

    /** JSON para data-compartir="…" del botón. */
    public static function datos(array $p): string
    {
        $url = url_absoluta('producto/' . $p['slug']);
        return json_encode([
            'titulo' => $p['nombre'],
            'texto'  => self::texto($p, $url),
            'url'    => $url,
            'foto'   => $p['foto'] ? Imagenes::url($p['foto']) : null,
            'archivo'=> slug($p['nombre'], 60) . '.jpg',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
