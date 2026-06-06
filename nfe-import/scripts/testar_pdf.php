<?php
require_once __DIR__ . '/../src/DocumentoParser.php';

$files = [
    __DIR__ . '/../../documentos/PI093-26 - Extrato DI (1).pdf' => 'DI',
    __DIR__ . '/../../documentos/Extrato-DUIMP-26BR00007168773-Versao-0001.pdf' => 'DUIMP',
];

foreach ($files as $path => $tipo) {
    if (!is_file($path)) {
        echo "SKIP: {$path}\n";
        continue;
    }
    try {
        $data = DocumentoParser::parseUploadedFile($path, basename($path), $tipo);
        echo "OK {$tipo}: {$data['numero']} — " . count($data['adicoes']) . " item(ns)\n";
        echo "  Importador: " . ($data['importador']['nome'] ?? '-') . "\n";
        echo "  Valor itens: R$ " . array_sum(array_map(fn($a) => (float)$a['vTotal'], $data['adicoes'])) . "\n";
    } catch (Exception $e) {
        echo "ERRO {$path}: {$e->getMessage()}\n";
    }
}
