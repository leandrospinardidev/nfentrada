<?php

class NfeBuilder
{
    private array $ufs = [
        'AC'=>12,'AL'=>27,'AP'=>16,'AM'=>13,'BA'=>29,'CE'=>23,'DF'=>53,'ES'=>32,
        'GO'=>52,'MA'=>21,'MT'=>51,'MS'=>50,'MG'=>31,'PA'=>15,'PB'=>25,'PR'=>41,
        'PE'=>26,'PI'=>22,'RJ'=>33,'RN'=>24,'RS'=>43,'RO'=>11,'RR'=>14,'SC'=>42,
        'SP'=>35,'SE'=>28,'TO'=>17,
    ];

    private array $cfopDescricoes = [
        '3101' => 'COMPRA PARA INDUSTRIALIZACAO',
        '3102' => 'COMPRA PARA COMERCIALIZACAO',
        '3126' => 'COMPRA PARA UTILIZACAO NA PRESTACAO DE SERVICO',
        '3127' => 'COMPRA PARA INDUSTRIALIZACAO SOB REGIME DE DRAWBACK',
        '3201' => 'DEVOLUCAO DE VENDA DE PRODUCAO DO ESTABELECIMENTO',
        '3202' => 'DEVOLUCAO DE VENDA DE MERCADORIA ADQUIRIDA OU RECEBIDA DE TERCEIROS',
        '3211' => 'DEVOLUCAO DE VENDA DE PRODUCAO DO ESTABELECIMENTO SOB REGIME DRAWBACK',
        '3301' => 'COMPRA DE ATIVO IMOBILIZADO',
        '3352' => 'AQUISICAO DE SERVICOS DE TRANSPORTE',
        '3353' => 'AQUISICAO DE SERVICO DE COMUNICACAO',
        '3401' => 'COMPRAS PARA USO OU CONSUMO',
        '3503' => 'DEVOLUCAO DE VENDA DE ENERGIA ELETRICA',
        '3551' => 'COMPRA DE BEM PARA ATIVO IMOBILIZADO',
        '3556' => 'COMPRA DE MATERIAL PARA USO OU CONSUMO',
        '3651' => 'COMPRA DE COMBUSTIVEIS E LUBRIFICANTES',
        '3930' => 'LANCAMENTO EFETUADO A TITULO DE ENTRADA DE BEM SOB AMPARO DE REGIME ADUANEIRO ESPECIAL',
    ];

