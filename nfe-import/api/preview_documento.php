<?php
/**
 * API — preview de DI/DUIMP (upload). Sempre responde JSON.
 */
declare(strict_types=1);

function preview_json(int $code, array $payload): never
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    if (!headers_sent()) {
        http_response_code($code);
        header('Content-Type: application/json; charset=UTF-8');
    }
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

register_shutdown_function(static function (): void {
    $err = error_get_last();
    if (!$err || !in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        return;
    }
    preview_json(500, [
        'ok'    => false,
        'error' => 'Erro interno ao ler PDF: ' . ($err['message'] ?? 'desconhecido'),
    ]);
});

try {
    require_once __DIR__ . '/../bootstrap.php';
    require_once __DIR__ . '/../src/DocumentoParser.php';

    @set_time_limit(120);

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        preview_json(405, ['ok' => false, 'error' => 'Metodo nao permitido']);
    }

    if (empty($_FILES['arquivo']) || $_FILES['arquivo']['error'] !== UPLOAD_ERR_OK) {
        $code = (int)($_FILES['arquivo']['error'] ?? UPLOAD_ERR_NO_FILE);
        $msg = match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Arquivo muito grande para o servidor.',
            UPLOAD_ERR_PARTIAL                     => 'Upload incompleto. Tente novamente.',
            UPLOAD_ERR_NO_FILE                     => 'Nenhum arquivo enviado.',
            default                                => 'Falha no upload (codigo ' . $code . ').',
        };
        preview_json(400, ['ok' => false, 'error' => $msg]);
    }

    $nome = $_FILES['arquivo']['name'] ?? 'documento';
    $tipoDoc = $_POST['tipo_doc'] ?? null;

    $d = DocumentoParser::parseUploadedFile(
        $_FILES['arquivo']['tmp_name'],
        $nome,
        $tipoDoc ?: null
    );

    $vTotal = 0.0;
    foreach ($d['adicoes'] ?? [] as $ad) {
        $vTotal += (float)($ad['vTotal'] ?? 0);
    }

    preview_json(200, [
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
    ]);
} catch (Throwable $e) {
    preview_json(422, ['ok' => false, 'error' => $e->getMessage()]);
}
