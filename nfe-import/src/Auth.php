<?php

/**
 * Auth — contas de acesso (login por e-mail/senha) com controle de mensalidade.
 *
 * Cada comprador tem UMA conta. O acesso e liberado enquanto:
 *   - a conta estiver ativa (ativo = true)  e
 *   - a assinatura nao estiver vencida (expira_em >= hoje).
 *
 * Validacao centralizada: o enforce() reconsulta o armazenamento a cada
 * requisicao, entao suspender/expirar no painel bloqueia o cliente
 * imediatamente. Sessao unica por token impede uso simultaneo em 2 maquinas.
 */
class Auth
{
    private string $dbPath;

    public function __construct(?string $dbPath = null)
    {
        $this->dbPath = $dbPath ?? (__DIR__ . '/../data/contas.json');
    }

    // ─── CRUD ────────────────────────────────────────────────────────────────

    public function listar(): array
    {
        $contas = array_values($this->load());
        usort($contas, fn($a, $b) => strcmp($b['criado_em'] ?? '', $a['criado_em'] ?? ''));
        return $contas;
    }

    public function buscarPorEmail(string $email): ?array
    {
        $email = self::normalizarEmail($email);
        foreach ($this->load() as $c) {
            if (($c['email'] ?? '') === $email) {
                return $c;
            }
        }
        return null;
    }

    public function buscarPorId(string $id): ?array
    {
        $contas = $this->load();
        return $contas[$id] ?? null;
    }

    public function criar(string $email, string $senha, string $cliente, string $expiraEm, string $cnpj = '', string $obs = ''): array
    {
        $email = self::normalizarEmail($email);
        if (strlen($email) < 3) {
            return ['erro' => 'Usuario invalido (minimo 3 caracteres)'];
        }
        if ($this->buscarPorEmail($email)) {
            return ['erro' => 'Ja existe uma conta com este e-mail'];
        }
        if (strlen($senha) < 6) {
            return ['erro' => 'A senha deve ter ao menos 6 caracteres'];
        }

        $contas = $this->load();
        $id = bin2hex(random_bytes(8));
        $contas[$id] = [
            'id'            => $id,
            'email'         => $email,
            'senha_hash'    => password_hash($senha, PASSWORD_DEFAULT),
            'cliente'       => trim($cliente),
            'cnpj'          => preg_replace('/\D/', '', $cnpj),
            'obs'           => trim($obs),
            'ativo'         => true,
            'expira_em'     => $expiraEm,
            'token'         => null,
            'criado_em'     => date('Y-m-d H:i:s'),
            'ultimo_acesso' => null,
            'ultimo_ip'     => null,
        ];
        $this->save($contas);
        return $contas[$id];
    }

    public function atualizar(string $id, array $dados): ?array
    {
        $contas = $this->load();
        if (!isset($contas[$id])) {
            return null;
        }
        foreach (['cliente', 'cnpj', 'obs', 'ativo', 'expira_em'] as $f) {
            if (array_key_exists($f, $dados)) {
                $contas[$id][$f] = $f === 'cnpj'
                    ? preg_replace('/\D/', '', (string)$dados[$f])
                    : $dados[$f];
            }
        }
        // suspender encerra a sessao ativa
        if (array_key_exists('ativo', $dados) && !$dados['ativo']) {
            $contas[$id]['token'] = null;
        }
        $this->save($contas);
        return $contas[$id];
    }

    public function definirSenha(string $id, string $senha): bool
    {
        if (strlen($senha) < 6) {
            return false;
        }
        $contas = $this->load();
        if (!isset($contas[$id])) {
            return false;
        }
        $contas[$id]['senha_hash'] = password_hash($senha, PASSWORD_DEFAULT);
        $contas[$id]['token'] = null; // forca novo login
        $this->save($contas);
        return true;
    }

    public function excluir(string $id): bool
    {
        $contas = $this->load();
        if (!isset($contas[$id])) {
            return false;
        }
        unset($contas[$id]);
        $this->save($contas);
        return true;
    }

    // ─── Autenticacao / sessao ────────────────────────────────────────────────

    /**
     * Verifica credenciais e situacao da assinatura.
     * status: ok | credenciais | bloqueada | expirada
     */
    public function autenticar(string $email, string $senha): array
    {
        $conta = $this->buscarPorEmail($email);
        if (!$conta || !password_verify($senha, $conta['senha_hash'] ?? '')) {
            return ['status' => 'credenciais', 'mensagem' => 'E-mail ou usuario incorretos.'];
        }
        $estado = self::estadoAssinatura($conta);
        if ($estado['status'] !== 'ok') {
            return $estado;
        }
        return ['status' => 'ok', 'mensagem' => 'Acesso liberado', 'conta' => $conta];
    }

