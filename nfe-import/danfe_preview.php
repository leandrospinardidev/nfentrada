<?php
require_once __DIR__ . '/bootstrap.php';

// Pode receber XML via session (sucesso.php) ou via token
$xml = null;

if (!empty($_GET['token'])) {
    $token = preg_replace('/[^a-f0-9]/', '', $_GET['token']);
    $file  = __DIR__ . '/tmp/tokens/' . $token . '.json';
    if (file_exists($file)) {
        $data = json_decode(file_get_contents($file), true);
        if ($data && strtotime($data['expira_em']) > time()) {
            $xml = $data['xml'];
        }
    }
} elseif (!empty($_SESSION['xml_file']) && file_exists($_SESSION['xml_file'])) {
    $xml = file_get_contents($_SESSION['xml_file']);
}

if (!$xml) {
    die('<p style="font-family:sans-serif;padding:2rem">XML não encontrado. <a href="index.php">Voltar</a></p>');
}

// ─── Parse XML ───────────────────────────────────────────────────────────────
$xml = preg_replace('/xmlns[^=]*="[^"]*"/', '', $xml);
libxml_use_internal_errors(true);
$nfe = simplexml_load_string($xml);
$inf = $nfe->infNFe ?? $nfe;

function g($node, string ...$path): string {
    $cur = $node;
    foreach ($path as $p) {
        if (!isset($cur->$p)) return '';
        $cur = $cur->$p;
    }
    return trim((string)$cur);
}

function m($val): string {
    $f = number_format((float)str_replace(',','.',$val), 2, ',', '.');
    return $f === '0,00' ? '' : $f;
}

function mv($val): string { return number_format((float)str_replace(',','.',$val), 2, ',', '.'); }

// Dados básicos
$ide    = $inf->ide ?? new SimpleXMLElement('<x/>');
$emit   = $inf->emit ?? new SimpleXMLElement('<x/>');
$dest   = $inf->dest ?? new SimpleXMLElement('<x/>');
$total  = $inf->total->ICMSTot ?? new SimpleXMLElement('<x/>');
$transp = $inf->transp ?? new SimpleXMLElement('<x/>');
$infAdic= $inf->infAdic ?? new SimpleXMLElement('<x/>');
$cobr   = $inf->cobr ?? null;
$pag    = $inf->pag ?? null;

// Chave de acesso
preg_match('/Id="NFe(\d{44})"/', $xml, $m);
$chave = $m[1] ?? str_repeat('0', 44);
$chaveFormatada = implode(' ', str_split($chave, 4));

// Protocolo (se houver — NF-e não autorizada não terá)
$protocolo = '';

$nNF   = g($ide, 'nNF');
$serie = g($ide, 'serie');
$tpNF  = g($ide, 'tpNF') === '0' ? '0 - ENTRADA' : '1 - SAÍDA';
$dhEmi = g($ide, 'dhEmi');
$dhSai = g($ide, 'dhSai') ?: $dhEmi;
$natOp = g($ide, 'natOp');
$tpAmb = g($ide, 'tpAmb');
$finNFe= g($ide, 'finNFe');

$emitNome = g($emit, 'xNome');
$emitFant = g($emit, 'xFant');
$emitCnpj = preg_replace('/(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})/', '$1.$2.$3/$4-$5', g($emit, 'CNPJ'));
$emitIE   = g($emit, 'IE');
$emitEnd  = g($emit, 'enderEmit', 'xLgr') . ', ' . g($emit, 'enderEmit', 'nro');
$emitBairro = g($emit, 'enderEmit', 'xBairro');
$emitMun  = g($emit, 'enderEmit', 'xMun') . '-' . g($emit, 'enderEmit', 'UF');
$emitCep  = g($emit, 'enderEmit', 'CEP');
$emitFone = g($emit, 'enderEmit', 'fone') ?: g($emit, 'enderEmit', 'Fone');
$emitCRT  = g($emit, 'CRT');

