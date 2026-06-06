<?php
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/src/NfeBuilder.php';
require_once __DIR__ . '/src/NfeTxtBuilder.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// Monta estrutura de dados a partir do POST
$di = [
    'tipo'            => $_POST['di_tipo'] ?? 'DI',
    'numero'          => trim($_POST['di_numero'] ?? ''),
    'dataRegistro'    => $_POST['di_dataRegistro'] ?? date('Y-m-d'),
    'dataDesembaraco' => $_POST['di_dataDesembaraco'] ?? date('Y-m-d'),
    'localDesembaraco'=> strtoupper(trim($_POST['di_local'] ?? '')),
    'ufDesembaraco'   => strtoupper($_POST['di_uf'] ?? 'SP'),
    'viaTransporte'   => $_POST['di_via'] ?? '1',
    'vAfrmm'          => str_replace(',', '.', $_POST['di_afrmm'] ?? '0.00'),
    'tpIntermedio'    => $_POST['di_tpIntermedio'] ?? '1',
    'cnpjAdquirente'  => preg_replace('/\D/', '', $_POST['di_cnpjAdquirente'] ?? ''),
    'ufTerceiro'      => strtoupper($_POST['di_ufTerceiro'] ?? ''),
];

// Normaliza adições
$adicoes = [];
if (!empty($_POST['items']) && is_array($_POST['items'])) {
    foreach ($_POST['items'] as $item) {
        $adicoes[] = [
            'nAdicao'       => $item['nAdicao']       ?? '1',
            'nSeqAdic'      => $item['nSeqAdic']       ?? '1',
            'ncm'           => preg_replace('/\D/', '', $item['ncm'] ?? ''),
            'descricao'     => strtoupper(trim($item['descricao'] ?? '')),
            'quantidade'    => str_replace(',', '.', $item['quantidade'] ?? '1'),
            'unidade'       => strtoupper($item['unidade'] ?? 'UN'),
            'vTotal'        => str_replace(',', '.', $item['vTotal'] ?? '0.00'),
            'cExportador'   => $item['cExportador']    ?? 'EXP001',
            'nomeExportador'=> strtoupper($item['nomeExportador'] ?? ''),
            'cFabricante'   => $item['cFabricante']    ?? 'FAB001',
            'vDescDI'       => str_replace(',', '.', $item['vDescDI'] ?? '0.00'),
            'nDraw'         => $item['nDraw']           ?? '',
            'cfop'          => $item['cfop']            ?? '3101',
            'orig'          => $item['orig']            ?? '2',
            'ii_base'       => str_replace(',', '.', $item['ii_base']   ?? '0.00'),
            'ii_aliq'       => str_replace(',', '.', $item['ii_aliq']   ?? '0.00'),
            'ii_valor'      => str_replace(',', '.', $item['ii_valor']  ?? '0.00'),
            'ipi_base'      => str_replace(',', '.', $item['ipi_base']  ?? '0.00'),
            'ipi_aliq'      => str_replace(',', '.', $item['ipi_aliq']  ?? '0.00'),
            'ipi_valor'     => str_replace(',', '.', $item['ipi_valor'] ?? '0.00'),
            'ipi_cst'       => $item['ipi_cst']         ?? '49',
            'ipi_cenq'      => $item['ipi_cenq']         ?? '999',
            'pis_base'      => str_replace(',', '.', $item['pis_base']      ?? '0.00'),
            'pis_aliq'      => str_replace(',', '.', $item['pis_aliq']      ?? '0.00'),
            'pis_valor'     => str_replace(',', '.', $item['pis_valor']     ?? '0.00'),
            'pis_cst'       => $item['pis_cst']          ?? '07',
            'cofins_base'   => str_replace(',', '.', $item['cofins_base']   ?? '0.00'),
            'cofins_aliq'   => str_replace(',', '.', $item['cofins_aliq']   ?? '0.00'),
            'cofins_valor'  => str_replace(',', '.', $item['cofins_valor']  ?? '0.00'),
            'cofins_cst'    => $item['cofins_cst']        ?? '07',
            'icms_base'     => str_replace(',', '.', $item['icms_base']     ?? '0.00'),
            'icms_aliq'     => str_replace(',', '.', $item['icms_aliq']     ?? '0.00'),
            'icms_valor'    => str_replace(',', '.', $item['icms_valor']    ?? '0.00'),
            'icms_cst'      => $item['icms_cst']          ?? '90',
            'vIOF'          => str_replace(',', '.', $item['vIOF']          ?? '0.00'),
            'vDespAdu'      => str_replace(',', '.', $item['vDespAdu']      ?? '0.00'),
            'vFrete'        => str_replace(',', '.', $item['vFrete']        ?? '0.00'),
            'vSeg'          => str_replace(',', '.', $item['vSeg']          ?? '0.00'),
            'vOutro'        => str_replace(',', '.', $item['vOutro']        ?? '0.00'),
        ];
    }
}

