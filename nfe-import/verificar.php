<?php
/**
 * Diagnostico do ambiente — nao usa bootstrap/login.
 * Seguro em hospedagem compartilhada (sem exec obrigatorio).
 */
header('Content-Type: text/html; charset=UTF-8');

$checks = [];

try {
    $checks[] = ['PHP 7.4+', version_compare(PHP_VERSION, '7.4.0', '>='), PHP_VERSION];

    foreach (['json', 'simplexml', 'session', 'curl', 'mbstring', 'iconv'] as $ext) {
        $ok = extension_loaded($ext);
        $checks[] = ["Extensao {$ext}", $ok, $ok ? 'OK' : 'Faltando'];
    }

    foreach (['data', 'tmp', 'tmp/tokens'] as $dir) {
        $path = __DIR__ . '/' . $dir;
        if (!is_dir($path)) {
            @mkdir($path, 0755, true);
        }
        $writable = is_writable($path);
        $checks[] = ["Pasta {$dir} gravavel", $writable, $writable ? 'OK' : 'Sem permissao — chmod 755 ou 775'];
    }

    $contasFile = __DIR__ . '/data/contas.json';
    $hasContas = is_file($contasFile) && filesize($contasFile) > 2;
    $checks[] = ['Arquivo data/contas.json', $hasContas, $hasContas ? 'OK' : 'Ausente — copie do PC ou crie no admin'];

    $disabled = array_filter(array_map('trim', explode(',', (string)ini_get('disable_functions'))));
    $execOk = function_exists('exec') && !in_array('exec', $disabled, true);
    $checks[] = ['Funcao exec()', $execOk, $execOk ? 'OK' : 'Bloqueada — PDF nao funciona; use XML/JSON'];

    $python = null;
    if ($execOk) {
        foreach (['python3', 'python'] as $cmd) {
            $out = [];
            $code = 1;
            @exec(escapeshellcmd($cmd) . ' --version 2>&1', $out, $code);
            if ($code === 0 && $out) {
                $python = trim(implode(' ', $out));
                break;
            }
        }
    }
    $checks[] = [
        'Python (PDF)',
        (bool)$python,
        $python ?: ($execOk ? 'Nao encontrado — use XML da DI ou JSON da DUIMP' : 'exec() bloqueada'),
    ];

    $script = __DIR__ . '/scripts/extrair_pdf.py';
    $checks[] = ['Script extrair_pdf.py', is_file($script), is_file($script) ? 'OK' : 'Arquivo ausente'];

    $uploadMax = ini_get('upload_max_filesize') ?: '?';
    $postMax = ini_get('post_max_size') ?: '?';
    $checks[] = ['Limite upload', true, "upload={$uploadMax} post={$postMax}"];

} catch (Throwable $e) {
    $checks[] = ['Erro ao verificar', false, $e->getMessage()];
}

$ok = !in_array(false, array_column($checks, 1), true);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Verificacao — Navagio Comex System</title>
<style>
  body { font-family: Segoe UI, sans-serif; max-width: 720px; margin: 2rem auto; padding: 0 1rem; color: #14201F; }
  h1 { font-size: 1.25rem; }
  table { width: 100%; border-collapse: collapse; margin: 1rem 0; }
  td, th { padding: .55rem .4rem; border-bottom: 1px solid #E6E2D9; text-align: left; font-size: 14px; }
  th { background: #F7F5F0; }
  .ok { color: #1E40AF; font-weight: 700; }
  .fail { color: #9B2C2C; font-weight: 700; }
  a { color: #142B63; }
  .box { background: #F7F5F0; border: 1px solid #E6E2D9; border-radius: 8px; padding: 12px 14px; font-size: 13px; }
</style>
</head>
<body>
<h1>Verificacao do ambiente</h1>
<p>URL: <code><?= htmlspecialchars($_SERVER['REQUEST_URI'] ?? '') ?></code></p>
<p class="box">Esta pagina nao exige login. Se nao abrir, confirme que o arquivo <code>verificar.php</code> esta na mesma pasta do <code>index.php</code>.</p>
<table>
  <tr><th>Item</th><th>Status</th><th>Detalhe</th></tr>
  <?php foreach ($checks as $c): ?>
  <tr>
    <td><?= htmlspecialchars($c[0]) ?></td>
    <td class="<?= $c[1] ? 'ok' : 'fail' ?>"><?= $c[1] ? 'OK' : 'Falha' ?></td>
    <td><?= htmlspecialchars((string)$c[2]) ?></td>
  </tr>
  <?php endforeach; ?>
</table>
<p><strong><?= $ok ? 'Ambiente OK — pode usar o sistema.' : 'Corrija os itens em falha antes de usar PDF.' ?></strong></p>
<p><a href="login.php">→ Ir para o login</a> &nbsp;|&nbsp; <a href="index.php">→ Ir para o sistema</a></p>
</body>
</html>
