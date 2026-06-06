<?php require_once __DIR__ . '/bootstrap.php'; ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<?php $pageTitle = 'Navagio Comex System — Clientes'; include __DIR__ . '/partials/head.php'; ?>
<style>
  .badge-cpf{background:var(--brand-700)} .badge-cnpj{background:var(--accent)}
  .cli-doc{font-family:var(--font-mono);font-size:.78rem;color:var(--ink-soft)}
  .empty-state{text-align:center;padding:3rem;color:var(--ink-soft)}
  .empty-state i{font-size:3rem;display:block;margin-bottom:1rem}
  .status-bar{background:color-mix(in srgb,var(--ok) 8%,var(--surface));border:1px solid color-mix(in srgb,var(--ok) 24%,var(--line));border-radius:8px;padding:.5rem 1rem;font-size:.85rem;color:var(--ok);display:none}
</style>
</head>
<body class="theme-aduaneiro">

<nav class="navbar navbar-dark py-3 mb-4 navbar-aduaneiro">
  <div class="container d-flex justify-content-between align-items-center flex-wrap gap-2">
    <a href="index.php" class="navbar-brand mb-0 d-inline-flex align-items-center" aria-label="Navagio Comex System"><img src="assets/img/navagio-logo-white.png?v=1" alt="Navagio Comex System" class="navbar-logo"></a>
    <div class="d-flex gap-2 flex-wrap">
      <a href="avulsa.php" class="nav-stamp"><span class="stamp-icon"><i class="bi bi-file-earmark-plus"></i></span> NF-e Avulsa</a>
      <a href="produtos.php" class="nav-stamp"><span class="stamp-icon"><i class="bi bi-box-seam"></i></span> Produtos</a>
      <a href="importadores.php" class="nav-stamp"><span class="stamp-icon"><i class="bi bi-people"></i></span> Importadores</a>
      <a href="index.php" class="nav-stamp"><span class="stamp-icon"><i class="bi bi-house"></i></span> Início</a>
      <?php if (!empty($_SESSION['auth_id'])): ?>
      <a href="login.php?sair=1" class="nav-stamp"><span class="stamp-icon"><i class="bi bi-box-arrow-right"></i></span> Sair</a>
      <?php endif; ?>
    </div>
  </div>
</nav>

