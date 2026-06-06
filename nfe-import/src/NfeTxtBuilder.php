<?php

/**
 * Gera NF-e no layout TXT pipe-delimited (importação em emissor ERP).
 * Baseado no modelo: documentos/NF-e Modelo (1).TXT
 */
class NfeTxtBuilder
{
    private array $ufs = [
        'AC'=>12,'AL'=>27,'AP'=>16,'AM'=>13,'BA'=>29,'CE'=>23,'DF'=>53,'ES'=>32,
        'GO'=>52,'MA'=>21,'MT'=>51,'MS'=>50,'MG'=>31,'PA'=>15,'PB'=>25,'PR'=>41,
        'PE'=>26,'PI'=>22,'RJ'=>33,'RN'=>24,'RS'=>43,'RO'=>11,'RR'=>14,'SC'=>42,
        'SP'=>35,'SE'=>28,'TO'=>17,
    ];

    public function build(array $d): string
    {
        $lines = [];
        $di = $d['di'];
        $cUF = $this->ufs[strtoupper($d['emit_uf'])] ?? 35;
        $dh = $this->dhEmi();
        $totais = $this->calcularTotais($d['adicoes']);

        $lines[] = 'NOTA FISCAL|1';
        $lines[] = 'A|4.00|NFe';

        // B — ide
        $lines[] = $this->line('B', [
            $cUF, '', 'IMPORTACAO', '55',
            (int)$d['serie'], (int)$d['numero_nf'],
            $dh, $dh, '', '0', '3',
            $d['emit_cmun'], '', '1', '1', '', '1', '1', '', '', '0', '0', '', '0', '.|',
        ]);

        // C — emit
        $lines[] = $this->line('C', [
            $this->txt($d['emit_nome']),
            $this->txt($d['emit_fantasia'] ?? ''),
            preg_replace('/\D/', '', $d['emit_ie'] ?? ''),
            '', '', '', $d['emit_crt'] ?? '3',
        ]);
        $lines[] = 'C02|' . preg_replace('/\D/', '', $d['emit_cnpj']);
        $lines[] = $this->line('C05', [
            $this->txt($d['emit_logradouro']),
            $this->txt($d['emit_numero'] ?? 'S/N'),
            $this->txt($d['emit_complemento'] ?? ''),
            $this->txt($d['emit_bairro']),
            $d['emit_cmun'],
            $this->txt($this->semAcentos($d['emit_municipio'])),
            strtoupper($d['emit_uf']),
            preg_replace('/\D/', '', $d['emit_cep'] ?? ''),
            '1058', 'BRASIL',
            preg_replace('/\D/', '', $d['emit_fone'] ?? ''),
        ]);

        // E — destinatário (exportador estrangeiro)
        $exp = $this->exportadorPrincipal($d['adicoes']);
        $lines[] = $this->line('E', [$this->txt($exp['nome']), '9', '', '', '']);
        $lines[] = 'E03a|';
        $lines[] = $this->line('E05', [
            'EXTERIOR', 'S/N', '', 'EXTERIOR', '9999999', 'Exterior', 'EX',
            '00000000', '1600', $this->txt($exp['pais'] ?? 'EXTERIOR'),
        ]);

        foreach ($d['adicoes'] as $idx => $ad) {
            $n = $idx + 1;
            $cfop = preg_replace('/\D/', '', $ad['cfop'] ?? '3101');
            $cfopFmt = 'CFOP' . substr($cfop, 0, 1) . '.' . substr($cfop, 1);
            $qCom = (float)$ad['quantidade'];
            $vProd = (float)$ad['vTotal'];
            $vUnCom = $qCom > 0 ? $vProd / $qCom : 0;
            $uTrib = $ad['uTrib'] ?? $ad['unidade'] ?? 'UN';
            $qTrib = (float)($ad['qTrib'] ?? $ad['quantidade']);
            $vUnTrib = $qTrib > 0 ? $vProd / $qTrib : $vUnCom;
            $vFrete = (float)($ad['vFrete'] ?? 0);

            if (!empty($ad['infAdProd'])) {
                $lines[] = 'H|' . $n . '|' . $this->txt($ad['infAdProd']);
            } elseif (!empty($ad['nomeExportador'])) {
                $lines[] = 'H|' . $n . '|EXPORTADOR: ' . $this->txt($ad['nomeExportador']);
            }

            $lines[] = $this->line('I', [
                $cfopFmt, 'SEM GTIN', '',
                $this->txt($ad['descricao']),
                preg_replace('/\D/', '', $ad['ncm']),
                '', '', $cfop,
                rtrim($ad['unidade'] ?? 'UN') . '.',
                $this->num($qCom, 4),
                $this->num($vUnCom, 10),
                $this->num($vProd, 2),
                'SEM GTIN', '',
                $uTrib,
                $this->num($qTrib, 4),
                $this->num($vUnTrib, 10),
                '', '', '',
                $vFrete > 0 ? $this->num($vFrete, 2) : '',
                '1', '', '', '',
            ]);

            $cnpjAdq = ($di['tpIntermedio'] ?? '1') !== '1'
                ? ($di['cnpjAdquirente'] ?? '')
                : preg_replace('/\D/', '', $d['emit_cnpj']);

            $lines[] = $this->line('I18', [
                $di['numero'],
                $di['dataRegistro'],
                $this->txt($di['localDesembaraco']),
                strtoupper($di['ufDesembaraco']),
                $di['dataDesembaraco'],
                $di['viaTransporte'] ?? '1',
                $this->num($di['vAfrmm'] ?? 0, 2),
                $di['tpIntermedio'] ?? '1',
                $cnpjAdq,
                '',
                strtoupper($di['ufTerceiro'] ?? $d['emit_uf'] ?? 'SP'),
                $ad['cExportador'] ?? 'EXP001',
            ]);

            $lines[] = $this->line('I25', [
                (int)($ad['nAdicao'] ?? $n),
                (int)($ad['nSeqAdic'] ?? 1),
                $ad['cFabricante'] ?? 'FAB001',
                '',
            ]);

            $lines[] = 'M';
            $lines[] = 'N';

            // ICMS — N10h (CST 900 importação)
            $lines[] = $this->line('N10h', [
                $ad['orig'] ?? '1',
                '900', '3',
                $this->num($ad['icms_base'] ?? 0, 2),
                '0.00',
                $this->num($ad['icms_aliq'] ?? 0, 2),
                $this->num($ad['icms_valor'] ?? 0, 2),
                '', '', '', '',
            ]);

            // IPI
            $lines[] = 'O||||999';
            if ((float)($ad['ipi_valor'] ?? 0) > 0) {
                $lines[] = 'O07|99|' . $this->num($ad['ipi_valor'], 2);
                $lines[] = 'O10|' . $this->num($ad['ipi_base'] ?? $vProd, 2) . '|' . $this->num($ad['ipi_aliq'] ?? 0, 4);
            } else {
                $lines[] = 'O07|53|0.00';
            }

            // II
            $lines[] = $this->line('P', [
                $this->num($ad['ii_base'] ?? $vProd, 2),
                $this->num($ad['vDespAdu'] ?? 0, 2),
                $this->num($ad['ii_valor'] ?? 0, 2),
                $this->num($ad['vIOF'] ?? 0, 2),
            ]);

            // PIS
            $lines[] = 'Q';
            if ((float)($ad['pis_valor'] ?? 0) > 0) {
                $lines[] = 'Q05|99|' . $this->num($ad['pis_valor'], 2);
                $lines[] = 'Q07|' . $this->num($ad['pis_base'] ?? $vProd, 2) . '|' . $this->num($ad['pis_aliq'] ?? 0, 4);
            } else {
                $lines[] = 'Q05|07|0.00';
            }

            // COFINS
            $lines[] = 'S';
            if ((float)($ad['cofins_valor'] ?? 0) > 0) {
                $lines[] = 'S05|99|' . $this->num($ad['cofins_valor'], 2);
                $lines[] = 'S07|' . $this->num($ad['cofins_base'] ?? $vProd, 2) . '|' . $this->num($ad['cofins_aliq'] ?? 0, 4);
            } else {
                $lines[] = 'S05|07|0.00';
            }

            // CBS/IBS (reforma tributária — layout do modelo)
            $vBcReforma = (float)($ad['icms_base'] ?? 0) > 0
                ? (float)$ad['icms_base']
                : $vProd + (float)($ad['ii_valor'] ?? 0) + (float)($ad['ipi_valor'] ?? 0);
            $vCbs = round($vBcReforma * 0.001, 2);
            $vIbs = round($vBcReforma * 0.009, 2);

            $lines[] = 'UB12|000|000001|';
            $lines[] = 'UB15|' . $this->num($vBcReforma, 2) . '|' . $this->num($vCbs, 2);
            $lines[] = 'UB17|0.1000|' . $this->num($vCbs, 2);
            $lines[] = 'UB36|0.0000|0.00';
            $lines[] = 'UB55|0.9000|' . $this->num($vIbs, 2);
        }

        // W — totais
        $vNF = (float)$totais['vNF'];
        $lines[] = 'W';
        $lines[] = $this->line('W02', [
            $totais['vBC'], $totais['vICMS'], '0.00', '0.00', '0.00', '0.00', '0.00', '0.00',
            '0.00', '0.00', '0.00', '0.00', '0.00', '0.00', '0.00',
            $totais['vProd'], '', '', '',
            $totais['vII'], $totais['vIPI'], '0.00',
            $totais['vPIS'], $totais['vCOFINS'],
            $totais['vFrete'], $this->num($vNF, 2),
        ]);
        $lines[] = 'W04c|0.00';
        $lines[] = 'W04e|0.00';
        $lines[] = 'W04g|0.00';

        $vBcReformaTot = (float)$totais['vBC'] > 0 ? (float)$totais['vBC'] : (float)$totais['vProd'];
        $vCbsTot = round($vBcReformaTot * 0.001, 2);
        $vIbsTot = round($vBcReformaTot * 0.009, 2);
        $vNFTot = (float)$totais['vProd'] + (float)$totais['vII'] + (float)$totais['vIPI'];

        $lines[] = 'W34|' . $this->num($vBcReformaTot, 2);
        $lines[] = 'W36|' . $this->num($vCbsTot, 2) . '|0.00|0.00';
        $lines[] = 'W37|0.00|0.00|' . $this->num($vCbsTot, 2);
        $lines[] = 'W42|0.00|0.00|0.00';
        $lines[] = 'W50|0.00|0.00|' . $this->num($vIbsTot, 2) . '|0.00|0.00';
        $lines[] = 'W60|' . $this->num($vNFTot, 2);

        // Transporte
        $lines[] = 'X|0';
        if (!empty($d['transp_nome'])) {
            $lines[] = $this->line('X03', [
                $this->txt($d['transp_nome']),
                '',
                $this->txt($d['transp_logradouro'] ?? ''),
                $this->txt($d['transp_municipio'] ?? ''),
                strtoupper($d['transp_uf'] ?? ''),
            ]);
            if (!empty($d['transp_cnpj'])) {
                $lines[] = 'X04|' . preg_replace('/\D/', '', $d['transp_cnpj']);
            }
        }
        if (!empty($d['transp_qvol'])) {
            $lines[] = $this->line('X26', [
                $d['transp_qvol'],
                $this->txt($d['transp_esp'] ?? 'CAIXA'),
                '',
                '',
                $this->num($d['transp_pesoL'] ?? 0, 3),
                $this->num($d['transp_pesoB'] ?? 0, 3),
            ]);
        }

        // Pagamento
        $lines[] = 'YA';
        $lines[] = 'YA01||99|Outros|' . $this->num($vNF, 2);

        // Informações complementares
        $lines[] = 'Z| |' . $this->montarInfCpl($d, $totais);

        return implode("\r\n", $lines) . "\r\n";
    }

