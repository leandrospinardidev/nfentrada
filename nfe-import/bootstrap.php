<?php
if (session_status() === PHP_SESSION_NONE) {
    $cookiePath = '/';
    if (!empty($_SERVER['SCRIPT_NAME'])) {
        $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
        if (str_ends_with($dir, '/api') || str_ends_with($dir, '/admin')) {
            $dir = dirname($dir);
        }
        $cookiePath = rtrim($dir, '/') ?: '/';
    }
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => $cookiePath,
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/src/License.php';
require_once __DIR__ . '/src/Auth.php';

// Login de clientes (gate principal: e-mail/senha + mensalidade)
if (defined('AUTH_ENABLED') && AUTH_ENABLED) {
    Auth::enforce();
}

// Licenciamento por chave (instalacoes "client" que valida online)
if (defined('LICENSE_ROLE') && LICENSE_ROLE === 'client') {
    License::enforce();
}
