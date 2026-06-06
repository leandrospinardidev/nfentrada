<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../src/LicenseServer.php';

if (!defined('LICENSE_ROLE') || LICENSE_ROLE !== 'vendor') {
    http_response_code(403);
    die('Acesso negado. Configure LICENSE_ROLE=vendor nesta instalacao.');
}

$server = new LicenseServer(
    __DIR__ . '/../data/licencas.json',
    defined('LICENSE_SECRET') ? LICENSE_SECRET : 'secret'
);

// Login
if (isset($_GET['sair'])) {
    unset($_SESSION['admin_ok']);
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['senha_admin'])) {
    if ($_POST['senha_admin'] === (defined('ADMIN_PASSWORD') ? ADMIN_PASSWORD : '')) {
        $_SESSION['admin_ok'] = true;
    } else {
        $loginErro = 'Senha incorreta';
    }
}

if (empty($_SESSION['admin_ok'])) {
    ?>
    <!DOCTYPE html>
    <html lang="pt-BR"><head><meta charset="UTF-8"><title>Admin Licencas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head>
    <body class="bg-light d-flex align-items-center" style="min-height:100vh">
    <div class="container" style="max-width:360px">
      <div class="card p-4 shadow-sm">
        <h5 class="mb-3">Painel de Licencas</h5>
        <?php if (!empty($loginErro)): ?><div class="alert alert-danger py-2"><?= htmlspecialchars($loginErro) ?></div><?php endif; ?>
        <form method="POST">
          <input type="password" name="senha_admin" class="form-control mb-3" placeholder="Senha admin" required autofocus>
          <button class="btn btn-primary w-100">Entrar</button>
        </form>
      </div>
    </div></body></html>
    <?php
    exit;
}

// Acoes
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao'])) {
    switch ($_POST['acao']) {
        case 'criar':
            $server->criar(
                trim($_POST['cliente'] ?? ''),
                $_POST['expira_em'] ?? date('Y-m-d', strtotime('+30 days')),
                $_POST['cnpj'] ?? '',
                $_POST['obs'] ?? ''
            );
            break;
        case 'toggle':
            $lic = $server->listar();
            foreach ($lic as $l) {
                if ($l['chave'] === ($_POST['chave'] ?? '')) {
                    $server->atualizar($l['chave'], ['ativo' => !($l['ativo'] ?? true)]);
                }
            }
            break;
        case 'renovar':
            $server->atualizar($_POST['chave'] ?? '', ['expira_em' => $_POST['expira_em'] ?? '']);
            break;
        case 'excluir':
            $server->excluir($_POST['chave'] ?? '');
            break;
    }
    header('Location: index.php');
    exit;
}

$licencas = $server->listar();
usort($licencas, fn($a, $b) => strcmp($b['criado_em'] ?? '', $a['criado_em'] ?? ''));
$apiUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http')
    . '://' . $_SERVER['HTTP_HOST']
    . rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/')
    . '/api/license.php';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Painel de Licencas — Navagio Comex System</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark" style="background:#142B63">
  <div class="container">
    <span class="navbar-brand d-inline-flex align-items-center gap-2">
      <img src="../assets/img/navagio-logo-white.png?v=1" alt="Navagio Comex System" style="height:28px;width:auto">
      <span class="text-white-50">|</span> Licenças
    </span>
    <div class="d-flex gap-2">
      <a href="contas.php" class="btn btn-sm btn-light"><i class="bi bi-people-fill"></i> Contas de login</a>
      <a href="?sair=1" class="btn btn-sm btn-outline-light">Sair</a>
    </div>
  </div>
