<?php

class DuimpParser
{
    public function parse(string $content): array
    {
        $data = json_decode($content, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception("JSON inválido: " . json_last_error_msg());
        }

        return [
            'tipo'            => 'DUIMP',
            'numero'          => $this->get($data, 'numeroDUimp', 'numeroDuimp', 'numero', 'id'),
            'dataRegistro'    => $this->formatDate($this->get($data, 'dataRegistro', 'data_registro', 'dataEmissao')),
            'dataDesembaraco' => $this->formatDate($this->get($data, 'dataDesembaraco', 'data_desembaraco', 'dataLiberacao')),
            'localDesembaraco'=> strtoupper($this->get($data, 'localDesembaraco', 'local_desembaraco', 'recintoAduaneiro', 'local')),
            'ufDesembaraco'   => strtoupper($this->get($data, 'ufDesembaraco', 'uf', 'ufDesemb')),
            'viaTransporte'   => $this->get($data, 'via', 'viaTransporte', 'modalidade') ?: '1',
            'vAfrmm'          => $this->formatDecimal($this->get($data, 'valorAfrmm', 'afrmm', 'frete')),
            'tpIntermedio'    => $this->get($data, 'tpIntermedio', 'tipoIntermedio') ?: '1',
            'cnpjAdquirente'  => preg_replace('/\D/', '', $this->get($data, 'cnpjAdquirente', 'cnpj_adquirente')),
            'ufTerceiro'      => strtoupper($this->get($data, 'ufTerceiro', 'uf_terceiro')),
            'importador'      => $this->parseImportador($data),
            'adicoes'         => $this->parseItens($data),
        ];
    }

    private function get(array $data, string ...$keys)
    {
        foreach ($keys as $key) {
            if (isset($data[$key]) && $data[$key] !== '' && $data[$key] !== null) {
                return $data[$key];
            }
            // Case-insensitive search
            foreach ($data as $k => $v) {
                if (strtolower($k) === strtolower($key) && $v !== '' && $v !== null) {
                    return $v;
                }
            }
        }
        return '';
    }

    private function formatDate($date): string
    {
        if (!$date) return date('Y-m-d');
        if (is_string($date)) {
            // Já está em Y-m-d
            if (preg_match('/^\d{4}-\d{2}-\d{2}/', $date)) return substr($date, 0, 10);
            // Formato YYYYMMDD
            $clean = preg_replace('/\D/', '', $date);
            if (strlen($clean) === 8) {
                if ((int)substr($clean, 0, 4) > 1900) {
                    return substr($clean, 0, 4) . '-' . substr($clean, 4, 2) . '-' . substr($clean, 6, 2);
                }
            }
        }
        return (string)$date;
    }

    private function formatDecimal($val): string
    {
        if (!$val) return '0.00';
        $val = str_replace(',', '.', (string)$val);
        return number_format((float)$val, 2, '.', '');
    }

    private function parseImportador(array $data): array
    {
        $imp = $data['importador'] ?? $data['declarante'] ?? $data;

        return [
            'cnpj'        => preg_replace('/\D/', '', $this->get($imp, 'cnpj', 'CNPJ', 'cpfCnpj')),
            'nome'        => $this->get($imp, 'nome', 'razaoSocial', 'xNome', 'nomeEmpresarial'),
            'logradouro'  => $this->get($imp, 'logradouro', 'endereco', 'xLgr'),
            'numero'      => $this->get($imp, 'numero', 'nro', 'num'),
            'complemento' => $this->get($imp, 'complemento', 'xCpl'),
            'bairro'      => $this->get($imp, 'bairro', 'xBairro'),
            'municipio'   => $this->get($imp, 'municipio', 'cidade', 'xMun'),
            'uf'          => strtoupper($this->get($imp, 'uf', 'UF', 'estado')),
            'cep'         => preg_replace('/\D/', '', $this->get($imp, 'cep', 'CEP')),
        ];
    }

