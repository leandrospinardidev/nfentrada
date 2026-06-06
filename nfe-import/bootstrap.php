<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/src/License.php';
require_once __DIR__ . '/src/Auth.php';

// Login de clientes (gate principal: e-mail/senha + mensalidade)
if (defined('AUTH_ENABLED') && AUTH_ENABLED) {
    Auth::enforce();
}

// Licenciamento por chave (instalacoes "client" que validam online)
if (defined('LICENSE_ROLE') && LICENSE_ROLE === 'client') {
    License::enforce();
}
