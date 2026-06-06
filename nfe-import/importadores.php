<?php
require_once __DIR__ . '/bootstrap.php';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<?php $pageTitle = 'Navagio Comex System — Importadores'; include __DIR__ . '/partials/head.php'; ?>
<style>
  .imp-card { background: var(--surface); border-radius: 12px; border: 1px solid var(--line); padding: 1rem; margin-bottom: .75rem; transition: .15s; }
  .imp-card:hover { border-color: color-mix(in srgb,var(--brand) 22%,var(--line)); box-shadow: 0 2px 8px color-mix(in srgb,var(--ink) 6%,transparent); }
  .imp-cnpj { font-family: var(--font-mono); font-size: .8rem; color: var(--ink-soft); }
  .empty-state { text-align: center; padding: 3rem; color: var(--ink-soft); }
  .empty-state i { font-size: 3rem; display: block; margin-bottom: 1rem; }
</style>
</head>
<body class="theme-aduaneiro">

<?php $navBack = 'index.php'; include __DIR__ . '/partials/navbar.php'; ?>

<div class="container pb-5">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="mb-0 fw-bold"><i class="bi bi-people me-2 text-primary"></i>Cadastro de Importadores</h5>
    <button class="btn btn-success" onclick="abrirModal()">
      <i class="bi bi-plus-circle me-1"></i>Novo Importador
    </button>
  </div>

  <div class="row g-4">
    <!-- Lista de importadores -->
    <div class="col-lg-7">
      <div class="card">
        <div class="card-header py-3">
          <div class="d-flex justify-content-between align-items-center">
            <span><i class="bi bi-list-ul me-2"></i>Importadores Cadastrados</span>
            <input type="search" class="form-control form-control-sm w-auto" placeholder="Buscar..." id="busca">
          </div>
        </div>
        <div class="card-body p-3" id="listaImportadores">
          <div class="empty-state"><i class="bi bi-people"></i>Carregando...</div>
        </div>
      </div>
    </div>

    <!-- Formulário -->
    <div class="col-lg-5">
      <div class="card" id="cardForm">
        <div class="card-header py-3">
          <span id="formTitulo"><i class="bi bi-plus-circle me-2"></i>Novo Importador</span>
        </div>
        <div class="card-body p-4">
          <form id="frmImportador">
            <input type="hidden" id="f_modo" value="novo">

            <div class="section-title">Identificação</div>
            <div class="row g-2 mb-3">
              <div class="col-md-7">
                <label class="form-label">CNPJ *</label>
                <div class="input-group input-group-sm">
                  <input type="text" class="form-control" id="f_cnpj" placeholder="00.000.000/0000-00" required maxlength="18">
                  <button type="button" class="btn btn-outline-secondary" onclick="buscarCnpjForm()" title="Buscar dados">
                    <i class="bi bi-search"></i>
                  </button>
                </div>
              </div>
              <div class="col-md-5">
                <label class="form-label">IE *</label>
                <div class="input-group input-group-sm">
                  <input type="text" class="form-control" id="f_ie" placeholder="Automático" required>
                  <span class="input-group-text px-1" id="f_ieSpinner" style="display:none">
                    <span class="spinner-border spinner-border-sm"></span>
                  </span>
                </div>
              </div>
              <div class="col-12">
                <label class="form-label">Razão Social *</label>
                <input type="text" class="form-control form-control-sm" id="f_nome" required>
              </div>
              <div class="col-md-6">
                <label class="form-label">Nome Fantasia</label>
                <input type="text" class="form-control form-control-sm" id="f_fantasia">
              </div>
              <div class="col-md-3">
                <label class="form-label">CRT</label>
                <select class="form-select form-select-sm" id="f_crt">
                  <option value="1">1-Simples</option>
                  <option value="2">2-Simples Exc.</option>
                  <option value="3" selected>3-Normal</option>
                </select>
              </div>
              <div class="col-md-3">
                <label class="form-label">Telefone</label>
                <input type="text" class="form-control form-control-sm" id="f_fone">
              </div>
            </div>

            <div class="section-title">Endereço</div>
            <div class="row g-2 mb-3">
              <div class="col-8">
                <label class="form-label">Logradouro</label>
                <input type="text" class="form-control form-control-sm" id="f_logradouro">
              </div>
              <div class="col-4">
                <label class="form-label">Número</label>
                <input type="text" class="form-control form-control-sm" id="f_numero">
              </div>
              <div class="col-5">
                <label class="form-label">Bairro</label>
                <input type="text" class="form-control form-control-sm" id="f_bairro">
              </div>
              <div class="col-5">
                <label class="form-label">Município</label>
                <input type="text" class="form-control form-control-sm" id="f_municipio">
              </div>
              <div class="col-2">
                <label class="form-label">UF</label>
                <input type="text" class="form-control form-control-sm" id="f_uf" maxlength="2">
              </div>
              <div class="col-4">
                <label class="form-label">CEP</label>
                <input type="text" class="form-control form-control-sm" id="f_cep">
              </div>
              <div class="col-4">
                <label class="form-label">Cód. IBGE</label>
                <input type="text" class="form-control form-control-sm" id="f_cmun" maxlength="7">
              </div>
            </div>

            <div class="d-flex gap-2">
              <button type="submit" class="btn btn-success flex-grow-1">
                <i class="bi bi-floppy me-1"></i>Salvar
              </button>
              <button type="button" class="btn btn-outline-secondary" onclick="limparForm()">
                <i class="bi bi-x"></i>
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
let importadores = [];

