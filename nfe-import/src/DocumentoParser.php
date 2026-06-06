<?php

require_once __DIR__ . '/DiParser.php';
require_once __DIR__ . '/DuimpParser.php';
require_once __DIR__ . '/PdfTextExtractor.php';
require_once __DIR__ . '/DiPdfParser.php';
require_once __DIR__ . '/DuimpPdfParser.php';

class DocumentoParser
{
    public static function parseUploadedFile(string $tmpPath, string $filename, ?string $tipoDoc = null): array
    {
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        if ($ext === 'pdf') {
            $text = PdfTextExtractor::extract($tmpPath);
            $tipo = $tipoDoc ?: PdfTextExtractor::detectTipo($text, $filename);

            if ($tipo === 'DUIMP') {
                return (new DuimpPdfParser())->parse($text);
            }
            return (new DiPdfParser())->parse($text);
        }

        $content = file_get_contents($tmpPath);
        $tipo = $tipoDoc ?: ($ext === 'json' ? 'DUIMP' : 'DI');

        if ($tipo === 'DUIMP') {
            return (new DuimpParser())->parse($content);
        }
        return (new DiParser())->parse($content);
    }
}
