<?php

class PdfTextExtractor
{
    public static function extract(string $pdfPath): string
    {
        if (!is_file($pdfPath)) {
            throw new Exception('Arquivo PDF nao encontrado.');
        }

        self::assertShellAvailable();

        $text = self::tryPdftotext($pdfPath);
        if ($text !== null && trim($text) !== '') {
            return $text;
        }

        $text = self::tryPython($pdfPath);
        if (trim($text) !== '') {
            return $text;
        }

        throw new Exception(
            'Nao foi possivel ler o PDF neste servidor. '
            . 'Use o arquivo XML da DI (Portal Siscomex) ou JSON da DUIMP. '
            . 'Se precisar de PDF, o hosting deve ter Python+pdfplumber ou pdftotext.'
        );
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

    private static function assertShellAvailable(): void
    {
        $disabled = array_filter(array_map('trim', explode(',', (string)ini_get('disable_functions'))));
        $canExec = function_exists('exec') && !in_array('exec', $disabled, true);
        $canShell = function_exists('shell_exec') && !in_array('shell_exec', $disabled, true);
        if (!$canExec && !$canShell) {
            throw new Exception(
                'Este servidor bloqueou execucao de comandos (PDF). '
                . 'Envie XML da DI ou JSON da DUIMP.'
            );
        }
    }

    private static function tryPdftotext(string $pdfPath): ?string
    {
        $txtPath = self::tempTxtPath();
        foreach (['pdftotext', '/usr/bin/pdftotext'] as $bin) {
            $cmd = sprintf(
                '%s -layout %s %s 2>&1',
                escapeshellarg($bin),
                escapeshellarg($pdfPath),
                escapeshellarg($txtPath)
            );
            self::run($cmd, $code);
            if ($code === 0 && is_file($txtPath) && filesize($txtPath) > 0) {
                $text = (string)file_get_contents($txtPath);
                @unlink($txtPath);
                return $text;
            }
        }
        @unlink($txtPath);
        return null;
    }

    private static function tryPython(string $pdfPath): string
    {
        $script = realpath(__DIR__ . '/../scripts/extrair_pdf.py');
        if (!$script) {
            throw new Exception('Script extrair_pdf.py nao encontrado no servidor.');
        }

        $txtPath = self::tempTxtPath();
        $output = [];
        $lastMsg = '';

        foreach (['python3', 'python', 'py -3', 'py'] as $py) {
            $cmd = sprintf(
                '%s %s %s %s 2>&1',
                $py,
                escapeshellarg($script),
                escapeshellarg($pdfPath),
                escapeshellarg($txtPath)
            );
            self::run($cmd, $code, $output);
            $lastMsg = trim(implode("\n", $output));

            if ($code === 0 && is_file($txtPath) && filesize($txtPath) > 0) {
                $text = (string)file_get_contents($txtPath);
                @unlink($txtPath);
                return $text;
            }
            @unlink($txtPath);
        }

        throw new Exception(
            'Python/pdfplumber indisponivel no hosting.'
            . ($lastMsg ? " Detalhe: {$lastMsg}" : ' Instale: pip install pdfplumber')
        );
    }

    private static function tempTxtPath(): string
    {
        return sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'nfe_pdf_' . uniqid('', true) . '.txt';
    }

    private static function run(string $cmd, ?int &$code = null, ?array &$output = null): void
    {
        $output = [];
        $code = 1;
        if (function_exists('exec')) {
            exec($cmd, $output, $code);
            return;
        }
        $out = shell_exec($cmd);
        $output = $out !== null ? preg_split('/\R/', trim($out)) ?: [] : [];
        $code = ($out !== null && $out !== '') ? 0 : 1;
    }
}
