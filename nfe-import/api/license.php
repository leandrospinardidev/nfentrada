<?php
header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../src/LicenseServer.php';

if (!defined('LICENSE_SECRET') || LICENSE_SECRET === 'ALTERE_ESTA_CHAVE_SECRETA_OMRAK') {
    http_response_code(503);
    echo json_encode(['status' => 'erro', 'mensagem' => 'Servidor de licencas nao configurado']);
    exit;
}

$input = json_decode(file_get_contents('php://input') ?: '{}', true) ?: [];
$acao  = $input['acao'] ?? $_GET['acao'] ?? 'validar';

$server = new LicenseServer(
    __DIR__ . '/../data/licencas.json',
    LICENSE_SECRET
);

switch ($acao) {
    case 'validar':
        $chave = $input['chave'] ?? $_GET['chave'] ?? '';
        $maquina = $input['maquina'] ?? '';
        $cnpj = $input['cnpj'] ?? '';
        if (!$chave) {
            http_response_code(400);
            echo json_encode(['status' => 'erro', 'mensagem' => 'Chave obrigatoria']);
            exit;
        }
        echo json_encode($server->validar($chave, $maquina, $cnpj), JSON_UNESCAPED_UNICODE);
        break;

    default:
        http_response_code(400);
        echo json_encode(['status' => 'erro', 'mensagem' => 'Acao invalida']);
}
