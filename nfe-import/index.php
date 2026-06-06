<?php
require_once __DIR__ . '/bootstrap.php';

// Se vier do step2 com erro de volta ao início
$erro = $_SESSION['erro'] ?? '';
unset($_SESSION['erro']);

// Dados salvos de sessão anterior
$emit = $_SESSION['emit'] ?? [];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<?php $pageTitle = 'Navagio Comex System — Gerador de XML de Importação'; include __DIR__ . '/partials/head.php'; ?>
</head>
<body class="theme-aduaneiro">

<?php include __DIR__ . '/partials/navbar.php'; ?>

<div class="container pb-5">

  <?php $currentStep = 1; include __DIR__ . '/partials/steps.php'; ?>

  <?php if ($erro): ?>
  <div class="alert alert-danger alert-dismissible fade show" role="alert">
    <i class="bi bi-exclamation-triangle me-2"></i><?= htmlspecialchars($erro) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
  <?php endif; ?>

  <form method="POST" action="step2.php" enctype="multipart/form-data" id="frmMain">

    <div class="row g-4">

      <!-- Coluna esquerda: dados da empresa -->
      <div class="col-lg-7">
        <div class="card">
          <div class="card-header py-3">
            <i class="bi bi-building me-2"></i>Dados do Importador (Emitente da NF-e)
          </div>
          <div class="card-body p-4">

            <div class="section-title">Identificação</div>
            <div class="row g-3 mb-3">
              <div class="col-md-6">
                <label class="form-label">CNPJ *</label>
                <div class="input-group">
                  <input type="text" class="form-control" name="emit_cnpj" id="cnpj" placeholder="00.000.000/0000-00"
                    value="<?= htmlspecialchars($emit['emit_cnpj'] ?? '') ?>" required maxlength="18">
                  <span class="input-group-text px-2" id="cnpjSpinner" style="display:none">
                    <span class="spinner-border spinner-border-sm text-secondary"></span>
                  </span>
                  <span class="input-group-text px-2 text-success" id="cnpjOk" style="display:none">
                    <i class="bi bi-check-circle-fill"></i>
                  </span>
                  <span class="input-group-text px-2 text-danger" id="cnpjErr" style="display:none">
                    <i class="bi bi-x-circle-fill"></i>
                  </span>
                </div>
                <div id="cnpjMsg" class="form-text text-danger" style="display:none"></div>
              </div>
              <div class="col-md-6">
                <label class="form-label">Inscrição Estadual *
                  <span id="ieBadge" class="badge bg-secondary ms-1" style="display:none;font-size:.65rem">Auto</span>
                </label>
                <div class="input-group">
                  <input type="text" class="form-control" name="emit_ie" id="emit_ie"
                    placeholder="Preenchido automaticamente"
                    value="<?= htmlspecialchars($emit['emit_ie'] ?? '') ?>" required>
                  <span class="input-group-text px-2" id="ieSpinner" style="display:none" title="Buscando IE...">
                    <span class="spinner-border spinner-border-sm text-secondary"></span>
                  </span>
                  <span class="input-group-text px-2 text-success" id="ieOk" style="display:none" title="IE encontrada">
                    <i class="bi bi-check-circle-fill"></i>
                  </span>
                  <span class="input-group-text px-2 text-warning" id="ieWarn" style="display:none" title="IE não encontrada">
                    <i class="bi bi-exclamation-circle-fill"></i>
                  </span>
                </div>
                <div id="ieMsg" class="form-text" style="display:none"></div>
              </div>
              <div class="col-12">
                <label class="form-label">Razão Social *</label>
                <input type="text" class="form-control" name="emit_nome"
                  value="<?= htmlspecialchars($emit['emit_nome'] ?? '') ?>" required maxlength="60">
              </div>
              <div class="col-md-6">
                <label class="form-label">Nome Fantasia</label>
                <input type="text" class="form-control" name="emit_fantasia"
                  value="<?= htmlspecialchars($emit['emit_fantasia'] ?? '') ?>" maxlength="60">
              </div>
              <div class="col-md-3">
                <label class="form-label">CRT *</label>
                <select class="form-select" name="emit_crt" required>
                  <option value="1" <?= ($emit['emit_crt'] ?? '3') === '1' ? 'selected' : '' ?>>1 - Simples Nacional</option>
                  <option value="2" <?= ($emit['emit_crt'] ?? '3') === '2' ? 'selected' : '' ?>>2 - Simples Exc.</option>
                  <option value="3" <?= ($emit['emit_crt'] ?? '3') === '3' ? 'selected' : '' ?>>3 - Regime Normal</option>
                </select>
              </div>
              <div class="col-md-3">
                <label class="form-label">Telefone</label>
                <input type="text" class="form-control" name="emit_fone" placeholder="11999999999"
                  value="<?= htmlspecialchars($emit['emit_fone'] ?? '') ?>">
              </div>
            </div>

            <div class="section-title">Endereço</div>
            <div class="row g-3 mb-3">
              <div class="col-md-7">
                <label class="form-label">Logradouro *</label>
                <input type="text" class="form-control" name="emit_logradouro"
                  value="<?= htmlspecialchars($emit['emit_logradouro'] ?? '') ?>" required maxlength="60">
              </div>
              <div class="col-md-2">
                <label class="form-label">Número *</label>
                <input type="text" class="form-control" name="emit_numero"
                  value="<?= htmlspecialchars($emit['emit_numero'] ?? '') ?>" required>
              </div>
              <div class="col-md-3">
                <label class="form-label">Complemento</label>
                <input type="text" class="form-control" name="emit_complemento"
                  value="<?= htmlspecialchars($emit['emit_complemento'] ?? '') ?>">
              </div>
              <div class="col-md-4">
                <label class="form-label">Bairro *</label>
                <input type="text" class="form-control" name="emit_bairro"
                  value="<?= htmlspecialchars($emit['emit_bairro'] ?? '') ?>" required>
              </div>
              <div class="col-md-4">
                <label class="form-label">Município *</label>
                <input type="text" class="form-control" name="emit_municipio"
                  value="<?= htmlspecialchars($emit['emit_municipio'] ?? '') ?>" required maxlength="60">
              </div>
              <div class="col-md-2">
                <label class="form-label">UF *</label>
                <select class="form-select" name="emit_uf" required>
                  <?php
                  $ufs = ['AC','AL','AP','AM','BA','CE','DF','ES','GO','MA','MT','MS','MG','PA','PB','PR','PE','PI','RJ','RN','RS','RO','RR','SC','SP','SE','TO'];
                  foreach ($ufs as $uf) {
                      $sel = ($emit['emit_uf'] ?? 'SP') === $uf ? 'selected' : '';
                      echo "<option value=\"$uf\" $sel>$uf</option>";
                  }
                  ?>
                </select>
              </div>
              <div class="col-md-2">
                <label class="form-label">CEP *</label>
                <input type="text" class="form-control" name="emit_cep" placeholder="00000000"
                  value="<?= htmlspecialchars($emit['emit_cep'] ?? '') ?>" required>
              </div>
              <div class="col-md-4">
                <label class="form-label">Cód. IBGE Município *
                  <span class="label-help" title="Código IBGE de 7 dígitos. Ex: São Paulo = 3550308">(?) código de 7 dígitos</span>
                </label>
                <input type="text" class="form-control" name="emit_cmun" placeholder="Ex: 3550308"
                  value="<?= htmlspecialchars($emit['emit_cmun'] ?? '') ?>" required maxlength="7">
              </div>
            </div>

            <div class="section-title">Configuração da NF-e</div>
            <div class="row g-3">
              <div class="col-md-3">
                <label class="form-label">Série *</label>
                <input type="number" class="form-control" name="serie" value="<?= $emit['serie'] ?? '1' ?>" min="1" max="999" required>
              </div>
              <div class="col-md-4">
                <label class="form-label">Número da NF-e *</label>
                <input type="number" class="form-control" name="numero_nf" value="<?= $emit['numero_nf'] ?? '1' ?>" min="1" required>
              </div>
              <div class="col-md-5">
                <label class="form-label">Ambiente *</label>
                <select class="form-select" name="tpAmb">
                  <option value="2" <?= ($emit['tpAmb'] ?? '2') === '2' ? 'selected' : '' ?>>2 - Homologação (Teste)</option>
                  <option value="1" <?= ($emit['tpAmb'] ?? '2') === '1' ? 'selected' : '' ?>>1 - Produção</option>
                </select>
              </div>
              <div class="col-12">
                <label class="form-label">Informações Adicionais (infCpl)</label>
                <textarea class="form-control" name="info_adicional" rows="2" maxlength="2000"><?= htmlspecialchars($emit['info_adicional'] ?? '') ?></textarea>
              </div>
            </div>

          </div>
        </div>
      </div>

      <!-- Coluna direita: upload -->
      <div class="col-lg-5">
        <div class="card h-100">
          <div class="card-header py-3">
            <i class="bi bi-globe-americas me-2"></i>Arquivo DI / DUIMP
          </div>
          <div class="card-body p-4 d-flex flex-column">

            <div class="mb-3">
              <label class="form-label">Tipo do documento *</label>
              <div class="doc-type-stamps" role="radiogroup" aria-label="Tipo do documento">
                <input type="radio" name="tipo_doc" id="tipoDI" value="DI" checked>
                <label class="doc-stamp-label" for="tipoDI">
                  <span class="badge badge-di">DI</span> Declaração de Importação
                </label>
                <input type="radio" name="tipo_doc" id="tipoDUimp" value="DUIMP">
                <label class="doc-stamp-label duimp-stamp" for="tipoDUimp">
                  <span class="badge badge-duimp">DUIMP</span> DUIMP
                </label>
              </div>
            </div>

            <div class="upload-zone mb-2" id="uploadArea" role="button" tabindex="0"
              aria-label="Selecionar arquivo DI ou DUIMP"
              onclick="document.getElementById('arquivo').click()">
              <div class="upload-zone-icon" id="uploadZoneIcon">
                <i class="bi bi-cloud-arrow-up"></i>
              </div>
              <p class="upload-zone-title mb-0" id="uploadText">Arraste o arquivo ou clique para selecionar</p>
              <p class="upload-zone-formats" id="uploadHint">DI: .xml, .pdf &nbsp;·&nbsp; DUIMP: .json, .pdf</p>
            </div>
            <input type="file" id="arquivo" name="arquivo" class="d-none" accept=".xml,.json,.pdf">
            <p class="doc-note mt-2 mb-0">
              <i class="bi bi-info-circle"></i>
              <span>Extratos PDF do Siscomex e Portal Único são lidos automaticamente.</span>
            </p>

            <div class="alert alert-success py-2 px-3 small mt-3" id="docPreview" style="display:none">
              <div class="d-flex align-items-start gap-2">
                <span id="docPreviewSpinner" style="display:none"><span class="spinner-border spinner-border-sm"></span></span>
                <i class="bi bi-file-earmark-check-fill mt-1" id="docPreviewIcon"></i>
                <div class="flex-grow-1">
                  <strong id="docPreviewTitle">Documento detectado</strong>
                  <div id="docPreviewBody" class="mt-1"></div>
                </div>
              </div>
            </div>

            <div class="alert alert-info py-2 px-3 small mb-3" id="fileInfo" style="display:none!important">
              <i class="bi bi-file-check me-1"></i>
              <span id="fileName"></span>
            </div>

            <hr>

            <div class="mt-2">
              <p class="section-title">Sem arquivo?</p>
              <p class="doc-panel-note mb-2">Prossiga sem anexo e preencha os dados manualmente na próxima etapa.</p>
              <div class="form-check">
                <input class="form-check-input" type="checkbox" id="semArquivo" name="sem_arquivo" value="1">
                <label class="form-check-label small" for="semArquivo">Continuar sem arquivo</label>
              </div>
            </div>

            <div class="form-actions mt-auto">
              <button type="submit" class="btn btn-primary btn-action-next">
                Próximo: Revisar Itens <i class="bi bi-arrow-right ms-1"></i>
              </button>
            </div>
          </div>
        </div>
      </div>

    </div>
  </form>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// ─── Upload / Drag & Drop ────────────────────────────────────────────────────
