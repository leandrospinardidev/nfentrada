<?php
// api/cnpj.php — Proxy server-side para consulta de CNPJ
require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../src/CnpjFetcher.php';

header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');

$cnpj = preg_replace('/\D/', '', $_GET['cnpj'] ?? '');

if (strlen($cnpj) !== 14) {
    http_response_code(400);
    echo json_encode(['error' => 'CNPJ inválido']);
    exit;
}

$resultado = CnpjFetcher::buscar($cnpj);

if (!$resultado) {
    http_response_code(404);
    echo json_encode(['error' => 'CNPJ não encontrado na Receita Federal']);
    exit;
}

// Compatibilidade com o frontend existente
$out = [
    'cnpj'                         => $resultado['cnpj'],
    'razao_social'                 => $resultado['razao_social'],
    'nome_fantasia'                => $resultado['nome_fantasia'],
    'descricao_tipo_de_logradouro' => $resultado['descricao_tipo_de_logradouro'],
    'logradouro'                   => $resultado['logradouro'],
    'numero'                       => $resultado['numero'],
    'complemento'                  => $resultado['complemento'],
    'bairro'                       => $resultado['bairro'],
    'municipio'                    => $resultado['municipio'],
    'uf'                           => $resultado['uf'],
    'cep'                          => $resultado['cep'],
    'ddd_telefone_1'               => $resultado['telefone'],
    'codigo_municipio_ibge'        => $resultado['codigo_municipio_ibge'],
    'ie'                           => $resultado['ie'] ?? '',
];

echo json_encode($out, JSON_UNESCAPED_UNICODE);
