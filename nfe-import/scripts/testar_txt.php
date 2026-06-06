<?php
require_once __DIR__ . '/../src/DocumentoParser.php';
require_once __DIR__ . '/../src/CnpjFetcher.php';
require_once __DIR__ . '/../src/NfeTxtBuilder.php';

$pdf = __DIR__ . '/../../documentos/PI093-26 - Extrato DI (1).pdf';
$di = DocumentoParser::parseUploadedFile($pdf, basename($pdf), 'DI');
$empresa = CnpjFetcher::buscar($di['importador']['cnpj']);

$emit = [];
CnpjFetcher::aplicarNaSessao($empresa, $emit);

$dados = array_merge($emit, [
    'serie' => '1', 'numero_nf' => '2', 'tpAmb' => '1',
    'info_adicional' => $di['info_adicional'] ?? '',
    'di' => [
        'tipo' => $di['tipo'], 'numero' => $di['numero'],
        'dataRegistro' => $di['dataRegistro'], 'dataDesembaraco' => $di['dataDesembaraco'],
        'localDesembaraco' => $di['localDesembaraco'], 'ufDesembaraco' => $di['ufDesembaraco'],
        'viaTransporte' => $di['viaTransporte'], 'vAfrmm' => $di['vAfrmm'],
        'tpIntermedio' => $di['tpIntermedio'], 'cnpjAdquirente' => '', 'ufTerceiro' => '',
    ],
    'adicoes' => $di['adicoes'],
]);

$txt = (new NfeTxtBuilder())->build($dados);
$out = __DIR__ . '/../../documentos/saida/teste_premiere.TXT';
file_put_contents($out, $txt);

$modelo = file(__DIR__ . '/../../documentos/NF-e Modelo (1).TXT', FILE_IGNORE_NEW_LINES);
$gerado = explode("\n", trim(str_replace("\r", '', $txt)));

echo "Modelo: " . count($modelo) . " linhas | Gerado: " . count($gerado) . " linhas\n";
echo "Prefixos modelo: ";
echo implode(', ', array_map(fn($l) => explode('|', $l)[0], array_slice($modelo, 0, 20))) . "\n";
echo "Prefixos gerado: ";
echo implode(', ', array_map(fn($l) => explode('|', $l)[0], array_slice($gerado, 0, 20))) . "\n";
echo "Salvo: {$out}\n";