<div class="container pb-5">

  <div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="mb-0 fw-bold"><i class="bi bi-person-lines-fill me-2 text-primary"></i>Cadastro de Clientes</h5>
    <button class="btn btn-success" onclick="novoForm()">
      <i class="bi bi-plus-circle me-1"></i>Novo Cliente
    </button>
  </div>

  <div id="statusBar" class="status-bar mb-3"></div>

  <div class="row g-4">

    <!-- ─── LISTA ─── -->
    <div class="col-lg-5">
      <div class="card h-100">
        <div class="card-header py-3">
          <div class="d-flex align-items-center gap-2 mb-2">
            <i class="bi bi-list-ul"></i>
            <span>Clientes Cadastrados</span>
            <span class="badge bg-secondary ms-auto" id="totalBadge">0</span>
          </div>
          <input type="search" class="form-control form-control-sm mb-2"
            id="busca" placeholder="Buscar por nome, CPF/CNPJ, e-mail ou cidade..." oninput="filtrar()">
          <div class="d-flex gap-2" id="filtroTipo">
            <div class="form-check form-check-inline mb-0">
              <input class="form-check-input" type="radio" name="fTipo" id="fTodos" value="" checked onchange="filtrar()">
              <label class="form-check-label small" for="fTodos">Todos</label>
            </div>
            <div class="form-check form-check-inline mb-0">
              <input class="form-check-input" type="radio" name="fTipo" id="fPF" value="CPF" onchange="filtrar()">
              <label class="form-check-label small" for="fPF"><span class="badge badge-cpf">CPF</span> Pessoa Física</label>
            </div>
            <div class="form-check form-check-inline mb-0">
              <input class="form-check-input" type="radio" name="fTipo" id="fPJ" value="CNPJ" onchange="filtrar()">
              <label class="form-check-label small" for="fPJ"><span class="badge badge-cnpj">CNPJ</span> Pessoa Jurídica</label>
            </div>
          </div>
        </div>
        <div class="card-body p-3" id="listaClientes" style="max-height:72vh;overflow-y:auto">
          <div class="empty-state"><i class="bi bi-people"></i>Carregando...</div>
        </div>
      </div>
    </div>

    <!-- ─── FORMULÁRIO ─── -->
    <div class="col-lg-7">
      <div class="card">
        <div class="card-header-form card-header py-3">
          <span id="frmTitulo"><i class="bi bi-plus-circle me-2"></i>Novo Cliente</span>
        </div>
        <div class="card-body p-4">
          <form id="frmCliente" autocomplete="off">
            <input type="hidden" id="f_docOrig">

            <!-- Identificação -->
            <div class="section-title">Identificação</div>
            <div class="row g-2 mb-3">
              <div class="col-md-5">
                <label class="form-label">CPF ou CNPJ *</label>
                <div class="input-group">
                  <input type="text" class="form-control" id="f_doc" placeholder="CPF ou CNPJ" required maxlength="18">
                  <span class="input-group-text px-2" id="docSpinner" style="display:none">
                    <span class="spinner-border spinner-border-sm"></span>
                  </span>
                  <span class="input-group-text px-2 text-success" id="docOk" style="display:none">
                    <i class="bi bi-check-circle-fill"></i>
                  </span>
                </div>
                <div id="docMsg" class="form-text text-muted" style="display:none"></div>
              </div>
              <div class="col-md-4">
                <label class="form-label">Situação IE</label>
                <select class="form-select" id="f_ind_ie">
                  <option value="9">9 — Não Contribuinte</option>
                  <option value="1">1 — Contribuinte ICMS</option>
                  <option value="2">2 — Isento</option>
                </select>
              </div>
              <div class="col-md-3">
                <label class="form-label">Inscrição Estadual</label>
                <div class="input-group">
                  <input type="text" class="form-control" id="f_ie" placeholder="Auto">
                  <span class="input-group-text px-1" id="ieSpinner" style="display:none">
                    <span class="spinner-border spinner-border-sm"></span>
                  </span>
                </div>
              </div>
              <div class="col-12">
                <label class="form-label">Nome / Razão Social *</label>
                <input type="text" class="form-control" id="f_nome" required maxlength="60">
              </div>
              <div class="col-md-6">
                <label class="form-label">Nome Fantasia <small class="text-muted">(PJ)</small></label>
                <input type="text" class="form-control" id="f_fantasia" maxlength="60">
              </div>
              <div class="col-md-6">
                <label class="form-label">E-mail</label>
                <input type="email" class="form-control" id="f_email">
              </div>
              <div class="col-md-4">
                <label class="form-label">Telefone</label>
                <input type="text" class="form-control" id="f_fone" placeholder="(11) 99999-9999">
              </div>
              <div class="col-md-8">
                <label class="form-label">Observações</label>
                <input type="text" class="form-control" id="f_obs" placeholder="Ex: cliente VIP, pagamento 30d...">
              </div>
            </div>

            <!-- Endereço -->
            <div class="section-title">Endereço</div>
            <div class="row g-2 mb-3">
              <div class="col-md-5">
                <label class="form-label">Logradouro</label>
                <input type="text" class="form-control" id="f_logradouro" maxlength="60">
              </div>
              <div class="col-md-2">
                <label class="form-label">Número</label>
                <input type="text" class="form-control" id="f_numero">
              </div>
              <div class="col-md-5">
                <label class="form-label">Complemento</label>
                <input type="text" class="form-control" id="f_complemento">
              </div>
              <div class="col-md-4">
                <label class="form-label">Bairro</label>
                <input type="text" class="form-control" id="f_bairro">
              </div>
              <div class="col-md-4">
                <label class="form-label">Município</label>
                <input type="text" class="form-control" id="f_municipio">
              </div>
              <div class="col-md-2">
                <label class="form-label">UF</label>
                <select class="form-select" id="f_uf">
                  <?php foreach(['AC','AL','AP','AM','BA','CE','DF','ES','GO','MA','MT','MS','MG','PA','PB','PR','PE','PI','RJ','RN','RS','RO','RR','SC','SP','SE','TO'] as $uf): ?>
                  <option value="<?=$uf?>" <?=$uf==='SP'?'selected':''?>><?=$uf?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-3">
                <label class="form-label">CEP</label>
                <input type="text" class="form-control" id="f_cep" maxlength="9">
              </div>
              <div class="col-md-3">
                <label class="form-label">Cód. IBGE</label>
                <input type="text" class="form-control" id="f_cmun" maxlength="7">
              </div>
            </div>

            <div class="d-flex gap-2">
              <button type="submit" class="btn btn-success flex-grow-1 py-2">
                <i class="bi bi-floppy me-2"></i>Salvar Cliente
              </button>
              <button type="button" class="btn btn-outline-secondary px-3" onclick="novoForm()" title="Limpar">
                <i class="bi bi-x-lg"></i>
              </button>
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
let clientes = [];