    private function exportadorPrincipal(array $adicoes): array
    {
        foreach ($adicoes as $ad) {
            if (!empty($ad['nomeExportador'])) {
                return ['nome' => $ad['nomeExportador'], 'pais' => $ad['paisExportador'] ?? 'ESTADOS UNIDOS'];
            }
        }
        return ['nome' => 'EXPORTADOR ESTRANGEIRO', 'pais' => 'EXTERIOR'];
    }

    private function montarInfCpl(array $d, array $totais): string
    {
        $di = $d['di'];
        $parts = [];

        if (!empty($d['info_adicional'])) {
            $parts[] = $d['info_adicional'];
        }

        $tipo = $di['tipo'] ?? 'DI';
        $parts[] = "{$tipo} {$di['numero']} Data {$tipo} " . $this->fmtDataBr($di['dataRegistro']);
        $parts[] = 'LOCAL DE DESEMBARACO: UF ' . strtoupper($di['ufDesembaraco'])
            . ', LOCAL ' . strtoupper($di['localDesembaraco'])
            . ', DATA ' . $this->fmtDataBr($di['dataDesembaraco']);

        if ((float)($di['vAfrmm'] ?? 0) > 0) {
            $parts[] = 'A.F.R.M.M. R$ ' . number_format((float)$di['vAfrmm'], 2, ',', '.');
        }

        $parts[] = 'Valor PIS R$ ' . number_format((float)$totais['vPIS'], 2, ',', '.');
        $parts[] = 'Valor COFINS R$ ' . number_format((float)$totais['vCOFINS'], 2, ',', '.');

        return $this->txt(implode(' - ', $parts));
    }

