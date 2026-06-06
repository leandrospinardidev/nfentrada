<?php
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/src/NfeAvulsaBuilder.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: avulsa.php'); exit; }

// Normaliza itens
$itens = [];
foreach ($_POST['itens'] ?? [] as $it) {
    $qtd = (float)str_replace(',', '.', $it['quantidade'] ?? '1');
    $vun = (float)str_replace(',', '.', $it['vUnCom'] ?? '0');
    $itens[] = [
        'cProd'       => trim($it['cProd']      ?? ''),
        'xProd'       => strtoupper(trim($it['xProd'] ?? '')),
        'ncm'         => preg_replace('/\D/', '', $it['ncm'] ?? ''),
        'cfop'        => $it['cfop']             ?? '5102',
        'uCom'        => strtoupper($it['uCom']  ?? 'UN'),
        'quantidade'  => $qtd,
        'vUnCom'      => $vun,
        'vProd'       => number_format($qtd * $vun - (float)str_replace(',','.',$it['vDesc']??'0'), 2, '.', ''),
        'vDesc'       => number_format((float)str_replace(',','.', $it['vDesc']  ?? '0'), 2, '.', ''),
        'vFrete'      => number_format((float)str_replace(',','.', $it['vFrete'] ?? '0'), 2, '.', ''),
        'vOutro'      => number_format((float)str_replace(',','.', $it['vOutro'] ?? '0'), 2, '.', ''),
        'orig'        => $it['orig']             ?? '0',
        'icms_cst'    => $it['icms_cst']         ?? '00',
        'csosn'       => $it['csosn']            ?? '400',
        'icms_base'   => number_format((float)str_replace(',','.', $it['icms_base']   ?? '0'), 2, '.', ''),
        'icms_aliq'   => number_format((float)str_replace(',','.', $it['icms_aliq']   ?? '0'), 2, '.', ''),
        'icms_valor'  => number_format((float)str_replace(',','.', $it['icms_valor']  ?? '0'), 2, '.', ''),
        'pis_cst'     => $it['pis_cst']          ?? '07',
        'pis_base'    => number_format((float)str_replace(',','.', $it['pis_base']    ?? '0'), 2, '.', ''),
        'pis_aliq'    => number_format((float)str_replace(',','.', $it['pis_aliq']    ?? '0'), 2, '.', ''),
        'pis_valor'   => number_format((float)str_replace(',','.', $it['pis_valor']   ?? '0'), 2, '.', ''),
        'cofins_cst'  => $it['cofins_cst']       ?? '07',
        'cofins_base' => number_format((float)str_replace(',','.', $it['cofins_base'] ?? '0'), 2, '.', ''),
        'cofins_aliq' => number_format((float)str_replace(',','.', $it['cofins_aliq'] ?? '0'), 2, '.', ''),
        'cofins_valor'=> number_format((float)str_replace(',','.', $it['cofins_valor']?? '0'), 2, '.', ''),
    ];
}

$dados = [
    'emit_cnpj'        => preg_replace('/\D/', '', $_POST['emit_cnpj'] ?? ''),
    'emit_ie'          => preg_replace('/\D/', '', $_POST['emit_ie']   ?? ''),
    'emit_nome'        => strtoupper(trim($_POST['emit_nome']          ?? '')),
    'emit_fantasia'    => strtoupper(trim($_POST['emit_fantasia']      ?? '')),
    'emit_crt'         => $_POST['emit_crt']         ?? '3',
    'emit_fone'        => preg_replace('/\D/', '', $_POST['emit_fone'] ?? ''),
    'emit_logradouro'  => strtoupper(trim($_POST['emit_logradouro']    ?? '')),
    'emit_numero'      => $_POST['emit_numero']       ?? 'S/N',
    'emit_complemento' => strtoupper(trim($_POST['emit_complemento']   ?? '')),
    'emit_bairro'      => strtoupper(trim($_POST['emit_bairro']        ?? '')),
    'emit_municipio'   => strtoupper(trim($_POST['emit_municipio']     ?? '')),
    'emit_uf'          => strtoupper($_POST['emit_uf'] ?? 'SP'),
    'emit_cep'         => preg_replace('/\D/', '', $_POST['emit_cep']  ?? ''),
    'emit_cmun'        => preg_replace('/\D/', '', $_POST['emit_cmun'] ?? '3550308'),
    'dest_doc'         => $_POST['dest_doc']          ?? '',
    'dest_nome'        => strtoupper(trim($_POST['dest_nome']          ?? '')),
    'dest_ie'          => preg_replace('/\D/', '', $_POST['dest_ie']   ?? ''),
    'dest_indIE'       => $_POST['dest_indIE']        ?? '9',
    'dest_email'       => trim($_POST['dest_email']   ?? ''),
    'dest_logradouro'  => strtoupper(trim($_POST['dest_logradouro']    ?? '')),
    'dest_numero'      => $_POST['dest_numero']       ?? 'S/N',
    'dest_complemento' => strtoupper(trim($_POST['dest_complemento']   ?? '')),
    'dest_bairro'      => strtoupper(trim($_POST['dest_bairro']        ?? '')),
    'dest_municipio'   => strtoupper(trim($_POST['dest_municipio']     ?? '')),
    'dest_uf'          => strtoupper($_POST['dest_uf'] ?? 'SP'),
    'dest_cep'         => preg_replace('/\D/', '', $_POST['dest_cep']  ?? ''),
    'dest_cmun'        => preg_replace('/\D/', '', $_POST['dest_cmun'] ?? '9999999'),
    'serie'            => $_POST['serie']             ?? '1',
    'numero_nf'        => $_POST['numero_nf']         ?? '1',
    'natOp'            => strtoupper(trim($_POST['natOp'] ?? 'VENDA DE MERCADORIA')),
    'tpNF'             => $_POST['tpNF']              ?? '1',
    'tpAmb'            => $_POST['tpAmb']             ?? '2',
    'finNFe'           => $_POST['finNFe']            ?? '1',
    'indFinal'         => $_POST['indFinal']          ?? '1',
    'indPres'          => $_POST['indPres']           ?? '1',
    'modFrete'         => $_POST['modFrete']          ?? '9',
    'tPag'             => $_POST['tPag']              ?? '01',
    'info_adicional'   => trim($_POST['info_adicional'] ?? ''),
    'itens'            => $itens,
];