// ─── Carregar lista ───────────────────────────────────────────────────────────
async function carregar() {
  const res = await fetch('api/cliente.php');
  clientes = await res.json();
  renderLista(clientes);
}

function renderLista(lista) {
  const el = document.getElementById('listaClientes');
  document.getElementById('totalBadge').textContent = lista.length;

  if (!lista.length) {
    el.innerHTML = '<div class="empty-state"><i class="bi bi-person-plus"></i>Nenhum cliente.<br><small>Clique em "Novo Cliente" para adicionar.</small></div>';
    return;
  }

  el.innerHTML = lista.map(c => {
    const docFmt = c.tipo === 'CNPJ'
      ? c.doc.replace(/(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})/, '$1.$2.$3/$4-$5')
      : c.doc.replace(/(\d{3})(\d{3})(\d{3})(\d{2})/, '$1.$2.$3-$4');
    return `
    <div class="cli-card" onclick="selecionarCliente('${c.doc}')" data-doc="${c.doc}">
      <div class="d-flex justify-content-between align-items-start">
        <div class="flex-grow-1 me-2">
          <div class="d-flex align-items-center gap-2 mb-1">
            <span class="badge ${c.tipo==='CPF'?'badge-cpf':'badge-cnpj'}">${c.tipo}</span>
            <strong>${c.nome}</strong>
          </div>
          ${c.fantasia ? `<div class="small text-muted">${c.fantasia}</div>` : ''}
          <div class="cli-doc">${docFmt}</div>
          <div class="d-flex gap-2 mt-1 flex-wrap">
            ${c.municipio ? `<span class="small text-muted"><i class="bi bi-geo-alt me-1"></i>${c.municipio}/${c.uf}</span>` : ''}
            ${c.email ? `<span class="small text-muted"><i class="bi bi-envelope me-1"></i>${c.email}</span>` : ''}
            ${c.fone ? `<span class="small text-muted"><i class="bi bi-telephone me-1"></i>${c.fone}</span>` : ''}
            ${c.obs ? `<span class="small text-warning"><i class="bi bi-sticky me-1"></i>${c.obs}</span>` : ''}
          </div>
        </div>
        <div class="d-flex flex-column gap-1">
          <button class="btn btn-sm btn-outline-success" onclick="event.stopPropagation();emitirNota('${c.doc}')" title="Emitir NF-e">
            <i class="bi bi-file-earmark-plus"></i>
          </button>
          <button class="btn btn-sm btn-outline-danger" onclick="event.stopPropagation();excluir('${c.doc}')" title="Excluir">
            <i class="bi bi-trash"></i>
          </button>
        </div>
      </div>
    </div>`;
  }).join('');
}

// ─── Filtro ───────────────────────────────────────────────────────────────────
function filtrar() {
  const q    = document.getElementById('busca').value.toLowerCase();
  const tipo = document.querySelector('[name="fTipo"]:checked').value;
  let lista  = clientes;
  if (tipo)  lista = lista.filter(c => c.tipo === tipo);
  if (q)     lista = lista.filter(c =>
    c.nome.toLowerCase().includes(q) ||
    c.doc.includes(q.replace(/\D/g,'')) ||
    (c.email||'').toLowerCase().includes(q) ||
    (c.municipio||'').toLowerCase().includes(q) ||
    (c.obs||'').toLowerCase().includes(q)
  );
  renderLista(lista);
}

