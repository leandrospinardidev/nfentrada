<?php
// api/cliente.php — CRUD de clientes
require_once __DIR__ . '/../bootstrap.php';

header('Content-Type: application/json; charset=UTF-8');

$DB = __DIR__ . '/../data/clientes.json';

function lerDB(string $path): array {
    if (!file_exists($path)) return [];
    $d = json_decode(file_get_contents($path), true);
    return is_array($d) ? $d : [];
}
function salvarDB(string $path, array $data): void {
    file_put_contents($path, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
}

$method = $_SERVER['REQUEST_METHOD'];
$db     = lerDB($DB);

if ($method === 'GET') {
    $q   = strtolower(trim($_GET['q']   ?? ''));
    $doc = preg_replace('/\D/', '', $_GET['doc'] ?? '');

    if ($doc) {
        echo json_encode($db[$doc] ?? null, JSON_UNESCAPED_UNICODE);
        exit;
    }

    $lista = array_values($db);
    if ($q) {
        $lista = array_filter($lista, fn($c) =>
            str_contains(strtolower($c['nome'] ?? ''), $q) ||
            str_contains($c['doc'] ?? '', $q) ||
            str_contains(strtolower($c['email'] ?? ''), $q) ||
            str_contains(strtolower($c['municipio'] ?? ''), $q)
        );
        $lista = array_values($lista);
    }
    // Ordenar por nome
    usort($lista, fn($a,$b) => strcmp($a['nome']??'', $b['nome']??''));
    echo json_encode($lista, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($method === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $doc  = preg_replace('/\D/', '', $body['doc'] ?? '');

    if (!$doc || (strlen($doc) !== 11 && strlen($doc) !== 14)) {
        http_response_code(400);
        echo json_encode(['error' => 'CPF (11 dígitos) ou CNPJ (14 dígitos) inválido']);
        exit;
    }

    $db[$doc] = [
        'doc'          => $doc,
        'tipo'         => strlen($doc) === 14 ? 'CNPJ' : 'CPF',
        'nome'         => strtoupper(trim($body['nome']         ?? '')),
        'fantasia'     => strtoupper(trim($body['fantasia']     ?? '')),
        'ie'           => preg_replace('/\D/', '', $body['ie']  ?? ''),
        'ind_ie'       => $body['ind_ie']        ?? '9',
        'email'        => strtolower(trim($body['email']        ?? '')),
        'fone'         => preg_replace('/\D/', '', $body['fone'] ?? ''),
        'logradouro'   => strtoupper(trim($body['logradouro']   ?? '')),
        'numero'       => trim($body['numero']        ?? 'S/N'),
        'complemento'  => strtoupper(trim($body['complemento'] ?? '')),
        'bairro'       => strtoupper(trim($body['bairro']       ?? '')),
        'municipio'    => strtoupper(trim($body['municipio']    ?? '')),
        'uf'           => strtoupper($body['uf']  ?? ''),
        'cep'          => preg_replace('/\D/', '', $body['cep'] ?? ''),
        'cmun'         => preg_replace('/\D/', '', $body['cmun']?? ''),
        'obs'          => trim($body['obs']           ?? ''),
        'atualizado_em'=> date('Y-m-d H:i:s'),
    ];

    salvarDB($DB, $db);
    echo json_encode(['ok' => true, 'doc' => $doc], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($method === 'DELETE') {
    $doc = preg_replace('/\D/', '', $_GET['doc'] ?? '');
    if (isset($db[$doc])) {
        unset($db[$doc]);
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
