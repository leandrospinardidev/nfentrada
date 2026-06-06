<?php
// config.php — Configuracoes gerais

define('CONSULTAR_IO_TOKEN', 'SEU_TOKEN_AQUI');
define('BRASIL_API_URL', 'https://brasilapi.com.br/api/cnpj/v1/');
define('CONSULTAR_IO_IE_URL', 'https://consultar.io/api/v2/ie/consultar');

// ─── LICENCIAMENTO (revenda) ───────────────────────────────────────────────
// vendor = sua instalacao (voce revende, gerencia em /admin/)
// client = instalacao do cliente (exige chave e valida online)
define('LICENSE_ROLE', 'vendor');
define('LICENSE_ENABLED', true);

// Chave secreta — MESMA no seu servidor e no pacote do cliente (nao compartilhe)
define('LICENSE_SECRET', 'ALTERE_ESTA_CHAVE_SECRETA_OMRAK');

// URL do servidor de licencas (sua instalacao em producao)
define('LICENSE_SERVER', 'https://www.omrakcnc.com.br/duimpdi/api/license.php');

// Senha do painel admin/licencas (apenas modo vendor)
define('ADMIN_PASSWORD', 'ALTERE_A_SENHA_ADMIN');

// ─── LOGIN DE CLIENTES (contas por e-mail/senha) ───────────────────────────
// Quando true, todo o sistema exige login. Voce gerencia as contas em
// /admin/contas.php (criar, definir senha, suspender e renovar a mensalidade).
define('AUTH_ENABLED', true);

// Horas de tolerancia offline apos ultima validacao OK
define('LICENSE_CACHE_HOURS', 24);

// Config local por cliente (gerado na ativacao ou manual)
if (is_file(__DIR__ . '/config.local.php')) {
    require __DIR__ . '/config.local.php';
}
if (is_file(__DIR__ . '/data/license.key') && !defined('LICENSE_KEY')) {
    define('LICENSE_KEY', trim(file_get_contents(__DIR__ . '/data/license.key')));
}