const input = document.getElementById('arquivo');
const area  = document.getElementById('uploadArea');
const zoneIcon = document.getElementById('uploadZoneIcon');
const text  = document.getElementById('uploadText');
const hint  = document.getElementById('uploadHint');

input.addEventListener('change', () => {
  if (input.files.length) {
    const f = input.files[0];
    area.classList.add('has-file');
    if (zoneIcon) zoneIcon.innerHTML = '<i class="bi bi-file-earmark-check"></i>';
    text.textContent = f.name;
    hint.textContent = (f.size / 1024).toFixed(1) + ' KB';
    const low = f.name.toLowerCase();
    if (low.endsWith('.json') || low.includes('duimp')) {
      document.getElementById('tipoDUimp').checked = true;
    } else {
      document.getElementById('tipoDI').checked = true;
    }
    if (low.endsWith('.pdf')) {
      hint.textContent = (f.size / 1024).toFixed(1) + ' KB — lendo PDF e buscando dados...';
    }
    previewDocumento(f);
  } else {
    document.getElementById('docPreview').style.display = 'none';
  }
});

async function parseApiJson(res) {
  const raw = await res.text();
  if (!raw.trim()) {
    throw new Error('Servidor retornou resposta vazia. Abra /verificar.php no site ou use XML/JSON em vez de PDF.');
  }
  try {
    return JSON.parse(raw);
  } catch {
    throw new Error('Resposta invalida do servidor. Se for PDF, este hosting pode nao ter Python — use o XML da DI.');
  }
}

