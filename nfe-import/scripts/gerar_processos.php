<?php
require_once __DIR__ . '/../src/NfeBuilder.php';

$saidaDir = realpath(__DIR__ . '/../../documentos') . '/saida';
if (!is_dir($saidaDir)) mkdir($saidaDir, 0755, true);

$processos = [
    [
        'arquivo' => 'NFe_DI_26-0690104-4_PREMIERE.xml',
        'emit' => [
            'emit_cnpj' => '03355770000145',
            'emit_ie' => '142139781119',
            'emit_nome' => 'PREMIERE SOLUTIONS EQUIPAMENTOS MECANICOS LTDA',
            'emit_fantasia' => 'PREMIERE SOLUTIONS',
            'emit_crt' => '3',
            'emit_fone' => '1122721966',
            'emit_logradouro' => 'RUA ARROIO HONDO',
            'emit_numero' => '28',
            'emit_complemento' => '',
            'emit_bairro' => 'IPIRANGA',
            'emit_municipio' => 'SAO PAULO',
            'emit_uf' => 'SP',
            'emit_cep' => '04218020',
            'emit_cmun' => '3550308',
        ],
        'serie' => '1',
        'numero_nf' => '1',
        'info_adicional' => 'REF. PI0093. FATURA 50424. CONHECIMENTO 00167628643.',
        'di' => [
            'tipo' => 'DI',
            'numero' => '26/0690104-4',
            'dataRegistro' => '2026-06-02',
            'dataDesembaraco' => '2026-06-02',
            'localDesembaraco' => 'CONCESSIONARIA DO AEROPORTO INTERNACIONAL DE GUARULHOS S/A',
            'ufDesembaraco' => 'SP',
            'viaTransporte' => '4',
            'vAfrmm' => '0.00',
            'tpIntermedio' => '1',
            'cnpjAdquirente' => '',
            'ufTerceiro' => '',
        ],
        'adicoes' => [
            adicao('1', '40169300', 'JUNTAS E GAXETAS P/ COMPRESSOR QUINCY (7 PECAS)', 7, 2562.80, 410.04, 16.00, 154.58, 5.20, 53.81, 2.10, 247.30, 9.65, 4194.93, 755.48, 298.45, 'EXP001', 'BEST BUY SOLUTIONS INC', 'FAB001'),
            adicao('2', '84149034', 'VALVULAS P/ COMPRESSOR QUINCY (9 PECAS)', 9, 929.25, 117.07, 12.60, 34.00, 3.25, 19.51, 2.10, 95.24, 10.25, 1521.47, 273.88, 108.21, 'EXP001', 'BEST BUY SOLUTIONS INC', 'FAB001'),
            adicao('3', '84149039', 'PECAS P/ COMPRESSOR QUINCY - OUTRAS (55 PECAS)', 55, 5378.28, 677.63, 12.60, 0.00, 0.00, 167.79, 3.12, 805.09, 14.97, 8803.75, 1584.26, 626.38, 'EXP001', 'BEST BUY SOLUTIONS INC', 'FAB001'),
            adicao('4', '84212300', 'FILTROS DE OLEO P/ COMPRESSOR QUINCY (5 PECAS)', 5, 408.69, 65.38, 16.00, 24.65, 5.20, 12.75, 3.12, 61.17, 14.97, 669.12, 120.42, 47.58, 'EXP001', 'BEST BUY SOLUTIONS INC', 'FAB001'),
            adicao('5', '84219910', 'FILTRO DE AR P/ COMPRESSOR QUINCY (8 PECAS)', 8, 1526.79, 192.36, 12.60, 89.39, 5.20, 32.06, 2.10, 156.49, 10.25, 2500.00, 450.57, 176.96, 'EXP001', 'BEST BUY SOLUTIONS INC', 'FAB001'),
        ],
    ],
    [
        'arquivo' => 'NFe_DUIMP_26BR0000716877-3_PPC.xml',
        'emit' => [
            'emit_cnpj' => '33852322000118',
            'emit_ie' => '519067860111',
            'emit_nome' => 'PPC SANTANA EQUIPAMENTOS ELETRICOS LTDA.',
            'emit_fantasia' => 'PPC SANTANA',
            'emit_crt' => '3',
            'emit_fone' => '1938939200',
            'emit_logradouro' => 'RUA ANTONIO PEDRO',
            'emit_numero' => '645',
            'emit_complemento' => '',
            'emit_bairro' => 'PEDREIRA',
            'emit_municipio' => 'PEDREIRA',
            'emit_uf' => 'SP',
            'emit_cep' => '13920047',
            'emit_cmun' => '3537107',
        ],
        'serie' => '1',
        'numero_nf' => '1',
        'info_adicional' => 'REF. PI-016/26. FATURA 2CR 10/22. RUC 6BRIMP01831941200010026051144839.',
        'di' => [
            'tipo' => 'DUIMP',
            'numero' => '26BR0000716877-3',
            'dataRegistro' => '2026-06-03',
            'dataDesembaraco' => '2026-06-03',
            'localDesembaraco' => 'AEROPORTO INTERNACIONAL DE VIRACOPOS',
            'ufDesembaraco' => 'SP',
            'viaTransporte' => '4',
            'vAfrmm' => '0.00',
            'tpIntermedio' => '1',
            'cnpjAdquirente' => '',
            'ufTerceiro' => '',
        ],
        'adicoes' => [
            adicao('1', '34039900', 'DESMOLDANTE FLUOROQUIMICO TRASYS 818 (2 UN / 37,85 KG)', 2, 5393.70, 679.61, 12.60, 592.15, 10.97, 113.27, 2.10, 520.49, 9.65, 9089.57, 1636.12, 1782.18, 'OPE11', 'STONER INC', 'OPE11'),
        ],
    ],
];

