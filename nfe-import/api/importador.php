<?php
// api/importador.php — CRUD de importadores (salvo em data/importadores.json)
require_once __DIR__ . '/../bootstrap.php';

header('Content-Type: application/json; charset=UTF-8');

$DB = __DIR__ . '/../data/importadores.json';

function lerDB(string $path): array {
    if (!file_exists($path)) return [];
    $data = json_decode(file_get_contents($path), true);
    return is_array($data) ? $data : [];
}

function salvarDB(string $path, array $data): void {
    file_put_contents($path, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
}

$method = $_SERVER['REQUEST_METHOD'];
$acao   = $_GET['acao'] ?? '';

// GET — buscar por CNPJ ou listar todos
if ($method === 'GET') {
    $db = lerDB($DB);

    if ($acao === 'listar') {
        echo json_encode(array_values($db), JSON_UNESCAPED_UNICODE);
        exit;
    }

    $cnpj = preg_replace('/\D/', '', $_GET['cnpj'] ?? '');
    if (!$cnpj) { http_response_code(400); echo json_encode(['error' => 'CNPJ não informado']); exit; }

    if (isset($db[$cnpj])) {
        echo json_encode($db[$cnpj], JSON_UNESCAPED_UNICODE);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Importador não cadastrado']);
    }
    exit;
}

// POST — salvar/atualizar
if ($method === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true);
    if (!$body) $body = $_POST;

    $cnpj = preg_replace('/\D/', '', $body['cnpj'] ?? '');
    if (strlen($cnpj) !== 14) { http_response_code(400); echo json_encode(['error' => 'CNPJ inválido']); exit; }

    $db = lerDB($DB);
    $db[$cnpj] = [
        'cnpj'         => $cnpj,
        'nome'         => strtoupper(trim($body['nome']         ?? '')),
        'fantasia'     => strtoupper(trim($body['fantasia']     ?? '')),
        'ie'           => preg_replace('/\D/', '', $body['ie']  ?? ''),
        'crt'          => $body['crt']          ?? '3',
        'fone'         => preg_replace('/\D/', '', $body['fone'] ?? ''),
        'logradouro'   => strtoupper(trim($body['logradouro']   ?? '')),
        'numero'       => $body['numero']        ?? 'S/N',
        'complemento'  => strtoupper(trim($body['complemento'] ?? '')),
        'bairro'       => strtoupper(trim($body['bairro']       ?? '')),
        'municipio'    => strtoupper(trim($body['municipio']    ?? '')),
        'uf'           => strtoupper($body['uf'] ?? ''),
        'cep'          => preg_replace('/\D/', '', $body['cep'] ?? ''),
        'cmun'         => preg_replace('/\D/', '', $body['cmun'] ?? ''),
        'atualizado_em'=> date('Y-m-d H:i:s'),
    ];

    salvarDB($DB, $db);
    echo json_encode(['ok' => true, 'cnpj' => $cnpj], JSON_UNESCAPED_UNICODE);
    exit;
}

// DELETE
if ($method === 'DELETE') {
    $cnpj = preg_replace('/\D/', '', $_GET['cnpj'] ?? '');
    $db   = lerDB($DB);
    if (isset($db[$cnpj])) {
        unset($db[$cnpj]);
        salvarDB($DB, $db);
        echo json_encode(['ok' => true]);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Não encontrado']);
    }
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Método não permitido']);