    /** Faz login: gera token de sessao unica e grava na sessao PHP. */
    public function login(array $conta): void
    {
        $token = bin2hex(random_bytes(16));
        $contas = $this->load();
        if (isset($contas[$conta['id']])) {
            $contas[$conta['id']]['token']         = $token;
            $contas[$conta['id']]['ultimo_acesso'] = date('Y-m-d H:i:s');
            $contas[$conta['id']]['ultimo_ip']     = $_SERVER['REMOTE_ADDR'] ?? '';
            $this->save($contas);
        }
        $_SESSION['auth_id']    = $conta['id'];
        $_SESSION['auth_token'] = $token;
        $_SESSION['auth_nome']  = $conta['cliente'] ?: $conta['email'];
        $_SESSION['auth_email'] = $conta['email'];
        session_regenerate_id(true);
    }

    public function logout(): void
    {
        $id = $_SESSION['auth_id'] ?? null;
        if ($id) {
            $contas = $this->load();
            if (isset($contas[$id])) {
                $contas[$id]['token'] = null;
                $this->save($contas);
            }
        }
        unset($_SESSION['auth_id'], $_SESSION['auth_token'], $_SESSION['auth_nome'], $_SESSION['auth_email']);
    }

    /** Conta logada (recarregada do armazenamento) ou null. */
    public function usuarioLogado(): ?array
    {
        $id = $_SESSION['auth_id'] ?? null;
        if (!$id) {
            return null;
        }
        return $this->buscarPorId($id);
    }

    /**
     * Gate central. Redireciona p/ login.php se nao autenticado e p/
     * bloqueado.php se a conta foi suspensa/expirada ou a sessao foi invalidada.
     */
    public static function enforce(): void
    {
        $script = basename($_SERVER['SCRIPT_NAME'] ?? '');
        $path   = $_SERVER['SCRIPT_NAME'] ?? '';

        // paginas/areas livres
        if (in_array($script, ['login.php', 'bloqueado.php', 'ativar.php'], true)) {
            return;
        }
        if (str_contains($path, '/admin/')) {
            return; // painel tem login proprio (ADMIN_PASSWORD)
        }
        if ($script === 'license.php') {
            return; // API de licenca remota (chave) permanece publica
        }

        $auth = new self();
        $id    = $_SESSION['auth_id'] ?? null;
        $token = $_SESSION['auth_token'] ?? null;

        if (!$id || !$token) {
            self::sair('login.php', 'Faca login para acessar o sistema.');
        }

        $conta = $auth->buscarPorId($id);
        if (!$conta || ($conta['token'] ?? null) !== $token) {
            $auth->logout();
            self::sair('login.php', 'Sua sessao foi encerrada. Entre novamente.');
        }

        $estado = self::estadoAssinatura($conta);
        if ($estado['status'] !== 'ok') {
            $auth->logout();
            $_SESSION['bloqueio_msg'] = $estado['mensagem'];
            self::sair('bloqueado.php', $estado['mensagem']);
        }
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    /** status: ok | bloqueada | expirada */
    private static function estadoAssinatura(array $conta): array
    {
        if (empty($conta['ativo'])) {
            return ['status' => 'bloqueada', 'mensagem' => 'Acesso suspenso. Regularize a mensalidade para liberar o sistema.'];
        }
        $exp = $conta['expira_em'] ?? '';
        if ($exp && $exp < date('Y-m-d')) {
            return ['status' => 'expirada', 'mensagem' => 'Assinatura vencida em ' . self::fmtData($exp) . '. Renove para continuar.'];
        }
        return ['status' => 'ok', 'mensagem' => 'ok'];
    }

    private static function sair(string $pagina, string $msg): void
    {
        if (str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/api/')) {
            http_response_code(401);
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode(['error' => $msg, 'login' => true], JSON_UNESCAPED_UNICODE);
            exit;
        }
        header('Location: ' . $pagina);
        exit;
    }

    private static function normalizarEmail(string $email): string
    {
        return strtolower(trim($email));
    }

    private static function fmtData(string $d): string
    {
        $p = explode('-', $d);
        return count($p) === 3 ? "{$p[2]}/{$p[1]}/{$p[0]}" : $d;
    }

    private function load(): array
    {
        if (!is_file($this->dbPath)) {
            return [];
        }
        $data = json_decode((string)file_get_contents($this->dbPath), true);
        return is_array($data) ? $data : [];
    }

    private function save(array $contas): void
    {
        $dir = dirname($this->dbPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        file_put_contents(
            $this->dbPath,
            json_encode($contas, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            LOCK_EX
        );
    }
}
