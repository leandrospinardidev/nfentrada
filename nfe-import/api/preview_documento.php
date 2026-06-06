<?php
require_once __DIR__ . '/../bootstrap.php';

header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../src/DocumentoParser.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método não permitido']);
    exit;
}

if (empty($_FILES['arquivo']) || $_FILES['arquivo']['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(['error' => 'Nenhum arquivo enviado']);
    exit;
}

$nome = $_FILES['arquivo']['name'] ?? 'documento';
$tipoDoc = $_POST['tipo_doc'] ?? null;

try {
    $d = DocumentoParser::parseUploadedFile(
        $_FILES['arquivo']['tmp_name'],
        $nome,
        $tipoDoc ?: null
    );

    $vTotal = 0.0;
    foreach ($d['adicoes'] ?? [] as $ad) {
        $vTotal += (float)($ad['vTotal'] ?? 0);
    }

    echo json_encode([
        'ok'       => true,
        'tipo'     => $d['tipo'],
        'numero'   => $d['numero'],
        'nItens'   => count($d['adicoes'] ?? []),
        'vTotal'   => number_format($vTotal, 2, '.', ''),
        'local'    => $d['localDesembaraco'] ?? '',
        'importador' => [
            'cnpj' => preg_replace('/\D/', '', $d['importador']['cnpj'] ?? ''),
            'nome' => $d['importador']['nome'] ?? '',
        ],
        'info_adicional' => $d['info_adicional'] ?? '',
    ], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(422);
    echo json_encode(['error' => $e->getMessage()]);
}