async function previewDocumento(file) {
  const box = document.getElementById('docPreview');
  const body = document.getElementById('docPreviewBody');
  const spinner = document.getElementById('docPreviewSpinner');
  const icon = document.getElementById('docPreviewIcon');

  box.style.display = '';
  box.className = 'alert alert-info py-2 px-3 small mt-3';
  spinner.style.display = '';
  icon.style.display = 'none';
  body.textContent = 'Lendo documento e buscando dados do importador...';

  const fd = new FormData();
  fd.append('arquivo', file);
  fd.append('tipo_doc', document.querySelector('[name="tipo_doc"]:checked').value);

  try {
    const res = await fetch('api/preview_documento.php', { method: 'POST', body: fd, credentials: 'same-origin' });
    const d = await parseApiJson(res);
    spinner.style.display = 'none';
    icon.style.display = '';

    if (d.login) throw new Error('Sessao expirada. Faca login novamente.');
    if (!res.ok || d.ok === false) throw new Error(d.error || 'Erro ao ler documento');

    if (d.tipo === 'DUIMP') document.getElementById('tipoDUimp').checked = true;
    else document.getElementById('tipoDI').checked = true;

    const fmt = v => 'R$ ' + parseFloat(v).toLocaleString('pt-BR', {minimumFractionDigits:2});
    body.innerHTML =
      `<strong>${d.tipo}</strong> nº <code>${d.numero}</code> — ${d.nItens} item(ns) — ${fmt(d.vTotal)}` +
      (d.local ? `<br><span class="text-muted">Local: ${d.local}</span>` : '');

    if (d.importador?.cnpj) {
      body.innerHTML += `<br><i class="bi bi-building me-1"></i>Importador: <strong>${d.importador.nome || d.importador.cnpj}</strong>`;
      const cnpjRaw = d.importador.cnpj.replace(/\D/g, '');
      cnpjInput.value = maskCnpj(cnpjRaw);
      body.innerHTML += '<br><span class="text-success"><i class="bi bi-arrow-repeat me-1"></i>Buscando CNPJ, IE e endereço na Receita...</span>';
      await buscarCnpj(cnpjRaw);
      box.className = 'alert alert-success py-2 px-3 small mt-3';
      body.innerHTML += '<br><span class="text-success"><i class="bi bi-check-circle me-1"></i>Dados da empresa preenchidos automaticamente.</span>';
    } else {
      box.className = 'alert alert-warning py-2 px-3 small mt-3';
      body.innerHTML += '<br><span class="text-warning">CNPJ do importador não encontrado — preencha manualmente.</span>';
    }

    if (d.info_adicional) {
      const info = document.querySelector('[name="info_adicional"]');
      if (info && !info.value.trim()) info.value = d.info_adicional;
    }
  } catch (e) {
    spinner.style.display = 'none';
    icon.style.display = '';
    box.className = 'alert alert-warning py-2 px-3 small mt-3';
    body.textContent = e.message;
  }
}
area.addEventListener('dragover', e => { e.preventDefault(); area.classList.add('drag'); });
area.addEventListener('dragleave', () => area.classList.remove('drag'));
area.addEventListener('drop', e => {
  e.preventDefault(); area.classList.remove('drag');
  if (e.dataTransfer.files.length) {
    const dt = new DataTransfer(); dt.items.add(e.dataTransfer.files[0]);
    input.files = dt.files; input.dispatchEvent(new Event('change'));
  }
});
area.addEventListener('keydown', e => {
  if (e.key === 'Enter' || e.key === ' ') {
    e.preventDefault();
    input.click();
  }
});

