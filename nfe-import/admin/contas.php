<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../src/Auth.php';

if (!defined('LICENSE_ROLE') || LICENSE_ROLE !== 'vendor') {
    http_response_code(403);
    die('Acesso negado. Configure LICENSE_ROLE=vendor nesta instalacao.');
}

// usa a mesma sessao de admin do painel de licencas
if (empty($_SESSION['admin_ok'])) {
    header('Location: index.php');
    exit;
}

$auth = new Auth();
$msg = null;
$msgTipo = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao'])) {
    switch ($_POST['acao']) {
        case 'criar':
            $r = $auth->criar(
                $_POST['email'] ?? '',
                $_POST['senha'] ?? '',
                trim($_POST['cliente'] ?? ''),
                $_POST['expira_em'] ?? date('Y-m-d', strtotime('+30 days')),
                $_POST['cnpj'] ?? '',
                $_POST['obs'] ?? ''
            );
            if (isset($r['erro'])) {
                $msg = $r['erro'];
                $msgTipo = 'danger';
            } else {
                $msg = 'Conta criada para ' . htmlspecialchars($r['email']);
            }
            break;
        case 'toggle':
            $c = $auth->buscarPorId($_POST['id'] ?? '');
            if ($c) {
                $auth->atualizar($c['id'], ['ativo' => !($c['ativo'] ?? true)]);
                $msg = ($c['ativo'] ?? true) ? 'Conta suspensa.' : 'Conta reativada.';
            }
            break;
        case 'renovar':
            $auth->atualizar($_POST['id'] ?? '', ['expira_em' => $_POST['expira_em'] ?? '']);
            $msg = 'Mensalidade renovada.';
            break;
        case 'senha':
            if ($auth->definirSenha($_POST['id'] ?? '', $_POST['senha'] ?? '')) {
                $msg = 'Senha redefinida. O cliente precisara entrar novamente.';
            } else {
                $msg = 'Senha invalida (minimo 6 caracteres).';
                $msgTipo = 'danger';
            }
            break;
        case 'excluir':
            $auth->excluir($_POST['id'] ?? '');
            $msg = 'Conta excluida.';
            break;
    }
    if ($msgTipo === 'success') {
        $_SESSION['flash'] = $msg;
        header('Location: contas.php');
        exit;
    }
}

if (!empty($_SESSION['flash'])) {
    $msg = $msg ?? $_SESSION['flash'];
    unset($_SESSION['flash']);
}

$contas = $auth->listar();
$hoje = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Contas de login — Navagio Comex System</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark" style="background:#142B63">
  <div class="container">
    <span class="navbar-brand d-inline-flex align-items-center gap-2">
      <img src="../assets/img/navagio-logo-white.png?v=1" alt="Navagio Comex System" style="height:28px;width:auto">
      <span class="text-white-50">|</span> Contas de login
    </span>
    <div class="d-flex gap-2">
      <a href="index.php" class="btn btn-sm btn-light"><i class="bi bi-key-fill"></i> Licencas (chave)</a>
      <a href="index.php?sair=1" class="btn btn-sm btn-outline-light">Sair</a>
    </div>
  </div>