// ─── Selecionar para editar ───────────────────────────────────────────────────
function selecionarCliente(doc) {
  document.querySelectorAll('.cli-card').forEach(c => c.classList.remove('selected'));
  document.querySelector(`[data-doc="${doc}"]`)?.classList.add('selected');
  const c = clientes.find(x => x.doc === doc);
  if (!c) return;

  document.getElementById('f_docOrig').value  = c.doc;
  document.getElementById('f_doc').value       = c.tipo === 'CNPJ'
    ? c.doc.replace(/(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})/, '$1.$2.$3/$4-$5')
    : c.doc.replace(/(\d{3})(\d{3})(\d{3})(\d{2})/, '$1.$2.$3-$4');
  document.getElementById('f_doc').disabled    = true;
  document.getElementById('f_nome').value      = c.nome || '';
  document.getElementById('f_fantasia').value  = c.fantasia || '';
  document.getElementById('f_ie').value        = c.ie || '';
  document.getElementById('f_ind_ie').value    = c.ind_ie || '9';
  document.getElementById('f_email').value     = c.email || '';
  document.getElementById('f_fone').value      = c.fone || '';
  document.getElementById('f_obs').value       = c.obs || '';
  document.getElementById('f_logradouro').value= c.logradouro || '';
  document.getElementById('f_numero').value    = c.numero || '';
  document.getElementById('f_complemento').value= c.complemento || '';
  document.getElementById('f_bairro').value    = c.bairro || '';
  document.getElementById('f_municipio').value = c.municipio || '';
  document.getElementById('f_uf').value        = c.uf || 'SP';
  document.getElementById('f_cep').value       = c.cep || '';
  document.getElementById('f_cmun').value      = c.cmun || '';

  document.getElementById('frmTitulo').innerHTML = '<i class="bi bi-pencil me-2"></i>Editar Cliente — ' + c.nome;
  document.getElementById('f_doc').scrollIntoView({ behavior: 'smooth', block: 'center' });
}

function novoForm() {
  document.getElementById('frmCliente').reset();
  document.getElementById('f_docOrig').value = '';
  document.getElementById('f_doc').disabled  = false;
  document.getElementById('frmTitulo').innerHTML = '<i class="bi bi-plus-circle me-2"></i>Novo Cliente';
  document.getElementById('f_uf').value = 'SP';
  document.querySelectorAll('.cli-card').forEach(c => c.classList.remove('selected'));
  resetDocStatus();
}

// ─── Emitir NF-e diretamente ──────────────────────────────────────────────────
function emitirNota(doc) {
  const c = clientes.find(x => x.doc === doc);
  if (!c) return;
  const params = new URLSearchParams({
    dest_doc:        c.doc,
    dest_nome:       c.nome,
    dest_ie:         c.ie || '',
    dest_indIE:      c.ind_ie || '9',
    dest_email:      c.email || '',
    dest_logradouro: c.logradouro || '',
    dest_numero:     c.numero || '',
    dest_bairro:     c.bairro || '',
    dest_municipio:  c.municipio || '',
    dest_uf:         c.uf || '',
    dest_cep:        c.cep || '',
    dest_cmun:       c.cmun || '',
  });
  window.location.href = 'avulsa.php?' + params.toString();
}

async function excluir(doc) {
  const c = clientes.find(x => x.doc === doc);
  if (!confirm(`Excluir cliente "${c?.nome}"?`)) return;
  await fetch(`api/cliente.php?doc=${doc}`, { method: 'DELETE' });
  mostrarStatus('Cliente excluído.', 'danger');
  carregar();
}

// ─── Salvar ───────────────────────────────────────────────────────────────────
document.getElementById('frmCliente').addEventListener('submit', async function(e) {
  e.preventDefault();
  const payload = {
    doc:         document.getElementById('f_docOrig').value || document.getElementById('f_doc').value,
    nome:        document.getElementById('f_nome').value,
    fantasia:    document.getElementById('f_fantasia').value,
    ie:          document.getElementById('f_ie').value,
    ind_ie:      document.getElementById('f_ind_ie').value,
    email:       document.getElementById('f_email').value,
    fone:        document.getElementById('f_fone').value,
    obs:         document.getElementById('f_obs').value,
    logradouro:  document.getElementById('f_logradouro').value,
    numero:      document.getElementById('f_numero').value,
    complemento: document.getElementById('f_complemento').value,
    bairro:      document.getElementById('f_bairro').value,
    municipio:   document.getElementById('f_municipio').value,
    uf:          document.getElementById('f_uf').value,
    cep:         document.getElementById('f_cep').value,
    cmun:        document.getElementById('f_cmun').value,
  };
  const res = await fetch('api/cliente.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload),
  });
  if (res.ok) {
    mostrarStatus('✅ Cliente salvo com sucesso!');
    novoForm();
    carregar();
  } else {
    const err = await res.json();
    alert('Erro: ' + (err.error || 'Verifique os campos.'));
  }
});

function mostrarStatus(msg, tipo = 'success') {
  const el = document.getElementById('statusBar');
  el.textContent = msg;
  el.style.background = tipo === 'danger' ? '#fdecea' : '#e8f5e9';
  el.style.borderColor = tipo === 'danger' ? '#ef9a9a' : '#a5d6a7';
  el.style.color       = tipo === 'danger' ? '#c62828' : '#2e7d32';
  el.style.display = 'block';
  setTimeout(() => el.style.display = 'none', 3000);
}

