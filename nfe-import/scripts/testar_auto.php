<?php
require_once __DIR__ . '/../src/CnpjFetcher.php';
require_once __DIR__ . '/../src/DocumentoParser.php';

$pdf = __DIR__ . '/../../documentos/PI093-26 - Extrato DI (1).pdf';
$d = DocumentoParser::parseUploadedFile($pdf, basename($pdf), 'DI');
echo "Importador: {$d['importador']['cnpj']} - {$d['importador']['nome']}\n";

$empresa = CnpjFetcher::buscar($d['importador']['cnpj']);
echo "Receita: {$empresa['razao_social']}\n";
echo "IE: {$empresa['ie']}\n";
echo "IBGE: {$empresa['codigo_municipio_ibge']}\n";