    private function calcularTotais(array $adicoes): array
    {
        $t = [
            'vProd' => 0, 'vFrete' => 0, 'vBC' => 0, 'vICMS' => 0,
            'vII' => 0, 'vIPI' => 0, 'vPIS' => 0, 'vCOFINS' => 0,
        ];
        foreach ($adicoes as $ad) {
            $t['vProd']   += (float)$ad['vTotal'];
            $t['vFrete']  += (float)($ad['vFrete'] ?? 0);
            $t['vBC']     += (float)($ad['icms_base'] ?? 0);
            $t['vICMS']   += (float)($ad['icms_valor'] ?? 0);
            $t['vII']     += (float)($ad['ii_valor'] ?? 0);
            $t['vIPI']    += (float)($ad['ipi_valor'] ?? 0);
            $t['vPIS']    += (float)($ad['pis_valor'] ?? 0);
            $t['vCOFINS'] += (float)($ad['cofins_valor'] ?? 0);
        }
        $t['vNF'] = $t['vProd'] + $t['vII'] + $t['vIPI'] + $t['vFrete'];

        return array_map(fn($v) => number_format($v, 2, '.', ''), $t);
    }

    private function dhEmi(): string
    {
        $tz = new DateTimeZone('America/Sao_Paulo');
        return (new DateTime('now', $tz))->format('Y-m-d\TH:i:sP');
    }

    private function fmtDataBr(string $date): string
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $date, $m)) {
            return $m[3] . '/' . $m[2] . '/' . substr($m[1], 2);
        }
        return $date;
    }

    private function line(string $prefix, array $fields): string
    {
        return $prefix . '|' . implode('|', array_map(fn($f) => (string)$f, $fields));
    }

    private function num($val, int $dec): string
    {
        return number_format((float)$val, $dec, '.', '');
    }

    private function txt(?string $s): string
    {
        $s = trim((string)$s);
        $s = preg_replace('/\s+/', ' ', $s);
        return str_replace('|', '/', $s);
    }

    private function semAcentos(?string $s): string
    {
        $s = (string)$s;
        $t = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s);
        return strtoupper($t ?: $s);
    }
}