</nav>
<div class="container py-4">
  <div class="alert alert-info small">
    <strong>URL do servidor de licencas</strong> (configure no cliente):<br>
    <code><?= htmlspecialchars($apiUrl) ?></code>
  </div>

  <div class="row g-4">
    <div class="col-lg-4">
      <div class="card shadow-sm">
        <div class="card-header bg-success text-white">Nova licenca</div>
        <div class="card-body">
          <form method="POST">
            <input type="hidden" name="acao" value="criar">
            <div class="mb-2">
              <label class="form-label small">Cliente *</label>
              <input type="text" name="cliente" class="form-control form-control-sm" required>
            </div>
            <div class="mb-2">
              <label class="form-label small">Validade ate *</label>
              <input type="date" name="expira_em" class="form-control form-control-sm"
                     value="<?= date('Y-m-d', strtotime('+30 days')) ?>" required>
            </div>
            <div class="mb-2">
              <label class="form-label small">CNPJ (opcional, vincula)</label>
              <input type="text" name="cnpj" class="form-control form-control-sm" placeholder="Somente numeros">
            </div>
            <div class="mb-3">
              <label class="form-label small">Observacoes</label>
              <input type="text" name="obs" class="form-control form-control-sm" placeholder="Mensalidade, plano...">
            </div>
            <button class="btn btn-success w-100 btn-sm">Gerar chave</button>
          </form>
        </div>
      </div>
    </div>

    <div class="col-lg-8">
      <div class="card shadow-sm">
        <div class="card-header">Licencas (<?= count($licencas) ?>)</div>
        <div class="table-responsive">
          <table class="table table-sm table-hover mb-0">
            <thead class="table-light">
              <tr>
                <th>Chave</th>
                <th>Cliente</th>
                <th>Validade</th>
                <th>Status</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <?php if (!$licencas): ?>
              <tr><td colspan="5" class="text-center text-muted py-4">Nenhuma licenca cadastrada</td></tr>
              <?php endif; ?>
              <?php foreach ($licencas as $l):
                $expirada = ($l['expira_em'] ?? '') < date('Y-m-d');
                $ativa = ($l['ativo'] ?? true) && !$expirada;
              ?>
              <tr class="<?= !$ativa ? 'table-danger' : '' ?>">
                <td>
                  <code class="user-select-all"><?= htmlspecialchars($l['chave']) ?></code>
                  <button type="button" class="btn btn-link btn-sm p-0" onclick="navigator.clipboard.writeText('<?= htmlspecialchars($l['chave']) ?>')">copiar</button>
                </td>
                <td>
                  <strong><?= htmlspecialchars($l['cliente']) ?></strong>
                  <?php if (!empty($l['obs'])): ?><br><small class="text-muted"><?= htmlspecialchars($l['obs']) ?></small><?php endif; ?>
                </td>
                <td><?= date('d/m/Y', strtotime($l['expira_em'])) ?></td>
                <td>
                  <?php if (!$l['ativo']): ?><span class="badge bg-danger">Suspensa</span>
                  <?php elseif ($expirada): ?><span class="badge bg-warning text-dark">Expirada</span>
                  <?php else: ?><span class="badge bg-success">Ativa</span><?php endif; ?>
                  <?php if ($l['ultimo_acesso']): ?><br><small class="text-muted">Ult: <?= htmlspecialchars($l['ultimo_acesso']) ?></small><?php endif; ?>
                </td>
                <td class="text-nowrap">
                  <form method="POST" class="d-inline">
                    <input type="hidden" name="acao" value="toggle">
                    <input type="hidden" name="chave" value="<?= htmlspecialchars($l['chave']) ?>">
                    <button class="btn btn-sm btn-outline-<?= $l['ativo'] ? 'warning' : 'success' ?>" title="Suspender/Ativar">
                      <i class="bi bi-<?= $l['ativo'] ? 'pause' : 'play' ?>"></i>
                    </button>
                  </form>
                  <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#renovar<?= md5($l['chave']) ?>"><i class="bi bi-calendar-plus"></i></button>
                  <form method="POST" class="d-inline" onsubmit="return confirm('Excluir licenca?')">
                    <input type="hidden" name="acao" value="excluir">
                    <input type="hidden" name="chave" value="<?= htmlspecialchars($l['chave']) ?>">
                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                  </form>
                </td>
              </tr>
              <div class="modal fade" id="renovar<?= md5($l['chave']) ?>" tabindex="-1">
                <div class="modal-dialog modal-sm">
                  <div class="modal-content">
                    <form method="POST">
                      <input type="hidden" name="acao" value="renovar">
                      <input type="hidden" name="chave" value="<?= htmlspecialchars($l['chave']) ?>">
                      <div class="modal-header"><h6 class="modal-title">Renovar</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                      <div class="modal-body">
                        <label class="form-label small">Nova validade</label>
                        <input type="date" name="expira_em" class="form-control" value="<?= $l['expira_em'] ?>" required>
                      </div>
                      <div class="modal-footer"><button class="btn btn-primary btn-sm">Salvar</button></div>
                    </form>
                  </div>
                </div>
              </div>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <p class="text-muted small mt-4">
    <strong>Bloquear cliente:</strong> clique em Suspender ou deixe a validade expirar.
    O cliente sera bloqueado na proxima verificacao (ate 24h em cache offline).
  </p>
  <a href="../index.php" class="btn btn-outline-secondary btn-sm">Voltar ao sistema</a>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
