<?php
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/src/DocumentoParser.php';
require_once __DIR__ . '/src/CnpjFetcher.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// Salva dados do emitente na sessão
$emitFields = ['emit_cnpj','emit_ie','emit_nome','emit_fantasia','emit_crt','emit_fone',
               'emit_logradouro','emit_numero','emit_complemento','emit_bairro',
               'emit_municipio','emit_uf','emit_cep','emit_cmun',
               'serie','numero_nf','tpAmb','info_adicional'];
foreach ($emitFields as $f) {
    $_SESSION['emit'][$f] = $_POST[$f] ?? '';
}

// Parse do arquivo (XML, JSON ou PDF)
$di = null;
$erros = [];
$avisos = [];
$arquivoFonte = '';

$semArquivo = !empty($_POST['sem_arquivo']);
$tipoDoc    = $_POST['tipo_doc'] ?? 'DI';

if (!$semArquivo && isset($_FILES['arquivo']) && $_FILES['arquivo']['error'] === 0) {
    $nomeArquivo = $_FILES['arquivo']['name'] ?? '';
    $ext = strtolower(pathinfo($nomeArquivo, PATHINFO_EXTENSION));
    try {
        $di = DocumentoParser::parseUploadedFile(
            $_FILES['arquivo']['tmp_name'],
            $nomeArquivo,
            $tipoDoc
        );
        $arquivoFonte = $ext === 'pdf' ? 'PDF' : strtoupper($ext);

        if (!empty($di['info_adicional'])) {
            $atual = trim($_SESSION['emit']['info_adicional'] ?? '');
            $_SESSION['emit']['info_adicional'] = $atual
                ? $atual . ' | ' . $di['info_adicional']
                : $di['info_adicional'];
        }

        if (!empty($di['importador']['cnpj'])) {
            $cnpjPdf  = preg_replace('/\D/', '', $di['importador']['cnpj']);
            $cnpjEmit = preg_replace('/\D/', '', $_SESSION['emit']['emit_cnpj'] ?? '');
            $emitVazio = empty(trim($_SESSION['emit']['emit_nome'] ?? ''));

            if ($emitVazio || (empty($cnpjEmit) && $cnpjPdf)) {
                $empresa = CnpjFetcher::buscar($cnpjPdf);
                if ($empresa) {
                    CnpjFetcher::aplicarNaSessao($empresa, $_SESSION['emit']);
                    $avisos[] = 'Dados do emitente preenchidos automaticamente a partir do importador do documento.';
                }
            } elseif ($cnpjEmit && $cnpjPdf && $cnpjEmit !== $cnpjPdf) {
                $avisos[] = 'O importador do documento ('
                    . ($di['importador']['nome'] ?? $cnpjPdf)
                    . ') é diferente do emitente informado. Verifique os dados da empresa.';
            }
        }
    } catch (Exception $e) {
        $erros[] = "Erro ao processar arquivo: " . $e->getMessage();
    }
}

// Se não tem arquivo ou falhou, cria estrutura vazia
if (!$di) {
    $di = [
        'tipo'            => $tipoDoc,
        'numero'          => '',
        'dataRegistro'    => date('Y-m-d'),
        'dataDesembaraco' => date('Y-m-d'),
        'localDesembaraco'=> '',
        'ufDesembaraco'   => 'SP',
        'viaTransporte'   => '1',
        'vAfrmm'          => '0.00',
        'tpIntermedio'    => '1',
        'cnpjAdquirente'  => '',
        'ufTerceiro'      => '',
        'importador'      => [],
        'adicoes'         => [[
            'nAdicao'=>'1','nSeqAdic'=>'1','ncm'=>'','descricao'=>'','quantidade'=>'1.0000','unidade'=>'UN',
            'vTotal'=>'0.00','cExportador'=>'EXP001','nomeExportador'=>'','cFabricante'=>'FAB001',
            'vDescDI'=>'0.00','nDraw'=>'','cfop'=>'3101','orig'=>'2',
            'ii_base'=>'0.00','ii_aliq'=>'0.00','ii_valor'=>'0.00',
            'ipi_base'=>'0.00','ipi_aliq'=>'0.00','ipi_valor'=>'0.00','ipi_cst'=>'49','ipi_cenq'=>'999',
            'pis_base'=>'0.00','pis_aliq'=>'0.00','pis_valor'=>'0.00','pis_cst'=>'07',
            'cofins_base'=>'0.00','cofins_aliq'=>'0.00','cofins_valor'=>'0.00','cofins_cst'=>'07',
            'icms_base'=>'0.00','icms_aliq'=>'0.00','icms_valor'=>'0.00','icms_cst'=>'90',
            'vIOF'=>'0.00','vDespAdu'=>'0.00','vFrete'=>'0.00','vSeg'=>'0.00','vOutro'=>'0.00',
        ]],
    ];
}

