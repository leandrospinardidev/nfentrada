<?php

class DiParser
{
    private $xml;

    public function parse(string $content): array
    {
        // Remove namespaces problemáticos
        $content = preg_replace('/xmlns[^=]*="[^"]*"/', '', $content);
        $content = preg_replace('/\s[a-zA-Z0-9_]+:([a-zA-Z])/', ' $1', $content);

        libxml_use_internal_errors(true);
        $this->xml = simplexml_load_string($content);

        if (!$this->xml) {
            $erros = libxml_get_errors();
            throw new Exception("XML inválido: " . ($erros ? $erros[0]->message : "Formato não reconhecido"));
        }

        return [
            'tipo'            => 'DI',
            'numero'          => $this->get('numeroDI', 'ndi', 'numero'),
            'dataRegistro'    => $this->formatDate($this->get('dataRegistro', 'data_registro', 'dtRegistro')),
            'dataDesembaraco' => $this->formatDate($this->get('dataDesembaraco', 'data_desembaraco', 'dtDesembaraco')),
            'localDesembaraco'=> strtoupper($this->get('localDesembaraco', 'xLocDesemb', 'local_desembaraco', 'localDespacho')),
            'ufDesembaraco'   => strtoupper($this->get('ufDesembaraco', 'UFDesemb', 'uf_desembaraco')),
            'viaTransporte'   => $this->get('viaTransporte', 'via_transporte', 'tpViaTransp', 'via') ?: '1',
            'vAfrmm'          => $this->formatDecimal($this->get('valorAfrmm', 'vAFRMM', 'afrmm', 'frete_afrmm')),
            'tpIntermedio'    => $this->get('tpIntermedio', 'tipoIntermedio', 'tipo_intermedio') ?: '1',
            'cnpjAdquirente'  => preg_replace('/\D/', '', $this->get('cnpjAdquirente', 'cnpj_adquirente')),
            'ufTerceiro'      => strtoupper($this->get('ufTerceiro', 'uf_terceiro')),
            'importador'      => $this->parseImportador(),
            'adicoes'         => $this->parseAdicoes(),
        ];
    }

    private function get(string ...$tags): string
    {
        foreach ($tags as $tag) {
            $nodes = $this->xml->xpath("//{$tag}");
            if ($nodes && isset($nodes[0]) && trim((string)$nodes[0]) !== '') {
                return trim((string)$nodes[0]);
            }
        }
        return '';
    }

    private function getFrom($node, string ...$tags): string
    {
        foreach ($tags as $tag) {
            if (isset($node->$tag) && trim((string)$node->$tag) !== '') {
                return trim((string)$node->$tag);
            }
        }
        return '';
    }

    private function formatDate(string $date): string
    {
        if (!$date) return date('Y-m-d');
        $date = preg_replace('/\D/', '', $date);
        if (strlen($date) === 8) {
            // Pode ser YYYYMMDD ou DDMMYYYY
            if ((int)substr($date, 0, 4) > 1900) {
                return substr($date, 0, 4) . '-' . substr($date, 4, 2) . '-' . substr($date, 6, 2);
            } else {
                return substr($date, 4, 4) . '-' . substr($date, 2, 2) . '-' . substr($date, 0, 2);
            }
        }
        return $date;
    }

    private function formatDecimal(string $val): string
    {
        if (!$val) return '0.00';
        $val = str_replace(',', '.', $val);
        return number_format((float)$val, 2, '.', '');
    }

