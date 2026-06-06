<?php

class DuimpPdfParser
{
    public function parse(string $text): array
    {
        $text = $this->normalize($text);

        $numero = $this->match($text, '/Extrato da Duimp\s+([\w\d\/\-]+)/i')
            ?: $this->match($text, '/DUIMP\s+([\w\d\/\-]+)/i');
        if (!$numero) {
            throw new Exception('Número da DUIMP não encontrado no PDF.');
        }

        $dataRegistro = $this->parseDate(
            $this->match($text, '/(\d{2}\/\d{2}\/\d{4}),\s*\d{2}:\d{2}\s*\n\s*Declaração registrada/i')
            ?: $this->match($text, '/EMISSAO\.+:\s*(\d{2}\/\d{2}\/\d{2,4})/i')
        );
        $dataDesembaraco = $this->parseDate(
            $this->match($text, '/CHEGADA\.+:\s*(\d{2}\/\d{2}\/\d{2,4})/i')
            ?: $this->match($text, '/(\d{2}\/\d{2}\/\d{4}),\s*\d{2}:\d{2}:\d{2}\s*$/m')
        ) ?: $dataRegistro;

        $local = strtoupper(trim(
            $this->match($text, '/Unidade de despacho:\s*\n?\s*\d+\s*-\s*([^\n]+)/i')
            ?: $this->match($text, '/Unidade de Entrada\/Descarga:.*?INTERNACIONAL DE\s*\n?\s*([^\n]+)/is')
            ?: ''
        ));
        if (!$local && preg_match('/AEROPORTO[^\n]+/i', $text, $m)) {
            $local = strtoupper(trim($m[0]));
        }

        $valorAduaneiro = $this->money($this->match($text, '/Valor Aduaneiro:\s*BRL\s*([\d\.,]+)/i'));
        $freteTotal = $this->money($this->match($text, '/Frete Internacional:\s*BRL\s*([\d\.,]+)/i'));
        $icmsTotal  = $this->money($this->match($text, '/ICMS a Recolher:\s*R\$\s*([\d\.,]+)/i'));
        $icmsBaseTotal = $this->money($this->match($text, '/Base de Cálculo:\s*R\$\s*([\d\.,]+)/i'));

        $iiTotal  = $this->money($this->match($text, '/II:\s*R\$\s*([\d\.,]+)/i'));
        $ipiTotal = $this->money($this->match($text, '/IPI:\s*R\$\s*([\d\.,]+)/i'));
        $pisTotal = $this->money($this->match($text, '/PIS:\s*R\$\s*([\d\.,]+)/i'));
        $cofTotal = $this->money($this->match($text, '/COFINS:\s*R\$\s*([\d\.,]+)/i'));

        $importador = $this->parseImportador($text);
        $adicoes = $this->parseItens(
            $text, $valorAduaneiro, $freteTotal,
            $iiTotal, $ipiTotal, $pisTotal, $cofTotal,
            $icmsBaseTotal, $icmsTotal
        );

        if (empty($adicoes)) {
            throw new Exception('Nenhum item encontrado no extrato da DUIMP.');
        }

        return [
            'tipo'            => 'DUIMP',
            'numero'          => $numero,
            'dataRegistro'    => $dataRegistro,
            'dataDesembaraco' => $dataDesembaraco,
            'localDesembaraco'=> $local,
            'ufDesembaraco'   => $this->detectUf($local, $text),
            'viaTransporte'   => (stripos($local . $text, 'AEROPORTO') !== false) ? '4' : '1',
            'vAfrmm'          => '0.00',
            'tpIntermedio'    => '1',
            'cnpjAdquirente'  => '',
            'ufTerceiro'      => '',
            'importador'      => $importador,
            'adicoes'         => $adicoes,
            'info_adicional'  => $this->parseInfoAdicional($text),
        ];
    }

    private function parseImportador(string $text): array
    {
        $cnpj = preg_replace('/\D/', '', $this->match($text, '/CNPJ do importador:\s*([\d\.\/\-]+)/i') ?? '');
        $nome = strtoupper(trim($this->match($text, '/Nome do importador:\s*\n?\s*([\d\.\/\-]+\s+)?([^\n]+)/i') ?? ''));
        if (preg_match('/CNPJ do importador:\s*Nome do importador:\s*\n?\s*([\d\.\/\-]+)\s+(.+)/i', $text, $m)) {
            $cnpj = preg_replace('/\D/', '', $m[1]);
            $nome = strtoupper(trim($m[2]));
        }

        $endereco = '';
        if (preg_match('/Endereço do importador:\s*\n?\s*([^\n]+)/i', $text, $m)) {
            $endereco = trim($m[1]);
        }

        return array_filter([
            'cnpj' => $cnpj,
            'nome' => $nome,
            'logradouro' => $endereco,
        ]);
    }

