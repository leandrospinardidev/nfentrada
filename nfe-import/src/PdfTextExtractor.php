<?php

class PdfTextExtractor
{
    public static function extract(string $pdfPath): string
    {
        if (!is_file($pdfPath)) {
            throw new Exception('Arquivo PDF não encontrado.');
        }

        $script = realpath(__DIR__ . '/../scripts/extrair_pdf.py');
        if (!$script) {
            throw new Exception('Script de extração de PDF não encontrado.');
        }

        $txtPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'nfe_pdf_' . uniqid() . '.txt';
        $cmd = sprintf(
            'python "%s" "%s" "%s" 2>&1',
            $script,
            $pdfPath,
            $txtPath
        );

        exec($cmd, $output, $code);

        if ($code !== 0 || !is_file($txtPath)) {
            $msg = implode("\n", $output);
            throw new Exception(
                'Não foi possível extrair texto do PDF. '
                . 'Instale Python e pdfplumber: pip install pdfplumber'
                . ($msg ? " — {$msg}" : '')
            );
        }

        $text = file_get_contents($txtPath);
        @unlink($txtPath);

        if (trim($text) === '') {
            throw new Exception('O PDF não contém texto extraível (pode ser imagem escaneada).');
        }

        return $text;
    }

    public static function detectTipo(string $text, string $filename = ''): string
    {
        $hay = $filename . "\n" . $text;
        if (preg_match('/DUIMP|Duimp|duimp/i', $hay)) {
            return 'DUIMP';
        }
        if (preg_match('/DECLARAÇ[AÃ]O DE IMPORTAÇ[AÃ]O|EXTRATO DA DECLARAÇ/i', $hay)) {
            return 'DI';
        }
        return 'DI';
    }
}
