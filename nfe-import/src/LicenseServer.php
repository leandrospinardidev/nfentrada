<?php

class LicenseServer
{
    private string $dbPath;
    private string $secret;

    public function __construct(string $dbPath, string $secret)
    {
        $this->dbPath = $dbPath;
        $this->secret = $secret;
    }

    public function listar(): array
    {
        return array_values($this->load());
    }

    public function criar(string $cliente, string $expiraEm, string $cnpj = '', string $obs = ''): array
    {
        $licencas = $this->load();
        do {
            $chave = $this->gerarChave();
        } while (isset($licencas[$chave]));

        $licencas[$chave] = [
            'chave'         => $chave,
            'cliente'       => $cliente,
            'cnpj'          => preg_replace('/\D/', '', $cnpj),
            'obs'           => $obs,
            'ativo'         => true,
            'expira_em'     => $expiraEm,
            'criado_em'     => date('Y-m-d H:i:s'),
            'ultimo_acesso' => null,
            'maquina'       => null,
        ];

        $this->save($licencas);
        return $licencas[$chave];
    }

    public function atualizar(string $chave, array $dados): ?array
    {
        $licencas = $this->load();
        if (!isset($licencas[$chave])) {
            return null;
        }

        foreach (['cliente', 'cnpj', 'obs', 'ativo', 'expira_em'] as $f) {
            if (array_key_exists($f, $dados)) {
                $licencas[$chave][$f] = $f === 'cnpj'
                    ? preg_replace('/\D/', '', $dados[$f])
                    : $dados[$f];
            }
        }

        $this->save($licencas);
        return $licencas[$chave];
    }

    public function excluir(string $chave): bool
    {
        $licencas = $this->load();
        if (!isset($licencas[$chave])) {
            return false;
        }
        unset($licencas[$chave]);
        $this->save($licencas);
        return true;
    }

    public function validar(string $chave, string $maquina = '', string $cnpj = ''): array
    {
        $licencas = $this->load();
        $chave = strtoupper(trim($chave));

        if (!isset($licencas[$chave])) {
            return $this->resposta('invalida', 'Licenca nao encontrada');
        }

        $lic = $licencas[$chave];

        if (!$lic['ativo']) {
            return $this->resposta('bloqueada', 'Licenca suspensa. Entre em contato com o fornecedor.');
        }

        if ($lic['expira_em'] < date('Y-m-d')) {
            return $this->resposta('expirada', 'Licenca expirada em ' . $this->fmtData($lic['expira_em']));
        }

        if (!empty($lic['cnpj']) && $cnpj && preg_replace('/\D/', '', $cnpj) !== $lic['cnpj']) {
            return $this->resposta('bloqueada', 'Licenca vinculada a outro CNPJ');
        }

        if (!empty($lic['maquina']) && $maquina && $lic['maquina'] !== $maquina) {
            return $this->resposta('bloqueada', 'Licenca ja utilizada em outro computador');
        }

        if ($maquina && empty($lic['maquina'])) {
            $licencas[$chave]['maquina'] = $maquina;
        }
        $licencas[$chave]['ultimo_acesso'] = date('Y-m-d H:i:s');
        $this->save($licencas);

        return $this->resposta('ok', 'Licenca valida', [
            'cliente'   => $lic['cliente'],
            'expira_em' => $lic['expira_em'],
            'chave'     => $chave,
        ]);
    }

    private function resposta(string $status, string $mensagem, array $extra = []): array
    {
        $payload = array_merge([
            'status'    => $status,
            'mensagem'  => $mensagem,
            'timestamp' => time(),
        ], $extra);

        $payload['assinatura'] = hash_hmac('sha256', json_encode([
            'status'    => $payload['status'],
            'mensagem'  => $payload['mensagem'],
            'timestamp' => $payload['timestamp'],
            'expira_em' => $payload['expira_em'] ?? '',
            'cliente'   => $payload['cliente'] ?? '',
        ]), $this->secret);

        return $payload;
    }

    private function gerarChave(): string
    {
        $p = strtoupper(bin2hex(random_bytes(6)));
        return substr($p, 0, 4) . '-' . substr($p, 4, 4) . '-' . substr($p, 8, 4) . '-' . substr($p, 12, 4);
    }

    private function fmtData(string $d): string
    {
        $p = explode('-', $d);
        return count($p) === 3 ? "{$p[2]}/{$p[1]}/{$p[0]}" : $d;
    }

    private function load(): array
    {
        if (!is_file($this->dbPath)) {
            return [];
        }
        $data = json_decode(file_get_contents($this->dbPath), true);
        return is_array($data) ? $data : [];
    }

    private function save(array $licencas): void
    {
        $dir = dirname($this->dbPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        file_put_contents(
            $this->dbPath,
            json_encode($licencas, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );
    }
}