$destNome = g($dest, 'xNome');
$destDoc  = g($dest, 'CNPJ') ?: g($dest, 'CPF');
$destDocFmt = strlen($destDoc) === 14
    ? preg_replace('/(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})/', '$1.$2.$3/$4-$5', $destDoc)
    : preg_replace('/(\d{3})(\d{3})(\d{3})(\d{2})/', '$1.$2.$3-$4', $destDoc);
$destIE   = g($dest, 'IE');
$destEnd  = g($dest, 'enderDest', 'xLgr') . (g($dest, 'enderDest', 'nro') ? ', ' . g($dest, 'enderDest', 'nro') : '');
$destBairro = g($dest, 'enderDest', 'xBairro');
$destMun  = g($dest, 'enderDest', 'xMun') . '-' . g($dest, 'enderDest', 'UF');
$destCep  = g($dest, 'enderDest', 'CEP');
$destFone = g($dest, 'enderDest', 'fone') ?: '';

// Datas formatadas
function fmtDt(string $dt): string {
    if (preg_match('/(\d{4})-(\d{2})-(\d{2})/', $dt, $m)) return "$m[3]/$m[2]/$m[1]";
    return $dt;
}
function fmtHr(string $dt): string {
    if (preg_match('/T(\d{2}:\d{2}:\d{2})/', $dt, $m)) return $m[1];
    return '';
}

// Itens
$itens = [];
foreach ($inf->det ?? [] as $det) {
    $prod = $det->prod ?? new SimpleXMLElement('<x/>');
    $imp  = $det->imposto ?? new SimpleXMLElement('<x/>');
    $icms = $imp->ICMS ?? new SimpleXMLElement('<x/>');
    // Pega o nó ICMS filho (ICMS00, ICMS40, ICMSSN400, etc.)
    $icmsNode = null;
    foreach ($icms->children() as $child) { $icmsNode = $child; break; }
    $cst = $icmsNode ? (g($icmsNode,'CST') ?: g($icmsNode,'CSOSN')) : '';

    $ipi = $imp->IPI ?? null;
    $ipiNode = null;
    if ($ipi) foreach ($ipi->children() as $child) { if ($child->getName() !== 'cEnq') { $ipiNode = $child; break; } }

    $itens[] = [
        'n'       => (string)($det['nItem'] ?? count($itens)+1),
        'cProd'   => g($prod,'cProd'),
        'xProd'   => g($prod,'xProd'),
        'ncm'     => g($prod,'NCM'),
        'cst'     => $cst,
        'cfop'    => g($prod,'CFOP'),
        'uCom'    => g($prod,'uCom'),
        'qCom'    => g($prod,'qCom'),
        'vUnCom'  => g($prod,'vUnCom'),
        'vProd'   => g($prod,'vProd'),
        'vDesc'   => g($prod,'vDesc'),
        'vFrete'  => g($prod,'vFrete'),
        'bcICMS'  => $icmsNode ? g($icmsNode,'vBC') : '',
        'vICMS'   => $icmsNode ? g($icmsNode,'vICMS') : '',
        'aliqICMS'=> $icmsNode ? g($icmsNode,'pICMS') : '',
        'vIPI'    => $ipiNode ? g($ipiNode,'vIPI') : '',
        'aliqIPI' => $ipiNode ? g($ipiNode,'pIPI') : '',
        'infAd'   => g($det,'infAdProd'),
    ];
}

// Formas de pagamento
$pagamentos = [];
$tpPags = ['01'=>'Dinheiro','02'=>'Cheque','03'=>'Cartão Débito','04'=>'Cartão Crédito',
           '05'=>'Crédito Loja','10'=>'Vale Alim.','15'=>'Boleto','17'=>'PIX','90'=>'Sem Pag.','99'=>'Outros'];
if ($pag) {
    foreach ($pag->detPag ?? [] as $dp) {
        $tp = g($dp,'tPag');
        $pagamentos[] = ($tpPags[$tp] ?? $tp) . ': R$ ' . mv(g($dp,'vPag'));
    }
}