// ─── Carrega lista ────────────────────────────────────────────────────────────
async function carregarLista() {
  const res = await fetch('api/importador.php?acao=listar');
  importadores = await res.json();
  renderLista(importadores);
}

function renderLista(lista) {
  const el = document.getElementById('listaImportadores');
  if (!lista.length) {
    el.innerHTML = '<div class="empty-state"><i class="bi bi-people"></i>Nenhum importador cadastrado.<br><small>Clique em "Novo Importador" para adicionar.</small></div>';
    return;
  }
  el.innerHTML = lista.map(imp => `
    <div class="imp-card" data-cnpj="${imp.cnpj}">
      <div class="d-flex justify-content-between align-items-start">
        <div>
          <strong>${imp.nome}</strong>
          ${imp.fantasia ? `<small class="text-muted ms-2">${imp.fantasia}</small>` : ''}
          <br>
          <span class="imp-cnpj">${maskCnpj(imp.cnpj)}</span>
          <span class="badge bg-light text-dark ms-2 small">IE: ${imp.ie || '—'}</span>
          <span class="badge bg-secondary ms-1 small">${imp.uf}</span>
        </div>
        <div class="d-flex gap-1">
          <button class="btn btn-sm btn-outline-primary" onclick="editarImportador('${imp.cnpj}')" title="Editar">
            <i class="bi bi-pencil"></i>
          </button>
          <button class="btn btn-sm btn-outline-danger" onclick="excluirImportador('${imp.cnpj}')" title="Excluir">
            <i class="bi bi-trash"></i>
          </button>
        </div>
      </div>
    </div>
  `).join('');
}

// ─── Busca ────────────────────────────────────────────────────────────────────
document.getElementById('busca').addEventListener('input', function() {
  const q = this.value.toLowerCase();
  renderLista(importadores.filter(i =>
    i.nome.toLowerCase().includes(q) ||
    i.cnpj.includes(q.replace(/\D/g,'')) ||
    (i.fantasia || '').toLowerCase().includes(q)
  ));
});

// ─── Form ─────────────────────────────────────────────────────────────────────
function abrirModal() { limparForm(); document.getElementById('f_cnpj').focus(); }

function limparForm() {
  document.getElementById('frmImportador').reset();
  document.getElementById('f_modo').value = 'novo';
  document.getElementById('formTitulo').innerHTML = '<i class="bi bi-plus-circle me-2"></i>Novo Importador';
  document.getElementById('f_cnpj').disabled = false;
}

function editarImportador(cnpj) {
  const imp = importadores.find(i => i.cnpj === cnpj);
  if (!imp) return;
  document.getElementById('f_modo').value    = 'editar';
  document.getElementById('formTitulo').innerHTML = '<i class="bi bi-pencil me-2"></i>Editar Importador';
  document.getElementById('f_cnpj').value    = maskCnpj(imp.cnpj);
  document.getElementById('f_cnpj').disabled = true;
  document.getElementById('f_ie').value      = imp.ie || '';
  document.getElementById('f_nome').value    = imp.nome || '';
  document.getElementById('f_fantasia').value= imp.fantasia || '';
  document.getElementById('f_crt').value     = imp.crt || '3';
  document.getElementById('f_fone').value    = imp.fone || '';
  document.getElementById('f_logradouro').value = imp.logradouro || '';
  document.getElementById('f_numero').value  = imp.numero || '';
  document.getElementById('f_bairro').value  = imp.bairro || '';
  document.getElementById('f_municipio').value = imp.municipio || '';
  document.getElementById('f_uf').value      = imp.uf || '';
  document.getElementById('f_cep').value     = imp.cep || '';
  document.getElementById('f_cmun').value    = imp.cmun || '';
  document.getElementById('f_cnpj').scrollIntoView({ behavior: 'smooth' });
}