    private function parseInfoAdicional(string $text): string
    {
        $parts = [];
        foreach ([
            'REF' => '/REF\.?\s*CLIENTE\.+:\s*([^\n]+)/i',
            'FATURA' => '/FATURA COMERCIAL:\s*([^\n]+)/i',
            'RUC' => '/RUC:\s*([^\n]+)/i',
            'BL' => '/BL\/HOUSE\/HAWB\.+:\s*([^\n]+)/i',
        ] as $label => $pattern) {
            $v = trim($this->match($text, $pattern) ?? '');
            if ($v) {
                $parts[] = "{$label}: {$v}";
            }
        }
        return implode('. ', $parts);
    }

    private function parseItens(
        string $text,
        float $valorAduaneiro,
        float $freteTotal,
        float $iiTotal,
        float $ipiTotal,
        float $pisTotal,
        float $cofTotal,
        float $icmsBaseTotal,
        float $icmsTotal
    ): array {
        if (!preg_match_all(
            '/Item\s+(\d+)(.*?)(?=Item\s+\d+|Tributos\s*$|$)/si',
            $text,
            $matches,
            PREG_SET_ORDER
        )) {
            return [];
        }

        $count = count($matches);
        $result = [];

        foreach ($matches as $i => $m) {
            $block = $m[2];
            $n = (int)$m[1];

            $ncmRaw = $this->match($block, '/NCM:\s*\n?\s*([\d\.]+)/i');
            $ncm = preg_replace('/\D/', '', $ncmRaw ?? '');
            $ncmDesc = $this->match($block, '/NCM:\s*\n?\s*[\d\.]+\s*-\s*-*\s*([^\n]+)/i') ?: '';

            $desc = strtoupper(trim($this->match($block, '/Descrição complementar da mercadoria:\s*\n?\s*([^\n]+)/i')
                ?: $this->match($block, '/Código do produto:.*?Versão:\s*\n?\s*([^\n]+)/is')
                ?: $ncmDesc));

            $qtd = $this->money($this->match($block, '/Quantidade na unidade comercializada:\s*\n?\s*([\d\.,]+)/i'));
            if ($qtd <= 0) {
                $qtd = $this->money($this->match($block, '/Quantidade na unidade estatística:\s*\n?\s*([\d\.,]+)/i')) ?: 1;
            }

            $vTotal = $valorAduaneiro > 0 && $count === 1
                ? $valorAduaneiro
                : ($valorAduaneiro / $count);

            $ratio = $count === 1 ? 1 : (1 / $count);

            $exportador = strtoupper(trim(
                $this->match($block, '/Código do Exportador Estrangeiro:.*?Versão:\s*\n?\s*([^\n]+)/is')
                ?: $this->match($block, '/OPE_\d+\s*-\s*([^\n]+)/i')
                ?: 'EXPORTADOR'
            ));
            $fabricante = strtoupper(trim(
                $this->match($block, '/Código do Fabricante\/Produtor:.*?Versão:\s*\n?\s*([^\n]+)/is')
                ?: $exportador
            ));

            $iiVal  = round($iiTotal * $ratio, 2);
            $ipiVal = round($ipiTotal * $ratio, 2);
            $pisVal = round($pisTotal * $ratio, 2);
            $cofVal = round($cofTotal * $ratio, 2);
            $icmsBase = round($icmsBaseTotal * $ratio, 2);
            $icmsVal  = round($icmsTotal * $ratio, 2);
            $frete    = round($freteTotal * $ratio, 2);

            $iiAliq  = $vTotal > 0 ? round($iiVal / $vTotal * 100, 2) : 0;
            $ipiBase = $vTotal + $iiVal;
            $ipiAliq = $ipiBase > 0 && $ipiVal > 0 ? round($ipiVal / $ipiBase * 100, 2) : 0;
            $pisAliq = $vTotal > 0 ? round($pisVal / $vTotal * 100, 2) : 2.10;
            $cofAliq = $vTotal > 0 ? round($cofVal / $vTotal * 100, 2) : 9.65;
            $iiBase  = $iiAliq > 0 ? round($iiVal / ($iiAliq / 100), 2) : $vTotal;

            $result[] = [
                'nAdicao'       => (string)$n,
                'nSeqAdic'      => '1',
                'ncm'           => $ncm,
                'descricao'     => mb_substr($desc, 0, 120),
                'quantidade'    => number_format($qtd, 4, '.', ''),
                'unidade'       => 'UN',
                'vTotal'        => number_format($vTotal, 2, '.', ''),
                'cExportador'   => 'EXP' . str_pad((string)$n, 3, '0', STR_PAD_LEFT),
                'nomeExportador'=> preg_replace('/\s+\d+$/', '', $exportador),
                'cFabricante'   => 'FAB' . str_pad((string)$n, 3, '0', STR_PAD_LEFT),
                'vDescDI'       => '0.00',
                'nDraw'         => '',
                'cfop'          => '3101',
                'orig'          => '2',
                'ii_base'       => number_format($iiBase, 2, '.', ''),
                'ii_aliq'       => number_format($iiAliq, 2, '.', ''),
                'ii_valor'      => number_format($iiVal, 2, '.', ''),
                'ipi_base'      => number_format($ipiBase, 2, '.', ''),
                'ipi_aliq'      => number_format($ipiAliq, 2, '.', ''),
                'ipi_valor'     => number_format($ipiVal, 2, '.', ''),
                'ipi_cst'       => $ipiVal > 0 ? '50' : '53',
                'ipi_cenq'      => '999',
                'pis_base'      => number_format($vTotal, 2, '.', ''),
                'pis_aliq'      => number_format($pisAliq, 2, '.', ''),
                'pis_valor'     => number_format($pisVal, 2, '.', ''),
                'pis_cst'       => '01',
                'cofins_base'   => number_format($vTotal, 2, '.', ''),
                'cofins_aliq'   => number_format($cofAliq, 2, '.', ''),
                'cofins_valor'  => number_format($cofVal, 2, '.', ''),
                'cofins_cst'    => '01',
                'icms_base'     => number_format($icmsBase, 2, '.', ''),
                'icms_aliq'     => $icmsBase > 0 ? number_format($icmsVal / $icmsBase * 100, 2, '.', '') : '18.00',
                'icms_valor'    => number_format($icmsVal, 2, '.', ''),
                'icms_cst'      => $icmsVal > 0 ? '00' : '90',
                'vIOF'          => '0.00',
                'vDespAdu'      => '0.00',
                'vFrete'        => number_format($frete, 2, '.', ''),
                'vSeg'          => '0.00',
                'vOutro'        => '0.00',
            ];
        }

        return $result;
    }

