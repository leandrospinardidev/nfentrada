<?php

class NfeAvulsaBuilder
{
    private array $ufs = [
        'AC'=>12,'AL'=>27,'AP'=>16,'AM'=>13,'BA'=>29,'CE'=>23,'DF'=>53,'ES'=>32,
        'GO'=>52,'MA'=>21,'MT'=>51,'MS'=>50,'MG'=>31,'PA'=>15,'PB'=>25,'PR'=>41,
        'PE'=>26,'PI'=>22,'RJ'=>33,'RN'=>24,'RS'=>43,'RO'=>11,'RR'=>14,'SC'=>42,
        'SP'=>35,'SE'=>28,'TO'=>17,
    ];

    public function build(array $d): string
    {
        $cUF   = $this->ufs[strtoupper($d['emit_uf'])] ?? 35;
        $aamm  = date('ym');
        $cnpj  = preg_replace('/\D/', '', $d['emit_cnpj']);
        $serie = str_pad((int)$d['serie'], 3, '0', STR_PAD_LEFT);
        $nNF   = str_pad((int)$d['numero_nf'], 9, '0', STR_PAD_LEFT);
        $cNF   = str_pad(rand(10000000, 99999999), 8, '0', STR_PAD_LEFT);

        $chave = $this->gerarChave($cUF, $aamm, $cnpj, '55', $serie, $nNF, '1', $cNF);
        $cDV   = substr($chave, -1);
        $dhEmi = date('Y-m-d\TH:i:sP');

        // Determina idDest (1=interna, 2=interestadual, 3=exterior)
        $destUF = strtoupper($d['dest_uf'] ?? '');
        $emitUF = strtoupper($d['emit_uf']);
        $idDest = $destUF === $emitUF ? '1' : ($destUF === 'EX' ? '3' : '2');

        $totais = $this->calcularTotais($d['itens']);

        $x  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $x .= '<NFe xmlns="http://www.portalfiscal.inf.br/nfe">' . "\n";
        $x .= '  <infNFe Id="NFe' . $chave . '" versao="4.00">' . "\n";

        // IDE
        $x .= '    <ide>' . "\n";
        $x .= '      <cUF>' . $cUF . '</cUF>' . "\n";
        $x .= '      <cNF>' . $cNF . '</cNF>' . "\n";
        $x .= '      <natOp>' . $this->esc($d['natOp'] ?? 'VENDA DE MERCADORIA') . '</natOp>' . "\n";
        $x .= '      <mod>55</mod>' . "\n";
        $x .= '      <serie>' . (int)$d['serie'] . '</serie>' . "\n";
        $x .= '      <nNF>' . (int)$d['numero_nf'] . '</nNF>' . "\n";
        $x .= '      <dhEmi>' . $dhEmi . '</dhEmi>' . "\n";
        $x .= '      <tpNF>' . ($d['tpNF'] ?? '1') . '</tpNF>' . "\n";
        $x .= '      <idDest>' . $idDest . '</idDest>' . "\n";
        $x .= '      <cMunFG>' . $d['emit_cmun'] . '</cMunFG>' . "\n";
        $x .= '      <tpImp>1</tpImp>' . "\n";
        $x .= '      <tpEmis>1</tpEmis>' . "\n";
        $x .= '      <cDV>' . $cDV . '</cDV>' . "\n";
        $x .= '      <tpAmb>' . ($d['tpAmb'] ?? '2') . '</tpAmb>' . "\n";
        $x .= '      <finNFe>' . ($d['finNFe'] ?? '1') . '</finNFe>' . "\n";
        $x .= '      <indFinal>' . ($d['indFinal'] ?? '1') . '</indFinal>' . "\n";
        $x .= '      <indPres>' . ($d['indPres'] ?? '1') . '</indPres>' . "\n";
        $x .= '      <procEmi>0</procEmi>' . "\n";
        $x .= '      <verProc>1.0</verProc>' . "\n";
        $x .= '    </ide>' . "\n";

        // EMIT
        $x .= '    <emit>' . "\n";
        $x .= '      <CNPJ>' . $cnpj . '</CNPJ>' . "\n";
        $x .= '      <xNome>' . $this->esc($d['emit_nome']) . '</xNome>' . "\n";
        if (!empty($d['emit_fantasia'])) $x .= '      <xFant>' . $this->esc($d['emit_fantasia']) . '</xFant>' . "\n";
        $x .= '      <enderEmit>' . "\n";
        $x .= '        <xLgr>' . $this->esc($d['emit_logradouro']) . '</xLgr>' . "\n";
        $x .= '        <nro>' . $this->esc($d['emit_numero']) . '</nro>' . "\n";
        if (!empty($d['emit_complemento'])) $x .= '        <xCpl>' . $this->esc($d['emit_complemento']) . '</xCpl>' . "\n";
        $x .= '        <xBairro>' . $this->esc($d['emit_bairro']) . '</xBairro>' . "\n";
        $x .= '        <cMun>' . $d['emit_cmun'] . '</cMun>' . "\n";
        $x .= '        <xMun>' . $this->esc($d['emit_municipio']) . '</xMun>' . "\n";
        $x .= '        <UF>' . $emitUF . '</UF>' . "\n";
        $x .= '        <CEP>' . preg_replace('/\D/', '', $d['emit_cep']) . '</CEP>' . "\n";
        $x .= '        <cPais>1058</cPais><xPais>BRASIL</xPais>' . "\n";
        if (!empty($d['emit_fone'])) $x .= '        <fone>' . preg_replace('/\D/', '', $d['emit_fone']) . '</fone>' . "\n";
        $x .= '      </enderEmit>' . "\n";
        $x .= '      <IE>' . preg_replace('/\D/', '', $d['emit_ie']) . '</IE>' . "\n";
        $x .= '      <CRT>' . ($d['emit_crt'] ?? '3') . '</CRT>' . "\n";
        $x .= '    </emit>' . "\n";

        // DEST
        $destDoc = preg_replace('/\D/', '', $d['dest_doc'] ?? '');
        $x .= '    <dest>' . "\n";
        if (strlen($destDoc) === 14) {
            $x .= '      <CNPJ>' . $destDoc . '</CNPJ>' . "\n";
        } elseif (strlen($destDoc) === 11) {
            $x .= '      <CPF>' . $destDoc . '</CPF>' . "\n";
        }
        $x .= '      <xNome>' . $this->esc($d['dest_nome']) . '</xNome>' . "\n";
        if (!empty($d['dest_logradouro'])) {
            $x .= '      <enderDest>' . "\n";
            $x .= '        <xLgr>' . $this->esc($d['dest_logradouro']) . '</xLgr>' . "\n";
            $x .= '        <nro>' . $this->esc($d['dest_numero'] ?? 'S/N') . '</nro>' . "\n";
            if (!empty($d['dest_complemento'])) $x .= '        <xCpl>' . $this->esc($d['dest_complemento']) . '</xCpl>' . "\n";
            $x .= '        <xBairro>' . $this->esc($d['dest_bairro'] ?? '') . '</xBairro>' . "\n";
            $x .= '        <cMun>' . ($d['dest_cmun'] ?? '9999999') . '</cMun>' . "\n";
            $x .= '        <xMun>' . $this->esc($d['dest_municipio'] ?? '') . '</xMun>' . "\n";
            $x .= '        <UF>' . $destUF . '</UF>' . "\n";
            if (!empty($d['dest_cep'])) $x .= '        <CEP>' . preg_replace('/\D/', '', $d['dest_cep']) . '</CEP>' . "\n";
            $x .= '        <cPais>1058</cPais><xPais>BRASIL</xPais>' . "\n";
            $x .= '      </enderDest>' . "\n";
        }
        $indIEDest = $d['dest_indIE'] ?? '9';
        $x .= '      <indIEDest>' . $indIEDest . '</indIEDest>' . "\n";
        if ($indIEDest === '1' && !empty($d['dest_ie'])) {
            $x .= '      <IE>' . preg_replace('/\D/', '', $d['dest_ie']) . '</IE>' . "\n";
        }
        if (!empty($d['dest_email'])) $x .= '      <email>' . $this->esc($d['dest_email']) . '</email>' . "\n";
        $x .= '    </dest>' . "\n";

        // ITENS
        foreach ($d['itens'] as $i => $it) {
            $nItem  = $i + 1;
            $qCom   = number_format((float)$it['quantidade'], 4, '.', '');
            $vUnCom = number_format((float)$it['vUnCom'], 10, '.', '');
            $vProd  = number_format((float)$it['vProd'], 2, '.', '');

            $x .= '    <det nItem="' . $nItem . '">' . "\n";
            $x .= '      <prod>' . "\n";
            $x .= '        <cProd>' . $this->esc($it['cProd'] ?? str_pad($nItem, 4, '0', STR_PAD_LEFT)) . '</cProd>' . "\n";
            $x .= '        <cEAN>' . ($it['cEAN'] ?? 'SEM GTIN') . '</cEAN>' . "\n";
            $x .= '        <xProd>' . $this->esc($it['xProd']) . '</xProd>' . "\n";
            $x .= '        <NCM>' . preg_replace('/\D/', '', $it['ncm'] ?? '00000000') . '</NCM>' . "\n";
            $x .= '        <CFOP>' . $it['cfop'] . '</CFOP>' . "\n";
            $x .= '        <uCom>' . $this->esc($it['uCom'] ?? 'UN') . '</uCom>' . "\n";
            $x .= '        <qCom>' . $qCom . '</qCom>' . "\n";
            $x .= '        <vUnCom>' . $vUnCom . '</vUnCom>' . "\n";
            $x .= '        <vProd>' . $vProd . '</vProd>' . "\n";
            $x .= '        <cEANTrib>' . ($it['cEAN'] ?? 'SEM GTIN') . '</cEANTrib>' . "\n";
            $x .= '        <uTrib>' . $this->esc($it['uCom'] ?? 'UN') . '</uTrib>' . "\n";
            $x .= '        <qTrib>' . $qCom . '</qTrib>' . "\n";
            $x .= '        <vUnTrib>' . $vUnCom . '</vUnTrib>' . "\n";
            if ((float)($it['vFrete'] ?? 0) > 0) $x .= '        <vFrete>' . number_format((float)$it['vFrete'], 2, '.', '') . '</vFrete>' . "\n";
            if ((float)($it['vDesc'] ?? 0) > 0)  $x .= '        <vDesc>' . number_format((float)$it['vDesc'], 2, '.', '') . '</vDesc>' . "\n";
            if ((float)($it['vOutro'] ?? 0) > 0) $x .= '        <vOutro>' . number_format((float)$it['vOutro'], 2, '.', '') . '</vOutro>' . "\n";
            $x .= '        <indTot>1</indTot>' . "\n";
            $x .= '      </prod>' . "\n";

            // IMPOSTOS
            $x .= '      <imposto>' . "\n";
            $vTotTrib = number_format((float)($it['icms_valor'] ?? 0) + (float)($it['pis_valor'] ?? 0) + (float)($it['cofins_valor'] ?? 0), 2, '.', '');
            $x .= '        <vTotTrib>' . $vTotTrib . '</vTotTrib>' . "\n";

            // ICMS
            $x .= '        <ICMS>' . "\n";
            $crt = (int)($d['emit_crt'] ?? 3);
            if ($crt <= 2) {
                // Simples Nacional — usa CSOSN
                $csosn = $it['csosn'] ?? '400';
                $x .= '          <ICMSSN' . $csosn . '>' . "\n";
                $x .= '            <orig>' . ($it['orig'] ?? '0') . '</orig>' . "\n";
                $x .= '            <CSOSN>' . $csosn . '</CSOSN>' . "\n";
                if ($csosn === '102' || $csosn === '300' || $csosn === '500') {
                    // sem campos adicionais
                } elseif ($csosn === '400') {
                    // sem campos adicionais
                } elseif (in_array($csosn, ['101','201','900'])) {
                    $x .= '            <pCredSN>' . number_format((float)($it['pCredSN'] ?? 0), 2, '.', '') . '</pCredSN>' . "\n";
                    $x .= '            <vCredICMSSN>' . number_format((float)($it['vCredSN'] ?? 0), 2, '.', '') . '</vCredICMSSN>' . "\n";
                }
                $x .= '          </ICMSSN' . $csosn . '>' . "\n";
            } else {
                // Regime Normal — usa CST
                $cst = $it['icms_cst'] ?? '00';
                if ($cst === '00') {
                    $x .= '          <ICMS00>' . "\n";
                    $x .= '            <orig>' . ($it['orig'] ?? '0') . '</orig>' . "\n";
                    $x .= '            <CST>00</CST>' . "\n";
                    $x .= '            <modBC>3</modBC>' . "\n";
                    $x .= '            <vBC>' . number_format((float)($it['icms_base'] ?? 0), 2, '.', '') . '</vBC>' . "\n";
                    $x .= '            <pICMS>' . number_format((float)($it['icms_aliq'] ?? 0), 2, '.', '') . '</pICMS>' . "\n";
                    $x .= '            <vICMS>' . number_format((float)($it['icms_valor'] ?? 0), 2, '.', '') . '</vICMS>' . "\n";
                    $x .= '          </ICMS00>' . "\n";
                } elseif ($cst === '40' || $cst === '41' || $cst === '50') {
                    $x .= '          <ICMS40>' . "\n";
                    $x .= '            <orig>' . ($it['orig'] ?? '0') . '</orig>' . "\n";
                    $x .= '            <CST>' . $cst . '</CST>' . "\n";
                    $x .= '          </ICMS40>' . "\n";
                } else {
                    $x .= '          <ICMS90>' . "\n";
                    $x .= '            <orig>' . ($it['orig'] ?? '0') . '</orig>' . "\n";
                    $x .= '            <CST>90</CST>' . "\n";
                    $x .= '            <modBC>3</modBC>' . "\n";
                    $x .= '            <vBC>' . number_format((float)($it['icms_base'] ?? 0), 2, '.', '') . '</vBC>' . "\n";
                    $x .= '            <pICMS>' . number_format((float)($it['icms_aliq'] ?? 0), 2, '.', '') . '</pICMS>' . "\n";
                    $x .= '            <vICMS>' . number_format((float)($it['icms_valor'] ?? 0), 2, '.', '') . '</vICMS>' . "\n";
                    $x .= '            <modBCST>3</modBCST>' . "\n";
                    $x .= '            <vBCST>0.00</vBCST>' . "\n";
                    $x .= '            <pICMSST>0.00</pICMSST>' . "\n";
                    $x .= '            <vICMSST>0.00</vICMSST>' . "\n";
                    $x .= '          </ICMS90>' . "\n";
                }
            }
            $x .= '        </ICMS>' . "\n";

            // PIS
            $x .= '        <PIS>' . "\n";
            if ((float)($it['pis_valor'] ?? 0) > 0) {
                $x .= '          <PISAliq>' . "\n";
                $x .= '            <CST>' . ($it['pis_cst'] ?? '01') . '</CST>' . "\n";
                $x .= '            <vBC>' . number_format((float)($it['pis_base'] ?? 0), 2, '.', '') . '</vBC>' . "\n";
                $x .= '            <pPIS>' . number_format((float)($it['pis_aliq'] ?? 0), 2, '.', '') . '</pPIS>' . "\n";
                $x .= '            <vPIS>' . number_format((float)($it['pis_valor'] ?? 0), 2, '.', '') . '</vPIS>' . "\n";
                $x .= '          </PISAliq>' . "\n";
            } else {
                $x .= '          <PISNT><CST>07</CST></PISNT>' . "\n";
            }
            $x .= '        </PIS>' . "\n";

            // COFINS
            $x .= '        <COFINS>' . "\n";
            if ((float)($it['cofins_valor'] ?? 0) > 0) {
                $x .= '          <COFINSAliq>' . "\n";
                $x .= '            <CST>' . ($it['cofins_cst'] ?? '01') . '</CST>' . "\n";
                $x .= '            <vBC>' . number_format((float)($it['cofins_base'] ?? 0), 2, '.', '') . '</vBC>' . "\n";
                $x .= '            <pCOFINS>' . number_format((float)($it['cofins_aliq'] ?? 0), 2, '.', '') . '</pCOFINS>' . "\n";
                $x .= '            <vCOFINS>' . number_format((float)($it['cofins_valor'] ?? 0), 2, '.', '') . '</vCOFINS>' . "\n";
                $x .= '          </COFINSAliq>' . "\n";
            } else {
                $x .= '          <COFINSNT><CST>07</CST></COFINSNT>' . "\n";
            }
            $x .= '        </COFINS>' . "\n";
            $x .= '      </imposto>' . "\n";
            $x .= '    </det>' . "\n";
        }

        // TOTAL
        $x .= '    <total>' . "\n";
        $x .= '      <ICMSTot>' . "\n";
        $x .= '        <vBC>'        . $totais['vBC']      . '</vBC>' . "\n";
        $x .= '        <vICMS>'      . $totais['vICMS']    . '</vICMS>' . "\n";
        $x .= '        <vICMSDeson>0.00</vICMSDeson>' . "\n";
        $x .= '        <vFCP>0.00</vFCP>' . "\n";
        $x .= '        <vBCST>0.00</vBCST>' . "\n";
        $x .= '        <vST>0.00</vST>' . "\n";
        $x .= '        <vFCPST>0.00</vFCPST>' . "\n";
        $x .= '        <vFCPSTRet>0.00</vFCPSTRet>' . "\n";
        $x .= '        <vProd>'      . $totais['vProd']    . '</vProd>' . "\n";
        $x .= '        <vFrete>'     . $totais['vFrete']   . '</vFrete>' . "\n";
        $x .= '        <vSeg>0.00</vSeg>' . "\n";
        $x .= '        <vDesc>'      . $totais['vDesc']    . '</vDesc>' . "\n";
        $x .= '        <vII>0.00</vII>' . "\n";
        $x .= '        <vIPI>0.00</vIPI>' . "\n";
        $x .= '        <vIPIDevol>0.00</vIPIDevol>' . "\n";
        $x .= '        <vPIS>'       . $totais['vPIS']     . '</vPIS>' . "\n";
        $x .= '        <vCOFINS>'    . $totais['vCOFINS']  . '</vCOFINS>' . "\n";
        $x .= '        <vOutro>'     . $totais['vOutro']   . '</vOutro>' . "\n";
        $x .= '        <vNF>'        . $totais['vNF']      . '</vNF>' . "\n";
        $x .= '        <vTotTrib>'   . $totais['vTotTrib'] . '</vTotTrib>' . "\n";
        $x .= '      </ICMSTot>' . "\n";
        $x .= '    </total>' . "\n";

        // TRANSP
        $x .= '    <transp>' . "\n";
        $x .= '      <modFrete>' . ($d['modFrete'] ?? '9') . '</modFrete>' . "\n";
        $x .= '    </transp>' . "\n";

        // PAG
        $tPag = $d['tPag'] ?? '01';
        $x .= '    <pag>' . "\n";
        $x .= '      <detPag>' . "\n";
        $x .= '        <tPag>' . $tPag . '</tPag>' . "\n";
        $x .= '        <vPag>' . $totais['vNF'] . '</vPag>' . "\n";
        $x .= '      </detPag>' . "\n";
        $x .= '    </pag>' . "\n";

        if (!empty($d['info_adicional'])) {
            $x .= '    <infAdic>' . "\n";
            $x .= '      <infCpl>' . $this->esc($d['info_adicional']) . '</infCpl>' . "\n";
            $x .= '    </infAdic>' . "\n";
        }

        $x .= '  </infNFe>' . "\n";
        $x .= '</NFe>' . "\n";

        return $x;
    }