$cfops = [
    '3101'=>'3.101 - Compra para industrialização',
    '3102'=>'3.102 - Compra para comercialização',
    '3126'=>'3.126 - Compra para utilização em serviço',
    '3127'=>'3.127 - Compra sob regime de drawback',
    '3201'=>'3.201 - Devolução de venda de produção',
    '3301'=>'3.301 - Compra de ativo imobilizado',
    '3401'=>'3.401 - Compra para uso ou consumo',
    '3551'=>'3.551 - Compra de bem para ativo imobilizado',
    '3556'=>'3.556 - Compra de material para uso/consumo',
    '3930'=>'3.930 - Regime aduaneiro especial',
];

$vias = ['1'=>'1-Marítima','2'=>'2-Fluvial','3'=>'3-Lacustre','4'=>'4-Aérea','5'=>'5-Postal',
         '6'=>'6-Ferroviária','7'=>'7-Rodoviária','8'=>'8-Conduto','9'=>'9-Meios Próprios',
         '10'=>'10-Ficta','11'=>'11-Courier','12'=>'12-Hand Carry'];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<?php $pageTitle = 'Navagio Comex System — Revisar Itens'; include __DIR__ . '/partials/head.php'; ?>
</head>
<body class="theme-aduaneiro">

<?php $navBack = 'index.php'; include __DIR__ . '/partials/navbar.php'; ?>

