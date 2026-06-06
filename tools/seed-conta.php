<?php
require __DIR__ . '/../nfe-import/src/Auth.php';
$a = new Auth();
$email = $argv[1] ?? 'demo@navagio.com';
$senha = $argv[2] ?? 'demo123';
$nome  = $argv[3] ?? 'Cliente Demonstracao';
$r = $a->criar($email, $senha, $nome, date('Y-m-d', strtotime('+30 days')), '', 'Plano teste');
echo isset($r['erro']) ? ('ERRO: ' . $r['erro']) : ('OK criada: ' . $r['email'] . ' senha=' . $senha);
echo PHP_EOL;
