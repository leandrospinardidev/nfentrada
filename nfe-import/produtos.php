<?php require_once __DIR__ . '/bootstrap.php'; ?>
<?php
$cfopGrupos = [
  "SAÍDA Intraestadual (5.xxx)"=>["5101"=>"5.101 - Venda de produção do estabelecimento","5102"=>"5.102 - Venda de mercadoria adquirida de terceiros","5103"=>"5.103 - Venda de produção fora do estabelecimento","5104"=>"5.104 - Venda de mercadoria adquirida fora do estabelecimento","5113"=>"5.113 - Venda de material de embalagem","5116"=>"5.116 - Venda de ativo imobilizado","5117"=>"5.117 - Venda de material de uso ou consumo","5118"=>"5.118 - Venda de produção em consignação","5119"=>"5.119 - Venda de mercadoria em consignação","5120"=>"5.120 - Devolução de compra para industrialização","5201"=>"5.201 - Devolução de compra para industrialização","5202"=>"5.202 - Devolução de compra para comercialização","5401"=>"5.401 - Venda de produção com ST","5403"=>"5.403 - Venda de mercadoria adquirida com ST","5405"=>"5.405 - Venda de mercadoria adquirida com ST (diferida)","5551"=>"5.551 - Venda de bem do ativo imobilizado","5556"=>"5.556 - Compra de material para uso ou consumo","5651"=>"5.651 - Venda de combustível de produção para industrialização","5652"=>"5.652 - Venda de combustível de produção para comercialização","5653"=>"5.653 - Venda de combustível de produção para consumidor final","5901"=>"5.901 - Remessa para industrialização por encomenda","5902"=>"5.902 - Retorno de mercadoria utilizada na industrialização","5904"=>"5.904 - Remessa para venda fora do estabelecimento","5905"=>"5.905 - Remessa para depósito fechado ou armazém geral","5910"=>"5.910 - Remessa em bonificação, doação ou brinde","5911"=>"5.911 - Remessa de amostra grátis","5915"=>"5.915 - Remessa para conserto ou reparo","5917"=>"5.917 - Remessa em consignação mercantil","5922"=>"5.922 - Simples faturamento para entrega futura","5949"=>"5.949 - Outra saída não especificada"],
  "SAÍDA Interestadual (6.xxx)"=>["6101"=>"6.101 - Venda de produção do estabelecimento","6102"=>"6.102 - Venda de mercadoria adquirida de terceiros","6103"=>"6.103 - Venda de produção fora do estabelecimento","6104"=>"6.104 - Venda de mercadoria adquirida fora do estabelecimento","6107"=>"6.107 - Venda de produção destinada à Zona Franca","6108"=>"6.108 - Venda de mercadoria adquirida destinada à Zona Franca","6113"=>"6.113 - Venda de material de embalagem","6116"=>"6.116 - Venda de ativo imobilizado","6117"=>"6.117 - Venda de material de uso ou consumo","6120"=>"6.120 - Devolução de compra para industrialização","5201"=>"5.201 - Devolução de compra para industrialização","6202"=>"6.202 - Devolução de compra para comercialização","6401"=>"6.401 - Venda de produção com ST","6403"=>"6.403 - Venda de mercadoria adquirida com ST","6404"=>"6.404 - Venda de mercadoria com ST industrializada","6501"=>"6.501 - Remessa com fim específico de exportação","6551"=>"6.551 - Venda de bem do ativo imobilizado","6651"=>"6.651 - Venda de combustível de produção para industrialização","6652"=>"6.652 - Venda de combustível de produção para comercialização","6653"=>"6.653 - Venda de combustível de produção para consumidor final","6901"=>"6.901 - Remessa para industrialização por encomenda","6904"=>"6.904 - Remessa para venda fora do estabelecimento","6910"=>"6.910 - Remessa em bonificação, doação ou brinde","6915"=>"6.915 - Remessa para conserto ou reparo","6917"=>"6.917 - Remessa em consignação mercantil","6949"=>"6.949 - Outra saída não especificada"],
  "EXPORTAÇÃO (7.xxx)"=>["7101"=>"7.101 - Venda de produção do estabelecimento","7102"=>"7.102 - Venda de mercadoria adquirida de terceiros","7127"=>"7.127 - Venda de produção sob drawback","7501"=>"7.501 - Exportação de mercadoria com fim específico","7551"=>"7.551 - Venda de bem do ativo imobilizado","7949"=>"7.949 - Outra saída não especificada"],
  "ENTRADA Intraestadual (1.xxx)"=>["1101"=>"1.101 - Compra para industrialização","1102"=>"1.102 - Compra para comercialização","1126"=>"1.126 - Compra para prestação de serviço","1201"=>"1.201 - Devolução de venda de produção","1202"=>"1.202 - Devolução de venda de mercadoria adquirida","1401"=>"1.401 - Compra para industrialização com ST","1403"=>"1.403 - Compra para comercialização com ST","1551"=>"1.551 - Compra de bem para ativo imobilizado","1556"=>"1.556 - Compra de material para uso ou consumo","1651"=>"1.651 - Compra de combustível para industrialização","1652"=>"1.652 - Compra de combustível para comercialização","1653"=>"1.653 - Compra de combustível para consumidor final","1949"=>"1.949 - Outra entrada não especificada"],
  "ENTRADA Interestadual (2.xxx)"=>["2101"=>"2.101 - Compra para industrialização","2102"=>"2.102 - Compra para comercialização","2126"=>"2.126 - Compra para prestação de serviço","2201"=>"2.201 - Devolução de venda de produção","2202"=>"2.202 - Devolução de venda de mercadoria adquirida","2401"=>"2.401 - Compra para industrialização com ST","2403"=>"2.403 - Compra para comercialização com ST","2551"=>"2.551 - Compra de bem para ativo imobilizado","2556"=>"2.556 - Compra de material para uso ou consumo","2949"=>"2.949 - Outra entrada não especificada"],
  "IMPORTAÇÃO (3.xxx)"=>["3101"=>"3.101 - Compra para industrialização","3102"=>"3.102 - Compra para comercialização","3126"=>"3.126 - Compra para prestação de serviço","3127"=>"3.127 - Compra para industrialização drawback","3301"=>"3.301 - Compra de bem para ativo imobilizado","3401"=>"3.401 - Compra para uso ou consumo","3551"=>"3.551 - Importação de bem para ativo imobilizado","3556"=>"3.556 - Importação de material para uso ou consumo","3930"=>"3.930 - Regime aduaneiro especial","3949"=>"3.949 - Outra entrada não especificada"],
];