    public function build(array $d): string
    {
        $cUF  = $this->ufs[strtoupper($d['emit_uf'])] ?? 35;
        $aamm = date('ym');
        $cnpj = preg_replace('/\D/', '', $d['emit_cnpj']);
        $mod  = '55';
        $serie= str_pad((int)$d['serie'], 3, '0', STR_PAD_LEFT);
        $nNF  = str_pad((int)$d['numero_nf'], 9, '0', STR_PAD_LEFT);
        $cNF  = str_pad(rand(10000000, 99999999), 8, '0', STR_PAD_LEFT);
        $tpEmis = '1';

        $chave = $this->gerarChave($cUF, $aamm, $cnpj, $mod, $serie, $nNF, $tpEmis, $cNF);
        $cDV   = substr($chave, -1);
        $chaveCompleta = $chave;

        $dhEmi = date('Y-m-d\TH:i:sP');
        $natOp = 'ENTRADA DE IMPORTACAO';

        // Calcula totais
        $totais = $this->calcularTotais($d['adicoes'], $d['di']);

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<NFe xmlns="http://www.portalfiscal.inf.br/nfe">' . "\n";
        $xml .= '  <infNFe Id="NFe' . $chaveCompleta . '" versao="4.00">' . "\n";

        // IDE
        $xml .= '    <ide>' . "\n";
        $xml .= '      <cUF>' . $cUF . '</cUF>' . "\n";
        $xml .= '      <cNF>' . $cNF . '</cNF>' . "\n";
        $xml .= '      <natOp>' . $natOp . '</natOp>' . "\n";
        $xml .= '      <mod>55</mod>' . "\n";
        $xml .= '      <serie>' . (int)$d['serie'] . '</serie>' . "\n";
        $xml .= '      <nNF>' . (int)$d['numero_nf'] . '</nNF>' . "\n";
        $xml .= '      <dhEmi>' . $dhEmi . '</dhEmi>' . "\n";
        $xml .= '      <tpNF>0</tpNF>' . "\n"; // 0 = entrada
        $xml .= '      <idDest>1</idDest>' . "\n"; // 1 = operação interna
        $xml .= '      <cMunFG>' . $d['emit_cmun'] . '</cMunFG>' . "\n";
        $xml .= '      <tpImp>1</tpImp>' . "\n";
        $xml .= '      <tpEmis>1</tpEmis>' . "\n";
        $xml .= '      <cDV>' . $cDV . '</cDV>' . "\n";
        $xml .= '      <tpAmb>' . $d['tpAmb'] . '</tpAmb>' . "\n";
        $xml .= '      <finNFe>1</finNFe>' . "\n";
        $xml .= '      <indFinal>1</indFinal>' . "\n";
        $xml .= '      <indPres>0</indPres>' . "\n";
        $xml .= '      <procEmi>0</procEmi>' . "\n";
        $xml .= '      <verProc>1.0</verProc>' . "\n";
        $xml .= '    </ide>' . "\n";

        // EMIT
        $xml .= '    <emit>' . "\n";
        $xml .= '      <CNPJ>' . $cnpj . '</CNPJ>' . "\n";
        $xml .= '      <xNome>' . $this->esc($d['emit_nome']) . '</xNome>' . "\n";
        if (!empty($d['emit_fantasia'])) {
            $xml .= '      <xFant>' . $this->esc($d['emit_fantasia']) . '</xFant>' . "\n";
        }
        $xml .= '      <enderEmit>' . "\n";
        $xml .= '        <xLgr>' . $this->esc($d['emit_logradouro']) . '</xLgr>' . "\n";
        $xml .= '        <nro>' . $this->esc($d['emit_numero']) . '</nro>' . "\n";
        if (!empty($d['emit_complemento'])) {
            $xml .= '        <xCpl>' . $this->esc($d['emit_complemento']) . '</xCpl>' . "\n";
        }
        $xml .= '        <xBairro>' . $this->esc($d['emit_bairro']) . '</xBairro>' . "\n";
        $xml .= '        <cMun>' . $d['emit_cmun'] . '</cMun>' . "\n";
        $xml .= '        <xMun>' . $this->esc($d['emit_municipio']) . '</xMun>' . "\n";
        $xml .= '        <UF>' . strtoupper($d['emit_uf']) . '</UF>' . "\n";
        $xml .= '        <CEP>' . preg_replace('/\D/', '', $d['emit_cep']) . '</CEP>' . "\n";
        $xml .= '        <cPais>1058</cPais>' . "\n";
        $xml .= '        <xPais>BRASIL</xPais>' . "\n";
        if (!empty($d['emit_fone'])) {
            $xml .= '        <fone>' . preg_replace('/\D/', '', $d['emit_fone']) . '</fone>' . "\n";
        }
        $xml .= '      </enderEmit>' . "\n";
        $xml .= '      <IE>' . preg_replace('/\D/', '', $d['emit_ie']) . '</IE>' . "\n";
        $xml .= '      <CRT>' . $d['emit_crt'] . '</CRT>' . "\n";
        $xml .= '    </emit>' . "\n";

        // DEST (mesmo que emit para NF-e de entrada própria)
        $xml .= '    <dest>' . "\n";
        $xml .= '      <CNPJ>' . $cnpj . '</CNPJ>' . "\n";
        $xml .= '      <xNome>' . $this->esc($d['emit_nome']) . '</xNome>' . "\n";
        $xml .= '      <enderDest>' . "\n";
        $xml .= '        <xLgr>' . $this->esc($d['emit_logradouro']) . '</xLgr>' . "\n";
        $xml .= '        <nro>' . $this->esc($d['emit_numero']) . '</nro>' . "\n";
        $xml .= '        <xBairro>' . $this->esc($d['emit_bairro']) . '</xBairro>' . "\n";
        $xml .= '        <cMun>' . $d['emit_cmun'] . '</cMun>' . "\n";
        $xml .= '        <xMun>' . $this->esc($d['emit_municipio']) . '</xMun>' . "\n";
        $xml .= '        <UF>' . strtoupper($d['emit_uf']) . '</UF>' . "\n";
        $xml .= '        <CEP>' . preg_replace('/\D/', '', $d['emit_cep']) . '</CEP>' . "\n";
        $xml .= '        <cPais>1058</cPais>' . "\n";
        $xml .= '        <xPais>BRASIL</xPais>' . "\n";
        $xml .= '      </enderDest>' . "\n";
        $xml .= '      <indIEDest>1</indIEDest>' . "\n";
        $xml .= '      <IE>' . preg_replace('/\D/', '', $d['emit_ie']) . '</IE>' . "\n";
        $xml .= '    </dest>' . "\n";

        // ITENS (adições)
        $di = $d['di'];
        foreach ($d['adicoes'] as $i => $ad) {
            $nItem = $i + 1;
            $vUnCom = $ad['quantidade'] > 0 ? number_format((float)$ad['vTotal'] / (float)$ad['quantidade'], 4, '.', '') : '0.0000';
            $cfop   = $ad['cfop'] ?? '3101';

            $xml .= '    <det nItem="' . $nItem . '">' . "\n";
            $xml .= '      <prod>' . "\n";
            $xml .= '        <cProd>' . str_pad($nItem, 4, '0', STR_PAD_LEFT) . '</cProd>' . "\n";
            $xml .= '        <cEAN>SEM GTIN</cEAN>' . "\n";
            $xml .= '        <xProd>' . $this->esc($ad['descricao']) . '</xProd>' . "\n";
            $xml .= '        <NCM>' . preg_replace('/\D/', '', $ad['ncm']) . '</NCM>' . "\n";
            $xml .= '        <CFOP>' . $cfop . '</CFOP>' . "\n";
            $xml .= '        <uCom>' . $this->esc($ad['unidade']) . '</uCom>' . "\n";
            $xml .= '        <qCom>' . number_format((float)$ad['quantidade'], 4, '.', '') . '</qCom>' . "\n";
            $xml .= '        <vUnCom>' . $vUnCom . '</vUnCom>' . "\n";
            $xml .= '        <vProd>' . $ad['vTotal'] . '</vProd>' . "\n";
            $xml .= '        <cEANTrib>SEM GTIN</cEANTrib>' . "\n";
            $xml .= '        <uTrib>' . $this->esc($ad['unidade']) . '</uTrib>' . "\n";
            $xml .= '        <qTrib>' . number_format((float)$ad['quantidade'], 4, '.', '') . '</qTrib>' . "\n";
            $xml .= '        <vUnTrib>' . $vUnCom . '</vUnTrib>' . "\n";
            if ((float)$ad['vFrete'] > 0) {
                $xml .= '        <vFrete>' . $ad['vFrete'] . '</vFrete>' . "\n";
            }
            if ((float)$ad['vSeg'] > 0) {
                $xml .= '        <vSeg>' . $ad['vSeg'] . '</vSeg>' . "\n";
            }
            if ((float)$ad['vOutro'] > 0) {
                $xml .= '        <vOutro>' . $ad['vOutro'] . '</vOutro>' . "\n";
            }
            $xml .= '        <indTot>1</indTot>' . "\n";

            // Tag DI/DUIMP
            $xml .= '        <DI>' . "\n";
            $xml .= '          <nDI>' . $this->esc($di['numero']) . '</nDI>' . "\n";
            $xml .= '          <dDI>' . $di['dataRegistro'] . '</dDI>' . "\n";
            $xml .= '          <xLocDesemb>' . $this->esc(strtoupper($di['localDesembaraco'])) . '</xLocDesemb>' . "\n";
            $xml .= '          <UFDesemb>' . strtoupper($di['ufDesembaraco']) . '</UFDesemb>' . "\n";
            $xml .= '          <dDesemb>' . $di['dataDesembaraco'] . '</dDesemb>' . "\n";
            $xml .= '          <tpViaTransp>' . $di['viaTransporte'] . '</tpViaTransp>' . "\n";
            $xml .= '          <vAFRMM>' . $di['vAfrmm'] . '</vAFRMM>' . "\n";
            $xml .= '          <tpIntermedio>' . $di['tpIntermedio'] . '</tpIntermedio>' . "\n";
            if (!empty($di['cnpjAdquirente']) && in_array($di['tpIntermedio'], ['2', '3'])) {
                $xml .= '          <CNPJ>' . $di['cnpjAdquirente'] . '</CNPJ>' . "\n";
                $xml .= '          <UFTerceiro>' . strtoupper($di['ufTerceiro']) . '</UFTerceiro>' . "\n";
            }
            $xml .= '          <cExportador>' . $this->esc($ad['cExportador']) . '</cExportador>' . "\n";
            $xml .= '          <adi>' . "\n";
            $xml .= '            <nAdicao>' . (int)$ad['nAdicao'] . '</nAdicao>' . "\n";
            $xml .= '            <nSeqAdic>' . (int)$ad['nSeqAdic'] . '</nSeqAdic>' . "\n";
            $xml .= '            <cFabricante>' . $this->esc($ad['cFabricante']) . '</cFabricante>' . "\n";
            $xml .= '            <vDescDI>' . $ad['vDescDI'] . '</vDescDI>' . "\n";
            if (!empty($ad['nDraw'])) {
                $xml .= '            <nDraw>' . $this->esc($ad['nDraw']) . '</nDraw>' . "\n";
            }
            $xml .= '          </adi>' . "\n";
            $xml .= '        </DI>' . "\n";
            $xml .= '      </prod>' . "\n";

            // IMPOSTOS
            $xml .= '      <imposto>' . "\n";
            $vTotTrib = number_format((float)$ad['ii_valor'] + (float)$ad['ipi_valor'] + (float)$ad['pis_valor'] + (float)$ad['cofins_valor'] + (float)$ad['icms_valor'], 2, '.', '');
            $xml .= '        <vTotTrib>' . $vTotTrib . '</vTotTrib>' . "\n";

            // II
            $xml .= '        <II>' . "\n";
            $xml .= '          <vBC>' . $ad['ii_base'] . '</vBC>' . "\n";
            $xml .= '          <vDespAdu>' . $ad['vDespAdu'] . '</vDespAdu>' . "\n";
            $xml .= '          <vII>' . $ad['ii_valor'] . '</vII>' . "\n";
            $xml .= '          <vIOF>' . $ad['vIOF'] . '</vIOF>' . "\n";
            $xml .= '        </II>' . "\n";

            // IPI
            $xml .= '        <IPI>' . "\n";
            $xml .= '          <cEnq>' . $ad['ipi_cenq'] . '</cEnq>' . "\n";
            if ((float)$ad['ipi_valor'] > 0) {
                $xml .= '          <IPITrib>' . "\n";
                $xml .= '            <CST>' . $ad['ipi_cst'] . '</CST>' . "\n";
                $xml .= '            <vBC>' . $ad['ipi_base'] . '</vBC>' . "\n";
                $xml .= '            <pIPI>' . $ad['ipi_aliq'] . '</pIPI>' . "\n";
                $xml .= '            <vIPI>' . $ad['ipi_valor'] . '</vIPI>' . "\n";
                $xml .= '          </IPITrib>' . "\n";
            } else {
                $xml .= '          <IPINT>' . "\n";
                $xml .= '            <CST>53</CST>' . "\n";
                $xml .= '          </IPINT>' . "\n";
            }
            $xml .= '        </IPI>' . "\n";

            // ICMS
            $xml .= '        <ICMS>' . "\n";
            $cst = $ad['icms_cst'] ?? '90';
            if ($cst === '90' || $cst === '60' || $cst === '70') {
                $xml .= '          <ICMS90>' . "\n";
                $xml .= '            <orig>' . $ad['orig'] . '</orig>' . "\n";
                $xml .= '            <CST>90</CST>' . "\n";
                $xml .= '            <modBC>3</modBC>' . "\n";
                $xml .= '            <vBC>' . $ad['icms_base'] . '</vBC>' . "\n";
                $xml .= '            <pICMS>' . $ad['icms_aliq'] . '</pICMS>' . "\n";
                $xml .= '            <vICMS>' . $ad['icms_valor'] . '</vICMS>' . "\n";
                $xml .= '            <modBCST>3</modBCST>' . "\n";
                $xml .= '            <vBCST>0.00</vBCST>' . "\n";
                $xml .= '            <pICMSST>0.00</pICMSST>' . "\n";
                $xml .= '            <vICMSST>0.00</vICMSST>' . "\n";
                $xml .= '          </ICMS90>' . "\n";
            } else {
                // ICMS00 para tributação normal
                $xml .= '          <ICMS00>' . "\n";
                $xml .= '            <orig>' . $ad['orig'] . '</orig>' . "\n";
                $xml .= '            <CST>00</CST>' . "\n";
                $xml .= '            <modBC>3</modBC>' . "\n";
                $xml .= '            <vBC>' . $ad['icms_base'] . '</vBC>' . "\n";
                $xml .= '            <pICMS>' . $ad['icms_aliq'] . '</pICMS>' . "\n";
                $xml .= '            <vICMS>' . $ad['icms_valor'] . '</vICMS>' . "\n";
                $xml .= '          </ICMS00>' . "\n";
            }
            $xml .= '        </ICMS>' . "\n";

            // PIS
            $xml .= '        <PIS>' . "\n";
            if ((float)$ad['pis_valor'] > 0) {
                $xml .= '          <PISAliq>' . "\n";
                $xml .= '            <CST>' . $ad['pis_cst'] . '</CST>' . "\n";
                $xml .= '            <vBC>' . $ad['pis_base'] . '</vBC>' . "\n";
                $xml .= '            <pPIS>' . $ad['pis_aliq'] . '</pPIS>' . "\n";
                $xml .= '            <vPIS>' . $ad['pis_valor'] . '</vPIS>' . "\n";
                $xml .= '          </PISAliq>' . "\n";
            } else {
                $xml .= '          <PISNT>' . "\n";
                $xml .= '            <CST>07</CST>' . "\n";
                $xml .= '          </PISNT>' . "\n";
            }
            $xml .= '        </PIS>' . "\n";

            // COFINS
            $xml .= '        <COFINS>' . "\n";
            if ((float)$ad['cofins_valor'] > 0) {
                $xml .= '          <COFINSAliq>' . "\n";
                $xml .= '            <CST>' . $ad['cofins_cst'] . '</CST>' . "\n";
                $xml .= '            <vBC>' . $ad['cofins_base'] . '</vBC>' . "\n";
                $xml .= '            <pCOFINS>' . $ad['cofins_aliq'] . '</pCOFINS>' . "\n";
                $xml .= '            <vCOFINS>' . $ad['cofins_valor'] . '</vCOFINS>' . "\n";
                $xml .= '          </COFINSAliq>' . "\n";
            } else {
                $xml .= '          <COFINSNT>' . "\n";
                $xml .= '            <CST>07</CST>' . "\n";
                $xml .= '          </COFINSNT>' . "\n";
            }
            $xml .= '        </COFINS>' . "\n";
            $xml .= '      </imposto>' . "\n";

            // Informações adicionais do item
            if (!empty($ad['nomeExportador'])) {
                $xml .= '      <infAdProd>EXPORTADOR: ' . $this->esc($ad['nomeExportador']) . '</infAdProd>' . "\n";
            }
            $xml .= '    </det>' . "\n";
        }

        // TOTAL
        $xml .= '    <total>' . "\n";
        $xml .= '      <ICMSTot>' . "\n";
        $xml .= '        <vBC>' . $totais['vBC'] . '</vBC>' . "\n";
        $xml .= '        <vICMS>' . $totais['vICMS'] . '</vICMS>' . "\n";
        $xml .= '        <vICMSDeson>0.00</vICMSDeson>' . "\n";
        $xml .= '        <vFCP>0.00</vFCP>' . "\n";
        $xml .= '        <vBCST>0.00</vBCST>' . "\n";
        $xml .= '        <vST>0.00</vST>' . "\n";
        $xml .= '        <vFCPST>0.00</vFCPST>' . "\n";
        $xml .= '        <vFCPSTRet>0.00</vFCPSTRet>' . "\n";
        $xml .= '        <vProd>' . $totais['vProd'] . '</vProd>' . "\n";
        $xml .= '        <vFrete>' . $totais['vFrete'] . '</vFrete>' . "\n";
        $xml .= '        <vSeg>' . $totais['vSeg'] . '</vSeg>' . "\n";
        $xml .= '        <vDesc>0.00</vDesc>' . "\n";
        $xml .= '        <vII>' . $totais['vII'] . '</vII>' . "\n";
        $xml .= '        <vIPI>' . $totais['vIPI'] . '</vIPI>' . "\n";
        $xml .= '        <vIPIDevol>0.00</vIPIDevol>' . "\n";
        $xml .= '        <vPIS>' . $totais['vPIS'] . '</vPIS>' . "\n";
        $xml .= '        <vCOFINS>' . $totais['vCOFINS'] . '</vCOFINS>' . "\n";
        $xml .= '        <vOutro>' . $totais['vOutro'] . '</vOutro>' . "\n";
        $xml .= '        <vNF>' . $totais['vNF'] . '</vNF>' . "\n";
        $xml .= '        <vTotTrib>' . $totais['vTotTrib'] . '</vTotTrib>' . "\n";
        $xml .= '      </ICMSTot>' . "\n";
        $xml .= '    </total>' . "\n";

        // TRANSP
        $xml .= '    <transp>' . "\n";
        $xml .= '      <modFrete>9</modFrete>' . "\n";
        $xml .= '    </transp>' . "\n";

        // PAG
        $xml .= '    <pag>' . "\n";
        $xml .= '      <detPag>' . "\n";
        $xml .= '        <tPag>90</tPag>' . "\n";
        $xml .= '        <vPag>0.00</vPag>' . "\n";
        $xml .= '      </detPag>' . "\n";
        $xml .= '    </pag>' . "\n";

        // INFORMACOES ADICIONAIS
        $infCpl = 'NOTA FISCAL DE ENTRADA - IMPORTACAO DIRETA. ';
        $infCpl .= ($di['tipo'] ?? 'DI') . ' Nº ' . $di['numero'] . '. ';
        if (!empty($d['info_adicional'])) {
            $infCpl .= $d['info_adicional'];
        }
        $xml .= '    <infAdic>' . "\n";
        $xml .= '      <infCpl>' . $this->esc($infCpl) . '</infCpl>' . "\n";
        $xml .= '    </infAdic>' . "\n";

        $xml .= '  </infNFe>' . "\n";
        $xml .= '</NFe>' . "\n";

        return $xml;
    }

