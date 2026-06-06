<?php
require __DIR__ . '/../nfe-import/src/Auth.php';
$a = new Auth();
$c = $a->buscarPorEmail($argv[1] ?? 'demo@navagio.com');
if (!$c) { echo "conta nao encontrada\n"; exit(1); }
$campo = $argv[2] ?? 'ativo';
$valor = $argv[3] ?? '0';
if ($campo === 'ativo') $valor = (bool)((int)$valor);
$a->atualizar($c['id'], [$campo => $valor]);
echo "ok: {$c['email']} {$campo}=" . var_export($valor, true) . PHP_EOL;