    private function normalize(string $text): string
    {
        $text = preg_replace('/\r\n|\r/', "\n", $text);
        $text = str_replace(["\xC2\xA0", "\xA0"], ' ', $text);
        return $text;
    }

    private function match(string $text, string $pattern): ?string
    {
        return preg_match($pattern, $text, $m) ? trim($m[count($m) - 1]) : null;
    }

    private function money(?string $val): float
    {
        if ($val === null || $val === '') {
            return 0.0;
        }
        $val = trim($val);
        if (strpos($val, ',') !== false) {
            $val = str_replace('.', '', $val);
            $val = str_replace(',', '.', $val);
        }
        return (float)$val;
    }

    private function parseDate(?string $date): string
    {
        if (!$date) {
            return date('Y-m-d');
        }
        if (preg_match('/^(\d{2})\/(\d{2})\/(\d{2,4})/', $date, $m)) {
            $y = strlen($m[3]) === 2 ? '20' . $m[3] : $m[3];
            return "{$y}-{$m[2]}-{$m[1]}";
        }
        return $date;
    }

    private function detectUf(string $local, string $text): string
    {
        if (preg_match('/-\s*(\d{5,8})\s*-\s*(SP|RJ|PR|SC|MG|RS|BA|PE|CE|GO|DF|ES|MT|MS|PA|AM|RN|PB|AL|SE|RO|AC|AP|TO|MA|PI|RR)\b/i', $text, $m)) {
            return strtoupper($m[2]);
        }
        $hay = strtoupper($local . ' ' . $text);
        if (strpos($hay, 'VIRACOPOS') !== false || strpos($hay, 'GUARULHOS') !== false) {
            return 'SP';
        }
        return 'SP';
    }
}
