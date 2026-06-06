<?php
// api/produto.php — CRUD de produtos (catálogo)
require_once __DIR__ . '/../bootstrap.php';

header('Content-Type: application/json; charset=UTF-8');

$DB = __DIR__ . '/../data/produtos.json';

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

// GET — listar ou buscar
if ($method === 'GET') {
    $q  = strtolower(trim($_GET['q'] ?? ''));
    $id = $_GET['id'] ?? '';

    if ($id) {
        echo json_encode($db[$id] ?? null, JSON_UNESCAPED_UNICODE);
        exit;
    }

    $lista = array_values($db);
    if ($q) {
        $lista = array_filter($lista, fn($p) =>
            str_contains(strtolower($p['descricao'] ?? ''), $q) ||
            str_contains(strtolower($p['codigo']    ?? ''), $q) ||
            str_contains($p['ncm'] ?? '', $q)
        );
        $lista = array_values($lista);
    }
    echo json_encode($lista, JSON_UNESCAPED_UNICODE);
    exit;
}

// POST — salvar/atualizar
if ($method === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true) ?? $_POST;

    $id = trim($body['id'] ?? '');
    if (!$id) $id = 'P' . strtoupper(substr(md5(uniqid()), 0, 8));

    $db[$id] = [
        'id'           => $id,
        'codigo'       => trim($body['codigo']       ?? ''),
        'descricao'    => strtoupper(trim($body['descricao'] ?? '')),
        'ncm'          => preg_replace('/\D/', '', $body['ncm'] ?? ''),
        'cfop_interno' => trim($body['cfop_interno'] ?? '5102'),
        'cfop_inter'   => trim($body['cfop_inter']   ?? '6102'),
        'unidade'      => strtoupper(trim($body['unidade'] ?? 'UN')),
        'valor'        => str_replace(',', '.', $body['valor'] ?? '0.00'),
        'orig'         => trim($body['orig']         ?? '0'),
        'icms_cst'     => trim($body['icms_cst']     ?? '00'),
        'csosn'        => trim($body['csosn']        ?? '400'),
        'icms_aliq'    => str_replace(',', '.', $body['icms_aliq']    ?? '0.00'),
        'pis_cst'      => trim($body['pis_cst']      ?? '01'),
        'pis_aliq'     => str_replace(',', '.', $body['pis_aliq']     ?? '0.00'),
        'cofins_cst'   => trim($body['cofins_cst']   ?? '01'),
        'cofins_aliq'  => str_replace(',', '.', $body['cofins_aliq']  ?? '0.00'),
        'atualizado_em'=> date('Y-m-d H:i:s'),
    ];

    salvarDB($DB, $db);
    echo json_encode(['ok' => true, 'id' => $id], JSON_UNESCAPED_UNICODE);
    exit;
}

// DELETE
if ($method === 'DELETE') {
    $id = $_GET['id'] ?? '';
    if (isset($db[$id])) { unset($db[$id]); salvarDB($DB, $db); echo json_encode(['ok' => true]); }
    else { http_response_code(404); echo json_encode(['error' => 'Não encontrado']); }
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Método não permitido']);
