<?php
require_once __DIR__ . '/bootstrap.php';

// ─── Dados de demonstração (sua nota real como exemplo) ───────────────────────
$demo = [
    // Emitente
    'emit_cnpj'        => '41.073.645/0001-31',
    'emit_ie'          => '387334089112',
    'emit_crt'         => '3',
    'emit_nome'        => 'OMRAK CNC MAQUINAS INDUSTRIAIS LTDA',
    'emit_fantasia'    => 'OMRAK CNC',
    'emit_logradouro'  => 'RUA BENEVENUTO VIEIRA',
    'emit_numero'      => '126',
    'emit_complemento' => '',
    'emit_bairro'      => 'RANCHO GRANDE',
    'emit_municipio'   => 'ITU',
    'emit_uf'          => 'SP',
    'emit_cep'         => '13306141',
    'emit_cmun'        => '3523909',
    'emit_fone'        => '11954696605',
    // NF-e config
    'serie'            => '1',
    'numero_nf'        => '1115',
    'natOp'            => 'VENDA DE PRODUCAO DO ESTABELECIMENTO, EFETUADA FORA DO ESTABELECIMENTO',
    'tpNF'             => '1',
    'tpAmb'            => '2',
    'finNFe'           => '1',
    'indFinal'         => '1',
    'indPres'          => '1',
    'modFrete'         => '9',
    'tPag'             => '01',
    'info_adicional'   => '',
];

// Usa sessão se disponível, senão usa demo
$emit = $_SESSION['emit'] ?? $demo;
// Garante que campos do demo existam se sessão estiver incompleta
foreach ($demo as $k => $v) {
    if (empty($emit[$k])) $emit[$k] = $v;
}

// Destinatário demo
$destDemo = [
    'dest_doc'        => '118.822.094-27',
    'dest_nome'       => 'JOÃO PEDRO MARQUES DA SILVA',
    'dest_ie'         => '',
    'dest_indIE'      => '9',
    'dest_email'      => '',
    'dest_logradouro' => 'AVENIDA GALBA NOVAES DE CASTRO',
    'dest_numero'     => '004',
    'dest_bairro'     => 'PETROPOLIS',
    'dest_municipio'  => 'MACEIO',
    'dest_uf'         => 'AL',
    'dest_cep'        => '57062590',
    'dest_cmun'       => '2704302',
];

// Item demo
$itemDemo = [
    'cProd'        => 'fonte 150w mygj 1447',
    'xProd'        => 'FONTE 150W MYGJ 1447',
    'ncm'          => '84561119',
    'cfop'         => '6102',
    'uCom'         => 'kg',
    'quantidade'   => '1',
    'vUnCom'       => '1500.00',
    'vProd'        => '1500.00',
    'vDesc'        => '0.00',
    'orig'         => '0',
    'icms_cst'     => '090',
    'csosn'        => '400',
    'icms_base'    => '1500.00',
    'icms_aliq'    => '7.00',
    'icms_valor'   => '105.00',
    'pis_cst'      => '01',
    'pis_base'     => '1500.00',
    'pis_aliq'     => '0.65',
    'pis_valor'    => '9.75',
    'cofins_cst'   => '01',
    'cofins_base'  => '1500.00',
    'cofins_aliq'  => '3.00',
    'cofins_valor' => '45.00',
    'vIOF'         => '0.00',
    'vFrete'       => '0.00',
    'vSeg'         => '0.00',
    'vOutro'       => '0.00',
];