<div class="container pb-5">

  <?php $currentStep = 2; include __DIR__ . '/partials/steps.php'; ?>

  <?php foreach ($erros as $e): ?>
  <div class="alert alert-warning"><i class="bi bi-exclamation-triangle me-2"></i><?= htmlspecialchars($e) ?> — verifique os campos e ajuste se necessário.</div>
  <?php endforeach; ?>

  <?php foreach ($avisos as $a): ?>
  <div class="alert alert-info py-2"><i class="bi bi-info-circle me-2"></i><?= htmlspecialchars($a) ?></div>
  <?php endforeach; ?>

  <?php if ($di && !$semArquivo && empty($erros)): ?>
  <div class="alert alert-success py-2">
    <i class="bi bi-check-circle me-2"></i>
    <?php if ($arquivoFonte === 'PDF'): ?>
      PDF processado com sucesso! Dados extraídos automaticamente do extrato — revise antes de gerar o XML.
    <?php else: ?>
      Arquivo processado com sucesso! Revise os dados abaixo antes de gerar o XML.
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <form method="POST" action="gerar.php" id="frmStep2">

    <!-- Dados do emitente em campos hidden -->
    <?php foreach ($emitFields as $f): ?>
    <input type="hidden" name="<?= $f ?>" value="<?= htmlspecialchars($_SESSION['emit'][$f] ?? '') ?>">
    <?php endforeach; ?>

    <div class="row g-4">
      <div class="col-lg-8">

        <!-- Dados da DI/DUIMP -->
        <div class="card mb-4">
          <div class="card-header py-3">
            <i class="bi bi-file-text me-2"></i>
            Dados da <?= htmlspecialchars($di['tipo']) ?> 
            <?php if ($di['numero']): ?>
              <span class="badge bg-light text-dark ms-2"><?= htmlspecialchars($di['numero']) ?></span>
            <?php endif; ?>
          </div>
          <div class="card-body p-4">
            <input type="hidden" name="di_tipo" value="<?= htmlspecialchars($di['tipo']) ?>">
            <div class="row g-3">
              <div class="col-md-5">
                <label class="form-label">Número da <?= $di['tipo'] ?> *</label>
                <input type="text" class="form-control" name="di_numero" value="<?= htmlspecialchars($di['numero']) ?>" required>
              </div>
              <div class="col-md-3">
                <label class="form-label">Data Registro *</label>
                <input type="date" class="form-control" name="di_dataRegistro" value="<?= htmlspecialchars($di['dataRegistro']) ?>" required>
              </div>
              <div class="col-md-4">
                <label class="form-label">Data Desembaraço *</label>
                <input type="date" class="form-control" name="di_dataDesembaraco" value="<?= htmlspecialchars($di['dataDesembaraco']) ?>" required>
              </div>
              <div class="col-md-5">
                <label class="form-label">Local de Desembaraço *</label>
                <input type="text" class="form-control" name="di_local" value="<?= htmlspecialchars($di['localDesembaraco']) ?>" placeholder="Ex: PORTO DE SANTOS" required>
              </div>
              <div class="col-md-2">
                <label class="form-label">UF Desemb. *</label>
                <select class="form-select" name="di_uf">
                  <?php
                  $ufs = ['AC','AL','AP','AM','BA','CE','DF','ES','GO','MA','MT','MS','MG','PA','PB','PR','PE','PI','RJ','RN','RS','RO','RR','SC','SP','SE','TO'];
                  foreach ($ufs as $uf) {
                      $sel = ($di['ufDesembaraco'] ?? 'SP') === $uf ? 'selected' : '';
                      echo "<option value=\"$uf\" $sel>$uf</option>";
                  }
                  ?>
                </select>
              </div>
              <div class="col-md-5">
                <label class="form-label">Via de Transporte *</label>
                <select class="form-select" name="di_via">
                  <?php foreach ($vias as $k => $v): ?>
                  <option value="<?= $k ?>" <?= ($di['viaTransporte'] ?? '1') === $k ? 'selected' : '' ?>><?= $v ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-3">
                <label class="form-label">AFRMM (R$)</label>
                <input type="text" class="form-control" name="di_afrmm" value="<?= htmlspecialchars($di['vAfrmm'] ?? '0.00') ?>">
              </div>
              <div class="col-md-4">
                <label class="form-label">Tipo Intermediário *</label>
                <select class="form-select" name="di_tpIntermedio">
                  <option value="1" <?= ($di['tpIntermedio'] ?? '1') === '1' ? 'selected' : '' ?>>1 - Importação própria</option>
                  <option value="2" <?= ($di['tpIntermedio'] ?? '1') === '2' ? 'selected' : '' ?>>2 - Conta e ordem</option>
                  <option value="3" <?= ($di['tpIntermedio'] ?? '1') === '3' ? 'selected' : '' ?>>3 - Encomenda</option>
                </select>
              </div>
              <div class="col-md-5" id="cnpjAdqArea" style="<?= ($di['tpIntermedio'] ?? '1') === '1' ? 'display:none' : '' ?>">
                <label class="form-label">CNPJ Adquirente/Encomendante</label>
                <input type="text" class="form-control" name="di_cnpjAdquirente" value="<?= htmlspecialchars($di['cnpjAdquirente'] ?? '') ?>">
              </div>
              <div class="col-md-3" id="ufTerceiroArea" style="<?= ($di['tpIntermedio'] ?? '1') === '1' ? 'display:none' : '' ?>">
                <label class="form-label">UF Terceiro</label>
                <select class="form-select" name="di_ufTerceiro">
                  <?php foreach ($ufs as $uf): ?>
                  <option value="<?= $uf ?>" <?= ($di['ufTerceiro'] ?? '') === $uf ? 'selected' : '' ?>><?= $uf ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
          </div>
        </div>

        <!-- ITENS -->
        <div class="card">
          <div class="card-header-accent card-header py-3 d-flex justify-content-between align-items-center">
            <span><i class="bi bi-list-ul me-2"></i>Itens / Adições</span>
            <button type="button" class="btn btn-sm btn-light" onclick="adicionarItem()">
              <i class="bi bi-plus-circle me-1"></i>Adicionar Item
            </button>
          </div>
          <div class="card-body p-4">
            <div id="itensContainer">
              <?php foreach ($di['adicoes'] as $idx => $ad): ?>
              <?php include __DIR__ . '/partials/item_form.php'; ?>
              <?php endforeach; ?>
            </div>
          </div>
        </div>

      </div>

      <div class="col-lg-4">

        <!-- Resumo emitente -->
        <div class="card mb-4">
          <div class="card-header py-3"><i class="bi bi-building me-2"></i>Emitente</div>
          <div class="card-body p-3 small">
            <strong><?= htmlspecialchars($_SESSION['emit']['emit_nome'] ?? '') ?></strong><br>
            CNPJ: <?= htmlspecialchars($_SESSION['emit']['emit_cnpj'] ?? '') ?><br>
            IE: <?= htmlspecialchars($_SESSION['emit']['emit_ie'] ?? '') ?><br>
            <?= htmlspecialchars($_SESSION['emit']['emit_municipio'] ?? '') ?>/<?= htmlspecialchars($_SESSION['emit']['emit_uf'] ?? '') ?><br>
            <span class="badge bg-<?= ($_SESSION['emit']['tpAmb'] ?? '2') === '1' ? 'danger' : 'warning text-dark' ?> mt-1">
              <?= ($_SESSION['emit']['tpAmb'] ?? '2') === '1' ? 'PRODUÇÃO' : 'HOMOLOGAÇÃO' ?>
            </span>
          </div>
        </div>

        <!-- Totais -->
        <div class="card mb-4">
          <div class="card-header py-3"><i class="bi bi-calculator me-2"></i>Totais</div>
          <div class="card-body p-3">
            <div class="totais-box" id="totaisBox">
              <div class="total-line"><span>Valor produtos</span><span id="t_vProd">R$ 0,00</span></div>
              <div class="total-line"><span>Imposto Importação (II)</span><span id="t_vII">R$ 0,00</span></div>
              <div class="total-line"><span>IPI</span><span id="t_vIPI">R$ 0,00</span></div>
              <div class="total-line"><span>PIS</span><span id="t_vPIS">R$ 0,00</span></div>
              <div class="total-line"><span>COFINS</span><span id="t_vCOFINS">R$ 0,00</span></div>
              <div class="total-line"><span>ICMS</span><span id="t_vICMS">R$ 0,00</span></div>
              <div class="total-line grand"><span>Total NF-e</span><span id="t_vNF">R$ 0,00</span></div>
            </div>
          </div>
        </div>

        <div class="form-actions">
          <button type="submit" class="btn btn-success btn-action-next">
            Gerar NF-e (XML + TXT) <i class="bi bi-download ms-1"></i>
          </button>
          <a href="index.php" class="btn btn-outline-secondary btn-sm ms-2">
            <i class="bi bi-arrow-left me-1"></i>Voltar
          </a>
        </div>

      </div>
    </div>
  </form>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>

