<?php
// api/token.php — Salva XML com token único para link de revisão do importador
require_once __DIR__ . '/../bootstrap.php';

header('Content-Type: application/json; charset=UTF-8');

$DIR = __DIR__ . '/../tmp/tokens/';
if (!is_dir($DIR)) mkdir($DIR, 0755, true);

$method = $_SERVER['REQUEST_METHOD'];

// POST — salvar XML e retornar token
if ($method === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true);

    $xml      = $body['xml']      ?? '';
    $filename = $body['filename'] ?? 'nfe.xml';
    $resumo   = $body['resumo']   ?? [];

    if (!$xml) { http_response_code(400); echo json_encode(['error' => 'XML não informado']); exit; }

    $token   = bin2hex(random_bytes(16)); // 32 chars hex
    $expiry  = date('Y-m-d H:i:s', strtotime('+30 days'));

    $payload = [
        'token'      => $token,
        'xml'        => $xml,
        'filename'   => $filename,
        'resumo'     => $resumo,
        'criado_em'  => date('Y-m-d H:i:s'),
        'expira_em'  => $expiry,
    ];

    file_put_contents($DIR . $token . '.json', json_encode($payload, JSON_UNESCAPED_UNICODE));

    echo json_encode(['token' => $token, 'expira_em' => $expiry], JSON_UNESCAPED_UNICODE);
    exit;
}

// GET — recuperar por token
if ($method === 'GET') {
    $token = preg_replace('/[^a-f0-9]/', '', $_GET['token'] ?? '');
    $file  = $DIR . $token . '.json';

    if (!$token || !file_exists($file)) {
        http_response_code(404);
        echo json_encode(['error' => 'Link inválido ou expirado']);
        exit;
    }

    $data = json_decode(file_get_contents($file), true);

    if (strtotime($data['expira_em']) < time()) {
        unlink($file);
        http_response_code(410);
        echo json_encode(['error' => 'Link expirado']);
        exit;
    }

    // Se ?dl=1, faz download do XML
    if (!empty($_GET['dl'])) {
        header('Content-Type: application/xml; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $data['filename'] . '"');
        echo $data['xml'];
        exit;
    }

    // Retorna só o resumo (sem o XML completo)
    echo json_encode([
        'filename'  => $data['filename'],
        'resumo'    => $data['resumo'],
        'expira_em' => $data['expira_em'],
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Método não permitido']);
