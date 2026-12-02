<?php

namespace App\Services;

use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

/**
 * Lectura y escritura mínima de archivos .xlsx sin dependencias externas
 * (solo las extensiones zip y simplexml de PHP).
 *
 * - leer():    devuelve [nombreHoja => [[celda, celda, …], …]] con los valores
 *              (de las fórmulas toma el último resultado que guardó Excel).
 * - escribir(): arma un libro con varias hojas, encabezado en negrita y
 *              formato de miles / porcentaje por columna.
 */
class Xlsx
{
    private const NS_MAIN = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
    private const NS_REL  = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    public static function disponible(): bool
    {
        return class_exists(ZipArchive::class) && function_exists('simplexml_load_string');
    }

    /* ═════════════════════ LECTURA ═════════════════════ */

    /** @return array<string,array<int,array<int,mixed>>> */
    public static function leer(string $ruta): array
    {
        if (!self::disponible()) {
            throw new RuntimeException('El servidor no tiene la extensión zip de PHP habilitada.');
        }
        $zip = new ZipArchive();
        if ($zip->open($ruta) !== true) {
            throw new RuntimeException('El archivo no es un Excel (.xlsx) válido.');
        }

        try {
            $compartidos = self::leerCompartidos($zip);
            $hojas = [];
            foreach (self::listarHojas($zip) as $nombre => $archivo) {
                $xml = $zip->getFromName($archivo);
                $hojas[$nombre] = $xml === false ? [] : self::leerHoja($xml, $compartidos);
            }
            return $hojas;
        } finally {
            $zip->close();
        }
    }

    /** @return array<string,string> nombre de hoja → ruta interna */
    private static function listarHojas(ZipArchive $zip): array
    {
        $wb   = self::xml($zip->getFromName('xl/workbook.xml'));
        $rels = self::xml($zip->getFromName('xl/_rels/workbook.xml.rels'));
        if (!$wb || !$rels) {
            throw new RuntimeException('El archivo no es un Excel (.xlsx) válido.');
        }

        $destinos = [];
        foreach ($rels->Relationship as $rel) {
            $target = (string)$rel->attributes()['Target'];
            $target = str_starts_with($target, '/') ? ltrim($target, '/') : 'xl/' . $target;
            $destinos[(string)$rel->attributes()['Id']] = $target;
        }

        $hojas = [];
        foreach ($wb->children(self::NS_MAIN)->sheets->sheet as $sheet) {
            $id = (string)$sheet->attributes(self::NS_REL)['id'];
            if (isset($destinos[$id])) {
                $hojas[(string)$sheet->attributes()['name']] = $destinos[$id];
            }
        }
        return $hojas;
    }

    /** @return string[] */
    private static function leerCompartidos(ZipArchive $zip): array
    {
        $xml = self::xml($zip->getFromName('xl/sharedStrings.xml'));
        if (!$xml) {
            return [];
        }
        $lista = [];
        foreach ($xml->children(self::NS_MAIN)->si as $si) {
            $lista[] = self::textoRico($si);
        }
        return $lista;
    }

    private static function textoRico(SimpleXMLElement $nodo): string
    {
        $n = $nodo->children(self::NS_MAIN);
        if (isset($n->t)) {
            return (string)$n->t;
        }
        $txt = '';
        foreach ($n->r as $run) {
            $txt .= (string)$run->children(self::NS_MAIN)->t;
        }
        return $txt;
    }

    private static function leerHoja(string $xmlHoja, array $compartidos): array
    {
        $xml = self::xml($xmlHoja);
        if (!$xml) {
            return [];
        }
        $filas = [];
        foreach ($xml->children(self::NS_MAIN)->sheetData->row as $row) {
            $nFila = (int)$row->attributes()['r'] ?: count($filas) + 1;
            $fila  = [];
            $col   = 0;
            foreach ($row->children(self::NS_MAIN)->c as $c) {
                $ref = (string)$c->attributes()['r'];
                if ($ref !== '' && preg_match('/^([A-Z]+)/', $ref, $m)) {
                    $col = self::columnaAIndice($m[1]);
                }
                $tipo = (string)$c->attributes()['t'];
                $hijos = $c->children(self::NS_MAIN);
                $v = isset($hijos->v) ? (string)$hijos->v : null;

                $valor = match ($tipo) {
                    's'         => $v !== null ? ($compartidos[(int)$v] ?? '') : '',
                    'inlineStr' => isset($hijos->is) ? self::textoRico($hijos->is) : '',
                    'str', 'e'  => (string)$v,
                    'b'         => $v === '1',
                    default     => $v === null || $v === '' ? null : (is_numeric($v) ? $v + 0 : $v),
                };
                $fila[$col] = $valor;
                $col++;
            }
            if ($fila) {
                $max = max(array_keys($fila));
                $filas[$nFila] = array_replace(array_fill(0, $max + 1, null), $fila);
            }
        }
        ksort($filas);
        return array_values($filas);
    }

    private static function columnaAIndice(string $letras): int
    {
        $n = 0;
        foreach (str_split($letras) as $l) {
            $n = $n * 26 + (ord($l) - 64);
        }
        return $n - 1;
    }

    private static function xml(string|false $contenido): ?SimpleXMLElement
    {
        if ($contenido === false || $contenido === '') {
            return null;
        }
        $prev = libxml_use_internal_errors(true);
        $xml  = simplexml_load_string($contenido, SimpleXMLElement::class, LIBXML_NONET);
        libxml_use_internal_errors($prev);
        return $xml ?: null;
    }

    /* ═════════════════════ ESCRITURA ═════════════════════ */