<!-- Template de item para JS -->
<template id="itemTemplate">
<?php
$idx = '__IDX__';
$ad = [
    'nAdicao'=>'','nSeqAdic'=>'1','ncm'=>'','descricao'=>'','quantidade'=>'1.0000','unidade'=>'UN',
    'vTotal'=>'0.00','cExportador'=>'EXP001','nomeExportador'=>'','cFabricante'=>'FAB001',
    'vDescDI'=>'0.00','nDraw'=>'','cfop'=>'3101','orig'=>'2',
    'ii_base'=>'0.00','ii_aliq'=>'0.00','ii_valor'=>'0.00',
    'ipi_base'=>'0.00','ipi_aliq'=>'0.00','ipi_valor'=>'0.00','ipi_cst'=>'49','ipi_cenq'=>'999',
    'pis_base'=>'0.00','pis_aliq'=>'0.00','pis_valor'=>'0.00','pis_cst'=>'07',
    'cofins_base'=>'0.00','cofins_aliq'=>'0.00','cofins_valor'=>'0.00','cofins_cst'=>'07',
    'icms_base'=>'0.00','icms_aliq'=>'0.00','icms_valor'=>'0.00','icms_cst'=>'90',
    'vIOF'=>'0.00','vDespAdu'=>'0.00','vFrete'=>'0.00','vSeg'=>'0.00','vOutro'=>'0.00',
];
include __DIR__ . '/partials/item_form.php';
?>
</template>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
let itemCount = <?= count($di['adicoes']) ?>;