    private function calcularTotais(array $itens): array
    {
        $t = ['vProd'=>0,'vFrete'=>0,'vDesc'=>0,'vOutro'=>0,'vBC'=>0,'vICMS'=>0,'vPIS'=>0,'vCOFINS'=>0,'vTotTrib'=>0];
        foreach ($itens as $it) {
            $t['vProd']    += (float)$it['vProd'];
            $t['vFrete']   += (float)($it['vFrete'] ?? 0);
            $t['vDesc']    += (float)($it['vDesc'] ?? 0);
            $t['vOutro']   += (float)($it['vOutro'] ?? 0);
            $t['vBC']      += (float)($it['icms_base'] ?? 0);
            $t['vICMS']    += (float)($it['icms_valor'] ?? 0);
            $t['vPIS']     += (float)($it['pis_valor'] ?? 0);
            $t['vCOFINS']  += (float)($it['cofins_valor'] ?? 0);
            $t['vTotTrib'] += (float)($it['icms_valor'] ?? 0) + (float)($it['pis_valor'] ?? 0) + (float)($it['cofins_valor'] ?? 0);
        }
        $t['vNF'] = $t['vProd'] + $t['vFrete'] + $t['vOutro'] - $t['vDesc'];
        return array_map(fn($v) => number_format($v, 2, '.', ''), $t);
    }

    private function gerarChave(int $cUF, string $aamm, string $cnpj, string $mod, string $serie, string $nNF, string $tpEmis, string $cNF): string
    {
        $c = str_pad($cUF,2,'0',STR_PAD_LEFT).$aamm.str_pad($cnpj,14,'0',STR_PAD_LEFT).str_pad($mod,2,'0',STR_PAD_LEFT).$serie.$nNF.$tpEmis.$cNF;
        $m=[2,3,4,5,6,7,8,9]; $s=0;
        for($i=strlen($c)-1;$i>=0;$i--) $s+=(int)$c[$i]*$m[(strlen($c)-1-$i)%8];
        $r=$s%11; return $c.($r<2?0:11-$r);
    }

    private function esc(?string $s): string
    {
        return htmlspecialchars(mb_substr((string)$s, 0, 120), ENT_XML1, 'UTF-8');
    }
}
