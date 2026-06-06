<?php

require_once __DIR__ . '/LicenseServer.php';

class License
{
    private static ?array $ultima = null;

    public static function chave(): string
    {
        if (defined('LICENSE_KEY') && LICENSE_KEY) {
            return strtoupper(trim(LICENSE_KEY));
        }
        $file = __DIR__ . '/../data/license.key';
        if (is_file($file)) {
            return strtoupper(trim(file_get_contents($file)));
        }
        return '';
    }

    public static function salvarChave(string $chave): bool
    {
        $chave = strtoupper(trim($chave));
        if (!preg_match('/^[A-F0-9]{4}-[A-F0-9]{4}-[A-F0-9]{4}-[A-F0-9]{4}$/', $chave)) {
            return false;
        }
        $dir = __DIR__ . '/../data';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        return file_put_contents($dir . '/license.key', $chave) !== false;
    }

    public static function maquinaId(): string
    {
        $parts = [
            php_uname('n'),
            php_uname('s'),
            getenv('USERNAME') ?: getenv('USER') ?: '',
            $_SERVER['COMPUTERNAME'] ?? '',
        ];
        return hash('sha256', implode('|', $parts));
    }

    public static function verificar(bool $forcarOnline = false): array
    {
        if (defined('LICENSE_ROLE') && LICENSE_ROLE === 'vendor') {
            return ['status' => 'ok', 'mensagem' => 'Modo fornecedor'];
        }

        if (defined('LICENSE_ENABLED') && !LICENSE_ENABLED) {
            return ['status' => 'ok', 'mensagem' => 'Licenciamento desabilitado'];
        }

        $chave = self::chave();
        if (!$chave) {
            return ['status' => 'sem_chave', 'mensagem' => 'Sistema nao ativado'];
        }

        if (!$forcarOnline) {
            $cache = self::lerCache();
            if ($cache && $cache['chave'] === $chave && $cache['status'] === 'ok') {
                if (($cache['expira_cache'] ?? 0) > time()) {
                    self::$ultima = $cache;
                    return $cache;
                }
            }
        }

        $online = self::consultarServidor($chave);
        if ($online) {
            if ($online['status'] === 'ok') {
                self::gravarCache($online, $chave);
            } else {
                self::limparCache();
            }
            self::$ultima = $online;
            return $online;
        }

        $cache = self::lerCache();
        if ($cache && $cache['chave'] === $chave && $cache['status'] === 'ok') {
            $grace = (int)(defined('LICENSE_CACHE_HOURS') ? LICENSE_CACHE_HOURS : 48);
            if (($cache['validado_em'] ?? 0) + ($grace * 3600) > time()) {
                $cache['mensagem'] = 'Modo offline (cache)';
                self::$ultima = $cache;
                return $cache;
            }
        }

        return [
            'status'   => 'offline',
            'mensagem' => 'Nao foi possivel validar a licenca. Verifique sua internet.',
        ];
    }

    public static function enforce(): void
    {
        $paginasLivres = ['ativar.php', 'bloqueado.php', 'api/license.php'];
        $script = basename($_SERVER['SCRIPT_NAME'] ?? '');
        if (in_array($script, $paginasLivres, true)) {
            return;
        }
        if (str_starts_with($script, 'admin')) {
            return;
        }

        $r = self::verificar();

        if ($r['status'] === 'sem_chave') {
            if (self::isApiRequest()) {
                http_response_code(403);
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode([
                    'error'  => 'Sistema nao ativado',
                    'status' => 'sem_chave',
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
            header('Location: ativar.php');
            exit;
        }

        if ($r['status'] !== 'ok') {
            if (self::isApiRequest()) {
                http_response_code(403);
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode([
                    'error'  => $r['mensagem'] ?? 'Licenca invalida',
                    'status' => $r['status'],
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $_SESSION['licenca_erro'] = $r['mensagem'] ?? 'Licenca invalida';
            header('Location: bloqueado.php');
            exit;
        }
    }

    private static function isApiRequest(): bool
    {
        return str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/api/');
    }

    private static function consultarServidor(string $chave): ?array
    {
        $url = defined('LICENSE_SERVER') ? LICENSE_SERVER : '';
        if (!$url) {
            return null;
        }

        $body = json_encode([
            'acao'    => 'validar',
            'chave'   => $chave,
            'maquina' => self::maquinaId(),
        ]);

        $ctx = stream_context_create([
            'http' => [
                'method'  => 'POST',
                'header'  => "Content-Type: application/json\r\nUser-Agent: NFeImport/1.0\r\n",
                'content' => $body,
                'timeout' => 12,
            ],
            'ssl' => ['verify_peer' => false, 'verify_peer_name' => false],
        ]);

        $resp = @file_get_contents($url, false, $ctx);
        if ($resp === false) {
            return null;
        }

        $data = json_decode($resp, true);
        if (!$data || !self::assinaturaValida($data)) {
            return null;
        }

        return $data;
    }

    private static function assinaturaValida(array $data): bool
    {
        if (!defined('LICENSE_SECRET') || !isset($data['assinatura'])) {
            return false;
        }

        $esperada = hash_hmac('sha256', json_encode([
            'status'    => $data['status'] ?? '',
            'mensagem'  => $data['mensagem'] ?? '',
            'timestamp' => $data['timestamp'] ?? 0,
            'expira_em' => $data['expira_em'] ?? '',
            'cliente'   => $data['cliente'] ?? '',
        ]), LICENSE_SECRET);

        return hash_equals($esperada, $data['assinatura']);
    }

    private static function cachePath(): string
    {
        return __DIR__ . '/../data/license.cache.json';
    }

    private static function lerCache(): ?array
    {
        if (!is_file(self::cachePath())) {
            return null;
        }
        $data = json_decode(file_get_contents(self::cachePath()), true);
        return is_array($data) ? $data : null;
    }

    private static function gravarCache(array $online, string $chave): void
    {
        $horas = (int)(defined('LICENSE_CACHE_HOURS') ? LICENSE_CACHE_HOURS : 24);
        $data = array_merge($online, [
            'chave'        => $chave,
            'validado_em'  => time(),
            'expira_cache' => time() + ($horas * 3600),
        ]);
        file_put_contents(self::cachePath(), json_encode($data, JSON_UNESCAPED_UNICODE));
    }

    private static function limparCache(): void
    {
        if (is_file(self::cachePath())) {
            @unlink(self::cachePath());
        }
    }
}