    /**
     * Escribe un .xlsx y devuelve la ruta del archivo temporal.
     *
     * @param array<string,array{filas:array<int,array<int,mixed>>,formatos?:array<int,string>,anchos?:array<int,int>,encabezado?:int}> $hojas
     *        formatos por columna: 'pesos' | 'pct' | 'decimal' | 'texto'
     *        encabezado: número de fila (1 = primera) que va en negrita
     */
    public static function escribir(array $hojas): string
    {
        if (!self::disponible()) {
            throw new RuntimeException('El servidor no tiene la extensión zip de PHP habilitada.');
        }
        $ruta = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip  = new ZipArchive();
        if ($zip->open($ruta, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('No se pudo generar el Excel.');
        }

        $nombres = array_keys($hojas);
        $zip->addFromString('[Content_Types].xml', self::contentTypes(count($hojas)));
        $zip->addFromString('_rels/.rels',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>');

        $sheetsXml = '';
        $relsXml   = '';
        foreach ($nombres as $i => $nombre) {
            $n = $i + 1;
            $sheetsXml .= '<sheet name="' . self::esc(mb_substr($nombre, 0, 31)) . '" sheetId="' . $n . '" r:id="rId' . $n . '"/>';
            $relsXml   .= '<Relationship Id="rId' . $n . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $n . '.xml"/>';
            $zip->addFromString("xl/worksheets/sheet{$n}.xml", self::hojaXml($hojas[$nombre]));
        }
        $n = count($nombres) + 1;
        $relsXml .= '<Relationship Id="rId' . $n . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

        $zip->addFromString('xl/workbook.xml',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="' . self::NS_MAIN . '" xmlns:r="' . self::NS_REL . '"><sheets>' . $sheetsXml . '</sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' . $relsXml . '</Relationships>');
        $zip->addFromString('xl/styles.xml', self::estilos());
        $zip->close();

        return $ruta;
    }

    /** Índices de estilo definidos en estilos(). */
    private const ESTILO = ['normal' => 0, 'encabezado' => 1, 'pesos' => 2, 'pct' => 3, 'decimal' => 4, 'texto' => 0, 'titulo' => 5];

    private static function hojaXml(array $hoja): string
    {
        $formatos   = $hoja['formatos'] ?? [];
        $encabezado = $hoja['encabezado'] ?? 1;
        $titulos    = $hoja['titulos'] ?? [];

        $cols = '';
        foreach ($hoja['anchos'] ?? [] as $i => $ancho) {
            $c = $i + 1;
            $cols .= '<col min="' . $c . '" max="' . $c . '" width="' . (int)$ancho . '" customWidth="1"/>';
        }

        $rows = '';
        foreach (array_values($hoja['filas']) as $r => $fila) {
            $nFila = $r + 1;
            $celdas = '';
            foreach (array_values($fila) as $c => $valor) {
                if ($valor === null || $valor === '') continue;
                $ref = self::indiceAColumna($c) . $nFila;
                if (in_array($nFila, $titulos, true)) {
                    $estilo = self::ESTILO['titulo'];
                } elseif ($nFila === $encabezado) {
                    $estilo = self::ESTILO['encabezado'];
                } elseif ($nFila > $encabezado) {
                    $estilo = self::ESTILO[$formatos[$c] ?? 'normal'];
                } else {
                    $estilo = 0;
                }
                if ((is_int($valor) || is_float($valor)) && ($formatos[$c] ?? '') !== 'texto') {
                    $celdas .= '<c r="' . $ref . '" s="' . $estilo . '"><v>' . (0 + $valor) . '</v></c>';
                } else {
                    $celdas .= '<c r="' . $ref . '" s="' . $estilo . '" t="inlineStr"><is><t xml:space="preserve">'
                             . self::esc((string)$valor) . '</t></is></c>';
                }
            }
            $rows .= '<row r="' . $nFila . '">' . $celdas . '</row>';
        }

        $pane = $encabezado > 0
            ? '<sheetViews><sheetView workbookViewId="0"><pane ySplit="' . $encabezado . '" topLeftCell="A' . ($encabezado + 1) . '" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            : '';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="' . self::NS_MAIN . '">' . $pane
            . ($cols ? '<cols>' . $cols . '</cols>' : '')
            . '<sheetData>' . $rows . '</sheetData></worksheet>';
    }

    private static function estilos(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="' . self::NS_MAIN . '">'
            . '<numFmts count="2"><numFmt numFmtId="164" formatCode="&quot;$&quot;\ #,##0"/><numFmt numFmtId="165" formatCode="0.0000"/></numFmts>'
            . '<fonts count="3"><font><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="13"/><color rgb="FF155E63"/><name val="Calibri"/></font></fonts>'
            . '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF155E63"/><bgColor indexed="64"/></patternFill></fill></fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="6">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            . '<xf numFmtId="10" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            . '<xf numFmtId="165" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '</cellXfs></styleSheet>';
    }

    private static function contentTypes(int $cantHojas): string
    {
        $hojas = '';
        for ($i = 1; $i <= $cantHojas; $i++) {
            $hojas .= '<Override PartName="/xl/worksheets/sheet' . $i . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . $hojas . '</Types>';
    }

    private static function indiceAColumna(int $i): string
    {
        $s = '';
        for ($i++; $i > 0; $i = intdiv($i - 1, 26)) {
            $s = chr(65 + ($i - 1) % 26) . $s;
        }
        return $s;
    }

    private static function esc(string $s): string
    {
        return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    /** Envía el archivo al navegador y lo borra. */
    public static function descargar(string $ruta, string $nombreArchivo): void
    {
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
        header('Content-Length: ' . filesize($ruta));
        header('Cache-Control: no-store');
        readfile($ruta);
        @unlink($ruta);
        exit;
    }
}