try {
    $builder = new NfeAvulsaBuilder();
    $xml = $builder->build($dados);
} catch (Exception $e) {
    $_SESSION['erro'] = 'Erro ao gerar XML: ' . $e->getMessage();
    header('Location: avulsa.php');
    exit;
}

// Salva emit na sessão para reutilizar
$_SESSION['emit'] = array_filter($dados, fn($k) => str_starts_with($k, 'emit_') || in_array($k, ['serie','numero_nf','tpAmb']), ARRAY_FILTER_USE_KEY);

// Nome do arquivo
$cnpjShort = substr($dados['emit_cnpj'], 0, 8);
$nfe      = str_pad((int)$dados['numero_nf'], 9, '0', STR_PAD_LEFT);
$serie    = str_pad((int)$dados['serie'], 3, '0', STR_PAD_LEFT);
$filename = "NFe_avulsa_{$cnpjShort}_S{$serie}_N{$nfe}.xml";

// Token para link de revisão
$tokenDir = __DIR__ . '/tmp/tokens/';
if (!is_dir($tokenDir)) mkdir($tokenDir, 0755, true);
$token = bin2hex(random_bytes(16));
$vNF = 0;
foreach ($itens as $it) $vNF += (float)$it['vProd'];

$resumo = [
    'emit_nome'  => $dados['emit_nome'],
    'emit_cnpj'  => preg_replace('/(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})/', '$1.$2.$3/$4-$5', $dados['emit_cnpj']),
    'dest_nome'  => $dados['dest_nome'],
    'serie'      => $dados['serie'],
    'numero_nf'  => $dados['numero_nf'],
    'tpAmb'      => $dados['tpAmb'],
    'di_tipo'    => 'NF-e Avulsa',
    'di_numero'  => $dados['natOp'],
    'vNF'        => number_format($vNF, 2, '.', ''),
    'nItens'     => count($itens),
    'itens'      => array_map(fn($it) => [
        'ncm'       => $it['ncm'],
        'descricao' => $it['xProd'],
        'quantidade'=> $it['quantidade'],
        'unidade'   => $it['uCom'],
        'cfop'      => $it['cfop'],
        'vTotal'    => $it['vProd'],
        'ii_valor'  => '0.00',
        'ipi_valor' => '0.00',
    ], $itens),
];

file_put_contents($tokenDir . $token . '.json', json_encode([
    'token'     => $token, 'xml' => $xml, 'filename' => $filename,
    'resumo'    => $resumo, 'criado_em' => date('Y-m-d H:i:s'),
    'expira_em' => date('Y-m-d H:i:s', strtotime('+30 days')),
], JSON_UNESCAPED_UNICODE));

$tmpFile = sys_get_temp_dir() . '/' . session_id() . '_nfe.xml';
file_put_contents($tmpFile, $xml);
$_SESSION['xml_file']   = $tmpFile;
$_SESSION['xml_name']   = $filename;
$_SESSION['xml_token']  = $token;
$_SESSION['xml_resumo'] = $resumo;

header('Location: sucesso.php');
exit;
