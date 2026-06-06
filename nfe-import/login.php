<?php
require_once __DIR__ . '/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/src/Auth.php';

$auth = new Auth();

if (isset($_GET['sair'])) {
    $auth->logout();
    header('Location: login.php');
    exit;
}

// ja logado? vai pro sistema
if ($auth->usuarioLogado()) {
    header('Location: index.php');
    exit;
}

$erro = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $senha = $_POST['senha'] ?? '';
    $r = $auth->autenticar($email, $senha);
    if ($r['status'] === 'ok') {
        $auth->login($r['conta']);
        header('Location: index.php');
        exit;
    }
    $erro = $r['mensagem'];
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<?php $pageTitle = 'Entrar — Navagio Comex System'; include __DIR__ . '/partials/head.php'; ?>
<style>
  body.theme-aduaneiro { display: flex; align-items: center; min-height: 100vh; }
  .login-wrap { max-width: 410px; margin: auto; width: 100%; }
  .login-logo { height: 56px; width: auto; }
  .login-sub { color: var(--ink-soft); font-size: 13px; }
  .btn-login {
    color: #fff;
    background: #2563EB;
    border-color: #2563EB;
    box-shadow: 0 1px 2px color-mix(in srgb, #142B63 18%, transparent);
  }
  .btn-login:hover,
  .btn-login:focus-visible {
    color: #fff;
    background: #1D4ED8;
    border-color: #1D4ED8;
    box-shadow: 0 4px 12px color-mix(in srgb, #2563EB 28%, transparent);
  }
</style>
</head>
<body class="theme-aduaneiro">
<div class="container py-5 login-wrap">
  <div class="text-center mb-4">
    <img src="assets/img/navagio-logo-navy.png?v=1" alt="Navagio Comex System" class="login-logo">
  </div>
  <div class="card">
    <div class="card-header py-3">
      <i class="bi bi-box-arrow-in-right"></i> Acesso ao sistema
    </div>
    <div class="card-body p-4">
      <p class="login-sub mb-4">Entre com seu e-mail ou usuario e senha de acesso.</p>
      <?php if ($erro): ?>
        <div class="alert alert-danger py-2 small"><i class="bi bi-exclamation-triangle me-1"></i><?= htmlspecialchars($erro) ?></div>
      <?php endif; ?>
      <form method="POST" autocomplete="on">
        <div class="mb-3">
          <label class="form-label">E-mail ou usuario</label>
          <input type="text" name="email" class="form-control form-control-lg"
                 value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required autofocus
                 placeholder="navagio ou voce@empresa.com.br" autocomplete="username">
        </div>
        <div class="mb-4">
          <label class="form-label">Senha</label>
          <input type="password" name="senha" class="form-control form-control-lg" required
                 placeholder="Sua senha" autocomplete="current-password">
        </div>
        <button type="submit" class="btn btn-login w-100 btn-lg">
          <i class="bi bi-box-arrow-in-right me-1"></i> Entrar
        </button>
      </form>
      <p class="login-sub mt-4 mb-0 text-center">
        Problemas para acessar? Fale com o seu fornecedor Navagio.
      </p>
    </div>
  </div>
</div>
</body>
</html>