    private function parseImportador(): array
    {
        $nodes = $this->xml->xpath('//importador');
        $imp   = $nodes ? $nodes[0] : $this->xml;

        return [
            'cnpj'        => preg_replace('/\D/', '', $this->getFrom($imp, 'cnpj', 'CNPJ', 'cpfCnpj')),
            'nome'        => $this->getFrom($imp, 'nome', 'xNome', 'razaoSocial', 'nomeImportador'),
            'logradouro'  => $this->getFrom($imp, 'logradouro', 'xLgr', 'endereco'),
            'numero'      => $this->getFrom($imp, 'numero', 'nro', 'num'),
            'complemento' => $this->getFrom($imp, 'complemento', 'xCpl'),
            'bairro'      => $this->getFrom($imp, 'bairro', 'xBairro'),
            'municipio'   => $this->getFrom($imp, 'municipio', 'xMun', 'cidade'),
            'uf'          => strtoupper($this->getFrom($imp, 'uf', 'UF', 'estado')),
            'cep'         => preg_replace('/\D/', '', $this->getFrom($imp, 'cep', 'CEP')),
        ];
    }

    private function parseAdicoes(): array
    {
        $adicoes = [];
        $nodes = $this->xml->xpath('//adicao | //adicoes/adicao');

        if (empty($nodes)) {
            $nodes = $this->xml->xpath('//item | //mercadoria');
            if (empty($nodes)) {
                return [$this->adicaoVazia(1)];
            }
            foreach ($nodes as $i => $node) {
                $adicoes[] = $this->montarItemAdicao($node, (string)($i + 1), '1');
            }
            return $adicoes;
        }

        foreach ($nodes as $i => $node) {
            $nAdicao = $this->getFrom($node, 'numeroAdicao', 'numero', 'nAdicao') ?: ($i + 1);
            $mercNodes = $node->xpath('.//mercadoria | .//itemMercadoria | .//detalheMercadoria | .//produto');

            if (empty($mercNodes)) {
                $adicoes[] = $this->montarItemAdicao($node, (string)$nAdicao, '1');
                continue;
            }

            foreach ($mercNodes as $seq => $merc) {
                $nSeq = $this->getFrom($merc, 'numeroSequencial', 'sequencia', 'nSeqAdic', 'numero') ?: ($seq + 1);
                $adicoes[] = $this->montarItemAdicao($merc, (string)$nAdicao, (string)$nSeq, $node);
            }
        }

        return $adicoes;
    }

    private function montarItemAdicao($node, string $nAdicao, string $nSeq, $adicaoNode = null): array
    {
        $base = $adicaoNode ?: $node;

        $ii    = $this->parseTributo($base, 'ii', 'II');
        $ipi   = $this->parseTributo($base, 'ipi', 'IPI');
        $pis   = $this->parseTributo($base, 'pis', 'PIS');
        $cofins= $this->parseTributo($base, 'cofins', 'COFINS');
        $icms  = $this->parseTributo($base, 'icms', 'ICMS');

        $qtd = $this->getFrom($node, 'quantidade', 'qtd', 'quantidadeEstatatistica', 'qCom');
        $vTotal = $this->getFrom($node, 'valorTotalReais', 'valorTotal', 'vProd', 'valor_total', 'vmcvReais', 'valorMercadoria');

        return [
            'nAdicao'       => $nAdicao,
            'nSeqAdic'      => $nSeq,
            'ncm'           => preg_replace('/\D/', '', $this->getFrom($node, 'codigoNcm', 'ncm', 'NCM', 'codigoMercadoria')
                ?: $this->getFrom($base, 'codigoNcm', 'ncm', 'NCM', 'codigoMercadoria')),
            'descricao'     => strtoupper($this->getFrom($node, 'descricaoMercadoria', 'descricao', 'xProd', 'descricao_mercadoria')),
            'quantidade'    => $this->formatDecimal($qtd ?: '1'),
            'unidade'       => strtoupper($this->getFrom($node, 'unidadeMedida', 'unidade', 'uCom', 'unidadeComercial') ?: 'UN'),
            'vTotal'        => $this->formatDecimal($vTotal),
            'cExportador'   => $this->getFrom($base, 'codigoExportador', 'cExportador', 'exportador_codigo') ?: 'EXP001',
            'nomeExportador'=> strtoupper($this->getFrom($base, 'nomeExportador', 'nome_exportador', 'exportador_nome')),
            'cFabricante'   => $this->getFrom($base, 'codigoFabricante', 'cFabricante') ?: 'FAB001',
            'vDescDI'       => '0.00',
            'nDraw'         => $this->getFrom($node, 'nDraw', 'numeroDraw'),
            'cfop'          => '3101',
            'orig'          => '2',
            'ii_base'       => $ii['base'],
            'ii_aliq'       => $ii['aliq'],
            'ii_valor'      => $ii['valor'],
            'ipi_base'      => $ipi['base'],
            'ipi_aliq'      => $ipi['aliq'],
            'ipi_valor'     => $ipi['valor'],
            'ipi_cst'       => '49',
            'ipi_cenq'      => '999',
            'pis_base'      => $pis['base'],
            'pis_aliq'      => $pis['aliq'],
            'pis_valor'     => $pis['valor'],
            'pis_cst'       => '07',
            'cofins_base'   => $cofins['base'],
            'cofins_aliq'   => $cofins['aliq'],
            'cofins_valor'  => $cofins['valor'],
            'cofins_cst'    => '07',
            'icms_base'     => $icms['base'],
            'icms_aliq'     => $icms['aliq'],
            'icms_valor'    => $icms['valor'],
            'icms_cst'      => '90',
            'vIOF'          => '0.00',
            'vDespAdu'      => '0.00',
            'vFrete'        => '0.00',
            'vSeg'          => '0.00',
            'vOutro'        => '0.00',
        ];
    }