function cfopSelect(string $id, string $default): void {
  global $cfopGrupos;
  echo '<select class="form-select form-select-sm" id="' . $id . '">';
  foreach ($cfopGrupos as $grupo => $lista) {
    echo '<optgroup label="' . htmlspecialchars($grupo) . '">';
    foreach ($lista as $cod => $desc) {
      $sel = $cod === $default ? ' selected' : '';
      echo '<option value="' . $cod . '"' . $sel . '>' . htmlspecialchars($desc) . '</option>';
    }
    echo '</optgroup>';
  }
  echo '</select>';
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<?php $pageTitle = 'Navagio Comex System — Catálogo de Produtos'; include __DIR__ . '/partials/head.php'; ?>
<style>
  .prod-card{background:var(--surface);border-radius:12px;border:1px solid var(--line);padding:.875rem 1rem;margin-bottom:.6rem;transition:.15s;cursor:pointer}
  .prod-card:hover{border-color:color-mix(in srgb,var(--brand) 22%,var(--line));box-shadow:0 2px 8px color-mix(in srgb,var(--ink) 6%,transparent);transform:translateY(-1px)}
  .prod-ncm{font-family:var(--font-mono);font-size:.78rem;color:var(--ink-soft)}
  .empty-state{text-align:center;padding:3rem;color:var(--ink-soft)}
  .empty-state i{font-size:3rem;display:block;margin-bottom:1rem}
</style>
</head>
<body class="theme-aduaneiro">

<?php include __DIR__ . '/partials/navbar.php'; ?>

<div class="container pb-5">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="mb-0 fw-bold"><i class="bi bi-box-seam me-2 text-primary"></i>Catálogo de Produtos</h5>
    <button class="btn btn-success" onclick="novoForm()">
      <i class="bi bi-plus-circle me-1"></i>Novo Produto
    </button>
  </div>

  <div class="row g-4">
    <!-- Lista -->
    <div class="col-lg-6">
      <div class="card">
        <div class="card-header py-3">
          <div class="d-flex justify-content-between align-items-center">
            <span><i class="bi bi-list-ul me-2"></i>Produtos Cadastrados</span>
            <input type="search" class="form-control form-control-sm w-auto" placeholder="Buscar..." id="busca" oninput="filtrar()">
          </div>
        </div>
        <div class="card-body p-3" id="listaProdutos">
          <div class="empty-state"><i class="bi bi-box-seam"></i>Carregando...</div>
        </div>
      </div>
    </div>

    <!-- Formulário -->
    <div class="col-lg-6">
      <div class="card">
        <div class="card-header py-3"><span id="frmTitulo"><i class="bi bi-plus-circle me-2"></i>Novo Produto</span></div>
        <div class="card-body p-4">
          <form id="frmProduto">
            <input type="hidden" id="f_id">
            <div class="section-title">Identificação</div>
            <div class="row g-2 mb-3">
              <div class="col-md-4">
                <label class="form-label">Código</label>
                <input type="text" class="form-control form-control-sm" id="f_codigo" placeholder="EX: P001">
              </div>
              <div class="col-md-8">
                <label class="form-label">Descrição *</label>
                <input type="text" class="form-control form-control-sm" id="f_descricao" required>
              </div>
              <div class="col-md-4">
                <label class="form-label">NCM *</label>
                <input type="text" class="form-control form-control-sm" id="f_ncm" maxlength="8" required>
              </div>
              <div class="col-md-4">
                <label class="form-label">Unidade</label>
                <input type="text" class="form-control form-control-sm" id="f_unidade" value="UN" maxlength="6">
              </div>
              <div class="col-md-4">
                <label class="form-label">Valor Padrão (R$)</label>
                <input type="text" class="form-control form-control-sm" id="f_valor" value="0.00">
              </div>
            </div>

            <div class="section-title">CFOPs</div>
            <div class="row g-2 mb-3">
              <div class="col-md-6">
                <label class="form-label">CFOP Intraestadual</label>
                <?php cfopSelect("f_cfop_interno","5102"); ?>
              </div>
              <div class="col-md-6">
                <label class="form-label">CFOP Interestadual</label>
                <?php cfopSelect("f_cfop_inter","6102"); ?>
              </div>
            </div>

            <div class="section-title">Tributos Padrão</div>
            <div class="row g-2 mb-3">
              <div class="col-md-3">
                <label class="form-label">Origem</label>
                <select class="form-select form-select-sm" id="f_orig">
                  <option value="0">0-Nacional</option>
                  <option value="1">1-Estrang.merc.int.</option>
                  <option value="2">2-Estrang.imp.dir.</option>
                </select>
              </div>
              <div class="col-md-3">
                <label class="form-label">CST ICMS</label>
                <select class="form-select form-select-sm" id="f_icms_cst">
                  <option value="00">00 - Tributado</option>
                  <option value="090">090 - Outros</option>
                  <option value="40">40 - Isento</option>
                  <option value="41">41 - Não trib.</option>
                  <option value="50">50 - Suspensão</option>
                </select>
              </div>
              <div class="col-md-3">
                <label class="form-label">CSOSN (SN)</label>
                <select class="form-select form-select-sm" id="f_csosn">
                  <option value="102">102</option>
                  <option value="400">400</option>
                  <option value="500">500</option>
                  <option value="900">900</option>
                </select>
              </div>
              <div class="col-md-3">
                <label class="form-label">Alíq. ICMS %</label>
                <input type="text" class="form-control form-control-sm" id="f_icms_aliq" value="0.00">
              </div>
              <div class="col-md-3">
                <label class="form-label">PIS CST</label>
                <select class="form-select form-select-sm" id="f_pis_cst">
                  <option value="01">01-Alíq.básica</option>
                  <option value="07">07-Isento</option>
                  <option value="99">99-Outras</option>
                </select>
              </div>
              <div class="col-md-3">
                <label class="form-label">Alíq. PIS %</label>
                <input type="text" class="form-control form-control-sm" id="f_pis_aliq" value="0.65">
              </div>
              <div class="col-md-3">
                <label class="form-label">COFINS CST</label>
                <select class="form-select form-select-sm" id="f_cofins_cst">
                  <option value="01">01-Alíq.básica</option>
                  <option value="07">07-Isento</option>
                  <option value="99">99-Outras</option>
                </select>
              </div>
              <div class="col-md-3">
                <label class="form-label">Alíq. COFINS %</label>
                <input type="text" class="form-control form-control-sm" id="f_cofins_aliq" value="3.00">
              </div>
            </div>

            <div class="d-flex gap-2">
              <button type="submit" class="btn btn-success flex-grow-1"><i class="bi bi-floppy me-1"></i>Salvar</button>
              <button type="button" class="btn btn-outline-secondary" onclick="novoForm()"><i class="bi bi-x"></i></button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
let produtos = [];

async function carregar() {
  const res = await fetch('api/produto.php');
  produtos = await res.json();
  renderLista(produtos);
}

function renderLista(lista) {
  const el = document.getElementById('listaProdutos');
  if (!lista.length) {
    el.innerHTML = '<div class="empty-state"><i class="bi bi-box-seam"></i>Nenhum produto.<br><small>Clique em "Novo Produto" para adicionar.</small></div>';
    return;
  }
  el.innerHTML = lista.map(p => `
    <div class="prod-card" onclick="editarProduto('${p.id}')">
      <div class="d-flex justify-content-between align-items-start">
        <div class="flex-grow-1">
          ${p.codigo ? `<span class="badge bg-secondary me-1 small">${p.codigo}</span>` : ''}
          <strong>${p.descricao}</strong>
          <div class="d-flex gap-2 mt-1 flex-wrap">
            <span class="prod-ncm"><i class="bi bi-upc me-1"></i>NCM ${p.ncm}</span>
            <span class="badge bg-light text-dark small">CFOP ${p.cfop_interno}/${p.cfop_inter}</span>
            <span class="badge bg-light text-dark small">${p.unidade}</span>
            ${p.valor && p.valor !== '0.00' ? `<span class="badge bg-success text-white small">R$ ${parseFloat(p.valor).toLocaleString('pt-BR',{minimumFractionDigits:2})}</span>` : ''}
            <span class="badge bg-light text-dark small">ICMS ${p.icms_aliq}%</span>
          </div>
        </div>
        <button class="btn btn-sm btn-outline-danger ms-2" onclick="event.stopPropagation();excluir('${p.id}')" title="Excluir">
          <i class="bi bi-trash"></i>
        </button>
      </div>
    </div>
  `).join('');
}

function filtrar() {
  const q = document.getElementById('busca').value.toLowerCase();
  renderLista(q ? produtos.filter(p =>
    p.descricao.toLowerCase().includes(q) ||
    (p.codigo||'').toLowerCase().includes(q) ||
    p.ncm.includes(q)
  ) : produtos);
}

function novoForm() {
  document.getElementById('frmProduto').reset();
  document.getElementById('f_id').value = '';
  document.getElementById('frmTitulo').innerHTML = '<i class="bi bi-plus-circle me-2"></i>Novo Produto';
  // Defaults
  ['f_unidade','f_valor','f_cfop_interno','f_cfop_inter','f_icms_aliq','f_pis_aliq','f_cofins_aliq']
    .forEach(id => {
      const el = document.getElementById(id);
      if (el) el.value = {f_unidade:'UN',f_valor:'0.00',f_cfop_interno:'5102',f_cfop_inter:'6102',f_icms_aliq:'0.00',f_pis_aliq:'0.65',f_cofins_aliq:'3.00'}[id]||'';
    });
}

function editarProduto(id) {
  const p = produtos.find(x => x.id === id);
  if (!p) return;
  document.getElementById('f_id').value          = p.id;
  document.getElementById('f_codigo').value       = p.codigo || '';
  document.getElementById('f_descricao').value    = p.descricao || '';
  document.getElementById('f_ncm').value          = p.ncm || '';
  document.getElementById('f_unidade').value      = p.unidade || 'UN';
  document.getElementById('f_valor').value        = p.valor || '0.00';
  document.getElementById('f_cfop_interno').value = p.cfop_interno || '5102';
  document.getElementById('f_cfop_inter').value   = p.cfop_inter   || '6102';
  document.getElementById('f_orig').value         = p.orig       || '0';
  document.getElementById('f_icms_cst').value     = p.icms_cst   || '00';
  document.getElementById('f_csosn').value        = p.csosn      || '400';
  document.getElementById('f_icms_aliq').value    = p.icms_aliq  || '0.00';
  document.getElementById('f_pis_cst').value      = p.pis_cst    || '01';
  document.getElementById('f_pis_aliq').value     = p.pis_aliq   || '0.00';
  document.getElementById('f_cofins_cst').value   = p.cofins_cst || '01';
  document.getElementById('f_cofins_aliq').value  = p.cofins_aliq|| '0.00';
  document.getElementById('frmTitulo').innerHTML  = '<i class="bi bi-pencil me-2"></i>Editar Produto';
  window.scrollTo({top:0,behavior:'smooth'});
}

async function excluir(id) {
  const p = produtos.find(x => x.id === id);
  if (!confirm(`Excluir "${p?.descricao}"?`)) return;
  await fetch(`api/produto.php?id=${id}`, {method:'DELETE'});
  carregar();
}

document.getElementById('frmProduto').addEventListener('submit', async function(e) {
  e.preventDefault();
  const payload = {
    id: document.getElementById('f_id').value,
    codigo: document.getElementById('f_codigo').value,
    descricao: document.getElementById('f_descricao').value,
    ncm: document.getElementById('f_ncm').value,
    unidade: document.getElementById('f_unidade').value,
    valor: document.getElementById('f_valor').value,
    cfop_interno: document.getElementById('f_cfop_interno').value,
    cfop_inter: document.getElementById('f_cfop_inter').value,
    orig: document.getElementById('f_orig').value,
    icms_cst: document.getElementById('f_icms_cst').value,
    csosn: document.getElementById('f_csosn').value,
    icms_aliq: document.getElementById('f_icms_aliq').value,
    pis_cst: document.getElementById('f_pis_cst').value,
    pis_aliq: document.getElementById('f_pis_aliq').value,
    cofins_cst: document.getElementById('f_cofins_cst').value,
    cofins_aliq: document.getElementById('f_cofins_aliq').value,
  };
  const res = await fetch('api/produto.php', {method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify(payload)});
  if (res.ok) { novoForm(); carregar(); }
  else alert('Erro ao salvar.');
});

carregar();
</script>
</body>
</html>
