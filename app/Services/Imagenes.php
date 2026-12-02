<?php

namespace App\Services;

use RuntimeException;

/**
 * Procesa las fotos de productos: valida, corrige la rotación de las fotos de
 * celular y guarda dos JPG livianos (los JPG se comparten bien por WhatsApp):
 *   - archivo:   hasta 1600 px de lado, para la ficha y para compartir
 *   - miniatura: 480 px, para listas
 */
final class Imagenes
{
    public const DIR  = '/public/uploads/productos/';
    public const URL  = 'uploads/productos/';
    private const MAX_BYTES  = 15 * 1024 * 1024;
    private const LADO_GRANDE = 1600;
    private const LADO_MINI   = 480;
    private const MIMES = ['image/jpeg', 'image/png', 'image/webp'];

    public static function disponible(): bool
    {
        return function_exists('imagecreatefromjpeg') && function_exists('imagecreatetruecolor');
    }

    /**
     * @param array $archivo  un elemento de $_FILES (ya normalizado)
     * @return array{archivo:string,miniatura:string,ancho:int,alto:int}
     */
    public static function procesar(array $archivo): array
    {
        if (($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException(self::mensajeError((int)($archivo['error'] ?? 0), $archivo['name'] ?? ''));
        }
        if ($archivo['size'] > self::MAX_BYTES) {
            throw new RuntimeException("«{$archivo['name']}» pesa más de 15 MB.");
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($archivo['tmp_name']);
        if (!in_array($mime, self::MIMES, true)) {
            throw new RuntimeException("«{$archivo['name']}» no es una foto JPG, PNG o WebP.");
        }
        if (!self::disponible()) {
            throw new RuntimeException('El servidor no tiene la extensión GD de PHP para procesar fotos.');
        }

        $img = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($archivo['tmp_name']),
            'image/png'  => @imagecreatefrompng($archivo['tmp_name']),
            'image/webp' => @imagecreatefromwebp($archivo['tmp_name']),
        };
        if (!$img) {
            throw new RuntimeException("No se pudo leer «{$archivo['name']}». Probá exportarla de nuevo como JPG.");
        }
        if ($mime === 'image/jpeg') {
            $img = self::corregirRotacion($img, $archivo['tmp_name']);
        }

        $dir = RAIZ . self::DIR;
        if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
            throw new RuntimeException('No se pudo crear la carpeta de fotos.');
        }
        $base = bin2hex(random_bytes(12));
        [$ancho, $alto] = self::guardarJpg($img, $dir . $base . '.jpg', self::LADO_GRANDE, 84);
        self::guardarJpg($img, $dir . $base . '_m.jpg', self::LADO_MINI, 80);
        imagedestroy($img);

        return ['archivo' => $base . '.jpg', 'miniatura' => $base . '_m.jpg', 'ancho' => $ancho, 'alto' => $alto];
    }

    public static function borrar(array $foto): void
    {
        foreach (['archivo', 'miniatura'] as $k) {
            $nombre = basename((string)($foto[$k] ?? ''));
            if ($nombre !== '' && is_file(RAIZ . self::DIR . $nombre)) {
                @unlink(RAIZ . self::DIR . $nombre);
            }
        }
    }

    public static function url(?string $archivo): ?string
    {
        return $archivo ? url(self::URL . rawurlencode($archivo)) : null;
    }

    /** Normaliza $_FILES['x'] de un input multiple a una lista de archivos. */
    public static function listaSubida(?array $campo): array
    {
        if (!$campo || !is_array($campo['name'] ?? null)) {
            return [];
        }
        $lista = [];
        foreach ($campo['name'] as $i => $nombre) {
            if (($campo['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
            $lista[] = [
                'name' => $nombre, 'type' => $campo['type'][$i], 'tmp_name' => $campo['tmp_name'][$i],
                'error' => $campo['error'][$i], 'size' => $campo['size'][$i],
            ];
        }
        return $lista;
    }

    /** @return array{0:int,1:int} ancho y alto guardados */
    private static function guardarJpg(\GdImage $img, string $ruta, int $ladoMax, int $calidad): array
    {
        $w = imagesx($img);
        $h = imagesy($img);
        $escala = min(1, $ladoMax / max($w, $h));
        $nw = max(1, (int)round($w * $escala));
        $nh = max(1, (int)round($h * $escala));

        $lienzo = imagecreatetruecolor($nw, $nh);
        // Fondo blanco: los PNG con transparencia no quedan con fondo negro.
        imagefill($lienzo, 0, 0, imagecolorallocate($lienzo, 255, 255, 255));
        imagecopyresampled($lienzo, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imageinterlace($lienzo, true); // JPG progresivo: se ve antes en conexiones lentas
        if (!imagejpeg($lienzo, $ruta, $calidad)) {
            throw new RuntimeException('No se pudo guardar la foto en el servidor.');
        }
        imagedestroy($lienzo);
        return [$nw, $nh];
    }

    /** Las fotos de celular vienen "acostadas" con un dato EXIF de rotación. */
    private static function corregirRotacion(\GdImage $img, string $ruta): \GdImage
    {
        if (!function_exists('exif_read_data')) {
            return $img;
        }
        $exif = @exif_read_data($ruta);
        $grados = match ((int)($exif['Orientation'] ?? 1)) {
            3 => 180, 6 => -90, 8 => 90, default => 0,
        };
        if ($grados === 0) {
            return $img;
        }
        $rotada = imagerotate($img, $grados, 0);
        if ($rotada) {
            imagedestroy($img);
            return $rotada;
        }
        return $img;
    }

    private static function mensajeError(int $codigo, string $nombre): string
    {
        return match ($codigo) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => "«{$nombre}» supera el tamaño máximo que acepta el servidor (upload_max_filesize).",
            UPLOAD_ERR_PARTIAL => "«{$nombre}» se subió incompleta. Probá de nuevo.",
            default            => "No se pudo subir «{$nombre}» (error {$codigo}).",
        };
    }
}