$builder = new NfeBuilder();

foreach ($processos as $p) {
    $dados = array_merge($p['emit'], [
        'serie' => $p['serie'],
        'numero_nf' => $p['numero_nf'],
        'tpAmb' => '2',
        'info_adicional' => $p['info_adicional'],
        'di' => $p['di'],
        'adicoes' => $p['adicoes'],
    ]);

    $xml = $builder->build($dados);
    $path = $saidaDir . '/' . $p['arquivo'];
    file_put_contents($path, $xml);
    echo "Gerado: {$path}\n";
}

function adicao(
    string $n, string $ncm, string $desc, float $qtd, float $vTotal,
    float $iiVal, float $iiAliq, float $ipiVal, float $ipiAliq,
    float $pisVal, float $pisAliq, float $cofVal, float $cofAliq,
    float $icmsBase, float $icmsVal, float $frete,
    string $cExp, string $nomeExp, string $cFab
): array {
    $iiBase = $iiAliq > 0 ? round($iiVal / ($iiAliq / 100), 2) : $vTotal;
    $ipiBase = $ipiAliq > 0 ? round($ipiVal / ($ipiAliq / 100), 2) : $iiBase + $iiVal;
    $pisBase = $vTotal;
    $icmsAliq = $icmsBase > 0 ? round($icmsVal / $icmsBase * 100, 2) : 18.00;

    return [
        'nAdicao' => $n, 'nSeqAdic' => '1',
        'ncm' => $ncm, 'descricao' => $desc,
        'quantidade' => number_format($qtd, 4, '.', ''),
        'unidade' => 'UN',
        'vTotal' => number_format($vTotal, 2, '.', ''),
        'cExportador' => $cExp, 'nomeExportador' => $nomeExp, 'cFabricante' => $cFab,
        'vDescDI' => '0.00', 'nDraw' => '', 'cfop' => '3101', 'orig' => '2',
        'ii_base' => number_format($iiBase, 2, '.', ''),
        'ii_aliq' => number_format($iiAliq, 2, '.', ''),
        'ii_valor' => number_format($iiVal, 2, '.', ''),
        'ipi_base' => number_format($ipiBase, 2, '.', ''),
        'ipi_aliq' => number_format($ipiAliq, 2, '.', ''),
        'ipi_valor' => number_format($ipiVal, 2, '.', ''),
        'ipi_cst' => $ipiVal > 0 ? '50' : '53', 'ipi_cenq' => '999',
        'pis_base' => number_format($pisBase, 2, '.', ''),
        'pis_aliq' => number_format($pisAliq, 2, '.', ''),
        'pis_valor' => number_format($pisVal, 2, '.', ''),
        'pis_cst' => '01',
        'cofins_base' => number_format($pisBase, 2, '.', ''),
        'cofins_aliq' => number_format($cofAliq, 2, '.', ''),
        'cofins_valor' => number_format($cofVal, 2, '.', ''),
        'cofins_cst' => '01',
        'icms_base' => number_format($icmsBase, 2, '.', ''),
        'icms_aliq' => number_format($icmsAliq, 2, '.', ''),
        'icms_valor' => number_format($icmsVal, 2, '.', ''),
        'icms_cst' => '00',
        'vIOF' => '0.00', 'vDespAdu' => '0.00',
        'vFrete' => number_format($frete, 2, '.', ''),
        'vSeg' => '0.00', 'vOutro' => '0.00',
    ];
}