</nav>
<div class="container py-4">

  <?php if ($msg): ?>
  <div class="alert alert-<?= $msgTipo ?> py-2"><?= htmlspecialchars($msg) ?></div>
  <?php endif; ?>

  <div class="row g-4">
    <!-- Nova conta -->
    <div class="col-lg-4">
      <div class="card shadow-sm">
        <div class="card-header text-white" style="background:#142B63">Nova conta de acesso</div>
        <div class="card-body">
          <form method="POST">
            <input type="hidden" name="acao" value="criar">
            <div class="mb-2">
              <label class="form-label small fw-semibold">Cliente / Empresa *</label>
              <input type="text" name="cliente" class="form-control form-control-sm" required>
            </div>
            <div class="mb-2">
              <label class="form-label small fw-semibold">E-mail de acesso *</label>
              <input type="email" name="email" class="form-control form-control-sm" required placeholder="cliente@empresa.com.br">
            </div>
            <div class="mb-2">
              <label class="form-label small fw-semibold">Senha inicial *</label>
              <div class="input-group input-group-sm">
                <input type="text" name="senha" id="senhaNova" class="form-control" required minlength="6" value="<?= substr(bin2hex(random_bytes(4)), 0, 8) ?>">
                <button class="btn btn-outline-secondary" type="button" onclick="document.getElementById('senhaNova').value=Math.random().toString(36).slice(2,10)">novo</button>
              </div>
              <div class="form-text">Anote e envie ao cliente. Ele pode usar como vier.</div>
            </div>
            <div class="mb-2">
              <label class="form-label small fw-semibold">Mensalidade paga ate *</label>
              <input type="date" name="expira_em" class="form-control form-control-sm"
                     value="<?= date('Y-m-d', strtotime('+30 days')) ?>" required>
            </div>
            <div class="mb-2">
              <label class="form-label small">CNPJ (opcional)</label>
              <input type="text" name="cnpj" class="form-control form-control-sm" placeholder="Somente numeros">
            </div>
            <div class="mb-3">
              <label class="form-label small">Observacoes (plano, valor...)</label>
              <input type="text" name="obs" class="form-control form-control-sm">
            </div>
            <button class="btn w-100 btn-sm text-white" style="background:#142B63"><i class="bi bi-person-plus-fill me-1"></i>Criar conta</button>
          </form>
        </div>
      </div>
    </div>

    <!-- Lista -->
    <div class="col-lg-8">
      <div class="card shadow-sm">
        <div class="card-header">Contas (<?= count($contas) ?>)</div>
        <div class="table-responsive">
          <table class="table table-sm table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Cliente / E-mail</th>
                <th>Mensalidade</th>
                <th>Status</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <?php if (!$contas): ?>
              <tr><td colspan="4" class="text-center text-muted py-4">Nenhuma conta cadastrada</td></tr>
              <?php endif; ?>
              <?php foreach ($contas as $c):
                $expirada = ($c['expira_em'] ?? '') < $hoje;
                $ativa = ($c['ativo'] ?? true) && !$expirada;
              ?>
              <tr class="<?= !$ativa ? 'table-danger' : '' ?>">
                <td>
                  <strong><?= htmlspecialchars($c['cliente'] ?: '—') ?></strong><br>
                  <small class="text-muted"><?= htmlspecialchars($c['email']) ?></small>
                  <?php if (!empty($c['obs'])): ?><br><small class="text-muted fst-italic"><?= htmlspecialchars($c['obs']) ?></small><?php endif; ?>
                </td>
                <td>
                  <?= date('d/m/Y', strtotime($c['expira_em'])) ?>
                  <?php if ($c['ultimo_acesso']): ?><br><small class="text-muted">Ult. acesso: <?= htmlspecialchars($c['ultimo_acesso']) ?></small><?php endif; ?>
                </td>
                <td>
                  <?php if (empty($c['ativo'])): ?><span class="badge bg-danger">Suspensa</span>
                  <?php elseif ($expirada): ?><span class="badge bg-warning text-dark">Vencida</span>
                  <?php else: ?><span class="badge bg-success">Ativa</span><?php endif; ?>
                </td>
                <td class="text-nowrap text-end">
                  <form method="POST" class="d-inline">
                    <input type="hidden" name="acao" value="toggle">
                    <input type="hidden" name="id" value="<?= htmlspecialchars($c['id']) ?>">
                    <button class="btn btn-sm btn-outline-<?= ($c['ativo'] ?? true) ? 'warning' : 'success' ?>" title="<?= ($c['ativo'] ?? true) ? 'Suspender' : 'Reativar' ?>">
                      <i class="bi bi-<?= ($c['ativo'] ?? true) ? 'pause-fill' : 'play-fill' ?>"></i>
                    </button>
                  </form>
                  <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#ren<?= $c['id'] ?>" title="Renovar mensalidade"><i class="bi bi-calendar-plus"></i></button>
                  <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#pw<?= $c['id'] ?>" title="Redefinir senha"><i class="bi bi-key"></i></button>
                  <form method="POST" class="d-inline" onsubmit="return confirm('Excluir a conta de <?= htmlspecialchars($c['email']) ?>?')">
                    <input type="hidden" name="acao" value="excluir">
                    <input type="hidden" name="id" value="<?= htmlspecialchars($c['id']) ?>">
                    <button class="btn btn-sm btn-outline-danger" title="Excluir"><i class="bi bi-trash"></i></button>
                  </form>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <p class="text-muted small mt-4">
    <strong>Como funciona:</strong> o cliente entra em <code>login.php</code> com e-mail e senha.
    O acesso so e liberado se a conta estiver <strong>Ativa</strong> e a <strong>mensalidade</strong> em dia.
    Para bloquear quem nao pagou: clique em <i class="bi bi-pause-fill"></i> (Suspender) ou deixe a data vencer — o bloqueio e imediato.
  </p>
</div>

<!-- Modais (renovar / senha) -->
<?php foreach ($contas as $c): ?>
<div class="modal fade" id="ren<?= $c['id'] ?>" tabindex="-1">
  <div class="modal-dialog modal-sm">
    <div class="modal-content"><form method="POST">
      <input type="hidden" name="acao" value="renovar">
      <input type="hidden" name="id" value="<?= htmlspecialchars($c['id']) ?>">
      <div class="modal-header"><h6 class="modal-title">Renovar mensalidade</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <p class="small text-muted mb-2"><?= htmlspecialchars($c['email']) ?></p>
        <label class="form-label small">Paga ate</label>
        <input type="date" name="expira_em" class="form-control" value="<?= htmlspecialchars($c['expira_em']) ?>" required>
        <div class="d-flex gap-1 mt-2">
          <button type="button" class="btn btn-outline-secondary btn-sm" onclick="this.closest('form').expira_em.value='<?= date('Y-m-d', strtotime('+30 days')) ?>'">+30d</button>
          <button type="button" class="btn btn-outline-secondary btn-sm" onclick="this.closest('form').expira_em.value='<?= date('Y-m-d', strtotime('+1 year')) ?>'">+1 ano</button>
        </div>
      </div>
      <div class="modal-footer"><button class="btn btn-primary btn-sm">Salvar</button></div>
    </form></div>
  </div>
</div>
<div class="modal fade" id="pw<?= $c['id'] ?>" tabindex="-1">
  <div class="modal-dialog modal-sm">
    <div class="modal-content"><form method="POST">
      <input type="hidden" name="acao" value="senha">
      <input type="hidden" name="id" value="<?= htmlspecialchars($c['id']) ?>">
      <div class="modal-header"><h6 class="modal-title">Redefinir senha</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <p class="small text-muted mb-2"><?= htmlspecialchars($c['email']) ?></p>
        <label class="form-label small">Nova senha (min. 6)</label>
        <input type="text" name="senha" class="form-control" required minlength="6" value="<?= substr(bin2hex(random_bytes(4)), 0, 8) ?>">
      </div>
      <div class="modal-footer"><button class="btn btn-primary btn-sm">Salvar</button></div>
    </form></div>
  </div>
</div>
<?php endforeach; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
