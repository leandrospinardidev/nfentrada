<?php
session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/src/License.php';

if (isset($_GET['retry']) && License::chave()) {
    $r = License::verificar(true);
    if ($r['status'] === 'ok') {
        unset($_SESSION['licenca_erro']);
        header('Location: index.php');
        exit;
    }
    $_SESSION['licenca_erro'] = $r['mensagem'] ?? 'Licenca ainda invalida';
}

$msg = $_SESSION['bloqueio_msg'] ?? $_SESSION['licenca_erro'] ?? 'Acesso bloqueado.';
$contexto = isset($_SESSION['bloqueio_msg']) ? 'conta' : 'licenca';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<?php $pageTitle = 'Bloqueado — Navagio Comex System'; include __DIR__ . '/partials/head.php'; ?>
<style>
  body.theme-aduaneiro { display: flex; align-items: center; min-height: 100vh; }
  .block-wrap { max-width: 480px; margin: auto; width: 100%; }
  .block-icon { font-size: 3rem; color: var(--danger); opacity: 0.9; }
  .auth-logo { height: 52px; width: auto; }
</style>
</head>
<body class="theme-aduaneiro">
<div class="container py-5 block-wrap">
  <div class="text-center mb-4">
    <img src="assets/img/navagio-logo-navy.png?v=1" alt="Navagio Comex System" class="auth-logo">
  </div>
  <div class="card text-center p-4">
    <div class="block-icon mb-3"><i class="bi bi-shield-lock-fill"></i></div>
    <h4 class="fw-bold" style="color:var(--danger)">Sistema bloqueado</h4>
    <p class="text-muted"><?= htmlspecialchars($msg) ?></p>
    <p class="small text-muted doc-note">Regularize a mensalidade ou contate o seu fornecedor Navagio.</p>
    <div class="d-grid gap-2 mt-3">
      <?php if ($contexto === 'conta'): ?>
      <a href="login.php" class="btn btn-primary"><i class="bi bi-box-arrow-in-right me-1"></i>Voltar ao login</a>
      <?php else: ?>
      <a href="ativar.php" class="btn btn-primary">Tentar outra chave</a>
      <a href="bloqueado.php?retry=1" class="btn btn-outline-secondary">Verificar novamente</a>
      <?php endif; ?>
    </div>
  </div>
</div>
</body>
</html>