// ─── CNPJ: máscara + busca automática (BrasilAPI) ────────────────────────────
const cnpjInput = document.getElementById('cnpj');

function maskCnpj(v) {
  v = v.replace(/\D/g,'').slice(0,14);
  return v.replace(/^(\d{2})(\d)/,             '$1.$2')
           .replace(/^(\d{2})\.(\d{3})(\d)/,   '$1.$2.$3')
           .replace(/\.(\d{3})(\d)/,            '.$1/$2')
           .replace(/(\d{4})(\d)/,              '$1-$2');
}

cnpjInput.addEventListener('input', function() {
  const raw = this.value.replace(/\D/g,'');
  this.value = maskCnpj(this.value);
  if (raw.length === 14) buscarCnpj(raw);
  else resetStatus();
});

function resetStatus() {
  ['cnpjSpinner','cnpjOk','cnpjErr'].forEach(id => document.getElementById(id).style.display = 'none');
  const msg = document.getElementById('cnpjMsg');
  msg.style.display = 'none'; msg.textContent = '';
}

async function buscarCnpj(cnpj) {
  resetStatus();
  document.getElementById('cnpjSpinner').style.display = '';
  try {
    // 1. Verifica cadastro local primeiro (gratuito, instantâneo)
    const local = await fetch(`api/importador.php?cnpj=${cnpj}`);
    if (local.ok) {
      const d = await local.json();
      document.getElementById('cnpjSpinner').style.display = 'none';
      preencherDeImportador(d);
      document.getElementById('cnpjOk').style.display = '';
      return;
    }
    // 2. Fallback: BrasilAPI + consultar.io
    const res = await fetch(`api/cnpj.php?cnpj=${cnpj}`);
    document.getElementById('cnpjSpinner').style.display = 'none';
    const d = await res.json();
    if (!res.ok) throw new Error(d.error || `CNPJ não encontrado na Receita Federal`);
    preencherEmpresa(d);
    document.getElementById('cnpjOk').style.display = '';
  } catch(e) {
    document.getElementById('cnpjSpinner').style.display = 'none';
    document.getElementById('cnpjErr').style.display = '';
    const msg = document.getElementById('cnpjMsg');
    msg.textContent = e.message; msg.style.display = '';
  }
}