    private function gerarChave(string $cUF, string $aamm, string $cnpj, string $mod, string $serie, string $nNF, string $tpEmis, string $cNF): string
    {
        $chave = str_pad($cUF, 2, '0', STR_PAD_LEFT)
               . $aamm
               . str_pad($cnpj, 14, '0', STR_PAD_LEFT)
               . str_pad($mod, 2, '0', STR_PAD_LEFT)
               . $serie
               . $nNF
               . $tpEmis
               . $cNF;

        $mult = [2, 3, 4, 5, 6, 7, 8, 9];
        $soma = 0;
        for ($i = strlen($chave) - 1; $i >= 0; $i--) {
            $soma += (int)$chave[$i] * $mult[(strlen($chave) - 1 - $i) % 8];
        }
        $resto = $soma % 11;
        $cDV   = $resto < 2 ? 0 : 11 - $resto;

        return $chave . $cDV;
    }

    private function calcularTotais(array $adicoes, array $di): array
    {
        $t = ['vProd'=>0,'vFrete'=>0,'vSeg'=>0,'vOutro'=>0,'vBC'=>0,'vICMS'=>0,'vII'=>0,'vIPI'=>0,'vPIS'=>0,'vCOFINS'=>0,'vTotTrib'=>0];
        foreach ($adicoes as $ad) {
            $t['vProd']    += (float)$ad['vTotal'];
            $t['vFrete']   += (float)($ad['vFrete'] ?? 0);
            $t['vSeg']     += (float)($ad['vSeg'] ?? 0);
            $t['vOutro']   += (float)($ad['vOutro'] ?? 0);
            $t['vBC']      += (float)($ad['icms_base'] ?? 0);
            $t['vICMS']    += (float)($ad['icms_valor'] ?? 0);
            $t['vII']      += (float)($ad['ii_valor'] ?? 0);
            $t['vIPI']     += (float)($ad['ipi_valor'] ?? 0);
            $t['vPIS']     += (float)($ad['pis_valor'] ?? 0);
            $t['vCOFINS']  += (float)($ad['cofins_valor'] ?? 0);
            $t['vTotTrib'] += (float)($ad['ii_valor'] ?? 0) + (float)($ad['ipi_valor'] ?? 0) + (float)($ad['pis_valor'] ?? 0) + (float)($ad['cofins_valor'] ?? 0) + (float)($ad['icms_valor'] ?? 0);
        }
        $t['vNF'] = $t['vProd'] + $t['vII'] + $t['vIPI'] + $t['vFrete'] + $t['vSeg'] + $t['vOutro'];

        return array_map(fn($v) => number_format($v, 2, '.', ''), $t);
    }

    private function esc(?string $s): string
    {
        if ($s === null) return '';
        return htmlspecialchars(mb_substr($s, 0, 120), ENT_XML1, 'UTF-8');
    }
}