// Dados do emitente
$dados = [
    'emit_cnpj'        => preg_replace('/\D/', '', $_POST['emit_cnpj'] ?? ''),
    'emit_ie'          => preg_replace('/\D/', '', $_POST['emit_ie'] ?? ''),
    'emit_nome'        => strtoupper(trim($_POST['emit_nome'] ?? '')),
    'emit_fantasia'    => strtoupper(trim($_POST['emit_fantasia'] ?? '')),
    'emit_crt'         => $_POST['emit_crt']         ?? '3',
    'emit_fone'        => preg_replace('/\D/', '', $_POST['emit_fone'] ?? ''),
    'emit_logradouro'  => strtoupper(trim($_POST['emit_logradouro'] ?? '')),
    'emit_numero'      => $_POST['emit_numero']       ?? 'S/N',
    'emit_complemento' => strtoupper(trim($_POST['emit_complemento'] ?? '')),
    'emit_bairro'      => strtoupper(trim($_POST['emit_bairro'] ?? '')),
    'emit_municipio'   => strtoupper(trim($_POST['emit_municipio'] ?? '')),
    'emit_uf'          => strtoupper($_POST['emit_uf'] ?? 'SP'),
    'emit_cep'         => preg_replace('/\D/', '', $_POST['emit_cep'] ?? ''),
    'emit_cmun'        => preg_replace('/\D/', '', $_POST['emit_cmun'] ?? '3550308'),
    'serie'            => $_POST['serie']             ?? '1',
    'numero_nf'        => $_POST['numero_nf']         ?? '1',
    'tpAmb'            => $_POST['tpAmb']             ?? '2',
    'info_adicional'   => trim($_POST['info_adicional'] ?? ''),
    'di'               => $di,
    'adicoes'          => $adicoes,
];

// Gera XML (SEFAZ) e TXT (layout emissor ERP)
try {
    $xmlConteudo = (new NfeBuilder())->build($dados);
    $txtConteudo = (new NfeTxtBuilder())->build($dados);
} catch (Exception $e) {
    $_SESSION['erro'] = 'Erro ao gerar NF-e: ' . $e->getMessage();
    header('Location: index.php');
    exit;
}

$cnpjShort = substr($dados['emit_cnpj'], 0, 8);
$nfe = str_pad((int)$dados['numero_nf'], 9, '0', STR_PAD_LEFT);
$serie = str_pad((int)$dados['serie'], 3, '0', STR_PAD_LEFT);
$baseName = "NFe_importacao_{$cnpjShort}_S{$serie}_N{$nfe}";
$filenameXml = "{$baseName}.xml";
$filenameTxt = "{$baseName}.TXT";

if (!empty($_POST['download_direto'])) {
    $formato = $_POST['formato'] ?? 'xml';
    if ($formato === 'txt') {
        header('Content-Type: text/plain; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filenameTxt . '"');
        header('Content-Length: ' . strlen($txtConteudo));
        echo $txtConteudo;
    } else {
        header('Content-Type: application/xml; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filenameXml . '"');
        header('Content-Length: ' . strlen($xmlConteudo));
        echo $xmlConteudo;
    }
    exit;
}

// Monta resumo para a página de revisão do importador
$resumo = [
    'emit_nome'  => $dados['emit_nome'],
    'emit_cnpj'  => preg_replace('/(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})/', '$1.$2.$3/$4-$5', $dados['emit_cnpj']),
    'serie'      => $dados['serie'],
    'numero_nf'  => $dados['numero_nf'],
    'tpAmb'      => $dados['tpAmb'],
    'di_tipo'    => $di['tipo'],
    'di_numero'  => $di['numero'],
    'vNF'        => $totais['vNF'] ?? 0,
    'nItens'     => count($adicoes),
    'itens'      => array_map(fn($a) => [
        'ncm'        => $a['ncm'],
        'descricao'  => $a['descricao'],
        'quantidade' => $a['quantidade'],
        'unidade'    => $a['unidade'],
        'cfop'       => $a['cfop'],
        'vTotal'     => $a['vTotal'],
        'ii_valor'   => $a['ii_valor'],
        'ipi_valor'  => $a['ipi_valor'],
    ], $adicoes),
];

// Calcula vNF para o resumo
$vNF = 0;
foreach ($adicoes as $ad) {
    $vNF += (float)$ad['vTotal'] + (float)$ad['ii_valor'] + (float)$ad['ipi_valor'];
}
$resumo['vNF'] = number_format($vNF, 2, '.', '');

// Salva token para link de revisão
$tokenDir = __DIR__ . '/tmp/tokens/';
if (!is_dir($tokenDir)) mkdir($tokenDir, 0755, true);
$token   = bin2hex(random_bytes(16));
$payload = [
    'token'        => $token,
    'xml'          => $xmlConteudo,
    'txt'          => $txtConteudo,
    'filename'     => $filenameXml,
    'filename_txt' => $filenameTxt,
    'resumo'       => $resumo,
    'criado_em'    => date('Y-m-d H:i:s'),
    'expira_em'    => date('Y-m-d H:i:s', strtotime('+30 days')),
];
file_put_contents($tokenDir . $token . '.json', json_encode($payload, JSON_UNESCAPED_UNICODE));

$tmpDir = sys_get_temp_dir();
$tmpXml = $tmpDir . '/' . session_id() . '_nfe.xml';
$tmpTxt = $tmpDir . '/' . session_id() . '_nfe.txt';
file_put_contents($tmpXml, $xmlConteudo);
file_put_contents($tmpTxt, $txtConteudo);
$_SESSION['xml_file']   = $tmpXml;
$_SESSION['txt_file']   = $tmpTxt;
$_SESSION['xml_name']  = $filenameXml;
$_SESSION['txt_name']  = $filenameTxt;
$_SESSION['xml_token'] = $token;
$_SESSION['xml_resumo'] = $resumo;

header('Location: sucesso.php');
exit;
