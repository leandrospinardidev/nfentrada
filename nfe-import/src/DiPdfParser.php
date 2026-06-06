<?php

class DiPdfParser
{
    public function parse(string $text): array
    {
        $text = $this->normalize($text);

        $numero = $this->match($text, '/Declaração:\s*([\d\/\-]+)/i');
        if (!$numero) {
            throw new Exception('Número da DI não encontrado no PDF.');
        }

        $dataRegistro = $this->parseDate(
            $this->match($text, '/Data do Registro:\s*(\d{2}\/\d{2}\/\d{4})/i')
        );
        $dataDesembaraco = $this->parseDate(
            $this->match($text, '/DATA DA CHEGADA:\s*(\d{2}\/\d{2}\/\d{2,4})/i')
        ) ?: $dataRegistro;

        $local = strtoupper(trim($this->match($text, '/Recinto Aduaneiro:\s*([^\n]+)/i') ?: ''));
        if (!$local && preg_match('/AEROPORTO[^\n]+/i', $text, $m)) {
            $local = strtoupper(trim($m[0]));
        }

        $valorAduaneiro = $this->money(
            $this->match($text, '/Vr\.?Aduaneiro\s*R\$\s*([\d\.,]+)/i')
            ?: $this->match($text, '/VALOR ADUANEIRO:\s*R\$\s*([\d\.,]+)/i')
        );
        $freteTotal = $this->money($this->match($text, '/Frete Intl\.?\s*R\$\s*([\d\.,]+)/i'));
        $icmsTotal  = $this->money($this->match($text, '/VALOR TOTAL DO ICMS[^:]*:\s*R\$\s*([\d\.,]+)/i'));
        $icmsBaseTotal = $this->money($this->match($text, '/BASE DE CALCULO ICMS:\s*R\$\s*([\d\.,]+)/i'));

        $importador = $this->parseImportador($text);
        $taxaCambio = $this->parseTaxaCambio($text);
        $adicoes = $this->parseAdicoes($text, $valorAduaneiro, $freteTotal, $icmsTotal, $icmsBaseTotal, $taxaCambio);

        if (empty($adicoes)) {
            throw new Exception('Nenhuma adição encontrada no extrato da DI.');
        }

        $via = (stripos($local . $text, 'AEROPORTO') !== false) ? '4' : '1';

        return [
            'tipo'            => 'DI',
            'numero'          => $numero,
            'dataRegistro'    => $dataRegistro,
            'dataDesembaraco' => $dataDesembaraco,
            'localDesembaraco'=> $local,
            'ufDesembaraco'   => $this->detectUf($local, $text),
            'viaTransporte'   => $via,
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
        $block = $this->match($text, '/Importador\s*\n\s*CNPJ:\s*([^\n]+)/i');
        if (!$block) {
            return [];
        }

        if (preg_match('/([\d\.\/\-]+)\s+(.+)/u', $block, $m)) {
            return [
                'cnpj' => preg_replace('/\D/', '', $m[1]),
                'nome' => strtoupper(trim($m[2])),
            ];
        }

        return [];
    }

    private function parseInfoAdicional(string $text): string
    {
        $parts = [];
        foreach ([
            'S/REF' => '/S\/REF\.?:\s*([^\n|]+)/i',
            'FATURA' => '/FATURA COMERCIAL:\s*([^\n|]+)/i',
            'CONHECIMENTO' => '/CONHECIMENTO DE CARGA:\s*([^\n|]+)/i',
        ] as $label => $pattern) {
            $v = trim($this->match($text, $pattern) ?? '');
            if ($v) {
                $parts[] = "{$label}: {$v}";
            }
        }
        return implode('. ', $parts);
    }

    private function parseTaxaCambio(string $text): float
    {
        $rate = $this->money($this->match($text, '/FOB\s*:\s*\d+\s+DOLAR[^\d\n]*([\d\.,]+)/i'));
        if ($rate <= 0) {
            $rate = $this->money($this->match($text, '/FOB\.{3,}R\$\s*[\d\.,]+\s+USD\s+([\d\.,]+)/i'));
        }
        return $rate > 0 ? $rate : 1.0;
    }

    private function parseMercadoriasDoBloco(string $block, float $taxaCambio): array
    {
        if (!preg_match('/Descrição Detalhada da Mercadoria\s*(.*?)\s*Imposto de Importação/is', $block, $sec)) {
            return [];
        }

        if (!preg_match_all(
            '/Qtde:\s*([\d\.,]+)\s+(\w+)\s+VUCV:\s*([\d\.,]+)\s+DOLAR[^\n]*\n(.*?)(?=\nQtde:|\s*Imposto de Importação|$)/si',
            $sec[1],
            $matches,
            PREG_SET_ORDER
        )) {
            return [];
        }

        $items = [];
        foreach ($matches as $m) {
            $qtd = $this->money($m[1]);
            $unidade = strtoupper(trim($m[2]));
            $vucv = $this->money($m[3]);
            $desc = preg_replace('/\s+/', ' ', trim($m[4]));
            $desc = preg_replace('/\s*-?\s*cClassTrib=\[[^\]]+\]\s*$/i', '', $desc);
            $desc = strtoupper(trim($desc));

            if ($qtd <= 0) {
                continue;
            }

            $vTotal = round($qtd * $vucv * $taxaCambio, 2);
            $items[] = [
                'quantidade' => $qtd,
                'unidade'    => $unidade === 'PECA' ? 'UN' : $unidade,
                'vTotal'     => $vTotal,
                'descricao'  => $desc,
            ];
        }

        return $items;
    }

    private function parseAdicoes(
        string $text,
        float $valorAduaneiro,
        float $freteTotal,
        float $icmsTotal,
        float $icmsBaseTotal,
        float $taxaCambio
    ): array {
        if (!preg_match_all(
            '/Adição:\s*[\d\/\-]+\s*\/\s*(\d+)(.*?)(?=Adição:\s*[\d\/\-]+\s*\/\s*\d+|$)/si',
            $text,
            $matches,
            PREG_SET_ORDER
        )) {
            return [];
        }

        $adicoes = [];
        $somaBases = 0.0;

        foreach ($matches as $m) {
            $block = $m[2];
            $pisBase = $this->money($this->match($block, '/Base de Cálculo:\s*R\$\s*([\d\.,]+)/i'));
            $somaBases += $pisBase;
            $adicoes[] = ['block' => $block, 'n' => (int)$m[1], 'pisBase' => $pisBase];
        }

        if ($somaBases <= 0) {
            $somaBases = $valorAduaneiro > 0 ? $valorAduaneiro : count($adicoes);
        }

        $result = [];
        foreach ($adicoes as $ad) {
            $block = $ad['block'];
            $n = $ad['n'];
            $pisBase = $ad['pisBase'] > 0 ? $ad['pisBase'] : ($valorAduaneiro / max(count($adicoes), 1));
            $ratioAdicao = $pisBase / $somaBases;

            $ncmRaw = $this->match($block, '/NCM\s+([\d\.]+)/i');
            $ncm = preg_replace('/\D/', '', $ncmRaw ?? '');
            $ncmDesc = $this->match($block, '/NCM\s+[\d\.]+\s*-\s*-*\s*([^\n]+)/i') ?: '';

            $iiVal  = $this->money($this->match($block, '/Imposto de Importação[\s\S]*?Valor a Recolher:\s*R\$\s*([\d\.,]+)/i'));
            $iiAliq = $this->money($this->match($block, '/Alíquota AdValorem \(TEC\):\s*([\d\.,]+)%/i'));
            $ipiVal = $this->money($this->match($block, '/Imposto sobre Produtos Industrializados[\s\S]*?Valor a Recolher:\s*R\$\s*([\d\.,]+)/i'));
            $ipiAliq = $this->money($this->match($block, '/Alíquota Advalorem \(TIPI\)\s*([\d\.,]+)%/i'));
            $pisVal = $this->money($this->match($block, '/Pis\/Pasep[\s\S]*?Valor a Recolher:\s*R\$\s*([\d\.,]+)/i'));
            $pisAliq = $this->money($this->match($block, '/Pis\/Pasep[\s\S]*?Alíquota AdValorem:\s*([\d\.,]+)%/i'));
            $cofVal = $this->money($this->match($block, '/\nCofins\s*\n[\s\S]*?Valor a Recolher:\s*R\$\s*([\d\.,]+)/i'));
            $cofAliq = $this->money($this->match($block, '/\nCofins\s*\n[\s\S]*?Alíquota AdValorem:\s*([\d\.,]+)%/i'));

            $exportador = strtoupper(trim($this->match($block, '/Exportador\s*\n\s*Nome:\s*([^\n]+)/i') ?: 'EXP001'));
            $fabricante = strtoupper(trim($this->match($block, '/Fabricante\/Produtor\s*\n\s*Nome:\s*([^\n]+)/i') ?: 'FAB001'));

            $icmsBaseAd = $icmsBaseTotal > 0 ? round($icmsBaseTotal * $ratioAdicao, 2) : 0;
            $icmsValAd  = $icmsTotal > 0 ? round($icmsTotal * $ratioAdicao, 2) : 0;
            $freteAd    = $freteTotal > 0 ? round($freteTotal * $ratioAdicao, 2) : 0;

            $iiBaseAd = $iiAliq > 0 ? round($iiVal / ($iiAliq / 100), 2) : $pisBase;
            $ipiBaseAd = $ipiAliq > 0 ? round($ipiVal / ($ipiAliq / 100), 2) : ($iiBaseAd + $iiVal);

            $mercadorias = $this->parseMercadoriasDoBloco($block, $taxaCambio);
            if (empty($mercadorias)) {
                $mercadorias = [[
                    'quantidade' => 1.0,
                    'unidade'    => 'UN',
                    'vTotal'     => $pisBase,
                    'descricao'  => $ncmDesc
                        ? strtoupper(trim($ncmDesc))
                        : 'MERCADORIA IMPORTADA ADICAO ' . $n,
                ]];
            }

            $somaProdutos = array_sum(array_column($mercadorias, 'vTotal'));
            if ($somaProdutos <= 0) {
                $somaProdutos = $pisBase;
            }

            foreach ($mercadorias as $seq => $merc) {
                $ratioProd = $merc['vTotal'] > 0 ? ($merc['vTotal'] / $somaProdutos) : (1 / count($mercadorias));
                $vTotal = $merc['vTotal'] > 0 ? $merc['vTotal'] : round($pisBase * $ratioProd, 2);

                $desc = $merc['descricao'] ?: ($ncmDesc ? strtoupper(trim($ncmDesc)) : 'MERCADORIA IMPORTADA ADICAO ' . $n);
                $seqNum = $seq + 1;
                $cExp = 'EXP' . str_pad((string)$n, 3, '0', STR_PAD_LEFT);
                $cFab = 'FAB' . str_pad((string)$n, 3, '0', STR_PAD_LEFT);

                $result[] = $this->buildAdicao(
                    (string)$n,
                    (string)$seqNum,
                    $ncm,
                    $desc,
                    $merc['quantidade'],
                    $merc['unidade'],
                    $vTotal,
                    round($iiVal * $ratioProd, 2),
                    $iiAliq,
                    round($iiBaseAd * $ratioProd, 2),
                    round($ipiVal * $ratioProd, 2),
                    $ipiAliq,
                    round($ipiBaseAd * $ratioProd, 2),
                    round($pisVal * $ratioProd, 2),
                    $pisAliq,
                    round($cofVal * $ratioProd, 2),
                    $cofAliq,
                    round($icmsBaseAd * $ratioProd, 2),
                    round($icmsValAd * $ratioProd, 2),
                    round($freteAd * $ratioProd, 2),
                    $cExp,
                    $exportador,
                    $cFab
                );
            }
        }

        return $result;
    }

    private function buildAdicao(
        string $n, string $seq, string $ncm, string $desc, float $qtd, string $unidade, float $vTotal,
        float $iiVal, float $iiAliq, float $iiBase,
        float $ipiVal, float $ipiAliq, float $ipiBase,
        float $pisVal, float $pisAliq, float $cofVal, float $cofAliq,
        float $icmsBase, float $icmsVal, float $frete,
        string $cExp, string $nomeExp, string $cFab
    ): array {
        $icmsAliq = $icmsBase > 0 ? round($icmsVal / $icmsBase * 100, 2) : 18.0;

        return [
            'nAdicao'       => $n,
            'nSeqAdic'      => $seq,
            'ncm'           => $ncm,
            'descricao'     => mb_substr($desc, 0, 120),
            'quantidade'    => number_format($qtd, 4, '.', ''),
            'unidade'       => $unidade ?: 'UN',
            'vTotal'        => number_format($vTotal, 2, '.', ''),
            'cExportador'   => $cExp,
            'nomeExportador'=> $nomeExp,
            'cFabricante'   => $cFab,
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
            'icms_aliq'     => number_format($icmsAliq, 2, '.', ''),
            'icms_valor'    => number_format($icmsVal, 2, '.', ''),
            'icms_cst'      => $icmsVal > 0 ? '00' : '90',
            'vIOF'          => '0.00',
            'vDespAdu'      => '0.00',
            'vFrete'        => number_format($frete, 2, '.', ''),
            'vSeg'          => '0.00',
            'vOutro'        => '0.00',
        ];
    }

    private function normalize(string $text): string
    {
        $text = preg_replace('/\r\n|\r/', "\n", $text);
        $text = str_replace(["\xC2\xA0", "\xA0"], ' ', $text);
        return $text;
    }

    private function match(string $text, string $pattern): ?string
    {
        return preg_match($pattern, $text, $m) ? trim($m[1]) : null;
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
        if (preg_match('/^(\d{2})\/(\d{2})\/(\d{2,4})$/', $date, $m)) {
            $y = strlen($m[3]) === 2 ? '20' . $m[3] : $m[3];
            return "{$y}-{$m[2]}-{$m[1]}";
        }
        return $date;
    }

    private function detectUf(string $local, string $text): string
    {
        $ufs = ['GUARULHOS', 'SANTOS', 'VIRACOPOS', 'CAMPINAS', 'ITAJAI', 'PARANAGUA', 'RIO DE JANEIRO'];
        $map = [
            'GUARULHOS' => 'SP', 'SANTOS' => 'SP', 'VIRACOPOS' => 'SP', 'CAMPINAS' => 'SP',
            'ITAJAI' => 'SC', 'PARANAGUA' => 'PR', 'RIO DE JANEIRO' => 'RJ',
        ];
        $hay = strtoupper($local . ' ' . $text);
        foreach ($map as $k => $uf) {
            if (strpos($hay, $k) !== false) {
                return $uf;
            }
        }
        if (preg_match('/\b(AC|AL|AP|AM|BA|CE|DF|ES|GO|MA|MT|MS|MG|PA|PB|PR|PE|PI|RJ|RN|RS|RO|RR|SC|SP|SE|TO)\b/', $text, $m)) {
            return $m[1];
        }
        return 'SP';
    }
}
