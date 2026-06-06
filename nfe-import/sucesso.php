<?php
require_once __DIR__ . '/bootstrap.php';

if (empty($_SESSION['xml_file']) || !file_exists($_SESSION['xml_file'])) {
    header('Location: index.php');
    exit;
}

// Download direto via GET (?dl=xml ou ?dl=txt)
if (isset($_GET['dl'])) {
    $tipo = $_GET['dl'];
    if ($tipo === 'txt' && !empty($_SESSION['txt_file']) && file_exists($_SESSION['txt_file'])) {
        $file = $_SESSION['txt_file'];
        $name = $_SESSION['txt_name'] ?? 'nfe.TXT';
        $mime = 'text/plain';
    } else {
        $file = $_SESSION['xml_file'];
        $name = $_SESSION['xml_name'] ?? 'nfe.xml';
        $mime = 'application/xml';
    }
    $conteudo = file_get_contents($file);
    header('Content-Type: ' . $mime . '; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $name . '"');
    header('Content-Length: ' . strlen($conteudo));
    echo $conteudo;
    exit;
}

$xmlContent = file_get_contents($_SESSION['xml_file']);
$txtContent = (!empty($_SESSION['txt_file']) && file_exists($_SESSION['txt_file']))
    ? file_get_contents($_SESSION['txt_file'])
    : '';
$filenameXml = $_SESSION['xml_name'] ?? 'nfe.xml';
$filenameTxt = $_SESSION['txt_name'] ?? 'nfe.TXT';
$token       = $_SESSION['xml_token'] ?? '';
$resumo      = $_SESSION['xml_resumo'] ?? [];

preg_match('/Id="NFe(\d{44})"/', $xmlContent, $m);
$chave = $m[1] ?? '';

$vNF    = $resumo['vNF'] ?? '0.00';
$nItens = $resumo['nItens'] ?? substr_count($xmlContent, '<det ');
$emit   = $_SESSION['emit'] ?? [];

// URL base para o link de revisão
$baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http')
         . '://' . $_SERVER['HTTP_HOST']
         . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
$linkRevisao = $token ? $baseUrl . '/revisar.php?token=' . $token : '';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<?php $pageTitle = 'Navagio Comex System — Arquivos Gerados'; include __DIR__ . '/partials/head.php'; ?>
</head>
<body class="theme-aduaneiro">

<?php include __DIR__ . '/partials/navbar.php'; ?>

<div class="container pb-5">

  <?php $currentStep = 3; include __DIR__ . '/partials/steps.php'; ?>

  <div class="row g-4">
    <div class="col-lg-8">

      <!-- Sucesso -->
      <div class="card mb-4">
        <div class="card-header-success card-header py-3">
          <i class="bi bi-check-circle me-2"></i>NF-e Gerada com Sucesso!
        </div>
        <div class="card-body p-4">
          <div class="info-card mb-4">
            <div class="row g-3">
              <div class="col-md-6">
                <small class="text-muted d-block">Emitente</small>
                <strong><?= htmlspecialchars($emit['emit_nome'] ?? '') ?></strong><br>
                <small>CNPJ: <?= htmlspecialchars($emit['emit_cnpj'] ?? '') ?></small>
              </div>
              <div class="col-md-3">
                <small class="text-muted d-block">Série / Número</small>
                <strong><?= htmlspecialchars($emit['serie'] ?? '') ?> / <?= htmlspecialchars($emit['numero_nf'] ?? '') ?></strong>
              </div>
              <div class="col-md-3">
                <small class="text-muted d-block">Itens</small>
                <strong><?= $nItens ?> item(ns)</strong>
              </div>
              <?php if ($chave): ?>
              <div class="col-12">
                <small class="text-muted d-block mb-1">Chave de Acesso (sem assinatura)</small>
                <div class="chave-box"><?= $chave ?></div>
              </div>
              <?php endif; ?>
              <div class="col-md-4">
                <small class="text-muted d-block">Total NF-e</small>
                <strong class="fs-5 text-success">R$ <?= number_format((float)$vNF, 2, ',', '.') ?></strong>
              </div>
              <div class="col-md-4">
                <small class="text-muted d-block">Ambiente</small>
                <span class="badge bg-<?= ($emit['tpAmb'] ?? '2') === '1' ? 'danger' : 'warning text-dark' ?> fs-6">
                  <?= ($emit['tpAmb'] ?? '2') === '1' ? '🔴 PRODUÇÃO' : '🟡 HOMOLOGAÇÃO' ?>
                </span>
              </div>
            </div>
          </div>

          <div class="d-flex gap-3 flex-wrap">
            <a href="?dl=xml" class="btn btn-success btn-lg">
              <i class="bi bi-file-earmark-code me-2"></i>Baixar XML (<?= htmlspecialchars($filenameXml) ?>)
            </a>
            <?php if ($txtContent): ?>
            <a href="?dl=txt" class="btn btn-primary btn-lg">
              <i class="bi bi-file-earmark-text me-2"></i>Baixar TXT (<?= htmlspecialchars($filenameTxt) ?>)
            </a>
            <?php endif; ?>
            <a href="danfe_preview.php" target="_blank" class="btn btn-outline-primary">
              <i class="bi bi-eye me-1"></i>Preview DANFE
            </a>
            <a href="index.php" class="btn btn-outline-secondary">
              <i class="bi bi-plus-circle me-1"></i>Nova NF-e
            </a>
          </div>

          <?php if ($linkRevisao): ?>
          <hr class="my-4">
          <h6 class="fw-bold mb-3"><i class="bi bi-whatsapp text-success me-2"></i>Enviar para o Importador via WhatsApp</h6>
          <p class="text-muted small mb-3">
            Compartilhe o link abaixo com o importador. Ele poderá revisar os dados e baixar o XML para assinar e emitir — sem precisar de acesso ao sistema.
            <strong>Link válido por 30 dias.</strong>
          </p>

          <div class="input-group mb-3">
            <input type="text" class="form-control form-control-sm font-monospace"
              id="linkRevisao" value="<?= htmlspecialchars($linkRevisao) ?>" readonly>
            <button class="btn btn-outline-secondary btn-sm" onclick="copiarLink()" title="Copiar link">
              <i class="bi bi-clipboard" id="clipIcon"></i>
            </button>
          </div>

          <?php
          $nomeImp  = urlencode($emit['emit_nome'] ?? 'Importador');
          $numDI    = urlencode($resumo['di_numero'] ?? '');
          $valorNF  = 'R$ ' . number_format((float)$vNF, 2, ',', '.');
          $msg = urlencode(
            "Olá! Sua NF-e de importação referente à {$resumo['di_tipo']} nº {$resumo['di_numero']} está pronta.\n\n" .
            "📋 Emitente: {$emit['emit_nome']}\n" .
            "🔢 NF-e Série {$emit['serie']} / Nº {$emit['numero_nf']}\n" .
            "💰 Total: {$valorNF}\n\n" .
            "Acesse o link para revisar os dados e baixar o XML/TXT:\n{$linkRevisao}\n\n" .
            "_Após o download, assine o XML ou importe o TXT no emissor e transmita para a SEFAZ._"
          );
          ?>
          <div class="d-flex gap-2 flex-wrap">
            <a href="https://wa.me/?text=<?= $msg ?>" target="_blank" class="btn btn-success">
              <i class="bi bi-whatsapp me-2"></i>Abrir WhatsApp com mensagem pronta
            </a>
            <a href="https://wa.me/?text=<?= $msg ?>" target="_blank" class="btn btn-outline-success btn-sm d-flex align-items-center">
              <i class="bi bi-phone me-1"></i>Mobile
            </a>
          </div>
          <p class="text-muted small mt-2 mb-0">
            <i class="bi bi-info-circle me-1"></i>Clique para abrir o WhatsApp Web com a mensagem já preenchida. Basta escolher o contato e enviar.
          </p>
          <?php endif; ?>
        </div>
      </div>

      <!-- Preview -->
      <div class="card">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
          <ul class="nav nav-tabs card-header-tabs border-0" role="tablist">
            <li class="nav-item">
              <button class="nav-link active text-white" data-bs-toggle="tab" data-bs-target="#tabXml" type="button">
                <i class="bi bi-file-earmark-code me-1"></i>XML
              </button>
            </li>
            <?php if ($txtContent): ?>
            <li class="nav-item">
              <button class="nav-link text-white-50" data-bs-toggle="tab" data-bs-target="#tabTxt" type="button">
                <i class="bi bi-file-earmark-text me-1"></i>TXT
              </button>
            </li>
            <?php endif; ?>
          </ul>
          <button class="btn btn-sm btn-outline-light" onclick="copiarPreview()">
            <i class="bi bi-clipboard me-1"></i>Copiar
          </button>
        </div>
        <div class="card-body p-0 tab-content">
          <div class="tab-pane fade show active" id="tabXml">
            <pre class="xml-preview m-0"><?= htmlspecialchars($xmlContent) ?></pre>
          </div>
          <?php if ($txtContent): ?>
          <div class="tab-pane fade" id="tabTxt">
            <pre class="xml-preview m-0"><?= htmlspecialchars($txtContent) ?></pre>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Sidebar -->
    <div class="col-lg-4">
      <div class="card mb-4">
        <div class="card-header py-3"><i class="bi bi-info-circle me-2"></i>Próximos Passos</div>
        <div class="card-body p-4">
          <ol class="ps-3">
            <li class="mb-2"><strong>Baixe o XML</strong> para assinar e transmitir na SEFAZ</li>
            <li class="mb-2"><strong>Baixe o TXT</strong> se seu emissor/ERP usa layout pipe-delimited</li>
            <li class="mb-2"><strong>Assine</strong> o XML com certificado A1/A3 no emissor</li>
            <li class="mb-2"><strong>Transmita</strong> para a SEFAZ pelo software emissor</li>
          </ol>
          <hr>
          <p class="text-muted small mb-0">
            <i class="bi bi-shield-check me-1"></i>Os arquivos saem sem assinatura. A transmissão fica no software do importador.
          </p>
        </div>
      </div>

      <div class="card">
        <div class="card-header py-3"><i class="bi bi-file-earmark-text me-2"></i>Arquivo</div>
        <div class="card-body p-3 small">
          <table class="table table-sm table-borderless mb-0">
            <tr><td class="text-muted">XML</td><td><code><?= htmlspecialchars($filenameXml) ?></code></td></tr>
            <tr><td class="text-muted">TXT</td><td><code><?= htmlspecialchars($filenameTxt) ?></code></td></tr>
            <tr><td class="text-muted">Tamanho XML</td><td><?= number_format(strlen($xmlContent) / 1024, 1) ?> KB</td></tr>
            <?php if ($txtContent): ?>
            <tr><td class="text-muted">Tamanho TXT</td><td><?= number_format(strlen($txtContent) / 1024, 1) ?> KB</td></tr>
            <?php endif; ?>
            <tr><td class="text-muted">Formato</td><td>XML SEFAZ + TXT emissor</td></tr>
            <tr><td class="text-muted">Modelo</td><td>55 (NF-e importação)</td></tr>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function copiarPreview() {
  const active = document.querySelector('.tab-pane.active');
  const text = active ? active.textContent : '';
  navigator.clipboard.writeText(text).then(() => {
    const btn = event.target.closest('button');
    btn.innerHTML = '<i class="bi bi-check me-1"></i>Copiado!';
    setTimeout(() => btn.innerHTML = '<i class="bi bi-clipboard me-1"></i>Copiar', 2000);
  });
}

function copiarLink() {
  const val = document.getElementById('linkRevisao')?.value;
  if (!val) return;
  navigator.clipboard.writeText(val).then(() => {
    document.getElementById('clipIcon').className = 'bi bi-check text-success';
    setTimeout(() => document.getElementById('clipIcon').className = 'bi bi-clipboard', 2000);
  });
}
</script>
</body>
</html>
