<?php

class CnpjFetcher
{
    public static function buscar(string $cnpj): ?array
    {
        $cnpj = preg_replace('/\D/', '', $cnpj);
        if (strlen($cnpj) !== 14) {
            return null;
        }

        // cnpj.ws primeiro — traz IE; BrasilAPI como fallback
        $apis = [
            "https://publica.cnpj.ws/cnpj/{$cnpj}",
            "https://brasilapi.com.br/api/cnpj/v1/{$cnpj}",
        ];

        foreach ($apis as $url) {
            $ctx = stream_context_create([
                'http' => [
                    'method'        => 'GET',
                    'timeout'       => 10,
                    'ignore_errors' => true,
                    'header'        => "User-Agent: NFeImport/1.0\r\nAccept: application/json\r\n",
                ],
                'ssl' => [
                    'verify_peer'      => false,
                    'verify_peer_name' => false,
                ],
            ]);

            $body = @file_get_contents($url, false, $ctx);
            if ($body === false) {
                continue;
            }

            $data = json_decode($body, true);
            if (!$data || (isset($data['status']) && $data['status'] === 'ERROR')) {
                continue;
            }

            return self::normalizar($data, $url);
        }

        return null;
    }

    public static function aplicarNaSessao(array $empresa, array &$sessionEmit): void
    {
        $map = [
            'emit_cnpj'        => $empresa['cnpj'] ?? '',
            'emit_nome'        => strtoupper($empresa['razao_social'] ?? ''),
            'emit_fantasia'    => strtoupper($empresa['nome_fantasia'] ?? ''),
            'emit_ie'          => preg_replace('/\D/', '', $empresa['ie'] ?? ''),
            'emit_fone'        => preg_replace('/\D/', '', $empresa['telefone'] ?? ''),
            'emit_logradouro'  => strtoupper(trim(
                implode(' ', array_filter([
                    $empresa['descricao_tipo_de_logradouro'] ?? '',
                    $empresa['logradouro'] ?? '',
                ]))
            )),
            'emit_numero'      => $empresa['numero'] ?? 'S/N',
            'emit_complemento' => strtoupper($empresa['complemento'] ?? ''),
            'emit_bairro'      => strtoupper($empresa['bairro'] ?? ''),
            'emit_municipio'   => strtoupper($empresa['municipio'] ?? ''),
            'emit_uf'          => strtoupper($empresa['uf'] ?? ''),
            'emit_cep'         => preg_replace('/\D/', '', $empresa['cep'] ?? ''),
            'emit_cmun'        => preg_replace('/\D/', '', $empresa['codigo_municipio_ibge'] ?? ''),
        ];

        foreach ($map as $key => $val) {
            if ($val !== '' && $val !== null) {
                $sessionEmit[$key] = $val;
            }
        }

        if (empty($sessionEmit['emit_crt'])) {
            $sessionEmit['emit_crt'] = '3';
        }
    }

    private static function normalizar(array $d, string $url): array
    {
        if (str_contains($url, 'cnpj.ws')) {
            $end = $d['estabelecimento'] ?? [];
            $mun = $end['cidade'] ?? [];
            $estado = $end['estado'] ?? [];
            $ie = '';

            foreach ($end['inscricoes_estaduais'] ?? [] as $insc) {
                if (!empty($insc['ativo']) && !empty($insc['inscricao_estadual'])) {
                    $ie = preg_replace('/\D/', '', $insc['inscricao_estadual']);
                    break;
                }
            }
            if (!$ie && !empty($end['inscricoes_estaduais'][0]['inscricao_estadual'])) {
                $ie = preg_replace('/\D/', '', $end['inscricoes_estaduais'][0]['inscricao_estadual']);
            }

            return [
                'cnpj'                         => preg_replace('/\D/', '', $end['cnpj'] ?? $d['cnpj'] ?? ''),
                'razao_social'                 => $d['razao_social'] ?? '',
                'nome_fantasia'                => $end['nome_fantasia'] ?? '',
                'descricao_tipo_de_logradouro' => $end['tipo_logradouro'] ?? '',
                'logradouro'                   => $end['logradouro'] ?? '',
                'numero'                       => $end['numero'] ?? 'S/N',
                'complemento'                  => $end['complemento'] ?? '',
                'bairro'                       => $end['bairro'] ?? '',
                'municipio'                    => $mun['nome'] ?? '',
                'uf'                           => $estado['sigla'] ?? '',
                'cep'                          => preg_replace('/\D/', '', $end['cep'] ?? ''),
                'telefone'                     => preg_replace('/\D/', '', ($end['ddd1'] ?? '') . ($end['telefone1'] ?? '')),
                'codigo_municipio_ibge'        => (string)($mun['ibge_id'] ?? ''),
                'ie'                           => $ie,
            ];
        }

        return [
            'cnpj'                         => preg_replace('/\D/', '', $d['cnpj'] ?? ''),
            'razao_social'                 => $d['razao_social'] ?? '',
            'nome_fantasia'                => $d['nome_fantasia'] ?? '',
            'descricao_tipo_de_logradouro' => $d['descricao_tipo_de_logradouro'] ?? '',
            'logradouro'                   => $d['logradouro'] ?? '',
            'numero'                       => $d['numero'] ?? 'S/N',
            'complemento'                  => $d['complemento'] ?? '',
            'bairro'                       => $d['bairro'] ?? '',
            'municipio'                    => $d['municipio'] ?? '',
            'uf'                           => $d['uf'] ?? '',
            'cep'                          => preg_replace('/\D/', '', $d['cep'] ?? ''),
            'telefone'                     => preg_replace('/\D/', '', $d['ddd_telefone_1'] ?? ''),
            'codigo_municipio_ibge'        => (string)($d['codigo_municipio_ibge'] ?? ''),
            'ie'                           => '',
        ];
    }
}