    private function parseTributo($node, string ...$tags): array
    {
        foreach ($tags as $tag) {
            if (isset($node->tributos->$tag) || isset($node->$tag)) {
                $t = isset($node->tributos->$tag) ? $node->tributos->$tag : $node->$tag;
                return [
                    'base'  => $this->formatDecimal($this->getFrom($t, 'baseCalculo', 'base', 'vBC', 'base_calculo')),
                    'aliq'  => $this->formatDecimal($this->getFrom($t, 'aliquota', 'aliq', 'pAliq', 'p' . strtoupper($tag))),
                    'valor' => $this->formatDecimal($this->getFrom($t, 'valor', 'v' . strtoupper($tag), 'vTributo')),
                ];
            }
        }
        return ['base' => '0.00', 'aliq' => '0.00', 'valor' => '0.00'];
    }

    private function adicaoVazia(int $n): array
    {
        return [
            'nAdicao'       => (string)$n,
            'nSeqAdic'      => '1',
            'ncm'           => '',
            'descricao'     => '',
            'quantidade'    => '1.0000',
            'unidade'       => 'UN',
            'vTotal'        => '0.00',
            'cExportador'   => 'EXP001',
            'nomeExportador'=> '',
            'cFabricante'   => 'FAB001',
            'vDescDI'       => '0.00',
            'nDraw'         => '',
            'cfop'          => '3101',
            'orig'          => '2',
            'ii_base'       => '0.00', 'ii_aliq' => '0.00', 'ii_valor' => '0.00',
            'ipi_base'      => '0.00', 'ipi_aliq' => '0.00', 'ipi_valor' => '0.00',
            'ipi_cst'       => '49', 'ipi_cenq' => '999',
            'pis_base'      => '0.00', 'pis_aliq' => '0.00', 'pis_valor' => '0.00', 'pis_cst' => '07',
            'cofins_base'   => '0.00', 'cofins_aliq' => '0.00', 'cofins_valor' => '0.00', 'cofins_cst' => '07',
            'icms_base'     => '0.00', 'icms_aliq' => '0.00', 'icms_valor' => '0.00', 'icms_cst' => '90',
            'vIOF'          => '0.00',
            'vDespAdu'      => '0.00',
            'vFrete'        => '0.00',
            'vSeg'          => '0.00',
            'vOutro'        => '0.00',
        ];
    }
}