$modFrete = ['0'=>'0-Emitente','1'=>'1-Destinatário','2'=>'2-Terceiros','9'=>'9-Sem Frete'][g($transp,'modFrete')] ?? g($transp,'modFrete');
$transpNome = g($transp, 'transporta', 'xNome');

$infCpl = g($infAdic,'infCpl');
$infFisco = g($infAdic,'infAdFisco');

// Marca d'água
$watermark = $tpAmb === '2' ? 'HOMOLOGAÇÃO — SEM VALOR FISCAL' : 'SEM VALOR FISCAL';
$watermarkColor = $tpAmb === '2' ? '#e53e3e' : '#e53e3e';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>DANFE Prévia — NF-e <?= str_pad($nNF, 9, '0', STR_PAD_LEFT) ?></title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; }
  body { font-family: Arial, sans-serif; font-size: 7.5pt; background: #e8e8e8; }
  .danfe { width: 210mm; min-height: 297mm; margin: 0 auto; background: #fff; padding: 5mm; position: relative; }
  .danfe-inner { border: 1px solid #000; padding: 2mm; position: relative; min-height: 285mm; }

  /* Marca d'água */
  .watermark {
    position: fixed; top: 50%; left: 50%;
    transform: translate(-50%,-50%) rotate(-35deg);
    font-size: 52pt; font-weight: 900; color: <?= $watermarkColor ?>;
    opacity: .12; pointer-events: none; white-space: nowrap; z-index: 9999;
    text-align: center; line-height: 1.2;
  }

  /* Layout */
  .row { display: flex; width: 100%; }
  .cell { border: 1px solid #000; padding: 1mm 1.5mm; }
  .cell + .cell { border-left: none; }
  .label { font-size: 5.5pt; color: #555; display: block; margin-bottom: .5mm; }
  .val { font-size: 7.5pt; font-weight: bold; }
  .val-sm { font-size: 6.5pt; }
  .center { text-align: center; }
  .right { text-align: right; }

  /* Cabeçalho */
  .header { display: flex; border: 1px solid #000; margin-bottom: -1px; }
  .header-emit { flex: 1; padding: 2mm; border-right: 1px solid #000; }
  .header-emit .nome { font-size: 10pt; font-weight: bold; }
  .header-emit .end  { font-size: 6.5pt; margin-top: 1mm; }
  .header-danfe { width: 38mm; padding: 2mm; text-align: center; border-right: 1px solid #000; display: flex; flex-direction: column; justify-content: center; align-items: center; }
  .header-danfe .title { font-size: 8.5pt; font-weight: bold; }
  .header-danfe .subtitle { font-size: 6pt; margin: 1mm 0; }
  .header-danfe .tipo { display: flex; gap: 2mm; font-size: 6pt; margin-top: 2mm; align-items: center; }
  .tipo-box { border: 1px solid #000; padding: 0.5mm 1.5mm; font-size: 6.5pt; }
  .tipo-active { background: #000; color: #fff; }
  .header-chave { width: 70mm; padding: 2mm; display: flex; flex-direction: column; justify-content: center; align-items: center; }
  .chave-title { font-size: 5.5pt; color:#555; margin-bottom: 1mm; }
  .chave-val { font-family: monospace; font-size: 6pt; word-break: break-all; text-align: center; line-height: 1.6; }
  .nf-num { font-size: 9pt; font-weight: bold; margin-bottom: 1mm; }

  /* Sections */
  .section { margin-top: -1px; }
  .section-title-bar { background: #ddd; border: 1px solid #000; padding: .8mm 1.5mm; font-size: 6.5pt; font-weight: bold; margin-bottom: -1px; }

  /* Table de produtos */
  .prod-table { width: 100%; border-collapse: collapse; font-size: 6.5pt; }
  .prod-table th { background: #eee; border: 1px solid #000; padding: .8mm 1mm; text-align: center; font-size: 5.5pt; font-weight: bold; }
  .prod-table td { border: 1px solid #000; padding: .8mm 1mm; vertical-align: top; }
  .prod-table td.right { text-align: right; }
  .prod-table td.center { text-align: center; }

  /* Print */
  @media print {
    body { background: #fff; }
    .danfe { margin: 0; padding: 0; width: 100%; }
    .no-print { display: none !important; }
    .watermark { position: fixed; }
  }

  /* Toolbar */
  .toolbar { background: #1a3c5e; color: #fff; padding: 10px 20px; display: flex; gap: 10px; align-items: center; margin-bottom: 10px; }
  .toolbar a, .toolbar button { color: #fff; text-decoration: none; border: 1px solid rgba(255,255,255,.5); border-radius: 4px; padding: 4px 12px; font-size: 12px; cursor: pointer; background: transparent; }
  .toolbar a:hover, .toolbar button:hover { background: rgba(255,255,255,.2); }
  .toolbar .title { font-weight: bold; font-size: 14px; flex:1; }
  .badge-amb { background: <?= $tpAmb==='2'?'#dc3545':'#28a745' ?>; padding: 3px 10px; border-radius: 20px; font-size: 11px; border: none; }
</style>
</head>
<body>

<div class="toolbar no-print">
  <span class="title"><i>📄</i> DANFE Prévia — NF-e <?= str_pad($nNF,9,'0',STR_PAD_LEFT) ?> Série <?= $serie ?></span>
  <span class="badge-amb"><?= $tpAmb==='2' ? '🟡 HOMOLOGAÇÃO' : '🔴 PRODUÇÃO' ?></span>
  <button onclick="window.print()">🖨 Imprimir / Salvar PDF</button>
  <a href="javascript:history.back()">← Voltar</a>
</div>

<!-- Marca d'água -->
<div class="watermark"><?= nl2br($watermark) ?></div>

<div class="danfe">
<div class="danfe-inner">

  <!-- CABEÇALHO -->
  <div class="header">
    <div class="header-emit">
      <div class="nome"><?= htmlspecialchars($emitNome) ?></div>
      <?php if ($emitFant): ?><div style="font-size:7pt;color:#555"><?= htmlspecialchars($emitFant) ?></div><?php endif; ?>
      <div class="end">
        <?= htmlspecialchars($emitEnd) ?> — <?= htmlspecialchars($emitBairro) ?><br>
        CEP <?= htmlspecialchars($emitCep) ?> — <?= htmlspecialchars($emitMun) ?>
        <?php if ($emitFone): ?> — Fone: <?= htmlspecialchars($emitFone) ?><?php endif; ?>
      </div>
    </div>
    <div class="header-danfe">
      <div class="title">DANFE</div>
      <div class="subtitle">Documento Auxiliar da<br>Nota Fiscal Eletrônica</div>
      <div class="tipo">
        <span class="tipo-box <?= $tpNF[0]==='0'?'tipo-active':'' ?>">0 - ENTRADA</span>
        <span class="tipo-box <?= $tpNF[0]==='1'?'tipo-active':'' ?>">1 - SAÍDA</span>
      </div>
      <div style="margin-top:2mm;font-size:7pt;font-weight:bold">Nº. <?= number_format((int)$nNF,0,'.','.') ?></div>
      <div style="font-size:6.5pt">Série <?= $serie ?></div>
    </div>
    <div class="header-chave">
      <div class="chave-title">CHAVE DE ACESSO</div>
      <div class="chave-val"><?= $chaveFormatada ?></div>
      <div style="font-size:5.5pt;color:#555;margin-top:1mm">Consulta em www.nfe.fazenda.gov.br/portal</div>
      <?php if ($protocolo): ?>
      <div style="font-size:5.5pt;margin-top:1mm"><b>Protocolo:</b> <?= $protocolo ?></div>
      <?php else: ?>
      <div style="font-size:5.5pt;color:#e53e3e;margin-top:1mm;font-weight:bold">NF-e SEM PROTOCOLO DE AUTORIZAÇÃO</div>
      <?php endif; ?>
    </div>
  </div>

  <!-- NATUREZA DA OPERAÇÃO / IE / CNPJ -->
  <div class="row section">
    <div class="cell" style="flex:2">
      <span class="label">NATUREZA DA OPERAÇÃO</span>
      <span class="val"><?= htmlspecialchars($natOp) ?></span>
    </div>
    <div class="cell" style="flex:1">
      <span class="label">PROTOCOLO DE AUTORIZAÇÃO DE USO</span>
      <span class="val val-sm"><?= $protocolo ?: 'NÃO AUTORIZADA' ?></span>
    </div>
  </div>
  <div class="row">
    <div class="cell" style="flex:1">
      <span class="label">INSCRIÇÃO ESTADUAL</span>
      <span class="val"><?= htmlspecialchars($emitIE) ?></span>
    </div>
    <div class="cell" style="flex:1">
      <span class="label">INSCRIÇÃO ESTADUAL DO SUBST. TRIB.</span>
      <span class="val"></span>
    </div>
    <div class="cell" style="flex:1">
      <span class="label">CNPJ/CPF</span>
      <span class="val"><?= htmlspecialchars($emitCnpj) ?></span>
    </div>
  </div>

  <!-- DESTINATÁRIO -->
  <div class="section-title-bar" style="margin-top:2mm">DESTINATÁRIO / REMETENTE</div>
  <div class="row">
    <div class="cell" style="flex:3">
      <span class="label">NOME / RAZÃO SOCIAL</span>
      <span class="val"><?= htmlspecialchars($destNome) ?></span>
    </div>
    <div class="cell" style="flex:1.2">
      <span class="label">CNPJ / CPF</span>
      <span class="val"><?= htmlspecialchars($destDocFmt) ?></span>
    </div>
    <div class="cell" style="flex:.8">
      <span class="label">DATA DA EMISSÃO</span>
      <span class="val"><?= fmtDt($dhEmi) ?></span>
    </div>
  </div>
  <div class="row">
    <div class="cell" style="flex:2">
      <span class="label">ENDEREÇO</span>
      <span class="val"><?= htmlspecialchars($destEnd) ?></span>
    </div>
    <div class="cell" style="flex:1">
      <span class="label">BAIRRO / DISTRITO</span>
      <span class="val"><?= htmlspecialchars($destBairro) ?></span>
    </div>
    <div class="cell" style="flex:.7">
      <span class="label">CEP</span>
      <span class="val"><?= htmlspecialchars($destCep) ?></span>
    </div>
    <div class="cell" style="flex:.8">
      <span class="label">DATA DA SAÍDA</span>
      <span class="val"><?= fmtDt($dhSai) ?></span>
    </div>
  </div>
  <div class="row">
    <div class="cell" style="flex:2">
      <span class="label">MUNICÍPIO</span>
      <span class="val"><?= htmlspecialchars($destMun) ?></span>
    </div>
    <div class="cell" style="flex:.7">
      <span class="label">UF</span>
      <span class="val"><?= htmlspecialchars(g($dest,'enderDest','UF')) ?></span>
    </div>
    <div class="cell" style="flex:.7">
      <span class="label">FONE / FAX</span>
      <span class="val"><?= htmlspecialchars($destFone) ?></span>
    </div>
    <div class="cell" style="flex:1">
      <span class="label">INSCRIÇÃO ESTADUAL</span>
      <span class="val"><?= htmlspecialchars($destIE) ?></span>
    </div>
    <div class="cell" style="flex:.8">
      <span class="label">HORA DA SAÍDA</span>
      <span class="val"><?= fmtHr($dhSai) ?></span>
    </div>
  </div>

  <!-- CÁLCULO DO IMPOSTO -->
  <div class="section-title-bar" style="margin-top:2mm">CÁLCULO DO IMPOSTO</div>
  <div class="row">
    <div class="cell right" style="flex:1"><span class="label">BASE DE CÁLCULO DO ICMS</span><span class="val"><?= mv(g($total,'vBC')) ?></span></div>
    <div class="cell right" style="flex:1"><span class="label">VALOR DO ICMS</span><span class="val"><?= mv(g($total,'vICMS')) ?></span></div>
    <div class="cell right" style="flex:1"><span class="label">BASE DE CÁLC. ICMS S.T.</span><span class="val"><?= mv(g($total,'vBCST')) ?></span></div>
    <div class="cell right" style="flex:1"><span class="label">VALOR DO ICMS SUBST.</span><span class="val"><?= mv(g($total,'vST')) ?></span></div>
    <div class="cell right" style="flex:1"><span class="label">VALOR IMP. IMPORTAÇÃO</span><span class="val"><?= mv(g($total,'vII')) ?></span></div>
    <div class="cell right" style="flex:1"><span class="label">VALOR TOTAL DOS PRODUTOS</span><span class="val"><?= mv(g($total,'vProd')) ?></span></div>
  </div>
  <div class="row">
    <div class="cell right" style="flex:1"><span class="label">VALOR DO FRETE</span><span class="val"><?= mv(g($total,'vFrete')) ?></span></div>
    <div class="cell right" style="flex:1"><span class="label">VALOR DO SEGURO</span><span class="val"><?= mv(g($total,'vSeg')) ?></span></div>
    <div class="cell right" style="flex:1"><span class="label">DESCONTO</span><span class="val"><?= mv(g($total,'vDesc')) ?></span></div>
    <div class="cell right" style="flex:1"><span class="label">OUTRAS DESPESAS</span><span class="val"><?= mv(g($total,'vOutro')) ?></span></div>
    <div class="cell right" style="flex:1"><span class="label">VALOR TOTAL DO IPI</span><span class="val"><?= mv(g($total,'vIPI')) ?></span></div>
    <div class="cell right" style="flex:1; background:#f5f5f5"><span class="label">VALOR TOTAL DA NOTA</span><span class="val" style="font-size:9pt"><?= mv(g($total,'vNF')) ?></span></div>
  </div>

  <!-- TRANSPORTADOR -->
  <div class="section-title-bar" style="margin-top:2mm">TRANSPORTADOR / VOLUMES TRANSPORTADOS</div>
  <div class="row">
    <div class="cell" style="flex:2"><span class="label">NOME / RAZÃO SOCIAL</span><span class="val"><?= htmlspecialchars($transpNome) ?></span></div>
    <div class="cell" style="flex:1.2"><span class="label">FRETE POR CONTA</span><span class="val"><?= htmlspecialchars($modFrete) ?></span></div>
    <div class="cell" style="flex:.8"><span class="label">CÓDIGO ANTT</span><span class="val"></span></div>
    <div class="cell" style="flex:.8"><span class="label">PLACA</span><span class="val"></span></div>
    <div class="cell" style="flex:.4"><span class="label">UF</span><span class="val"></span></div>
  </div>
  <div class="row">
    <div class="cell" style="flex:1"><span class="label">QUANTIDADE</span><span class="val"></span></div>
    <div class="cell" style="flex:1"><span class="label">ESPÉCIE</span><span class="val"></span></div>
    <div class="cell" style="flex:1"><span class="label">MARCA</span><span class="val"></span></div>
    <div class="cell" style="flex:1"><span class="label">NUMERAÇÃO</span><span class="val"></span></div>
    <div class="cell right" style="flex:1"><span class="label">PESO BRUTO</span><span class="val"></span></div>
    <div class="cell right" style="flex:1"><span class="label">PESO LÍQUIDO</span><span class="val"></span></div>
  </div>

  <!-- DADOS DOS PRODUTOS -->
  <div class="section-title-bar" style="margin-top:2mm">DADOS DOS PRODUTOS / SERVIÇOS</div>
  <table class="prod-table">
    <thead>
      <tr>
        <th style="width:5%">CÓD.</th>
        <th style="width:28%">DESCRIÇÃO DO PRODUTO / SERVIÇO</th>
        <th style="width:7%">NCM/SH</th>
        <th style="width:5%">O/CST</th>
        <th style="width:5%">CFOP</th>
        <th style="width:4%">UN</th>
        <th style="width:5%">QUANT</th>
        <th style="width:7%">VALOR UNIT.</th>
        <th style="width:7%">VALOR TOTAL</th>
        <th style="width:7%">B. CALC. ICMS</th>
        <th style="width:6%">VL. ICMS</th>
        <th style="width:5%">VL. IPI</th>
        <th style="width:4%">ALÍQ. ICMS</th>
        <th style="width:4%">ALÍQ. IPI</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($itens as $it): ?>
      <tr>
        <td><?= htmlspecialchars($it['cProd']) ?></td>
        <td><?= htmlspecialchars($it['xProd']) ?>
          <?php if ($it['infAd']): ?><br><span style="font-size:5.5pt;color:#555"><?= htmlspecialchars($it['infAd']) ?></span><?php endif; ?>
        </td>
        <td class="center"><?= htmlspecialchars($it['ncm']) ?></td>
        <td class="center"><?= htmlspecialchars($it['cst']) ?></td>
        <td class="center"><?= htmlspecialchars($it['cfop']) ?></td>
        <td class="center"><?= htmlspecialchars($it['uCom']) ?></td>
        <td class="right"><?= number_format((float)$it['qCom'],4,',','.') ?></td>
        <td class="right"><?= number_format((float)$it['vUnCom'],2,',','.') ?></td>
        <td class="right"><?= number_format((float)$it['vProd'],2,',','.') ?></td>
        <td class="right"><?= $it['bcICMS'] ? number_format((float)$it['bcICMS'],2,',','.') : '' ?></td>
        <td class="right"><?= $it['vICMS'] ? number_format((float)$it['vICMS'],2,',','.') : '' ?></td>
        <td class="right"><?= $it['vIPI'] ? number_format((float)$it['vIPI'],2,',','.') : '' ?></td>
        <td class="right"><?= $it['aliqICMS'] ? number_format((float)$it['aliqICMS'],2,',','.') : '' ?></td>
        <td class="right"><?= $it['aliqIPI'] ? number_format((float)$it['aliqIPI'],2,',','.') : '' ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <!-- DADOS ADICIONAIS -->
  <div class="section-title-bar" style="margin-top:2mm">DADOS ADICIONAIS</div>
  <div class="row">
    <div class="cell" style="flex:2; min-height:15mm">
      <span class="label">INFORMAÇÕES COMPLEMENTARES</span>
      <span class="val-sm"><?= nl2br(htmlspecialchars($infCpl)) ?></span>
    </div>
    <div class="cell" style="flex:1; min-height:15mm">
      <span class="label">RESERVADO AO FISCO</span>
      <span class="val-sm"><?= nl2br(htmlspecialchars($infFisco)) ?></span>
    </div>
  </div>

  <?php if ($pagamentos): ?>
  <div class="row" style="margin-top:-1px">
    <div class="cell" style="flex:1">
      <span class="label">FORMAS DE PAGAMENTO</span>
      <span class="val-sm"><?= implode(' | ', $pagamentos) ?></span>
    </div>
  </div>
  <?php endif; ?>

  <!-- Rodapé -->
  <div style="margin-top:3mm;font-size:5.5pt;color:#777;text-align:center;border-top:1px dashed #ccc;padding-top:2mm">
    <?= $watermark ?> — Esta é uma prévia da NF-e. O documento só tem validade fiscal após assinatura digital e autorização pela SEFAZ.
  </div>

</div><!-- danfe-inner -->
</div><!-- danfe -->

</body>
</html>
