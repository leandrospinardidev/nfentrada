<?php
session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/src/License.php';

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $chave = strtoupper(trim($_POST['chave'] ?? ''));
    if (!License::salvarChave($chave)) {
        $erro = 'Formato invalido. Use: XXXX-XXXX-XXXX-XXXX';
    } else {
        $r = License::verificar(true);
        if ($r['status'] === 'ok') {
            unset($_SESSION['licenca_erro']);
            header('Location: index.php');
            exit;
        }
        $erro = $r['mensagem'] ?? 'Licenca recusada pelo servidor';
        @unlink(__DIR__ . '/data/license.key');
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<?php $pageTitle = 'Ativar — Navagio Comex System'; include __DIR__ . '/partials/head.php'; ?>
<style>
  body.theme-aduaneiro { display: flex; align-items: center; min-height: 100vh; }
  .activate-wrap { max-width: 480px; margin: auto; width: 100%; }
  .wax-seal-icon { font-size: 2rem; color: var(--accent); }
  .auth-logo { height: 52px; width: auto; }
</style>
</head>
<body class="theme-aduaneiro">
<div class="container py-5 activate-wrap">
  <div class="text-center mb-4">
    <img src="assets/img/navagio-logo-navy.png?v=1" alt="Navagio Comex System" class="auth-logo">
  </div>
  <div class="card">
    <div class="card-header py-3 text-center">
      <div class="wax-seal-icon mb-1"><i class="bi bi-key-fill"></i></div>
      Ativar Sistema
    </div>
    <div class="card-body p-4">
      <p class="text-muted small">Informe a chave de licenca fornecida pelo seu revendedor.</p>
      <?php if ($erro): ?>
      <div class="alert alert-danger py-2 small"><?= htmlspecialchars($erro) ?></div>
      <?php endif; ?>
      <form method="POST">
        <label class="form-label">Chave de licenca</label>
        <input type="text" name="chave" class="form-control form-control-lg text-center font-monospace mb-3"
               placeholder="XXXX-XXXX-XXXX-XXXX" required maxlength="19"
               pattern="[A-Fa-f0-9]{4}-[A-Fa-f0-9]{4}-[A-Fa-f0-9]{4}-[A-Fa-f0-9]{4}">
        <button type="submit" class="btn btn-primary w-100 btn-action-next">
          <i class="bi bi-compass me-1"></i> Ativar
        </button>
      </form>
      <p class="text-muted small mt-3 mb-0 text-center doc-note">Sem chave? Contate quem vendeu o sistema.</p>
    </div>
  </div>
</div>
</body>
</html>