function preencherDeImportador(d) {
  // Preenche a partir do cadastro local (campos ligeiramente diferentes)
  setField('emit_nome',       d.nome       || '');
  setField('emit_fantasia',   d.fantasia   || '');
  setField('emit_ie',         d.ie         || '');
  setField('emit_crt',        d.crt        || '3');
  setField('emit_fone',       d.fone       || '');
  setField('emit_logradouro', d.logradouro || '');
  setField('emit_numero',     d.numero     || '');
  setField('emit_complemento',d.complemento|| '');
  setField('emit_bairro',     d.bairro     || '');
  setField('emit_municipio',  d.municipio  || '');
  setField('emit_uf',         d.uf         || '');
  setField('emit_cep',        d.cep        || '');
  setField('emit_cmun',       d.cmun       || '');
  // IE badge
  document.getElementById('ieBadge').style.display = '';
  document.getElementById('ieOk').style.display    = '';
  // Highlight
  ['emit_nome','emit_ie','emit_logradouro','emit_bairro','emit_municipio','emit_uf','emit_cep','emit_cmun']
    .forEach(highlight);
}

function setField(name, val) {
  if (val === undefined || val === null || val === '') return;
  const el = document.querySelector(`[name="${name}"]`);
  if (!el) return;
  if (el.tagName === 'SELECT') {
    for (const opt of el.options) {
      if (opt.value.toUpperCase() === String(val).toUpperCase()) { el.value = opt.value; return; }
    }
  } else {
    el.value = String(val).trim();
  }
}

function highlight(name) {
  const el = document.querySelector(`[name="${name}"]`);
  if (!el || !el.value) return;
  el.style.transition = 'background .4s';
  el.style.background = '#d1fae5';
  setTimeout(() => el.style.background = '', 2000);
}