    private function parseItens(array $data): array
    {
        $itens = $data['itens'] ?? $data['items'] ?? $data['adicoes'] ?? $data['mercadorias'] ?? [];

        if (empty($itens)) {
            return [$this->itemVazio(1)];
        }

        $adicoes = [];
        foreach ($itens as $i => $item) {
            $tributos = $item['tributos'] ?? $item;
            $exp      = $item['exportador'] ?? $item['fornecedor'] ?? [];

            $adicoes[] = [
                'nAdicao'        => $this->get($item, 'numeroItem', 'numero', 'nAdicao', 'id') ?: ($i + 1),
                'nSeqAdic'       => '1',
                'ncm'            => preg_replace('/\D/', '', $this->get($item, 'ncm', 'codigoNcm', 'NCM')),
                'descricao'      => strtoupper($this->get($item, 'descricao', 'descricaoMercadoria', 'xProd', 'nome')),
                'quantidade'     => $this->formatDecimal($this->get($item, 'quantidade', 'qtd', 'qCom') ?: '1'),
                'unidade'        => strtoupper($this->get($item, 'unidade', 'unidadeMedida', 'uCom') ?: 'UN'),
                'vTotal'         => $this->formatDecimal($this->get($item, 'valorTotal', 'valor_total', 'vProd', 'valorTotalReais')),
                'cExportador'    => $this->get($exp, 'codigo', 'codigoExportador', 'cExportador') ?: $this->get($item, 'codigoExportador') ?: 'EXP001',
                'nomeExportador' => strtoupper($this->get($exp, 'nome', 'nomeExportador') ?: $this->get($item, 'nomeExportador', 'fornecedor')),
                'cFabricante'    => $this->get($item, 'codigoFabricante', 'cFabricante', 'fabricante') ?: 'FAB001',
                'vDescDI'        => '0.00',
                'nDraw'          => $this->get($item, 'nDraw', 'numeroDraw'),
                'cfop'           => '3101',
                'orig'           => '2',
                'ii_base'        => $this->formatDecimal($this->getTrib($tributos, 'ii', 'base')),
                'ii_aliq'        => $this->formatDecimal($this->getTrib($tributos, 'ii', 'aliquota')),
                'ii_valor'       => $this->formatDecimal($this->getTrib($tributos, 'ii', 'valor')),
                'ipi_base'       => $this->formatDecimal($this->getTrib($tributos, 'ipi', 'base')),
                'ipi_aliq'       => $this->formatDecimal($this->getTrib($tributos, 'ipi', 'aliquota')),
                'ipi_valor'      => $this->formatDecimal($this->getTrib($tributos, 'ipi', 'valor')),
                'ipi_cst'        => '49',
                'ipi_cenq'       => '999',
                'pis_base'       => $this->formatDecimal($this->getTrib($tributos, 'pis', 'base')),
                'pis_aliq'       => $this->formatDecimal($this->getTrib($tributos, 'pis', 'aliquota')),
                'pis_valor'      => $this->formatDecimal($this->getTrib($tributos, 'pis', 'valor')),
                'pis_cst'        => '07',
                'cofins_base'    => $this->formatDecimal($this->getTrib($tributos, 'cofins', 'base')),
                'cofins_aliq'    => $this->formatDecimal($this->getTrib($tributos, 'cofins', 'aliquota')),
                'cofins_valor'   => $this->formatDecimal($this->getTrib($tributos, 'cofins', 'valor')),
                'cofins_cst'     => '07',
                'icms_base'      => $this->formatDecimal($this->getTrib($tributos, 'icms', 'base')),
                'icms_aliq'      => $this->formatDecimal($this->getTrib($tributos, 'icms', 'aliquota')),
                'icms_valor'     => $this->formatDecimal($this->getTrib($tributos, 'icms', 'valor')),
                'icms_cst'       => '90',
                'vIOF'           => $this->formatDecimal($this->get($item, 'vIOF', 'iof', 'valorIOF')),
                'vDespAdu'       => $this->formatDecimal($this->get($item, 'despesasAduaneiras', 'vDespAdu')),
                'vFrete'         => $this->formatDecimal($this->get($item, 'frete', 'vFrete')),
                'vSeg'           => $this->formatDecimal($this->get($item, 'seguro', 'vSeg')),
                'vOutro'         => $this->formatDecimal($this->get($item, 'outros', 'vOutro')),
            ];
        }

        return $adicoes;
    }

    private function getTrib(array $tributos, string $imposto, string $campo)
    {
        $imp = $tributos[$imposto] ?? $tributos[strtoupper($imposto)] ?? [];
        if (is_array($imp)) {
            return $imp[$campo] ?? $imp['baseCalculo'] ?? $imp['valor'] ?? '0';
        }
        return '0';
    }

    private function itemVazio(int $n): array
    {
        return [
            'nAdicao' => (string)$n, 'nSeqAdic' => '1',
            'ncm' => '', 'descricao' => '', 'quantidade' => '1.0000', 'unidade' => 'UN',
            'vTotal' => '0.00', 'cExportador' => 'EXP001', 'nomeExportador' => '',
            'cFabricante' => 'FAB001', 'vDescDI' => '0.00', 'nDraw' => '', 'cfop' => '3101', 'orig' => '2',
            'ii_base' => '0.00', 'ii_aliq' => '0.00', 'ii_valor' => '0.00',
            'ipi_base' => '0.00', 'ipi_aliq' => '0.00', 'ipi_valor' => '0.00', 'ipi_cst' => '49', 'ipi_cenq' => '999',
            'pis_base' => '0.00', 'pis_aliq' => '0.00', 'pis_valor' => '0.00', 'pis_cst' => '07',
            'cofins_base' => '0.00', 'cofins_aliq' => '0.00', 'cofins_valor' => '0.00', 'cofins_cst' => '07',
            'icms_base' => '0.00', 'icms_aliq' => '0.00', 'icms_valor' => '0.00', 'icms_cst' => '90',
            'vIOF' => '0.00', 'vDespAdu' => '0.00', 'vFrete' => '0.00', 'vSeg' => '0.00', 'vOutro' => '0.00',
        ];
    }
}
