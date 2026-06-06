<?php
// api/ie.php — Proxy para consulta de Inscrição Estadual via consultar.io
// Recebe: ?cnpj=12345678000190&uf=SP
// Custo: R$ 0,20 por consulta (só a UF informada)

require_once __DIR__ . '/../bootstrap.php';

header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');

$cnpj = preg_replace('/\D/', '', $_GET['cnpj'] ?? '');
$uf   = strtoupper(trim($_GET['uf'] ?? ''));

// Validações básicas
if (strlen($cnpj) !== 14) {
    http_response_code(400);
    echo json_encode(['error' => 'CNPJ inválido']);
    exit;
}

$ufsValidas = ['AC','AL','AP','AM','BA','CE','DF','ES','GO','MA','MT','MS','MG',
               'PA','PB','PR','PE','PI','RJ','RN','RS','RO','RR','SC','SP','SE','TO'];
if (!in_array($uf, $ufsValidas)) {
    http_response_code(400);
    echo json_encode(['error' => 'UF inválida: ' . $uf]);
    exit;
}

if (CONSULTAR_IO_TOKEN === 'SEU_TOKEN_AQUI' || empty(CONSULTAR_IO_TOKEN)) {
    http_response_code(503);
    echo json_encode(['error' => 'Token da API não configurado. Edite o arquivo config.php']);
    exit;
}

$url = CONSULTAR_IO_IE_URL . '?uf=' . $uf . '&cnpj=' . $cnpj;

$ctx = stream_context_create([
    'http' => [
        'method'        => 'GET',
        'timeout'       => 30,
        'ignore_errors' => true,
        'header'        =>
            "Authorization: Token " . CONSULTAR_IO_TOKEN . "\r\n" .
            "Accept: application/json\r\n" .
            "User-Agent: NFeImport/1.0\r\n",
    ],
    'ssl' => [
        'verify_peer'      => false,
        'verify_peer_name' => false,
    ],
]);

$body = @file_get_contents($url, false, $ctx);
$httpCode = 200;

// Extrai o HTTP status code dos headers de resposta
if (isset($http_response_header)) {
    foreach ($http_response_header as $h) {
        if (preg_match('/HTTP\/\d\.\d\s+(\d{3})/', $h, $m)) {
            $httpCode = (int)$m[1];
        }
    }
}

if ($body === false) {
    http_response_code(503);
    echo json_encode(['error' => 'Não foi possível conectar à API consultar.io']);
    exit;
}

$data = json_decode($body, true);

if ($httpCode === 401 || $httpCode === 403) {
    http_response_code(403);
    echo json_encode(['error' => $data['message'] ?? 'Token inválido ou créditos insuficientes']);
    exit;
}

if ($httpCode === 404) {
    http_response_code(404);
    echo json_encode(['error' => 'IE não encontrada para este CNPJ na UF ' . $uf]);
    exit;
}

if ($httpCode !== 200 || !$data) {
    http_response_code(500);
    echo json_encode(['error' => $data['message'] ?? 'Erro na consulta da IE']);
    exit;
}

// Retorna o array de IEs encontradas (pode ter mais de uma para o mesmo CNPJ/UF)
// Filtra apenas as HABILITADAS, priorizando a primeira ativa
$ies = is_array($data) ? $data : [];

$ieAtiva = null;
foreach ($ies as $ie) {
    if (isset($ie['situacao_ie']) && strtoupper($ie['situacao_ie']) === 'HABILITADO') {
        $ieAtiva = $ie;
        break;
    }
}

// Se não encontrou habilitada, pega a primeira
if (!$ieAtiva && !empty($ies)) {
    $ieAtiva = $ies[0];
}

if (!$ieAtiva) {
    http_response_code(404);
    echo json_encode(['error' => 'Nenhuma IE ativa encontrada para este CNPJ na UF ' . $uf]);
    exit;
}

// Retorna dados relevantes
echo json_encode([
    'ie'                 => $ieAtiva['ie'] ?? '',
    'situacao_ie'        => $ieAtiva['situacao_ie'] ?? '',
    'regime_tributacao'  => $ieAtiva['regime_tributacao'] ?? '',
    'municipio_codigo'   => $ieAtiva['municipio_codigo'] ?? '',
    'municipio_descricao'=> $ieAtiva['municipio_descricao'] ?? '',
    'todas'              => $ies, // array completo caso haja múltiplas IEs
], JSON_UNESCAPED_UNICODE);