// Pré-preenche destinatário vindo do cadastro de clientes (tem prioridade sobre demo)
$destPre = $destDemo; // começa com demo
if (!empty($_GET['dest_doc'])) {
    $destPre = [
        'dest_doc'        => htmlspecialchars($_GET['dest_doc']        ?? ''),
        'dest_nome'       => htmlspecialchars($_GET['dest_nome']       ?? ''),
        'dest_ie'         => htmlspecialchars($_GET['dest_ie']         ?? ''),
        'dest_indIE'      => htmlspecialchars($_GET['dest_indIE']      ?? '9'),
        'dest_email'      => htmlspecialchars($_GET['dest_email']      ?? ''),
        'dest_logradouro' => htmlspecialchars($_GET['dest_logradouro'] ?? ''),
        'dest_numero'     => htmlspecialchars($_GET['dest_numero']     ?? ''),
        'dest_bairro'     => htmlspecialchars($_GET['dest_bairro']     ?? ''),
        'dest_municipio'  => htmlspecialchars($_GET['dest_municipio']  ?? ''),
        'dest_uf'         => htmlspecialchars($_GET['dest_uf']         ?? 'SP'),
        'dest_cep'        => htmlspecialchars($_GET['dest_cep']        ?? ''),
        'dest_cmun'       => htmlspecialchars($_GET['dest_cmun']       ?? ''),
    ];
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<?php $pageTitle = 'Navagio Comex System — Nota Avulsa'; include __DIR__ . '/partials/head.php'; ?>
</head>
<body class="theme-aduaneiro">

<?php include __DIR__ . '/partials/navbar.php'; ?>

<!-- Modal seletor de produtos -->
<div class="modal fade" id="modalProdutos" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header" style="background:var(--brand);color:var(--surface)">
        <h5 class="modal-title"><i class="bi bi-box-seam me-2"></i>Selecionar Produto do Catálogo</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-3">
        <input type="search" class="form-control mb-3" id="modalBusca" placeholder="Buscar por descrição, código ou NCM..." oninput="filtrarModal()">
        <div id="modalLista" style="max-height:420px;overflow-y:auto"></div>
      </div>
    </div>
  </div>
</div>

<div class="container pb-5">
  <div class="d-flex align-items-center gap-2 mb-3">
    <span class="badge bg-secondary fs-6"><i class="bi bi-file-earmark-plus me-1"></i>NF-e Avulsa</span>
    <span class="text-muted small">Gere o XML de qualquer nota fiscal para emissão no seu emissor da SEFAZ</span>
  </div>
  <div class="alert alert-info alert-dismissible fade show py-2 mb-4" role="alert">
    <i class="bi bi-lightbulb me-2"></i><strong>Modo demonstração:</strong> formulário pré-preenchido com sua nota de exemplo (NF-e <?= str_pad($emit['numero_nf']??'1',9,'0',STR_PAD_LEFT) ?> série <?= $emit['serie']??'1' ?>). Altere os campos conforme necessário.
    <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
  </div>

  <form method="POST" action="gerar_avulsa.php" id="frmAvulsa">
  <div class="row g-4">

    <!-- COLUNA ESQUERDA -->
    <div class="col-lg-8">

      <!-- EMITENTE -->
      <div class="card mb-4">
        <div class="card-header py-3"><i class="bi bi-building me-2"></i>Emitente</div>
        <div class="card-body p-4">
          <div class="row g-3">
            <div class="col-md-5">
              <label class="form-label">CNPJ *</label>
              <div class="input-group">
                <input type="text" class="form-control" name="emit_cnpj" id="emit_cnpj" placeholder="00.000.000/0000-00"
                  value="<?= htmlspecialchars($emit['emit_cnpj'] ?? '') ?>" required maxlength="18">
                <span class="input-group-text px-2" id="emitSpinner" style="display:none"><span class="spinner-border spinner-border-sm"></span></span>
                <span class="input-group-text px-2 text-success" id="emitOk" style="display:none"><i class="bi bi-check-circle-fill"></i></span>
              </div>
            </div>
            <div class="col-md-4">
              <label class="form-label">IE *</label>
              <input type="text" class="form-control" name="emit_ie" id="emit_ie" value="<?= htmlspecialchars($emit['emit_ie'] ?? '') ?>" required>
            </div>
            <div class="col-md-3">
              <label class="form-label">CRT *</label>
              <select class="form-select" name="emit_crt" id="emit_crt">
                <option value="1" <?= ($emit['emit_crt']??'3')==='1'?'selected':'' ?>>1 - Simples</option>
                <option value="2" <?= ($emit['emit_crt']??'3')==='2'?'selected':'' ?>>2 - Simples Exc.</option>
                <option value="3" <?= ($emit['emit_crt']??'3')==='3'?'selected':'' ?>>3 - Normal</option>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label">Razão Social *</label>
              <input type="text" class="form-control" name="emit_nome" id="emit_nome" value="<?= htmlspecialchars($emit['emit_nome'] ?? '') ?>" required>
            </div>
            <div class="col-md-5"><label class="form-label">Nome Fantasia</label><input type="text" class="form-control" name="emit_fantasia" id="emit_fantasia" value="<?= htmlspecialchars($emit['emit_fantasia'] ?? '') ?>"></div>
            <div class="col-md-4"><label class="form-label">Logradouro</label><input type="text" class="form-control" name="emit_logradouro" id="emit_logradouro" value="<?= htmlspecialchars($emit['emit_logradouro'] ?? '') ?>"></div>
            <div class="col-md-3"><label class="form-label">Número</label><input type="text" class="form-control" name="emit_numero" id="emit_numero" value="<?= htmlspecialchars($emit['emit_numero'] ?? '') ?>"></div>
            <div class="col-md-4"><label class="form-label">Bairro</label><input type="text" class="form-control" name="emit_bairro" id="emit_bairro" value="<?= htmlspecialchars($emit['emit_bairro'] ?? '') ?>"></div>
            <div class="col-md-4"><label class="form-label">Município *</label><input type="text" class="form-control" name="emit_municipio" id="emit_municipio" value="<?= htmlspecialchars($emit['emit_municipio'] ?? '') ?>" required></div>
            <div class="col-md-2"><label class="form-label">UF *</label>
              <select class="form-select" name="emit_uf" id="emit_uf" required>
                <?php foreach(['AC','AL','AP','AM','BA','CE','DF','ES','GO','MA','MT','MS','MG','PA','PB','PR','PE','PI','RJ','RN','RS','RO','RR','SC','SP','SE','TO'] as $uf): ?>
                <option value="<?=$uf?>" <?= ($emit['emit_uf']??'SP')===$uf?'selected':'' ?>><?=$uf?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-2"><label class="form-label">CEP</label><input type="text" class="form-control" name="emit_cep" id="emit_cep" value="<?= htmlspecialchars($emit['emit_cep'] ?? '') ?>"></div>
            <div class="col-md-3"><label class="form-label">Cód. IBGE *</label><input type="text" class="form-control" name="emit_cmun" id="emit_cmun" value="<?= htmlspecialchars($emit['emit_cmun'] ?? '') ?>" required maxlength="7"></div>
            <div class="col-md-3"><label class="form-label">Telefone</label><input type="text" class="form-control" name="emit_fone" id="emit_fone" value="<?= htmlspecialchars($emit['emit_fone'] ?? '') ?>"></div>
            <input type="hidden" name="emit_complemento" id="emit_complemento" value="<?= htmlspecialchars($emit['emit_complemento'] ?? '') ?>">
          </div>
        </div>
      </div>

      <!-- DESTINATÁRIO -->
      <div class="card mb-4">
        <div class="card-header-dest card-header py-3"><i class="bi bi-person me-2"></i>Destinatário</div>
        <div class="card-body p-4">
          <div class="row g-3">
            <div class="col-md-5">
              <label class="form-label">CPF ou CNPJ *</label>
              <div class="input-group">
                <input type="text" class="form-control" name="dest_doc" id="dest_doc" placeholder="CPF ou CNPJ" required maxlength="18" value="<?= $destPre['dest_doc'] ?? '' ?>">
                <span class="input-group-text px-2" id="destSpinner" style="display:none"><span class="spinner-border spinner-border-sm"></span></span>
                <span class="input-group-text px-2 text-success" id="destOk" style="display:none"><i class="bi bi-check-circle-fill"></i></span>
              </div>
              <div id="destMsg" class="form-text text-muted" style="display:none"></div>
            </div>
            <div class="col-md-4">
              <label class="form-label">Situação IE</label>
              <select class="form-select" name="dest_indIE" id="dest_indIE">
                <option value="9">9 - Não Contribuinte</option>
                <option value="1">1 - Contribuinte (CNPJ)</option>
                <option value="2">2 - Isento</option>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label">IE (se contribuinte)</label>
              <input type="text" class="form-control" name="dest_ie" id="dest_ie" value="<?= $destPre['dest_ie'] ?? '' ?>">
            </div>
            <div class="col-12">
              <label class="form-label">Nome / Razão Social *</label>
              <input type="text" class="form-control" name="dest_nome" id="dest_nome" required maxlength="60" value="<?= $destPre['dest_nome'] ?? '' ?>">
            </div>
            <div class="col-md-5"><label class="form-label">E-mail</label><input type="email" class="form-control" name="dest_email" id="dest_email" value="<?= $destPre['dest_email'] ?? '' ?>"></div>
            <div class="col-md-4"><label class="form-label">Logradouro</label><input type="text" class="form-control" name="dest_logradouro" id="dest_logradouro" value="<?= $destPre['dest_logradouro'] ?? '' ?>"></div>
            <div class="col-md-3"><label class="form-label">Número</label><input type="text" class="form-control" name="dest_numero" id="dest_numero" value="<?= $destPre['dest_numero'] ?? '' ?>"></div>
            <div class="col-md-3"><label class="form-label">Bairro</label><input type="text" class="form-control" name="dest_bairro" id="dest_bairro" value="<?= $destPre['dest_bairro'] ?? '' ?>"></div>
            <div class="col-md-4"><label class="form-label">Município</label><input type="text" class="form-control" name="dest_municipio" id="dest_municipio" value="<?= $destPre['dest_municipio'] ?? '' ?>"></div>
            <div class="col-md-2">
              <label class="form-label">UF</label>
              <select class="form-select" name="dest_uf" id="dest_uf">
                <?php foreach(['AC','AL','AP','AM','BA','CE','DF','ES','GO','MA','MT','MS','MG','PA','PB','PR','PE','PI','RJ','RN','RS','RO','RR','SC','SP','SE','TO'] as $uf): ?>
                <option value="<?=$uf?>" <?= $uf==='SP'?'selected':'' ?>><?=$uf?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-3"><label class="form-label">CEP</label><input type="text" class="form-control" name="dest_cep" id="dest_cep" value="<?= $destPre['dest_cep'] ?? '' ?>"></div>
            <div class="col-md-3"><label class="form-label">Cód. IBGE</label><input type="text" class="form-control" name="dest_cmun" id="dest_cmun" maxlength="7" value="<?= $destPre['dest_cmun'] ?? '' ?>"></div>
          </div>
        </div>
      </div>

      <!-- ITENS -->
      <div class="card">
        <div class="card-header-item card-header py-3 d-flex justify-content-between align-items-center">
          <span><i class="bi bi-list-ul me-2"></i>Itens</span>
          <button type="button" class="btn btn-sm btn-light" onclick="addItem()"><i class="bi bi-plus-circle me-1"></i>Adicionar</button>
        </div>
        <div class="card-body p-4">
          <div id="itensContainer"></div>
        </div>
      </div>

    </div>

    <!-- COLUNA DIREITA -->
    <div class="col-lg-4">

      <!-- Config NF-e -->
      <div class="card mb-4">
        <div class="card-header py-3"><i class="bi bi-gear me-2"></i>Configuração</div>
        <div class="card-body p-3">
          <div class="row g-2">
            <div class="col-6">
              <label class="form-label">Série *</label>
              <input type="number" class="form-control form-control-sm" name="serie" value="<?= htmlspecialchars($emit['serie'] ?? '1') ?>" min="1" max="999" required>
            </div>
            <div class="col-6">
              <label class="form-label">Número *</label>
              <input type="number" class="form-control form-control-sm" name="numero_nf" value="<?= htmlspecialchars($emit['numero_nf'] ?? '1') ?>" min="1" required>
            </div>
            <div class="col-12">
              <label class="form-label">Natureza da Operação *</label>
              <input type="text" class="form-control form-control-sm" name="natOp" value="<?= htmlspecialchars($emit['natOp'] ?? 'VENDA DE MERCADORIA') ?>" required>
            </div>
            <div class="col-6">
              <label class="form-label">Tipo NF</label>
              <select class="form-select form-select-sm" name="tpNF">
                <option value="1" <?= ($emit['tpNF']??'1')==='1'?'selected':'' ?>>1 - Saída</option>
                <option value="0" <?= ($emit['tpNF']??'1')==='0'?'selected':'' ?>>0 - Entrada</option>
              </select>
            </div>
            <div class="col-6">
              <label class="form-label">Cons. Final</label>
              <select class="form-select form-select-sm" name="indFinal">
                <option value="1">1 - Sim</option>
                <option value="0">0 - Não</option>
              </select>
            </div>
            <div class="col-6">
              <label class="form-label">Presença</label>
              <select class="form-select form-select-sm" name="indPres">
                <option value="1">1 - Presencial</option>
                <option value="2">2 - Internet</option>
                <option value="3">3 - Teleatend.</option>
                <option value="4">4 - Entrega dom.</option>
                <option value="9">9 - Outros</option>
              </select>
            </div>
            <div class="col-6">
              <label class="form-label">Frete</label>
              <select class="form-select form-select-sm" name="modFrete">
                <option value="9">9 - Sem frete</option>
                <option value="0">0 - Emitente</option>
                <option value="1">1 - Destinatário</option>
                <option value="2">2 - Terceiros</option>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label">Forma de Pagamento</label>
              <select class="form-select form-select-sm" name="tPag">
                <option value="01">01 - Dinheiro</option>
                <option value="02">02 - Cheque</option>
                <option value="03">03 - Cartão Débito</option>
                <option value="04">04 - Cartão Crédito</option>
                <option value="05">05 - Crédito Loja</option>
                <option value="10">10 - Vale Alimentação</option>
                <option value="15">15 - Boleto</option>
                <option value="17">17 - PIX</option>
                <option value="90">90 - Sem Pagamento</option>
                <option value="99">99 - Outros</option>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label">Finalidade</label>
              <select class="form-select form-select-sm" name="finNFe">
                <option value="1">1 - Normal</option>
                <option value="2">2 - Complementar</option>
                <option value="3">3 - Ajuste</option>
                <option value="4">4 - Devolução</option>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label">Ambiente</label>
              <select class="form-select form-select-sm" name="tpAmb">
                <option value="2" <?= ($emit['tpAmb']??'2')==='2'?'selected':'' ?>>2 - Homologação</option>
                <option value="1" <?= ($emit['tpAmb']??'2')==='1'?'selected':'' ?>>1 - Produção</option>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label">Inf. Adicionais</label>
              <textarea class="form-control form-control-sm" name="info_adicional" rows="2"></textarea>
            </div>
          </div>
        </div>
      </div>

      <!-- Totais -->
      <div class="card mb-4">
        <div class="card-header py-3"><i class="bi bi-calculator me-2"></i>Totais</div>
        <div class="card-body p-3">
          <div class="totais-box">
            <div class="total-line"><span>Produtos</span><span id="t_vProd">R$ 0,00</span></div>
            <div class="total-line"><span>Desconto</span><span id="t_vDesc">R$ 0,00</span></div>
            <div class="total-line"><span>Frete</span><span id="t_vFrete">R$ 0,00</span></div>
            <div class="total-line"><span>ICMS</span><span id="t_vICMS">R$ 0,00</span></div>
            <div class="total-line"><span>PIS</span><span id="t_vPIS">R$ 0,00</span></div>
            <div class="total-line"><span>COFINS</span><span id="t_vCOFINS">R$ 0,00</span></div>
            <div class="total-line grand"><span>Total NF-e</span><span id="t_vNF">R$ 0,00</span></div>
          </div>
        </div>
      </div>

      <button type="submit" class="btn btn-success btn-lg w-100">
        <i class="bi bi-download me-2"></i>Gerar XML da NF-e
      </button>
    </div>

  </div>
  </form>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>

<!-- Template de item -->
<template id="tplItem">
<div class="item-card" data-idx="__I__">
  <span class="item-num">Item __N__</span>
  <button type="button" class="btn btn-sm btn-outline-danger position-absolute top-0 end-0 mt-2 me-2" onclick="this.closest('.item-card').remove();recalc()"><i class="bi bi-trash"></i></button>
  <div class="row g-2 mt-2 mb-2">
    <div class="col-12 mb-1">
      <button type="button" class="btn btn-sm btn-outline-primary" onclick="abrirCatalogo('__I__')">
        <i class="bi bi-box-seam me-1"></i>Selecionar do Catálogo
      </button>
    </div>
    <div class="col-md-3"><label class="form-label">Cód. Produto</label><input type="text" class="form-control form-control-sm" name="itens[__I__][cProd]" placeholder="0001"></div>
    <div class="col-md-5"><label class="form-label">Descrição *</label><input type="text" class="form-control form-control-sm" name="itens[__I__][xProd]" required></div>
    <div class="col-md-2"><label class="form-label">NCM *</label><input type="text" class="form-control form-control-sm" name="itens[__I__][ncm]" maxlength="8" required></div>
    <div class="col-md-4"><label class="form-label">CFOP *</label>
    <select class="form-select form-select-sm" name="itens[__I__][cfop]" required>
      <?php
      $cfops = [
        "SAÍDA — Intraestadual (5.xxx)" => [
          "5101"=>"5.101 — Venda de produção do estabelecimento",
          "5102"=>"5.102 — Venda de mercadoria adquirida de terceiros",
          "5103"=>"5.103 — Venda de produção, fora do estabelecimento",
          "5104"=>"5.104 — Venda de mercadoria adquirida, fora do estabelecimento",
          "5109"=>"5.109 — Venda de energia elétrica",
          "5110"=>"5.110 — Venda de energia a não contribuinte",
          "5111"=>"5.111 — Venda de energia a contribuinte",
          "5113"=>"5.113 — Venda de material de embalagem",
          "5114"=>"5.114 — Venda de material de embalagem adquirida de terceiros",
          "5115"=>"5.115 — Venda de produção de estabelecimento de produtor rural",
          "5116"=>"5.116 — Venda de ativo imobilizado",
          "5117"=>"5.117 — Venda de material de uso ou consumo",
          "5118"=>"5.118 — Venda de produção do estabelecimento, consignação",
          "5119"=>"5.119 — Venda de mercadoria adquirida em consignação",
          "5120"=>"5.120 — Devolução de compra para industrialização",
          "5122"=>"5.122 — Venda de produção do estabelecimento remetida anteriormente",
          "5123"=>"5.123 — Venda de mercadoria adquirida, consignação mercantil",
          "5124"=>"5.124 — Industrialização efetuada pelo próprio estabelecimento",
          "5125"=>"5.125 — Industrialização efetuada em outro estabelecimento",
          "5150"=>"5.150 — Transferência de bem de ativo imobilizado",
          "5151"=>"5.151 — Transferência de produção do estabelecimento",
          "5152"=>"5.152 — Transferência de mercadoria adquirida de terceiros",
          "5153"=>"5.153 — Transferência de energia elétrica",
          "5154"=>"5.154 — Transferência para venda fora do estabelecimento",
          "5155"=>"5.155 — Transferência de produção de estabelecimento de produtor rural",
          "5201"=>"5.201 — Devolução de compra para industrialização",
          "5202"=>"5.202 — Devolução de compra para comercialização",
          "5205"=>"5.205 — Anulação de valor relativo a aquisição de serviço de comunicação",
          "5206"=>"5.206 — Anulação de valor relativo a aquisição de serviço de transporte",
          "5207"=>"5.207 — Anulação de valor relativo à compra de energia elétrica",
          "5208"=>"5.208 — Devolução de mercadoria recebida em transferência",
          "5209"=>"5.209 — Devolução de compra para utilização na prestação de serviço",
          "5210"=>"5.210 — Devolução de compra para utilização em produção rural",
          "5250"=>"5.250 — Venda de energia elétrica para distribuidora",
          "5251"=>"5.251 — Venda de energia elétrica para estabelecimento industrial",
          "5252"=>"5.252 — Venda de energia elétrica para estabelecimento comercial",
          "5253"=>"5.253 — Venda de energia elétrica para área rural",
          "5254"=>"5.254 — Venda de energia elétrica para residencial",
          "5255"=>"5.255 — Venda de energia elétrica para órgão público",
          "5256"=>"5.256 — Venda de energia elétrica para iluminação pública",
          "5257"=>"5.257 — Venda de energia elétrica não abrangida pelas hipóteses anteriores",
          "5258"=>"5.258 — Fornecimento de energia elétrica ao sistema interligado",
          "5301"=>"5.301 — Prestação de serviço de comunicação para execução de serviço da mesma natureza",
          "5302"=>"5.302 — Prestação de serviço de comunicação a não contribuinte",
          "5303"=>"5.303 — Prestação de serviço de comunicação a contribuinte diferente do destinatário",
          "5351"=>"5.351 — Prestação de serviço de transporte para execução de serviço da mesma natureza",
          "5352"=>"5.352 — Prestação de serviço de transporte a estabelecimento industrial",
          "5353"=>"5.353 — Prestação de serviço de transporte a estabelecimento comercial",
          "5354"=>"5.354 — Prestação de serviço de transporte a estabelecimento de prestador de serviço de comunicação",
          "5355"=>"5.355 — Prestação de serviço de transporte a estabelecimento de geradora ou transmissora de energia",
          "5356"=>"5.356 — Prestação de serviço de transporte a não contribuinte",
          "5357"=>"5.357 — Prestação de serviço de transporte a contribuinte ou a não contribuinte quando o transporte for efetuado por transportador autônomo",
          "5359"=>"5.359 — Prestação de serviço de transporte a contribuinte ou a não contribuinte, quando o transporte for efetuado por via dutoviária",
          "5360"=>"5.360 — Prestação de serviço de transporte a contribuinte substituto em relação ao serviço de transporte",
          "5401"=>"5.401 — Venda de produção com ST",
          "5402"=>"5.402 — Venda de produção em operação com ST, quando a responsabilidade pelo imposto couber ao remetente",
          "5403"=>"5.403 — Venda de mercadoria adquirida com ST",
          "5405"=>"5.405 — Venda de mercadoria adquirida com ST (diferida)",
          "5408"=>"5.408 — Transferência de produção do estabelecimento quando o produto submetido ao regime de ST",
          "5409"=>"5.409 — Transferência de mercadoria adquirida com ST",
          "5410"=>"5.410 — Devolução de compra para industrialização em operação com ST",
          "5411"=>"5.411 — Devolução de compra para comercialização em operação com ST",
          "5412"=>"5.412 — Devolução de bem do ativo imobilizado de terceiro",
          "5413"=>"5.413 — Devolução de mercadoria adquirida com ST",
          "5414"=>"5.414 — Remessa de produção do estabelecimento para venda fora do estabelecimento, quando o produto submetido ao regime de ST",
          "5415"=>"5.415 — Remessa de mercadoria adquirida com ST para venda fora do estabelecimento",
          "5451"=>"5.451 — Remessa de animal e de insumo para estabelecimento produtor",
          "5500"=>"5.500 — Remessas com fim específico de exportação e eventuais devoluções",
          "5501"=>"5.501 — Remessa de produção do estabelecimento, com fim específico de exportação",
          "5502"=>"5.502 — Remessa de mercadoria adquirida com fim específico de exportação",
          "5503"=>"5.503 — Devolução de mercadoria recebida com fim específico de exportação",
          "5504"=>"5.504 — Remessa de mercadoria para formação de lote de exportação",
          "5505"=>"5.505 — Remessa de mercadoria, adquirida de terceiros, com fim específico de exportação",
          "5551"=>"5.551 — Venda de bem do ativo imobilizado",
          "5552"=>"5.552 — Transferência de bem do ativo imobilizado",
          "5553"=>"5.553 — Devolução de compra de bem para o ativo imobilizado",
          "5554"=>"5.554 — Remessa de bem do ativo imobilizado para uso fora do estabelecimento",
          "5555"=>"5.555 — Remessa de bem do ativo imobilizado para conserto ou reparo",
          "5556"=>"5.556 — Devolução de bem do ativo imobilizado recebido para conserto",
          "5557"=>"5.557 — Transferência de bem do ativo imobilizado para o ativo imobilizado de outro estabelecimento",
          "5601"=>"5.601 — Transferência de crédito de ICMS acumulado",
          "5602"=>"5.602 — Transferência de saldo credor do ICMS, para outro estabelecimento da mesma empresa",
          "5603"=>"5.603 — Ressarcimento de ICMS retido por ST",
          "5605"=>"5.605 — Transferência de saldo devedor de ICMS de outro estabelecimento da mesma empresa",
          "5606"=>"5.606 — Utilização de saldo credor de ICMS para extinção por compensação de débitos fiscais",
          "5651"=>"5.651 — Venda de combustível ou lubrificante de produção do estabelecimento destinados a industrialização",
          "5652"=>"5.652 — Venda de combustível ou lubrificante de produção do estabelecimento destinados a comercialização",
          "5653"=>"5.653 — Venda de combustível ou lubrificante de produção do estabelecimento destinados a consumidor ou usuário final",
          "5654"=>"5.654 — Venda de combustível ou lubrificante adquiridos de terceiros destinados a industrialização",
          "5655"=>"5.655 — Venda de combustível ou lubrificante adquiridos de terceiros destinados a comercialização",
          "5656"=>"5.656 — Venda de combustível ou lubrificante adquiridos de terceiros destinados a consumidor ou usuário final",
          "5657"=>"5.657 — Remessa de combustível ou lubrificante adquiridos de terceiros para venda fora do estabelecimento",
          "5658"=>"5.658 — Transferência de combustível ou lubrificante de produção do estabelecimento",
          "5659"=>"5.659 — Transferência de combustível ou lubrificante adquiridos de terceiros",
          "5660"=>"5.660 — Devolução de compra de combustível ou lubrificante adquiridos para industrialização",
          "5661"=>"5.661 — Devolução de compra de combustível ou lubrificante adquiridos para comercialização",
          "5662"=>"5.662 — Devolução de compra de combustível ou lubrificante adquiridos por consumidor ou usuário final",
          "5663"=>"5.663 — Remessa para armazenagem de combustível ou lubrificante",
          "5664"=>"5.664 — Retorno de combustível ou lubrificante recebidos para armazenagem",
          "5665"=>"5.665 — Retorno simbólico de combustível ou lubrificante recebidos para armazenagem",
          "5666"=>"5.666 — Remessa por conta e ordem de terceiros de combustível ou lubrificante recebidos para armazenagem",
          "5667"=>"5.667 — Venda de combustível ou lubrificante a Transportador Autônomo de Cargas",
          "5900"=>"5.900 — Outras saídas de mercadorias ou prestações de serviços não especificadas",
          "5901"=>"5.901 — Remessa para industrialização por encomenda",
          "5902"=>"5.902 — Retorno de mercadoria utilizada na industrialização por encomenda",
          "5903"=>"5.903 — Retorno de mercadoria recebida para comercialização em consignação mercantil",
          "5904"=>"5.904 — Remessa para venda fora do estabelecimento",
          "5905"=>"5.905 — Remessa para depósito fechado ou armazém geral",
          "5906"=>"5.906 — Retorno de mercadoria depositada em depósito fechado ou armazém geral",
          "5907"=>"5.907 — Retorno simbólico de mercadoria depositada em depósito fechado ou armazém geral",
          "5908"=>"5.908 — Remessa de bem por conta de contrato de comodato ou locação",
          "5909"=>"5.909 — Retorno de bem recebido por conta de contrato de comodato ou locação",
          "5910"=>"5.910 — Remessa em bonificação, doação ou brinde",
          "5911"=>"5.911 — Remessa de amostra grátis",
          "5912"=>"5.912 — Remessa de mercadoria ou bem para demonstração, mostruário",
          "5913"=>"5.913 — Retorno de mercadoria ou bem recebido para demonstração ou mostruário",
          "5914"=>"5.914 — Remessa de mercadoria ou bem para exposição ou feira",
          "5915"=>"5.915 — Remessa de mercadoria ou bem para conserto ou reparo",
          "5916"=>"5.916 — Retorno de mercadoria ou bem recebido para conserto ou reparo",
          "5917"=>"5.917 — Remessa de mercadoria em consignação mercantil",
          "5918"=>"5.918 — Devolução de mercadoria recebida em consignação mercantil",
          "5919"=>"5.919 — Devolução simbólica de mercadoria vendida em consignação mercantil",
          "5920"=>"5.920 — Remessa de vasilhame ou sacaria",
          "5921"=>"5.921 — Retorno de vasilhame ou sacaria",
          "5922"=>"5.922 — Lançamento efetuado a título de simples faturamento decorrente de venda para entrega futura",
          "5923"=>"5.923 — Remessa de mercadoria por conta e ordem de terceiros, em venda à ordem",
          "5924"=>"5.924 — Remessa para industrialização por conta e ordem de terceiros, de mercadoria recebida com fim específico de industrialização",
          "5925"=>"5.925 — Retorno de mercadoria recebida para industrialização por conta e ordem de terceiros",
          "5926"=>"5.926 — Lançamento efetuado a título de reclassificação de mercadoria",
          "5927"=>"5.927 — Lançamento efetuado a título de baixa de estoque decorrente de perda, roubo ou deterioração",
          "5928"=>"5.928 — Lançamento efetuado a título de baixa de estoque decorrente do encerramento da atividade da empresa",
          "5929"=>"5.929 — Lançamento efetuado em decorrência de emissão de documento fiscal em operação não realizada",
          "5931"=>"5.931 — Lançamento efetuado em decorrência de ajuste de condição comercial",
          "5932"=>"5.932 — Prestação de serviço de transporte iniciada em UF diversa daquela onde inscrito o prestador",
          "5933"=>"5.933 — Prestação de serviço tributado pelo ISSQN",
          "5934"=>"5.934 — Remessa simbólica de mercadoria depositada em armazém geral ou depósito fechado",
          "5949"=>"5.949 — Outra saída de mercadoria ou prestação de serviço não especificado",
        ],
        "SAÍDA — Interestadual (6.xxx)" => [
          "6101"=>"6.101 — Venda de produção do estabelecimento",
          "6102"=>"6.102 — Venda de mercadoria adquirida de terceiros",
          "6103"=>"6.103 — Venda de produção, efetuada fora do estabelecimento",
          "6104"=>"6.104 — Venda de mercadoria adquirida, efetuada fora do estabelecimento",
          "6107"=>"6.107 — Venda de produção do estabelecimento, destinada à Zona Franca de Manaus",
          "6108"=>"6.108 — Venda de mercadoria adquirida, destinada à Zona Franca de Manaus",
          "6109"=>"6.109 — Venda de energia elétrica interestadual",
          "6110"=>"6.110 — Venda de energia elétrica interestadual a não contribuinte",
          "6111"=>"6.111 — Venda de energia elétrica interestadual a contribuinte",
          "6113"=>"6.113 — Venda de material de embalagem",
          "6114"=>"6.114 — Venda de material de embalagem adquirida de terceiros",
          "6115"=>"6.115 — Venda de produção de estabelecimento de produtor rural",
          "6116"=>"6.116 — Venda de ativo imobilizado",
          "6117"=>"6.117 — Venda de material de uso ou consumo",
          "6118"=>"6.118 — Venda de produção do estabelecimento, consignação mercantil",
          "6119"=>"6.119 — Venda de mercadoria adquirida em consignação mercantil",
          "6120"=>"6.120 — Devolução de compra para industrialização, mercadoria não pertencente ao perfil do estabelecimento",
          "6122"=>"6.122 — Venda de produção do estabelecimento remetida anteriormente em consignação mercantil",
          "6123"=>"6.123 — Venda de mercadoria adquirida de terceiros, remetida anteriormente em consignação mercantil",
          "6124"=>"6.124 — Industrialização efetuada pelo próprio estabelecimento",
          "6125"=>"6.125 — Industrialização efetuada em outro estabelecimento",
          "6151"=>"6.151 — Transferência de produção do estabelecimento",
          "6152"=>"6.152 — Transferência de mercadoria adquirida de terceiros",
          "6153"=>"6.153 — Transferência de energia elétrica",
          "6154"=>"6.154 — Transferência para venda fora do estabelecimento",
          "6155"=>"6.155 — Transferência de produção de estabelecimento de produtor rural",
          "6201"=>"6.201 — Devolução de compra para industrialização",
          "6202"=>"6.202 — Devolução de compra para comercialização",
          "6205"=>"6.205 — Anulação de valor relativo a aquisição de serviço de comunicação",
          "6206"=>"6.206 — Anulação de valor relativo a aquisição de serviço de transporte",
          "6207"=>"6.207 — Anulação de valor relativo à compra de energia elétrica",
          "6208"=>"6.208 — Devolução de mercadoria recebida em transferência",
          "6209"=>"6.209 — Devolução de compra para utilização na prestação de serviço",
          "6210"=>"6.210 — Devolução de compra para utilização em produção rural",
          "6301"=>"6.301 — Prestação de serviço de comunicação para execução de serviço da mesma natureza",
          "6302"=>"6.302 — Prestação de serviço de comunicação a não contribuinte",
          "6303"=>"6.303 — Prestação de serviço de comunicação a contribuinte diferente do destinatário",
          "6351"=>"6.351 — Prestação de serviço de transporte para execução de serviço da mesma natureza",
          "6352"=>"6.352 — Prestação de serviço de transporte a estabelecimento industrial",
          "6353"=>"6.353 — Prestação de serviço de transporte a estabelecimento comercial",
          "6354"=>"6.354 — Prestação de serviço de transporte a estabelecimento de prestador de serviço de comunicação",
          "6356"=>"6.356 — Prestação de serviço de transporte a não contribuinte",
          "6401"=>"6.401 — Venda de produção do estabelecimento com ST",
          "6402"=>"6.402 — Venda de produção do estabelecimento com ST, quando a responsabilidade couber ao remetente",
          "6403"=>"6.403 — Venda de mercadoria adquirida com ST",
          "6404"=>"6.404 — Venda de mercadoria com ST, de mercadoria industrializada pelo contribuinte",
          "6408"=>"6.408 — Transferência de produção do estabelecimento em operação com ST",
          "6409"=>"6.409 — Transferência de mercadoria adquirida com ST",
          "6410"=>"6.410 — Devolução de compra para industrialização em operação com ST",
          "6411"=>"6.411 — Devolução de compra para comercialização em operação com ST",
          "6412"=>"6.412 — Devolução de bem do ativo imobilizado de terceiro",
          "6413"=>"6.413 — Devolução de mercadoria adquirida com ST",
          "6414"=>"6.414 — Remessa de produção do estabelecimento para venda fora do estabelecimento em operação com ST",
          "6415"=>"6.415 — Remessa de mercadoria adquirida com ST para venda fora do estabelecimento",
          "6501"=>"6.501 — Remessa de produção do estabelecimento, com fim específico de exportação",
          "6502"=>"6.502 — Remessa de mercadoria adquirida com fim específico de exportação",
          "6503"=>"6.503 — Devolução de mercadoria recebida com fim específico de exportação",
          "6504"=>"6.504 — Remessa de mercadoria para formação de lote de exportação",
          "6505"=>"6.505 — Remessa de mercadoria adquirida de terceiros com fim específico de exportação",
          "6551"=>"6.551 — Venda de bem do ativo imobilizado",
          "6552"=>"6.552 — Transferência de bem do ativo imobilizado",
          "6553"=>"6.553 — Devolução de compra de bem para o ativo imobilizado",
          "6554"=>"6.554 — Remessa de bem do ativo imobilizado para uso fora do estabelecimento",
          "6555"=>"6.555 — Remessa de bem do ativo imobilizado para conserto ou reparo",
          "6556"=>"6.556 — Devolução de bem do ativo imobilizado recebido para conserto",
          "6557"=>"6.557 — Transferência de bem do ativo imobilizado para o ativo imobilizado de outro estabelecimento",
          "6603"=>"6.603 — Ressarcimento de ICMS retido por ST",
          "6651"=>"6.651 — Venda de combustível ou lubrificante de produção do estabelecimento destinados a industrialização",
          "6652"=>"6.652 — Venda de combustível ou lubrificante de produção do estabelecimento destinados a comercialização",
          "6653"=>"6.653 — Venda de combustível ou lubrificante de produção do estabelecimento destinados a consumidor ou usuário final",
          "6654"=>"6.654 — Venda de combustível ou lubrificante adquiridos de terceiros destinados a industrialização",
          "6655"=>"6.655 — Venda de combustível ou lubrificante adquiridos de terceiros destinados a comercialização",
          "6656"=>"6.656 — Venda de combustível ou lubrificante adquiridos de terceiros destinados a consumidor ou usuário final",
          "6657"=>"6.657 — Remessa de combustível ou lubrificante adquiridos de terceiros para venda fora do estabelecimento",
          "6658"=>"6.658 — Transferência de combustível ou lubrificante de produção do estabelecimento",
          "6659"=>"6.659 — Transferência de combustível ou lubrificante adquiridos de terceiros",
          "6900"=>"6.900 — Outras saídas de mercadorias ou prestações de serviços não especificadas",
          "6901"=>"6.901 — Remessa para industrialização por encomenda",
          "6902"=>"6.902 — Retorno de mercadoria utilizada na industrialização por encomenda",
          "6903"=>"6.903 — Retorno de mercadoria recebida para comercialização em consignação mercantil",
          "6904"=>"6.904 — Remessa para venda fora do estabelecimento",
          "6905"=>"6.905 — Remessa para depósito fechado ou armazém geral",
          "6906"=>"6.906 — Retorno de mercadoria depositada em depósito fechado ou armazém geral",
          "6907"=>"6.907 — Retorno simbólico de mercadoria depositada em depósito fechado ou armazém geral",
          "6908"=>"6.908 — Remessa de bem por conta de contrato de comodato ou locação",
          "6909"=>"6.909 — Retorno de bem recebido por conta de contrato de comodato ou locação",
          "6910"=>"6.910 — Remessa em bonificação, doação ou brinde",
          "6911"=>"6.911 — Remessa de amostra grátis",
          "6912"=>"6.912 — Remessa de mercadoria ou bem para demonstração, mostruário",
          "6913"=>"6.913 — Retorno de mercadoria ou bem recebido para demonstração ou mostruário",
          "6914"=>"6.914 — Remessa de mercadoria ou bem para exposição ou feira",
          "6915"=>"6.915 — Remessa de mercadoria ou bem para conserto ou reparo",
          "6916"=>"6.916 — Retorno de mercadoria ou bem recebido para conserto ou reparo",
          "6917"=>"6.917 — Remessa de mercadoria em consignação mercantil",
          "6918"=>"6.918 — Devolução de mercadoria recebida em consignação mercantil",
          "6919"=>"6.919 — Devolução simbólica de mercadoria vendida em consignação mercantil",
          "6920"=>"6.920 — Remessa de vasilhame ou sacaria",
          "6921"=>"6.921 — Retorno de vasilhame ou sacaria",
          "6922"=>"6.922 — Lançamento efetuado a título de simples faturamento",
          "6923"=>"6.923 — Remessa de mercadoria por conta e ordem de terceiros, em venda à ordem",
          "6924"=>"6.924 — Remessa para industrialização por conta e ordem de terceiros",
          "6925"=>"6.925 — Retorno de mercadoria recebida para industrialização por conta e ordem de terceiros",
          "6929"=>"6.929 — Lançamento efetuado em decorrência de emissão de documento fiscal em operação não realizada",
          "6931"=>"6.931 — Lançamento efetuado em decorrência de ajuste de condição comercial",
          "6932"=>"6.932 — Prestação de serviço de transporte iniciada em UF diversa daquela onde inscrito o prestador",
          "6933"=>"6.933 — Prestação de serviço tributado pelo ISSQN",
          "6949"=>"6.949 — Outra saída de mercadoria ou prestação de serviço não especificado",
        ],
        "EXPORTAÇÃO (7.xxx)" => [
          "7101"=>"7.101 — Venda de produção do estabelecimento",
          "7102"=>"7.102 — Venda de mercadoria adquirida de terceiros",
          "7105"=>"7.105 — Venda de produção do estabelecimento que não deva por ela transitar",
          "7106"=>"7.106 — Venda de mercadoria adquirida que não deva por ela transitar",
          "7127"=>"7.127 — Venda de produção do estabelecimento sob regime de drawback",
          "7201"=>"7.201 — Devolução de compra para industrialização em operação com mercadoria sujeita ao regime de ST",
          "7202"=>"7.202 — Devolução de compra para comercialização em operação com mercadoria sujeita ao regime de ST",
          "7205"=>"7.205 — Anulação de valor relativo à aquisição de serviço de comunicação",
          "7206"=>"7.206 — Anulação de valor relativo à aquisição de serviço de transporte",
          "7207"=>"7.207 — Anulação de valor relativo à compra de energia elétrica",
          "7210"=>"7.210 — Devolução de compra para utilização na prestação de serviço",
          "7211"=>"7.211 — Devolução de compras para uso ou consumo",
          "7501"=>"7.501 — Exportação de mercadorias recebidas com fim específico de exportação",
          "7504"=>"7.504 — Exportação de mercadoria que foi objeto de formação de lote",
          "7551"=>"7.551 — Venda de bem do ativo imobilizado",
          "7667"=>"7.667 — Venda de combustível ou lubrificante adquiridos de terceiros",
          "7930"=>"7.930 — Lançamento efetuado a título de entrada de bem sob amparo de regime aduaneiro especial",
          "7949"=>"7.949 — Outra saída de mercadoria ou prestação de serviço não especificado",
        ],
        "ENTRADA — Intraestadual (1.xxx)" => [
          "1101"=>"1.101 — Compra para industrialização ou produção rural",
          "1102"=>"1.102 — Compra para comercialização",
          "1111"=>"1.111 — Compra para industrialização de material fornecido pelo encomendante",
          "1113"=>"1.113 — Compra para comercialização, de mercadoria adquirida pelo adquirente",
          "1116"=>"1.116 — Compra para industrialização originada de encomenda",
          "1117"=>"1.117 — Compra para comercialização originada de encomenda",
          "1118"=>"1.118 — Compra de mercadoria para comercialização pelo adquirente originada de encomenda",
          "1120"=>"1.120 — Compra para industrialização, em venda à ordem",
          "1121"=>"1.121 — Compra para comercialização, em venda à ordem",
          "1122"=>"1.122 — Compra para industrialização em que a mercadoria foi remetida pelo fornecedor diretamente ao industrializador",
          "1124"=>"1.124 — Industrialização efetuada pelo próprio estabelecimento",
          "1125"=>"1.125 — Industrialização efetuada em outro estabelecimento",
          "1126"=>"1.126 — Compra para utilização na prestação de serviço",
          "1128"=>"1.128 — Compra para utilização na prestação de serviço sujeita ao ISSQN",
          "1150"=>"1.150 — Transferências para industrialização, produção rural, comercialização ou prestação de serviços",
          "1151"=>"1.151 — Transferência para industrialização ou produção rural",
          "1152"=>"1.152 — Transferência para comercialização",
          "1153"=>"1.153 — Transferência de energia elétrica para distribuição",
          "1154"=>"1.154 — Transferência para utilização na prestação de serviço",
          "1201"=>"1.201 — Devolução de venda de produção do estabelecimento",
          "1202"=>"1.202 — Devolução de venda de mercadoria adquirida de terceiros",
          "1203"=>"1.203 — Devolução de venda de produção do estabelecimento, destinada à Zona Franca de Manaus",
          "1204"=>"1.204 — Devolução de venda de mercadoria adquirida de terceiros, destinada à Zona Franca de Manaus",
          "1205"=>"1.205 — Anulação de valor relativo a prestação de serviço de comunicação",
          "1206"=>"1.206 — Anulação de valor relativo a prestação de serviço de transporte",
          "1207"=>"1.207 — Anulação de valor relativo à venda de energia elétrica",
          "1208"=>"1.208 — Devolução de produção do estabelecimento, remetida em transferência",
          "1209"=>"1.209 — Devolução de mercadoria adquirida de terceiros, remetida em transferência",
          "1251"=>"1.251 — Compra de energia elétrica para distribuição",
          "1252"=>"1.252 — Compra de energia elétrica por estabelecimento industrial",
          "1253"=>"1.253 — Compra de energia elétrica por estabelecimento comercial",
          "1254"=>"1.254 — Compra de energia elétrica por estabelecimento prestador de serviço de transporte",
          "1255"=>"1.255 — Compra de energia elétrica para utilização no sistema de telecomunicação e de comunicação",
          "1256"=>"1.256 — Compra de energia elétrica por estabelecimento de produtor rural",
          "1257"=>"1.257 — Compra de energia elétrica para consumo por demanda contratada",
          "1301"=>"1.301 — Aquisição de serviço de comunicação para execução de serviço da mesma natureza",
          "1302"=>"1.302 — Aquisição de serviço de comunicação por estabelecimento industrial",
          "1303"=>"1.303 — Aquisição de serviço de comunicação por estabelecimento comercial",
          "1351"=>"1.351 — Aquisição de serviço de transporte para execução de serviço da mesma natureza",
          "1352"=>"1.352 — Aquisição de serviço de transporte por estabelecimento industrial",
          "1353"=>"1.353 — Aquisição de serviço de transporte por estabelecimento comercial",
          "1401"=>"1.401 — Compra para industrialização com ST",
          "1403"=>"1.403 — Compra para comercialização em operação com ST",
          "1406"=>"1.406 — Compra de bem para o ativo imobilizado cuja mercadoria está sujeita ao regime de ST",
          "1407"=>"1.407 — Compra de mercadoria para uso ou consumo cuja mercadoria está sujeita ao regime de ST",
          "1408"=>"1.408 — Transferência para industrialização em operação com ST",
          "1409"=>"1.409 — Transferência para comercialização em operação com ST",
          "1410"=>"1.410 — Devolução de venda de produção do estabelecimento em operação com ST",
          "1411"=>"1.411 — Devolução de venda de mercadoria adquirida de terceiros em operação com ST",
          "1412"=>"1.412 — Devolução de venda no mercado interno de mercadoria industrializada e insumo importado sob o regime Aduaneiro Especial",
          "1413"=>"1.413 — Devolução de vendas de mercadoria adquirida com ST",
          "1414"=>"1.414 — Retorno de produção do estabelecimento, remetida para venda fora do estabelecimento com ST",
          "1415"=>"1.415 — Retorno de mercadoria adquirida ou recebida de terceiros, remetida para venda fora do estabelecimento com ST",
          "1451"=>"1.451 — Retorno de animal do estabelecimento produtor",
          "1501"=>"1.501 — Entrada de mercadoria recebida com fim específico de exportação",
          "1503"=>"1.503 — Entrada de mercadoria recebida com fim específico de exportação",
          "1504"=>"1.504 — Entrada de mercadoria recebida para formação de lote de exportação",
          "1551"=>"1.551 — Compra de bem para o ativo imobilizado",
          "1552"=>"1.552 — Transferência de bem do ativo imobilizado",
          "1553"=>"1.553 — Devolução de venda de bem do ativo imobilizado",
          "1554"=>"1.554 — Retorno de bem do ativo imobilizado remetido para uso fora do estabelecimento",
          "1555"=>"1.555 — Entrada de bem do ativo imobilizado de terceiro, remetido para uso no estabelecimento",
          "1556"=>"1.556 — Compra de material para uso ou consumo",
          "1557"=>"1.557 — Transferência de material de uso ou consumo",
          "1651"=>"1.651 — Compra de combustível ou lubrificante para industrialização",
          "1652"=>"1.652 — Compra de combustível ou lubrificante para comercialização",
          "1653"=>"1.653 — Compra de combustível ou lubrificante por consumidor ou usuário final",
          "1658"=>"1.658 — Transferência de combustível ou lubrificante de produção do estabelecimento",
          "1659"=>"1.659 — Transferência de combustível ou lubrificante adquiridos de terceiros",
          "1660"=>"1.660 — Devolução de venda de combustível ou lubrificante de produção do estabelecimento",
          "1661"=>"1.661 — Devolução de venda de combustível ou lubrificante adquiridos de terceiros",
          "1662"=>"1.662 — Retorno de combustível ou lubrificante remetido para venda fora do estabelecimento",
          "1901"=>"1.901 — Entrada para industrialização por encomenda",
          "1902"=>"1.902 — Retorno de mercadoria remetida para industrialização por encomenda",
          "1903"=>"1.903 — Entrada de mercadoria remetida para industrialização e não aplicada no referido processo",
          "1904"=>"1.904 — Retorno de remessa para venda fora do estabelecimento",
          "1905"=>"1.905 — Entrada de mercadoria recebida para depósito em depósito fechado ou armazém geral",
          "1906"=>"1.906 — Retorno de mercadoria remetida para depósito fechado ou armazém geral",
          "1907"=>"1.907 — Retorno simbólico de mercadoria remetida para depósito fechado ou armazém geral",
          "1908"=>"1.908 — Entrada de bem recebido por conta de contrato de comodato ou locação",
          "1909"=>"1.909 — Retorno de bem remetido por conta de contrato de comodato ou locação",
          "1910"=>"1.910 — Entrada de bonificação, doação ou brinde",
          "1911"=>"1.911 — Entrada de amostra grátis",
          "1912"=>"1.912 — Entrada de mercadoria ou bem recebido para demonstração",
          "1913"=>"1.913 — Retorno de mercadoria ou bem remetido para demonstração",
          "1914"=>"1.914 — Retorno de mercadoria ou bem remetido para exposição ou feira",
          "1915"=>"1.915 — Entrada de mercadoria ou bem recebido para conserto ou reparo",
          "1916"=>"1.916 — Retorno de mercadoria ou bem remetido para conserto ou reparo",
          "1917"=>"1.917 — Entrada de mercadoria recebida em consignação mercantil",
          "1918"=>"1.918 — Devolução de mercadoria remetida em consignação mercantil",
          "1919"=>"1.919 — Devolução simbólica de mercadoria vendida em consignação mercantil",
          "1920"=>"1.920 — Entrada de vasilhame ou sacaria",
          "1921"=>"1.921 — Retorno de vasilhame ou sacaria",
          "1922"=>"1.922 — Lançamento efetuado a título de simples faturamento",
          "1923"=>"1.923 — Entrada de mercadoria recebida do vendedor remetente em venda à ordem",
          "1924"=>"1.924 — Entrada para industrialização por conta e ordem de terceiros",
          "1925"=>"1.925 — Retorno de mercadoria remetida para industrialização por conta e ordem de terceiros",
          "1932"=>"1.932 — Aquisição de serviço de transporte iniciado em UF diversa",
          "1933"=>"1.933 — Aquisição de serviço tributado pelo ISSQN",
          "1949"=>"1.949 — Outra entrada de mercadoria ou prestação de serviço não especificado",
        ],
        "ENTRADA — Interestadual (2.xxx)" => [
          "2101"=>"2.101 — Compra para industrialização ou produção rural",
          "2102"=>"2.102 — Compra para comercialização",
          "2111"=>"2.111 — Compra para industrialização de material fornecido pelo encomendante",
          "2113"=>"2.113 — Compra para comercialização, de mercadoria adquirida pelo adquirente",
          "2116"=>"2.116 — Compra para industrialização originada de encomenda",
          "2117"=>"2.117 — Compra para comercialização originada de encomenda",
          "2118"=>"2.118 — Compra de mercadoria para comercialização pelo adquirente originada de encomenda",
          "2120"=>"2.120 — Compra para industrialização, em venda à ordem",
          "2121"=>"2.121 — Compra para comercialização, em venda à ordem",
          "2122"=>"2.122 — Compra para industrialização em que a mercadoria foi remetida pelo fornecedor diretamente ao industrializador",
          "2124"=>"2.124 — Industrialização efetuada pelo próprio estabelecimento",
          "2125"=>"2.125 — Industrialização efetuada em outro estabelecimento",
          "2126"=>"2.126 — Compra para utilização na prestação de serviço",
          "2128"=>"2.128 — Compra para utilização na prestação de serviço sujeita ao ISSQN",
          "2151"=>"2.151 — Transferência para industrialização ou produção rural",
          "2152"=>"2.152 — Transferência para comercialização",
          "2153"=>"2.153 — Transferência de energia elétrica para distribuição",
          "2154"=>"2.154 — Transferência para utilização na prestação de serviço",
          "2201"=>"2.201 — Devolução de venda de produção do estabelecimento",
          "2202"=>"2.202 — Devolução de venda de mercadoria adquirida de terceiros",
          "2203"=>"2.203 — Devolução de venda de produção do estabelecimento, destinada à Zona Franca de Manaus",
          "2204"=>"2.204 — Devolução de venda de mercadoria adquirida, destinada à Zona Franca de Manaus",
          "2205"=>"2.205 — Anulação de valor relativo a prestação de serviço de comunicação",
          "2206"=>"2.206 — Anulação de valor relativo a prestação de serviço de transporte",
          "2207"=>"2.207 — Anulação de valor relativo à venda de energia elétrica",
          "2208"=>"2.208 — Devolução de produção do estabelecimento, remetida em transferência",
          "2209"=>"2.209 — Devolução de mercadoria adquirida de terceiros, remetida em transferência",
          "2251"=>"2.251 — Compra de energia elétrica para distribuição",
          "2252"=>"2.252 — Compra de energia elétrica por estabelecimento industrial",
          "2253"=>"2.253 — Compra de energia elétrica por estabelecimento comercial",
          "2301"=>"2.301 — Aquisição de serviço de comunicação para execução de serviço da mesma natureza",
          "2302"=>"2.302 — Aquisição de serviço de comunicação por estabelecimento industrial",
          "2351"=>"2.351 — Aquisição de serviço de transporte para execução de serviço da mesma natureza",
          "2352"=>"2.352 — Aquisição de serviço de transporte por estabelecimento industrial",
          "2353"=>"2.353 — Aquisição de serviço de transporte por estabelecimento comercial",
          "2401"=>"2.401 — Compra para industrialização com ST",
          "2403"=>"2.403 — Compra para comercialização em operação com ST",
          "2406"=>"2.406 — Compra de bem para o ativo imobilizado cuja mercadoria está sujeita ao regime de ST",
          "2407"=>"2.407 — Compra de mercadoria para uso ou consumo cuja mercadoria está sujeita ao regime de ST",
          "2408"=>"2.408 — Transferência para industrialização em operação com ST",
          "2409"=>"2.409 — Transferência para comercialização em operação com ST",
          "2410"=>"2.410 — Devolução de venda de produção do estabelecimento em operação com ST",
          "2411"=>"2.411 — Devolução de venda de mercadoria adquirida de terceiros em operação com ST",
          "2413"=>"2.413 — Devolução de vendas de mercadoria adquirida com ST",
          "2551"=>"2.551 — Compra de bem para o ativo imobilizado",
          "2552"=>"2.552 — Transferência de bem do ativo imobilizado",
          "2553"=>"2.553 — Devolução de venda de bem do ativo imobilizado",
          "2554"=>"2.554 — Retorno de bem do ativo imobilizado remetido para uso fora do estabelecimento",
          "2556"=>"2.556 — Compra de material para uso ou consumo",
          "2651"=>"2.651 — Compra de combustível ou lubrificante para industrialização",
          "2652"=>"2.652 — Compra de combustível ou lubrificante para comercialização",
          "2653"=>"2.653 — Compra de combustível ou lubrificante por consumidor ou usuário final",
          "2901"=>"2.901 — Entrada para industrialização por encomenda",
          "2902"=>"2.902 — Retorno de mercadoria remetida para industrialização por encomenda",
          "2904"=>"2.904 — Retorno de remessa para venda fora do estabelecimento",
          "2905"=>"2.905 — Entrada de mercadoria recebida para depósito em depósito fechado ou armazém geral",
          "2906"=>"2.906 — Retorno de mercadoria remetida para depósito fechado ou armazém geral",
          "2907"=>"2.907 — Retorno simbólico de mercadoria remetida para depósito fechado ou armazém geral",
          "2908"=>"2.908 — Entrada de bem recebido por conta de contrato de comodato ou locação",
          "2910"=>"2.910 — Entrada de bonificação, doação ou brinde",
          "2911"=>"2.911 — Entrada de amostra grátis",
          "2912"=>"2.912 — Entrada de mercadoria ou bem recebido para demonstração",
          "2913"=>"2.913 — Retorno de mercadoria ou bem remetido para demonstração",
          "2914"=>"2.914 — Retorno de mercadoria ou bem remetido para exposição ou feira",
          "2915"=>"2.915 — Entrada de mercadoria ou bem recebido para conserto ou reparo",
          "2916"=>"2.916 — Retorno de mercadoria ou bem remetido para conserto ou reparo",
          "2917"=>"2.917 — Entrada de mercadoria recebida em consignação mercantil",
          "2918"=>"2.918 — Devolução de mercadoria remetida em consignação mercantil",
          "2920"=>"2.920 — Entrada de vasilhame ou sacaria",
          "2921"=>"2.921 — Retorno de vasilhame ou sacaria",
          "2922"=>"2.922 — Lançamento efetuado a título de simples faturamento",
          "2923"=>"2.923 — Entrada de mercadoria recebida do vendedor remetente em venda à ordem",
          "2924"=>"2.924 — Entrada para industrialização por conta e ordem de terceiros",
          "2925"=>"2.925 — Retorno de mercadoria remetida para industrialização por conta e ordem de terceiros",
          "2932"=>"2.932 — Aquisição de serviço de transporte iniciado em UF diversa daquela onde inscrito o prestador",
          "2933"=>"2.933 — Aquisição de serviço tributado pelo ISSQN",
          "2949"=>"2.949 — Outra entrada de mercadoria ou prestação de serviço não especificado",
        ],
        "IMPORTAÇÃO (3.xxx)" => [
          "3101"=>"3.101 — Compra para industrialização",
          "3102"=>"3.102 — Compra para comercialização",
          "3126"=>"3.126 — Compra para utilização na prestação de serviço",
          "3127"=>"3.127 — Compra para industrialização sob regime de drawback",
          "3201"=>"3.201 — Devolução de venda de produção do estabelecimento",
          "3202"=>"3.202 — Devolução de venda de mercadoria adquirida de terceiros",
          "3211"=>"3.211 — Devolução de venda de produção sob regime de drawback",
          "3301"=>"3.301 — Compra de bem para o ativo imobilizado",
          "3352"=>"3.352 — Aquisição de serviço de transporte",
          "3353"=>"3.353 — Aquisição de serviço de comunicação",
          "3401"=>"3.401 — Compra para uso ou consumo",
          "3503"=>"3.503 — Devolução de venda de energia elétrica",
          "3551"=>"3.551 — Importação de bem para o ativo imobilizado",
          "3556"=>"3.556 — Importação de material para uso ou consumo",
          "3930"=>"3.930 — Lançamento efetuado a título de entrada de bem sob amparo de regime aduaneiro especial",
          "3949"=>"3.949 — Outra entrada de mercadoria ou prestação de serviço não especificado",
        ],
      ];
      foreach ($cfops as $grupo => $lista) {
        echo '<optgroup label="' . htmlspecialchars($grupo) . '">';
        foreach ($lista as $cod => $desc) {
          $sel = $cod === "5102" ? ' selected' : '';
          echo '<option value="' . $cod . '"' . $sel . '>' . htmlspecialchars($desc) . '</option>';
        }
        echo '</optgroup>';
      }
      ?>
    </select></div>
    <div class="col-md-2"><label class="form-label">Qtd *</label><input type="text" class="form-control form-control-sm item-qtd" name="itens[__I__][quantidade]" value="1" required></div>
    <div class="col-md-2"><label class="form-label">Unid</label><input type="text" class="form-control form-control-sm" name="itens[__I__][uCom]" value="UN" maxlength="6"></div>
    <div class="col-md-3"><label class="form-label">Vl. Unitário *</label><input type="text" class="form-control form-control-sm item-vun" name="itens[__I__][vUnCom]" value="0.00" required></div>
    <div class="col-md-2"><label class="form-label">Desconto</label><input type="text" class="form-control form-control-sm item-vdesc" name="itens[__I__][vDesc]" value="0.00"></div>
    <div class="col-md-3"><label class="form-label"><strong>Total Item</strong></label><input type="text" class="form-control form-control-sm item-vtotal fw-bold" name="itens[__I__][vProd]" readonly></div>
  </div>
  <div class="section-title mt-2">Tributos</div>
  <div class="row g-2">
    <div class="col-md-2"><label class="form-label">Orig.</label>
      <select class="form-select form-select-sm" name="itens[__I__][orig]">
        <option value="0">0-Nacional</option><option value="1">1-Estrang.(merc.int.)</option>
        <option value="2">2-Estrang.(import.dir.)</option><option value="3">3-Nac.+imp.&gt;40%</option>
      </select>
    </div>
    <div class="col-md-2" id="cst_area___I__"><label class="form-label">CST ICMS</label>
      <select class="form-select form-select-sm" name="itens[__I__][icms_cst]">
        <option value="00">00-Tributado</option><option value="40">40-Isento</option>
        <option value="41">41-Não tributado</option><option value="50">50-Suspensão</option>
        <option value="90">90-Outros</option>
      </select>
    </div>
    <div class="col-md-2" id="csosn_area___I__" style="display:none"><label class="form-label">CSOSN</label>
      <select class="form-select form-select-sm" name="itens[__I__][csosn]">
        <option value="102">102-Tributado SN</option><option value="400">400-Não obrigado</option>
        <option value="500">500-ICMS cobrado ant.</option><option value="900">900-Outros</option>
      </select>
    </div>
    <div class="col-md-2"><label class="form-label">BC ICMS</label><input type="text" class="form-control form-control-sm" name="itens[__I__][icms_base]" value="0.00"></div>
    <div class="col-md-2"><label class="form-label">Alíq. ICMS%</label><input type="text" class="form-control form-control-sm item-icms-aliq" name="itens[__I__][icms_aliq]" value="0.00"></div>
    <div class="col-md-2"><label class="form-label">Vl. ICMS</label><input type="text" class="form-control form-control-sm" name="itens[__I__][icms_valor]" value="0.00"></div>
    <div class="col-md-2"><label class="form-label">BC PIS</label><input type="text" class="form-control form-control-sm" name="itens[__I__][pis_base]" value="0.00"></div>
    <div class="col-md-2"><label class="form-label">Alíq. PIS%</label><input type="text" class="form-control form-control-sm" name="itens[__I__][pis_aliq]" value="0.00"></div>
    <div class="col-md-2"><label class="form-label">Vl. PIS</label><input type="text" class="form-control form-control-sm" name="itens[__I__][pis_valor]" value="0.00"></div>
    <div class="col-md-2"><label class="form-label">BC COFINS</label><input type="text" class="form-control form-control-sm" name="itens[__I__][cofins_base]" value="0.00"></div>
    <div class="col-md-2"><label class="form-label">Alíq. COFINS%</label><input type="text" class="form-control form-control-sm" name="itens[__I__][cofins_aliq]" value="0.00"></div>
    <div class="col-md-2"><label class="form-label">Vl. COFINS</label><input type="text" class="form-control form-control-sm" name="itens[__I__][cofins_valor]" value="0.00"></div>
  </div>
</div>
</template>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
let idx = 0;

function addItem() {
  const tpl = document.getElementById('tplItem').innerHTML
    .replace(/__I__/g, idx).replace(/__N__/g, idx + 1);
  const div = document.createElement('div');
  div.innerHTML = tpl;
  document.getElementById('itensContainer').appendChild(div.firstElementChild);
  atualizarCRT();
  idx++;
  recalc();
}

// Alterna CST / CSOSN conforme CRT
function atualizarCRT() {
  const crt = parseInt(document.querySelector('[name="emit_crt"]')?.value || 3);
  document.querySelectorAll('.item-card').forEach(card => {
    const i = card.dataset.idx;
    const cstArea   = document.getElementById(`cst_area_${i}`);
    const csosnArea = document.getElementById(`csosn_area_${i}`);
    if (!cstArea) return;
    if (crt <= 2) { cstArea.style.display='none'; csosnArea.style.display=''; }
    else          { cstArea.style.display='';     csosnArea.style.display='none'; }
  });
}
document.querySelector('[name="emit_crt"]')?.addEventListener('change', atualizarCRT);

// Recalcula totais
function recalc() {
  let vProd=0, vDesc=0, vFrete=0, vICMS=0, vPIS=0, vCOFINS=0;
  document.querySelectorAll('.item-card').forEach(card => {
    const qtd  = parseFloat(card.querySelector('.item-qtd')?.value  || 0);
    const vun  = parseFloat(card.querySelector('.item-vun')?.value  || 0);
    const desc = parseFloat(card.querySelector('.item-vdesc')?.value|| 0);
    const total = Math.max(0, qtd * vun - desc);

    // Atualiza total do item
    const totalEl = card.querySelector('.item-vtotal');
    if (totalEl) {
      totalEl.value = total.toFixed(2);
      const vProdEl = card.querySelector('[name$="[vProd]"]');
      if (vProdEl) vProdEl.value = total.toFixed(2);
    }

    // ── Recalcula bases e valores dos tributos automaticamente ──
    const getF = name => card.querySelector(`[name$="[${name}]"]`);
    const setF = (name, val) => { const el = getF(name); if (el) el.value = val; };

    // ICMS
    const icmsAliq = parseFloat(getF('icms_aliq')?.value || 0);
    setF('icms_base',   total.toFixed(2));
    setF('icms_valor',  (total * icmsAliq / 100).toFixed(2));

    // PIS
    const pisAliq = parseFloat(getF('pis_aliq')?.value || 0);
    setF('pis_base',    total.toFixed(2));
    setF('pis_valor',   (total * pisAliq  / 100).toFixed(2));

    // COFINS
    const cofinsAliq = parseFloat(getF('cofins_aliq')?.value || 0);
    setF('cofins_base',  total.toFixed(2));
    setF('cofins_valor', (total * cofinsAliq / 100).toFixed(2));

    // Acumula totais
    vProd   += total;
    vDesc   += desc;
    vICMS   += parseFloat(getF('icms_valor')?.value   || 0);
    vPIS    += parseFloat(getF('pis_valor')?.value    || 0);
    vCOFINS += parseFloat(getF('cofins_valor')?.value || 0);
  });

  const vNF = vProd + vFrete;
  const fmt = v => 'R$ ' + v.toLocaleString('pt-BR',{minimumFractionDigits:2,maximumFractionDigits:2});
  document.getElementById('t_vProd').textContent   = fmt(vProd);
  document.getElementById('t_vDesc').textContent   = fmt(vDesc);
  document.getElementById('t_vFrete').textContent  = fmt(vFrete);
  document.getElementById('t_vICMS').textContent   = fmt(vICMS);
  document.getElementById('t_vPIS').textContent    = fmt(vPIS);
  document.getElementById('t_vCOFINS').textContent = fmt(vCOFINS);
  document.getElementById('t_vNF').textContent     = fmt(vNF);
}

document.getElementById('itensContainer').addEventListener('input', recalc);

// ─── CNPJ emitente: carrega do cadastro local ─────────────────────────────────
const emitInput = document.getElementById('emit_cnpj');
emitInput.addEventListener('input', function() {
  const raw = this.value.replace(/\D/g,'').slice(0,14);
  this.value = maskDoc(this.value, raw.length > 11);
  if (raw.length === 14) buscarEmitente(raw);
});

async function buscarEmitente(cnpj) {
  document.getElementById('emitSpinner').style.display = '';
  document.getElementById('emitOk').style.display = 'none';
  try {
    // Tenta cadastro local primeiro
    let res = await fetch(`api/importador.php?cnpj=${cnpj}`);
    if (!res.ok) res = await fetch(`api/cnpj.php?cnpj=${cnpj}`);
    if (!res.ok) return;
    const d = await res.json();
    // Suporte aos dois formatos (importador local vs BrasilAPI)
    setV('emit_nome',       d.nome || d.razao_social || '');
    setV('emit_fantasia',   d.fantasia || d.nome_fantasia || '');
    setV('emit_ie',         d.ie || '');
    setV('emit_crt',        d.crt || '3');
    setV('emit_logradouro', d.logradouro || '');
    setV('emit_numero',     d.numero || '');
    setV('emit_bairro',     d.bairro || '');
    setV('emit_municipio',  d.municipio || '');
    setV('emit_uf',         d.uf || '');
    setV('emit_cep',        (d.cep||'').replace(/\D/g,''));
    setV('emit_cmun',       d.cmun || d.codigo_municipio_ibge || '');
    setV('emit_fone',       (d.fone||d.ddd_telefone_1||'').replace(/\D/g,''));
    document.getElementById('emitOk').style.display = '';
    atualizarCRT();
  } catch(_) {}
  document.getElementById('emitSpinner').style.display = 'none';
}

// ─── CPF/CNPJ destinatário ────────────────────────────────────────────────────
const destInput = document.getElementById('dest_doc');
destInput.addEventListener('input', function() {
  const raw = this.value.replace(/\D/g,'').slice(0,14);
  this.value = maskDoc(this.value, raw.length > 11);
  if (raw.length === 11 || raw.length === 14) buscarDest(raw);
});

async function buscarDest(doc) {
  document.getElementById('destSpinner').style.display = '';
  document.getElementById('destOk').style.display = 'none';
  document.getElementById('destMsg').style.display = 'none';
  try {
    if (doc.length === 14) {
      // CNPJ — tenta cadastro local depois BrasilAPI
      let res = await fetch(`api/importador.php?cnpj=${doc}`);
      if (!res.ok) res = await fetch(`api/cnpj.php?cnpj=${doc}`);
      if (!res.ok) throw new Error('CNPJ não encontrado');
      const d = await res.json();
      setV('dest_nome',       d.nome || d.razao_social || '');
      setV('dest_logradouro', d.logradouro || '');
      setV('dest_numero',     d.numero || '');
      setV('dest_bairro',     d.bairro || '');
      setV('dest_municipio',  d.municipio || '');
      setV('dest_uf',         d.uf || '');
      setV('dest_cep',        (d.cep||'').replace(/\D/g,''));
      setV('dest_cmun',       d.cmun || d.codigo_municipio_ibge || '');
      document.getElementById('dest_indIE').value = '1';
      if (d.ie) setV('dest_ie', d.ie);
      document.getElementById('destOk').style.display = '';
    } else {
      // CPF — apenas mostra que é pessoa física
      const m = document.getElementById('destMsg');
      m.textContent = 'CPF informado — preencha o nome manualmente.';
      m.style.display = '';
      document.getElementById('dest_indIE').value = '9';
    }
  } catch(e) {
    const m = document.getElementById('destMsg');
    m.textContent = e.message; m.style.display = '';
  }
  document.getElementById('destSpinner').style.display = 'none';
}

function setV(id, val) {
  const el = document.getElementById(id);
  if (!el || !val) return;
  if (el.tagName === 'SELECT') {
    for (const opt of el.options) if (opt.value.toUpperCase()===String(val).toUpperCase()) { el.value=opt.value; return; }
  } else el.value = String(val).trim();
}

function maskDoc(v, isCnpj) {
  v = v.replace(/\D/g,'').slice(0, isCnpj ? 14 : 11);
  if (isCnpj || v.length > 11) {
    return v.replace(/^(\d{2})(\d)/,'$1.$2').replace(/^(\d{2})\.(\d{3})(\d)/,'$1.$2.$3')
            .replace(/\.(\d{3})(\d)/,'.$1/$2').replace(/(\d{4})(\d)/,'$1-$2');
  }
  return v.replace(/^(\d{3})(\d)/,'$1.$2').replace(/^(\d{3})\.(\d{3})(\d)/,'$1.$2.$3')
          .replace(/\.(\d{3})(\d)/,'.$1-$2');
}

// ─── Catálogo de produtos ─────────────────────────────────────────────────────
let todosProdutos = [];
let itemAtivo = null;
const modalProd = new bootstrap.Modal(document.getElementById('modalProdutos'));

async function carregarProdutos() {
  try {
    const res = await fetch('api/produto.php');
    todosProdutos = await res.json();
  } catch(_) { todosProdutos = []; }
}

function abrirCatalogo(idx) {
  itemAtivo = idx;
  document.getElementById('modalBusca').value = '';
  renderModalLista(todosProdutos);
  modalProd.show();
  setTimeout(() => document.getElementById('modalBusca').focus(), 300);
}

function filtrarModal() {
  const q = document.getElementById('modalBusca').value.toLowerCase();
  renderModalLista(q
    ? todosProdutos.filter(p =>
        p.descricao.toLowerCase().includes(q) ||
        (p.codigo||'').toLowerCase().includes(q) ||
        p.ncm.includes(q))
    : todosProdutos);
}

function renderModalLista(lista) {
  const el = document.getElementById('modalLista');
  if (!lista.length) {
    el.innerHTML = '<div class="text-center text-muted py-4"><i class="bi bi-search me-2"></i>Nenhum produto encontrado</div>';
    return;
  }
  el.innerHTML = lista.map(p => `
    <div class="d-flex align-items-center justify-content-between p-3 mb-2 rounded border bg-white"
         style="cursor:pointer;transition:.15s" onmouseenter="this.style.borderColor='#2563EB'"
         onmouseleave="this.style.borderColor='#dee2e6'" onclick="selecionarProduto('${p.id}')">
      <div>
        ${p.codigo ? `<span class="badge bg-secondary me-1">${p.codigo}</span>` : ''}
        <strong>${p.descricao}</strong>
        <div class="small text-muted mt-1">
          NCM ${p.ncm} &bull; ${p.unidade} &bull;
          CFOP ${p.cfop_interno}/${p.cfop_inter} &bull;
          ICMS ${p.icms_aliq}%
          ${p.valor && p.valor !== '0.00' ? ` &bull; R$ ${parseFloat(p.valor).toLocaleString('pt-BR',{minimumFractionDigits:2})}` : ''}
        </div>
      </div>
      <span class="btn btn-sm btn-success ms-3"><i class="bi bi-check-lg"></i> Selecionar</span>
    </div>
  `).join('');
}

function selecionarProduto(id) {
  const p = todosProdutos.find(x => x.id === id);
  if (!p || itemAtivo === null) return;

  const card = document.querySelector(`.item-card[data-idx="${itemAtivo}"]`);
  if (!card) return;

  const get = name => card.querySelector(`[name="itens[${itemAtivo}][${name}]"]`);

  // Determina CFOP pelo UF do destino vs emitente
  const emitUF = document.getElementById('emit_uf')?.value || '';
  const destUF = document.getElementById('dest_uf')?.value || '';
  const cfop = emitUF && destUF && emitUF !== destUF ? p.cfop_inter : p.cfop_interno;

  if (get('cProd'))     get('cProd').value    = p.codigo || '';
  if (get('xProd'))     get('xProd').value    = p.descricao || '';
  if (get('ncm'))       get('ncm').value      = p.ncm || '';
  if (get('cfop'))      get('cfop').value     = cfop || '';
  if (get('uCom'))      get('uCom').value     = p.unidade || 'UN';
  if (get('vUnCom'))  { get('vUnCom').value   = p.valor || '0.00'; }
  if (get('orig'))      get('orig').value     = p.orig || '0';
  if (get('icms_cst'))  get('icms_cst').value = p.icms_cst || '00';
  if (get('csosn'))     get('csosn').value    = p.csosn || '400';
  if (get('icms_aliq')) get('icms_aliq').value= p.icms_aliq || '0.00';
  if (get('pis_cst'))   get('pis_cst').value  = p.pis_cst || '01';
  if (get('pis_aliq'))  get('pis_aliq').value = p.pis_aliq || '0.00';
  if (get('cofins_cst'))  get('cofins_cst').value   = p.cofins_cst || '01';
  if (get('cofins_aliq')) get('cofins_aliq').value  = p.cofins_aliq || '0.00';

  // Recalcula base e valor ICMS automaticamente
  const vProd = parseFloat(get('vUnCom')?.value || 0) * parseFloat(get('quantidade')?.value || 1);
  const aliq  = parseFloat(p.icms_aliq || 0);
  if (get('icms_base'))  get('icms_base').value  = vProd.toFixed(2);
  if (get('icms_valor')) get('icms_valor').value = (vProd * aliq / 100).toFixed(2);
  if (get('pis_base'))   get('pis_base').value   = vProd.toFixed(2);
  if (get('pis_valor'))  get('pis_valor').value  = (vProd * parseFloat(p.pis_aliq||0) / 100).toFixed(2);
  if (get('cofins_base'))  get('cofins_base').value  = vProd.toFixed(2);
  if (get('cofins_valor')) get('cofins_valor').value = (vProd * parseFloat(p.cofins_aliq||0) / 100).toFixed(2);

  // Destaca o card brevemente
  card.style.transition = 'background .3s';
  card.style.background = '#d1fae5';
  setTimeout(() => card.style.background = '', 1500);

  modalProd.hide();
  recalc();
}

carregarProdutos();

// ─── Inicia com item de demonstração pré-preenchido ───────────────────────────
addItem();
(function preencherItemDemo() {
  const demo = <?= json_encode($itemDemo) ?>;
  const card = document.querySelector('.item-card');
  if (!card) return;
  const idx  = card.dataset.idx;
  const get  = name => card.querySelector(`[name="itens[${idx}][${name}]"]`);
  const setF = (name, val) => { const el = get(name); if (el) el.value = val; };

  setF('cProd',        demo.cProd);
  setF('xProd',        demo.xProd);
  setF('ncm',          demo.ncm);
  setF('uCom',         demo.uCom);
  setF('quantidade',   demo.quantidade);
  setF('vUnCom',       demo.vUnCom);
  setF('vDesc',        demo.vDesc);
  setF('orig',         demo.orig);
  setF('icms_cst',     demo.icms_cst);
  setF('csosn',        demo.csosn);
  setF('icms_base',    demo.icms_base);
  setF('icms_aliq',    demo.icms_aliq);
  setF('icms_valor',   demo.icms_valor);
  setF('pis_cst',      demo.pis_cst);
  setF('pis_base',     demo.pis_base);
  setF('pis_aliq',     demo.pis_aliq);
  setF('pis_valor',    demo.pis_valor);
  setF('cofins_cst',   demo.cofins_cst);
  setF('cofins_base',  demo.cofins_base);
  setF('cofins_aliq',  demo.cofins_aliq);
  setF('cofins_valor', demo.cofins_valor);

  // CFOP — seleciona no dropdown
  const cfopEl = card.querySelector(`[name="itens[${idx}][cfop]"]`);
  if (cfopEl) cfopEl.value = demo.cfop;

  recalc();
})();
</script>
</body>
</html>
