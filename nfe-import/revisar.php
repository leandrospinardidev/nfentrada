<?php
// revisar.php — Página pública que o importador acessa pelo link do WhatsApp
require_once __DIR__ . '/bootstrap.php';

$token = preg_replace('/[^a-f0-9]/', '', $_GET['token'] ?? '');
$DIR   = __DIR__ . '/tmp/tokens/';
$file  = $DIR . $token . '.json';

// Download direto (?dl=xml ou ?dl=txt; ?dl=1 mantém compatibilidade com XML)
if ($token && isset($_GET['dl']) && file_exists($file)) {
    $data = json_decode(file_get_contents($file), true);
    if ($data && strtotime($data['expira_em']) > time()) {
        $tipo = $_GET['dl'];
        if ($tipo === 'txt' && !empty($data['txt'])) {
            header('Content-Type: text/plain; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . ($data['filename_txt'] ?? 'nfe.TXT') . '"');
            echo $data['txt'];
        } else {
            header('Content-Type: application/xml; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . ($data['filename'] ?? 'nfe.xml') . '"');
            echo $data['xml'];
        }
        exit;
    }
}

$erro   = null;
$dados  = null;
$resumo = null;

if (!$token) {
    $erro = 'Link inválido.';
} elseif (!file_exists($file)) {
    $erro = 'Link inválido ou expirado.';
} else {
    $dados = json_decode(file_get_contents($file), true);
    if (!$dados) {
        $erro = 'Erro ao ler os dados.';
    } elseif (strtotime($dados['expira_em']) < time()) {
        $erro = 'Este link expirou. Solicite um novo ao seu despachante.';
    } else {
        $resumo = $dados['resumo'];
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<?php $pageTitle = 'Revisão da NF-e de Importação'; include __DIR__ . '/partials/head.php'; ?>
<style>
  .info-row { display:flex; justify-content:space-between; padding: 6px 0; border-bottom: 1px solid var(--line); font-size:.9rem; }
  .info-row:last-child { border-bottom: none; }
  .info-label { color: var(--ink-soft); }
  .info-value { font-weight: 600; text-align: right; }
  .item-card { background: var(--bg); border:1px solid var(--line); border-radius: 8px; padding: 1rem; margin-bottom: .75rem; }
  .expiry-badge { font-size: .75rem; }
  .hero-check { font-size: 4rem; color: var(--ok); }
</style>
</head>
<body class="theme-aduaneiro">

<?php include __DIR__ . '/partials/navbar.php'; ?>

<div class="container pb-5" style="max-width: 680px">

<?php if ($erro): ?>
  <div class="text-center py-5">
    <i class="bi bi-exclamation-circle text-danger" style="font-size:4rem"></i>
    <h4 class="mt-3"><?= htmlspecialchars($erro) ?></h4>
    <p class="text-muted">Entre em contato com o seu despachante aduaneiro.</p>
  </div>

<?php else: ?>
  <!-- Header de sucesso -->
  <div class="text-center mb-4">
    <div class="hero-check"><i class="bi bi-file-earmark-check-fill"></i></div>
    <h4 class="mt-2 fw-bold">Sua NF-e de Importação está pronta!</h4>
    <p class="text-muted">Revise os dados abaixo e faça o download do XML para emitir.</p>
    <span class="badge bg-warning text-dark expiry-badge">
      <i class="bi bi-clock me-1"></i>Link válido até <?= date('d/m/Y', strtotime($dados['expira_em'])) ?>
    </span>
  </div>

  <!-- Dados da NF-e -->
  <div class="card mb-4">
    <div class="card-header py-3"><i class="bi bi-info-circle me-2"></i>Dados da NF-e</div>
    <div class="card-body p-4">
      <div class="info-row">
        <span class="info-label">Emitente</span>
        <span class="info-value"><?= htmlspecialchars($resumo['emit_nome'] ?? '') ?></span>
      </div>
      <div class="info-row">
        <span class="info-label">CNPJ</span>
        <span class="info-value"><?= htmlspecialchars($resumo['emit_cnpj'] ?? '') ?></span>
      </div>
      <div class="info-row">
        <span class="info-label">Série / Número</span>
        <span class="info-value"><?= htmlspecialchars(($resumo['serie'] ?? '') . ' / ' . ($resumo['numero_nf'] ?? '')) ?></span>
      </div>
      <div class="info-row">
        <span class="info-label"><?= htmlspecialchars($resumo['di_tipo'] ?? 'DI') ?> Nº</span>
        <span class="info-value"><?= htmlspecialchars($resumo['di_numero'] ?? '') ?></span>
      </div>
      <div class="info-row">
        <span class="info-label">Total da NF-e</span>
        <span class="info-value text-success fs-5">R$ <?= number_format((float)($resumo['vNF'] ?? 0), 2, ',', '.') ?></span>
      </div>
      <div class="info-row">
        <span class="info-label">Itens</span>
        <span class="info-value"><?= (int)($resumo['nItens'] ?? 0) ?> item(ns)</span>
      </div>
      <div class="info-row">
        <span class="info-label">Ambiente</span>
        <span class="info-value">
          <span class="badge bg-<?= ($resumo['tpAmb'] ?? '2') === '1' ? 'danger' : 'warning text-dark' ?>">
            <?= ($resumo['tpAmb'] ?? '2') === '1' ? '🔴 Produção' : '🟡 Homologação' ?>
          </span>
        </span>
      </div>
    </div>
  </div>

  <!-- Itens -->
  <?php if (!empty($resumo['itens'])): ?>
  <div class="card mb-4">
    <div class="card-header py-3"><i class="bi bi-list-ul me-2"></i>Mercadorias</div>
    <div class="card-body p-3">
      <?php foreach ($resumo['itens'] as $i => $item): ?>
      <div class="item-card">
        <div class="d-flex justify-content-between align-items-start mb-1">
          <strong class="small">Item <?= $i+1 ?> — NCM <?= htmlspecialchars($item['ncm'] ?? '') ?></strong>
          <span class="badge bg-secondary"><?= htmlspecialchars($item['cfop'] ?? '') ?></span>
        </div>
        <div class="small text-muted mb-1"><?= htmlspecialchars($item['descricao'] ?? '') ?></div>
        <div class="d-flex gap-3 small">
          <span><i class="bi bi-box me-1"></i><?= htmlspecialchars($item['quantidade'] ?? '') ?> <?= htmlspecialchars($item['unidade'] ?? '') ?></span>
          <span><strong>R$ <?= number_format((float)($item['vTotal'] ?? 0), 2, ',', '.') ?></strong></span>
        </div>
        <?php if (!empty($item['ii_valor']) && (float)$item['ii_valor'] > 0): ?>
        <div class="mt-1 small text-muted">
          II: R$ <?= number_format((float)$item['ii_valor'], 2, ',', '.') ?> &nbsp;|&nbsp;
          IPI: R$ <?= number_format((float)($item['ipi_valor'] ?? 0), 2, ',', '.') ?>
        </div>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>

  <!-- Botão de download -->
  <div class="card mb-4">
    <div class="card-body p-4 text-center">
      <p class="text-muted mb-3">Baixe o XML para assinar e transmitir, ou o TXT se seu emissor usa layout pipe-delimited.</p>
      <a href="revisar.php?token=<?= htmlspecialchars($token) ?>&dl=xml"
         class="btn btn-success btn-lg w-100 mb-2">
        <i class="bi bi-file-earmark-code me-2"></i>Baixar XML da NF-e
      </a>
      <?php if (!empty($dados['txt'])): ?>
      <a href="revisar.php?token=<?= htmlspecialchars($token) ?>&dl=txt"
         class="btn btn-primary btn-lg w-100 mb-2">
        <i class="bi bi-file-earmark-text me-2"></i>Baixar TXT (emissor ERP)
      </a>
      <?php endif; ?>
      <a href="danfe_preview.php?token=<?= htmlspecialchars($token) ?>" target="_blank"
         class="btn btn-outline-primary w-100 mb-3">
        <i class="bi bi-eye me-2"></i>Preview DANFE (SEM VALOR FISCAL)
      </a>
      <p class="text-muted small mb-0">
        <i class="bi bi-shield-check me-1"></i>
        O XML ainda não está assinado. Você precisa assiná-lo com seu certificado A1/A3 antes de transmitir.
      </p>
    </div>
  </div>

  <!-- Instruções -->
  <div class="card">
    <div class="card-header py-3"><i class="bi bi-question-circle me-2"></i>Como emitir</div>
    <div class="card-body p-4">
      <ol class="ps-3 mb-0">
        <li class="mb-2">Clique em <strong>"Baixar XML da NF-e"</strong> acima</li>
        <li class="mb-2">Abra o XML no seu <strong>software emissor</strong> (ERP, emissor da SEFAZ, ou DANFE View)</li>
        <li class="mb-2"><strong>Assine</strong> o XML com seu certificado digital A1 ou A3</li>
        <li class="mb-2"><strong>Transmita</strong> para a SEFAZ pelo software emissor</li>
        <li>Guarde o XML autorizado e o DANFE para seus registros</li>
      </ol>
    </div>
  </div>

<?php endif; ?>

</div>

<?php include __DIR__ . '/partials/footer.php'; ?>
</body>
</html>