// Visibilidade CNPJ adquirente
document.querySelector('[name="di_tpIntermedio"]').addEventListener('change', function() {
  const show = this.value !== '1';
  document.getElementById('cnpjAdqArea').style.display = show ? '' : 'none';
  document.getElementById('ufTerceiroArea').style.display = show ? '' : 'none';
});

function adicionarItem() {
  const tpl = document.getElementById('itemTemplate').innerHTML;
  const html = tpl.replace(/__IDX__/g, itemCount);
  const div = document.createElement('div');
  div.innerHTML = html;
  document.getElementById('itensContainer').appendChild(div.firstElementChild);
  // Atualiza o número do item
  div.firstElementChild.querySelector('.item-num').textContent = 'Item ' + (itemCount + 1);
  itemCount++;
  recalcularTotais();
}

function removerItem(btn) {
  if (document.querySelectorAll('.item-card').length <= 1) {
    alert('A NF-e precisa ter pelo menos um item.');
    return;
  }
  btn.closest('.item-card').remove();
  recalcularTotais();
}

function recalcularTotais() {
  let vProd=0, vII=0, vIPI=0, vPIS=0, vCOFINS=0, vICMS=0;
  document.querySelectorAll('.item-card').forEach(card => {
    vProd   += parseFloat(card.querySelector('[name$="[vTotal]"]')?.value || 0);
    vII     += parseFloat(card.querySelector('[name$="[ii_valor]"]')?.value || 0);
    vIPI    += parseFloat(card.querySelector('[name$="[ipi_valor]"]')?.value || 0);
    vPIS    += parseFloat(card.querySelector('[name$="[pis_valor]"]')?.value || 0);
    vCOFINS += parseFloat(card.querySelector('[name$="[cofins_valor]"]')?.value || 0);
    vICMS   += parseFloat(card.querySelector('[name$="[icms_valor]"]')?.value || 0);
  });
  const vNF = vProd + vII + vIPI;
  const fmt = v => 'R$ ' + v.toLocaleString('pt-BR', {minimumFractionDigits:2, maximumFractionDigits:2});
  document.getElementById('t_vProd').textContent    = fmt(vProd);
  document.getElementById('t_vII').textContent      = fmt(vII);
  document.getElementById('t_vIPI').textContent     = fmt(vIPI);
  document.getElementById('t_vPIS').textContent     = fmt(vPIS);
  document.getElementById('t_vCOFINS').textContent  = fmt(vCOFINS);
  document.getElementById('t_vICMS').textContent    = fmt(vICMS);
  document.getElementById('t_vNF').textContent      = fmt(vNF);
}

document.getElementById('itensContainer').addEventListener('input', recalcularTotais);
recalcularTotais();
</script>
</body>
</html>