function preencherEmpresa(d) {
  // Nome / fantasia
  setField('emit_nome',       d.razao_social || '');
  setField('emit_fantasia',   d.nome_fantasia || '');

  // Endereço — BrasilAPI retorna descricao_tipo_de_logradouro + logradouro separados
  const logr = [d.descricao_tipo_de_logradouro, d.logradouro].filter(Boolean).join(' ');
  setField('emit_logradouro', logr || d.logradouro || '');
  setField('emit_numero',     d.numero       || 'S/N');
  setField('emit_complemento',d.complemento  || '');
  setField('emit_bairro',     d.bairro       || '');
  setField('emit_municipio',  d.municipio    || '');
  setField('emit_uf',         d.uf           || '');
  setField('emit_cep',        (d.cep || '').replace(/\D/g,''));
  setField('emit_fone',       (d.ddd_telefone_1 || '').replace(/\D/g,''));

  // Código IBGE — BrasilAPI já retorna no campo codigo_municipio_ibge
  if (d.codigo_municipio_ibge) {
    setField('emit_cmun', d.codigo_municipio_ibge);
  } else if (d.municipio && d.uf) {
    buscarIbge(d.municipio, d.uf); // fallback assíncrono
  }

  // IE vinda da API (cnpj.ws traz inscrição estadual)
  if (d.ie) {
    setField('emit_ie', d.ie);
    document.getElementById('ieOk').style.display = '';
    document.getElementById('ieBadge').style.display = '';
    highlight('emit_ie');
  }

  // Animação verde nos campos
  ['emit_nome','emit_fantasia','emit_logradouro','emit_numero','emit_complemento',
   'emit_bairro','emit_municipio','emit_uf','emit_cep','emit_fone','emit_cmun','emit_ie']
    .forEach(highlight);

  // Busca IE via consultar.io se ainda não veio da API
  const cnpjRaw = cnpjInput.value.replace(/\D/g,'');
  const uf = (d.uf || '').trim().toUpperCase();
  const ieAtual = document.getElementById('emit_ie').value.replace(/\D/g,'');
  if (!ieAtual && cnpjRaw.length === 14 && uf) buscarIE(cnpjRaw, uf);
}

// ─── IE: busca via consultar.io (proxy PHP) ──────────────────────────────────
function resetIEStatus() {
  ['ieSpinner','ieOk','ieWarn'].forEach(id => document.getElementById(id).style.display = 'none');
  const msg = document.getElementById('ieMsg');
  msg.style.display = 'none'; msg.textContent = '';
  document.getElementById('ieBadge').style.display = 'none';
}

async function buscarIE(cnpj, uf) {
  resetIEStatus();
  document.getElementById('ieSpinner').style.display = '';

  try {
    const res = await fetch(`api/ie.php?cnpj=${cnpj}&uf=${uf}`);
    document.getElementById('ieSpinner').style.display = 'none';
    const d = await res.json();

    if (!res.ok) throw new Error(d.error || 'IE não encontrada');

    setField('emit_ie', d.ie || '');
    highlight('emit_ie');
    document.getElementById('ieOk').style.display = '';
    document.getElementById('ieBadge').style.display = '';

    // Aproveita código IBGE da resposta se vier mais preciso
    if (d.municipio_codigo) {
      setField('emit_cmun', d.municipio_codigo);
      highlight('emit_cmun');
    }

    // Mostra situação se não for habilitada
    if (d.situacao_ie && d.situacao_ie.toUpperCase() !== 'HABILITADO') {
      const msg = document.getElementById('ieMsg');
      msg.textContent = '⚠️ Situação: ' + d.situacao_ie;
      msg.className = 'form-text text-warning';
      msg.style.display = '';
    }

    // Se houver múltiplas IEs, mostra aviso
    if (d.todas && d.todas.length > 1) {
      const msg = document.getElementById('ieMsg');
      msg.textContent = (msg.textContent ? msg.textContent + ' — ' : '') +
        d.todas.length + ' IEs encontradas. Verifique se é a correta.';
      msg.className = 'form-text text-info';
      msg.style.display = '';
    }

  } catch(e) {
    document.getElementById('ieSpinner').style.display = 'none';
    document.getElementById('ieWarn').style.display = '';
    const msg = document.getElementById('ieMsg');
    msg.textContent = e.message;
    msg.className = 'form-text text-muted';
    msg.style.display = '';
  }
}

async function buscarIbge(municipio, uf) {
  try {
    const res = await fetch(`https://brasilapi.com.br/api/ibge/municipios/v1/${encodeURIComponent(uf)}`);
    if (!res.ok) return;
    const lista = await res.json();
    const norm  = s => s.normalize('NFD').replace(/[\u0300-\u036f]/g,'').toUpperCase();
    const found = lista.find(m => norm(m.nome) === norm(municipio));
    if (found) { setField('emit_cmun', found.codigo_ibge); highlight('emit_cmun'); }
  } catch(_) { /* silencioso — o usuário preenche manualmente */ }
}

// ─── Validação do form ────────────────────────────────────────────────────────
document.getElementById('frmMain').addEventListener('submit', function(e) {
  const semArq = document.getElementById('semArquivo').checked;
  if (!semArq && input.files.length === 0) {
    e.preventDefault();
    alert('Selecione o arquivo DI/DUIMP ou marque "Continuar sem arquivo".');
  }
});
</script>
</body>
</html>
