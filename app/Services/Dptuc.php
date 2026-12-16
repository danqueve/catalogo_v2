<?php

namespace App\Services;

use App\Core\Config;

/**
 * Cliente del endpoint de costos de DPtuc (GET /api/costos/ con header X-Api-Key).
 * Se configura en config/config.php, sección 'dptuc'.
 */
final class Dptuc
{
    public static function configurado(): bool
    {
        return trim((string)Config::get('dptuc.url', '')) !== '' && trim((string)Config::get('dptuc.clave', '')) !== '';
    }

    /**
     * @return array{generado:?string, ultimo_sync_ok:?string, ultimo_sync_estado:?string, productos:list<array{sku:string,nombre:string,costo_iva:float,actualizado:?string}>}
     * @throws \RuntimeException con un mensaje para mostrar al usuario
     */
    public static function costos(): array
    {
        if (!self::configurado()) {
            throw new \RuntimeException('Falta configurar DPtuc: completá la sección dptuc (url y clave) en config/config.php.');
        }
        $url     = trim((string)Config::get('dptuc.url'));
        $clave   = trim((string)Config::get('dptuc.clave'));
        $timeout = max(5, (int)Config::get('dptuc.timeout', 20));

        [$codigo, $cuerpo] = self::get($url, ['X-Api-Key: ' . $clave, 'Accept: application/json'], $timeout);

        if ($codigo === 401 || $codigo === 403) {
            throw new \RuntimeException('DPtuc rechazó la clave (HTTP ' . $codigo . '). Revisá dptuc.clave en config/config.php.');
        }
        if ($codigo === 503) {
            throw new \RuntimeException('DPtuc no tiene la clave configurada en su servidor (HTTP 503). Falta COSTOS_API_KEY allá.');
        }
        if ($codigo !== 200) {
            throw new \RuntimeException('DPtuc respondió con error HTTP ' . $codigo . '.');
        }
        $datos = json_decode($cuerpo, true);
        if (!is_array($datos) || !isset($datos['productos']) || !is_array($datos['productos'])) {
            throw new \RuntimeException('La respuesta de DPtuc no tiene el formato esperado.');
        }

        $productos = [];
        foreach ($datos['productos'] as $p) {
            if (!is_array($p)) continue;
            $sku = trim((string)($p['sku'] ?? ''));
            $costo = $p['costo_iva'] ?? null;
            if ($sku === '' || !is_numeric($costo)) continue;
            $productos[] = [
                'sku'         => $sku,
                'nombre'      => (string)($p['nombre'] ?? ''),
                'costo_iva'   => round((float)$costo, 2),
                'actualizado' => isset($p['actualizado']) ? (string)$p['actualizado'] : null,
            ];
        }
        return [
            'generado'           => isset($datos['generado']) ? (string)$datos['generado'] : null,
            'ultimo_sync_ok'     => isset($datos['ultimo_sync_ok']) ? (string)$datos['ultimo_sync_ok'] : null,
            'ultimo_sync_estado' => isset($datos['ultimo_sync_estado']) ? (string)$datos['ultimo_sync_estado'] : null,
            'productos'          => $productos,
        ];
    }

    /** @return array{0:int,1:string} código HTTP y cuerpo */
    private static function get(string $url, array $headers, int $timeout): array
    {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER     => $headers,
                CURLOPT_CONNECTTIMEOUT => min(10, $timeout),
                CURLOPT_TIMEOUT        => $timeout,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_ENCODING       => '',
            ]);
            $cuerpo = curl_exec($ch);
            $codigo = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $error  = curl_error($ch);
            curl_close($ch);
            if ($cuerpo === false) {
                throw new \RuntimeException('No se pudo conectar con DPtuc: ' . $error);
            }
            return [$codigo, (string)$cuerpo];
        }

        $ctx = stream_context_create(['http' => [
            'method' => 'GET', 'header' => implode("\r\n", $headers), 'timeout' => $timeout,
            'ignore_errors' => true, 'follow_location' => 0,
        ]]);
        $cuerpo = @file_get_contents($url, false, $ctx);
        if ($cuerpo === false) {
            throw new \RuntimeException('No se pudo conectar con DPtuc.');
        }
        $codigo = 0;
        foreach ($http_response_header ?? [] as $h) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $h, $m)) $codigo = (int)$m[1];
        }
        return [$codigo, $cuerpo];
    }
}
