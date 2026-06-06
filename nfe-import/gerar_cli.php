<?php
/**
 * Gera XML de NF-e de importação a partir de arquivos na pasta documentos/
 * Uso: php gerar_cli.php [--cnpj=CNPJ] [--serie=1] [--numero=1] [--amb=2]
 */
require_once __DIR__ . '/src/DocumentoParser.php';
require_once __DIR__ . '/src/NfeTxtBuilder.php';

$docsDir = realpath(__DIR__ . '/../documentos');
if (!$docsDir) {
    fwrite(STDERR, "Pasta documentos/ não encontrada.\n");
    exit(1);
}

$opts = getopt('', ['cnpj:', 'serie:', 'numero:', 'amb:']);
$serie    = $opts['serie']  ?? '1';
$numero   = $opts['numero'] ?? '1';
$tpAmb    = $opts['amb']    ?? '2';
$cnpjEmit = preg_replace('/\D/', '', $opts['cnpj'] ?? '');

$importadores = json_decode(file_get_contents(__DIR__ . '/data/importadores.json'), true) ?: [];
if (!$cnpjEmit && count($importadores) === 1) {
    $cnpjEmit = array_key_first($importadores);
}
if (!$cnpjEmit || !isset($importadores[$cnpjEmit])) {
    fwrite(STDERR, "Emitente não encontrado. Use --cnpj= ou cadastre em data/importadores.json\n");
    exit(1);
}

$emit = $importadores[$cnpjEmit];
$di   = null;

foreach (scandir($docsDir) as $file) {
    if ($file === '.' || $file === '..') continue;
    $path = $docsDir . DIRECTORY_SEPARATOR . $file;
    if (!is_file($path)) continue;

    try {
        $di = DocumentoParser::parseUploadedFile($path, $file);
        echo "{$di['tipo']} processada: {$file} ({$di['numero']})\n";
        break;
    } catch (Exception $e) {
        fwrite(STDERR, "Erro em {$file}: {$e->getMessage()}\n");
    }
}

if (!$di) {
    fwrite(STDERR, "Nenhum arquivo válido encontrado em documentos/\n");
    fwrite(STDERR, "Coloque DI (.xml) ou DUIMP (.json). PDFs precisam de revisão manual.\n");
    exit(1);
}

$dados = [
    'emit_cnpj'        => $cnpjEmit,
    'emit_ie'          => $emit['ie'] ?? '',
    'emit_nome'        => $emit['nome'] ?? '',
    'emit_fantasia'    => $emit['fantasia'] ?? '',
    'emit_crt'         => $emit['crt'] ?? '3',
    'emit_fone'        => $emit['fone'] ?? '',
    'emit_logradouro'  => $emit['logradouro'] ?? '',
    'emit_numero'      => $emit['numero'] ?? 'S/N',
    'emit_complemento' => $emit['complemento'] ?? '',
    'emit_bairro'      => $emit['bairro'] ?? '',
    'emit_municipio'   => $emit['municipio'] ?? '',
    'emit_uf'          => $emit['uf'] ?? 'SP',
    'emit_cep'         => $emit['cep'] ?? '',
    'emit_cmun'        => $emit['cmun'] ?? '3550308',
    'serie'            => $serie,
    'numero_nf'        => $numero,
    'tpAmb'            => $tpAmb,
    'info_adicional'   => $di['info_adicional'] ?? '',
    'di'               => [
        'tipo'            => $di['tipo'],
        'numero'          => $di['numero'],
        'dataRegistro'    => $di['dataRegistro'],
        'dataDesembaraco' => $di['dataDesembaraco'],
        'localDesembaraco'=> $di['localDesembaraco'],
        'ufDesembaraco'   => $di['ufDesembaraco'],
        'viaTransporte'   => $di['viaTransporte'],
        'vAfrmm'          => $di['vAfrmm'],
        'tpIntermedio'    => $di['tpIntermedio'],
        'cnpjAdquirente'  => $di['cnpjAdquirente'] ?? '',
        'ufTerceiro'      => $di['ufTerceiro'] ?? '',
    ],
    'adicoes'          => $di['adicoes'],
];

$conteudo = (new NfeTxtBuilder())->build($dados);

$saidaDir = $docsDir . DIRECTORY_SEPARATOR . 'saida';
if (!is_dir($saidaDir)) mkdir($saidaDir, 0755, true);

$cnpjShort = substr($cnpjEmit, 0, 8);
$nfe = str_pad((int)$numero, 9, '0', STR_PAD_LEFT);
$seriePad = str_pad((int)$serie, 3, '0', STR_PAD_LEFT);
$filename = "NFe_importacao_{$cnpjShort}_S{$seriePad}_N{$nfe}.TXT";
$outPath = $saidaDir . DIRECTORY_SEPARATOR . $filename;

file_put_contents($outPath, $conteudo);
echo "TXT gerado: {$outPath}\n";