// ─── Auto-fill CPF/CNPJ ───────────────────────────────────────────────────────
const docInput = document.getElementById('f_doc');
docInput.addEventListener('input', function() {
  const raw = this.value.replace(/\D/g,'').slice(0,14);
  this.value = maskDoc(raw);
  resetDocStatus();
  if (raw.length === 14) buscarDoc(raw, 'CNPJ');
  else if (raw.length === 11) buscarDoc(raw, 'CPF');
});

function resetDocStatus() {
  ['docSpinner','docOk'].forEach(id => document.getElementById(id).style.display = 'none');
  const m = document.getElementById('docMsg');
  m.style.display = 'none'; m.textContent = '';
}

async function buscarDoc(doc, tipo) {
  resetDocStatus();
  document.getElementById('docSpinner').style.display = '';

  // Verifica cadastro local primeiro
  const local = await fetch(`api/cliente.php?doc=${doc}`);
  if (local.ok) {
    const c = await local.json();
    if (c) {
      document.getElementById('docSpinner').style.display = 'none';
      selecionarCliente(doc);
      mostrarStatus('📋 Cliente já cadastrado — dados carregados!');
      return;
    }
  }

  if (tipo === 'CPF') {
    document.getElementById('docSpinner').style.display = 'none';
    const m = document.getElementById('docMsg');
    m.textContent = 'CPF informado — preencha nome e endereço manualmente.';
    m.style.display = '';
    document.getElementById('f_ind_ie').value = '9';
    return;
  }

  // CNPJ — busca na API
  try {
    const res = await fetch(`api/cnpj.php?cnpj=${doc}`);
    document.getElementById('docSpinner').style.display = 'none';
    if (!res.ok) throw new Error('CNPJ não encontrado');
    const d = await res.json();
    const logr = [d.descricao_tipo_de_logradouro, d.logradouro].filter(Boolean).join(' ');
    setV('f_nome',       d.razao_social || '');
    setV('f_fantasia',   d.nome_fantasia || '');
    setV('f_fone',       (d.ddd_telefone_1||'').replace(/\D/g,''));
    setV('f_logradouro', logr);
    setV('f_numero',     d.numero || '');
    setV('f_bairro',     d.bairro || '');
    setV('f_municipio',  d.municipio || '');
    setV('f_uf',         d.uf || '');
    setV('f_cep',        (d.cep||'').replace(/\D/g,''));
    setV('f_cmun',       d.codigo_municipio_ibge || '');
    document.getElementById('docOk').style.display = '';
    document.getElementById('f_ind_ie').value = '1';
    // Busca IE
    if (d.uf) buscarIE(doc, d.uf);
  } catch(e) {
    const m = document.getElementById('docMsg');
    m.textContent = e.message; m.style.display = '';
  }
  document.getElementById('docSpinner').style.display = 'none';
}

async function buscarIE(cnpj, uf) {
  document.getElementById('ieSpinner').style.display = '';
  try {
    const res = await fetch(`api/ie.php?cnpj=${cnpj}&uf=${uf}`);
    if (res.ok) {
      const d = await res.json();
      setV('f_ie', d.ie || '');
      if (d.municipio_codigo) setV('f_cmun', d.municipio_codigo);
    }
  } catch(_) {}
  document.getElementById('ieSpinner').style.display = 'none';
}

function setV(id, val) {
  if (!val) return;
  const el = document.getElementById(id);
  if (!el) return;
  if (el.tagName === 'SELECT') {
    for (const opt of el.options)
      if (opt.value.toUpperCase() === String(val).toUpperCase()) { el.value = opt.value; return; }
  } else el.value = String(val).trim();
}

function maskDoc(v) {
  if (v.length <= 11)
    return v.replace(/(\d{3})(\d)/,'$1.$2').replace(/(\d{3})\.(\d{3})(\d)/,'$1.$2.$3').replace(/\.(\d{3})(\d)/,'.$1-$2');
  return v.replace(/^(\d{2})(\d)/,'$1.$2').replace(/^(\d{2})\.(\d{3})(\d)/,'$1.$2.$3')
          .replace(/\.(\d{3})(\d)/,'.$1/$2').replace(/(\d{4})(\d)/,'$1-$2');
}

carregar();
</script>
</body>
</html>