async function excluirImportador(cnpj) {
  const imp = importadores.find(i => i.cnpj === cnpj);
  if (!confirm(`Excluir ${imp?.nome || cnpj}?`)) return;
  await fetch(`api/importador.php?cnpj=${cnpj}`, { method: 'DELETE' });
  carregarLista();
}

document.getElementById('frmImportador').addEventListener('submit', async function(e) {
  e.preventDefault();
  const payload = {
    cnpj:       document.getElementById('f_cnpj').value.replace(/\D/g,''),
    ie:         document.getElementById('f_ie').value,
    nome:       document.getElementById('f_nome').value,
    fantasia:   document.getElementById('f_fantasia').value,
    crt:        document.getElementById('f_crt').value,
    fone:       document.getElementById('f_fone').value,
    logradouro: document.getElementById('f_logradouro').value,
    numero:     document.getElementById('f_numero').value,
    bairro:     document.getElementById('f_bairro').value,
    municipio:  document.getElementById('f_municipio').value,
    uf:         document.getElementById('f_uf').value,
    cep:        document.getElementById('f_cep').value,
    cmun:       document.getElementById('f_cmun').value,
  };
  const res = await fetch('api/importador.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload),
  });
  if (res.ok) { limparForm(); carregarLista(); } 
  else alert('Erro ao salvar. Verifique os campos obrigatórios.');
});

// ─── Busca CNPJ + IE automático ──────────────────────────────────────────────
document.getElementById('f_cnpj').addEventListener('input', function() {
  const raw = this.value.replace(/\D/g,'');
  this.value = maskCnpj(this.value);
  if (raw.length === 14) buscarCnpjForm();
});

async function buscarCnpjForm() {
  const raw = document.getElementById('f_cnpj').value.replace(/\D/g,'');
  if (raw.length !== 14) return;

  // Verifica cadastro local primeiro
  const local = importadores.find(i => i.cnpj === raw);
  if (local) { editarImportador(raw); return; }

  try {
    const res = await fetch(`api/cnpj.php?cnpj=${raw}`);
    if (!res.ok) return;
    const d = await res.json();
    const logr = [d.descricao_tipo_de_logradouro, d.logradouro].filter(Boolean).join(' ');
    document.getElementById('f_nome').value      = d.razao_social || '';
    document.getElementById('f_fantasia').value  = d.nome_fantasia || '';
    document.getElementById('f_fone').value      = (d.ddd_telefone_1 || '').replace(/\D/g,'');
    document.getElementById('f_logradouro').value= logr;
    document.getElementById('f_numero').value    = d.numero || '';
    document.getElementById('f_bairro').value    = d.bairro || '';
    document.getElementById('f_municipio').value = d.municipio || '';
    document.getElementById('f_uf').value        = d.uf || '';
    document.getElementById('f_cep').value       = (d.cep||'').replace(/\D/g,'');
    document.getElementById('f_cmun').value      = d.codigo_municipio_ibge || '';
    // Busca IE
    if (d.uf) buscarIEForm(raw, d.uf);
  } catch(_) {}
}

async function buscarIEForm(cnpj, uf) {
  document.getElementById('f_ieSpinner').style.display = '';
  try {
    const res = await fetch(`api/ie.php?cnpj=${cnpj}&uf=${uf}`);
    if (res.ok) {
      const d = await res.json();
      document.getElementById('f_ie').value = d.ie || '';
      if (d.municipio_codigo) document.getElementById('f_cmun').value = d.municipio_codigo;
    }
  } catch(_) {}
  document.getElementById('f_ieSpinner').style.display = 'none';
}

function maskCnpj(v) {
  v = String(v).replace(/\D/g,'').slice(0,14);
  return v.replace(/^(\d{2})(\d)/,'$1.$2')
          .replace(/^(\d{2})\.(\d{3})(\d)/,'$1.$2.$3')
          .replace(/\.(\d{3})(\d)/,'.$1/$2')
          .replace(/(\d{4})(\d)/,'$1-$2');
}

carregarLista();
</script>
</body>
</html>
