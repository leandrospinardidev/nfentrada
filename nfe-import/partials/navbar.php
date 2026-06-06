<?php
$navBack = $navBack ?? null;
?>
<nav class="navbar navbar-dark py-3 mb-4 navbar-aduaneiro">
  <div class="container d-flex justify-content-between align-items-center flex-wrap gap-2">
    <a href="index.php" class="navbar-brand mb-0 d-inline-flex align-items-center" aria-label="Navagio Comex System">
      <img src="assets/img/navagio-logo-white.png?v=1" alt="Navagio Comex System" class="navbar-logo">
    </a>
    <div class="d-flex gap-2 flex-wrap align-items-center">
      <?php if ($navBack): ?>
      <a href="<?= htmlspecialchars($navBack) ?>" class="nav-stamp">
        <span class="stamp-icon"><i class="bi bi-arrow-left"></i></span> Voltar
      </a>
      <?php else: ?>
      <a href="clientes.php" class="nav-stamp">
        <span class="stamp-icon"><i class="bi bi-person-lines-fill"></i></span> Clientes
      </a>
      <a href="avulsa.php" class="nav-stamp">
        <span class="stamp-icon"><i class="bi bi-file-earmark-plus"></i></span> NF-e Avulsa
      </a>
      <a href="importadores.php" class="nav-stamp">
        <span class="stamp-icon"><i class="bi bi-people"></i></span> Importadores
      </a>
      <?php if (defined('LICENSE_ROLE') && LICENSE_ROLE === 'vendor'): ?>
      <a href="admin/index.php" class="nav-seal">
        <i class="bi bi-key-fill"></i> Licencas
      </a>
      <?php endif; ?>
      <?php endif; ?>
      <?php if (!empty($_SESSION['auth_id'])): ?>
      <span class="nav-user d-none d-md-inline-flex align-items-center" title="<?= htmlspecialchars($_SESSION['auth_email'] ?? '') ?>">
        <i class="bi bi-person-circle me-1"></i><?= htmlspecialchars($_SESSION['auth_nome'] ?? 'Conta') ?>
      </span>
      <a href="login.php?sair=1" class="nav-stamp">
        <span class="stamp-icon"><i class="bi bi-box-arrow-right"></i></span> Sair
      </a>
      <?php endif; ?>
    </div>
  </div>
</nav>
