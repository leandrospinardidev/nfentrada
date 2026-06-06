<?php
header('Content-Type: text/html; charset=UTF-8');
$checks = [];

$checks[] = ['PHP 7.4+', version_compare(PHP_VERSION, '7.4.0', '>='), PHP_VERSION];

foreach (['json', 'simplexml', 'session', 'curl', 'mbstring', 'iconv'] as $ext) {
    $checks[] = ["Extensão {$ext}", extension_loaded($ext), extension_loaded($ext) ? 'OK' : 'Faltando'];
}

foreach (['data', 'tmp', 'tmp/tokens'] as $dir) {
    $path = __DIR__ . '/' . $dir;
    if (!is_dir($path)) {
        @mkdir($path, 0755, true);
    }
    $writable = is_writable($path);
    $checks[] = ["Pasta {$dir} gravável", $writable, $writable ? 'OK' : 'Sem permissão — chmod 755 ou 775'];
}

$python = null;
foreach (['python3', 'python', 'py'] as $cmd) {
    exec(escapeshellcmd($cmd) . ' --version 2>&1', $out, $code);
    if ($code === 0) {
        $python = trim(implode(' ', $out));
        break;
    }
}
$checks[] = ['Python (PDF)', (bool)$python, $python ?: 'Não encontrado — PDF desabilitado; XML/JSON funcionam'];

$script = __DIR__ . '/scripts/extrair_pdf.py';
$checks[] = ['Script extrair_pdf.py', is_file($script), is_file($script) ? 'OK' : 'Arquivo ausente'];

$ok = !in_array(false, array_column($checks, 1), true);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<title>Verificação — Navagio Comex System</title>
<style>
  body { font-family: Segoe UI, sans-serif; max-width: 640px; margin: 2rem auto; padding: 0 1rem; }
  h1 { font-size: 1.25rem; }
  table { width: 100%; border-collapse: collapse; }
  td, th { padding: .5rem; border-bottom: 1px solid #eee; text-align: left; }
  .ok { color: #0d9e6e; } .fail { color: #c0392b; }
  a { color: #1a3c5e; }
</style>
</head>
<body>
<h1>Verificação do ambiente</h1>
<p>URL: <code><?= htmlspecialchars($_SERVER['REQUEST_URI'] ?? '') ?></code></p>
<table>
  <tr><th>Item</th><th>Status</th><th>Detalhe</th></tr>
  <?php foreach ($checks as $c): ?>
  <tr>
    <td><?= htmlspecialchars($c[0]) ?></td>
    <td class="<?= $c[1] ? 'ok' : 'fail' ?>"><?= $c[1] ? '✓' : '✗' ?></td>
    <td><?= htmlspecialchars($c[2]) ?></td>
  </tr>
  <?php endforeach; ?>
</table>
<p><strong><?= $ok ? 'Ambiente OK — pode usar o sistema.' : 'Corrija os itens em vermelho antes de usar.' ?></strong></p>
<p><a href="index.php">→ Ir para o sistema</a></p>
</body>
</html>
