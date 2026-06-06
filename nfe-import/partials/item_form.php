<?php
// Partial: item_form.php
// Expects: $idx (int or '__IDX__'), $ad (array), $cfops (array)
if (!isset($cfops)) {
    $cfops = [
        '3101'=>'3.101 - Compra para industrialização',
        '3102'=>'3.102 - Compra para comercialização',
        '3126'=>'3.126 - Compra para utilização em serviço',
        '3127'=>'3.127 - Drawback',
        '3301'=>'3.301 - Compra de ativo imobilizado',
        '3401'=>'3.401 - Compra para uso ou consumo',
        '3551'=>'3.551 - Bem para ativo imobilizado',
        '3556'=>'3.556 - Material para uso/consumo',
        '3930'=>'3.930 - Regime aduaneiro especial',
    ];
}
$p = "items[{$idx}]"; // prefix para campos
$itemNum = is_numeric($idx) ? (int)$idx + 1 : 1;
?>
<div class="item-card" data-idx="<?= $idx ?>">
  <span class="item-num">Item <?= $itemNum ?></span>
  <button type="button" class="btn btn-sm btn-outline-danger item-remove" onclick="removerItem(this)" title="Remover item">
    <i class="bi bi-trash"></i>
  </button>

  <!-- Linha 1: identificação do produto -->
  <div class="row g-2 mt-2 mb-2">
    <div class="col-md-2">
      <label class="form-label">Nº Adição *</label>
      <input type="number" class="form-control" name="<?= $p ?>[nAdicao]" value="<?= htmlspecialchars($ad['nAdicao'] ?? $itemNum) ?>" required min="1">
    </div>
    <div class="col-md-2">
      <label class="form-label">Seq.</label>
      <input type="number" class="form-control" name="<?= $p ?>[nSeqAdic]" value="<?= htmlspecialchars($ad['nSeqAdic'] ?? '1') ?>" min="1">
    </div>
    <div class="col-md-2">
      <label class="form-label">NCM *</label>
      <input type="text" class="form-control" name="<?= $p ?>[ncm]" value="<?= htmlspecialchars($ad['ncm'] ?? '') ?>" required maxlength="8" placeholder="00000000">
    </div>
    <div class="col-md-3">
      <label class="form-label">CFOP *</label>
      <select class="form-select" name="<?= $p ?>[cfop]">
        <?php foreach ($cfops as $k => $v): ?>
        <option value="<?= $k ?>" <?= ($ad['cfop'] ?? '3101') === $k ? 'selected' : '' ?>><?= $v ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3">
      <label class="form-label">Origem *</label>
      <select class="form-select" name="<?= $p ?>[orig]">
        <option value="2" <?= ($ad['orig'] ?? '2') === '2' ? 'selected' : '' ?>>2 - Estrangeira importação direta</option>
        <option value="3" <?= ($ad['orig'] ?? '2') === '3' ? 'selected' : '' ?>>3 - Estrangeira adquirida mercado interno</option>
        <option value="6" <?= ($ad['orig'] ?? '2') === '6' ? 'selected' : '' ?>>6 - Estrangeira importação direta s/ similar nacional</option>
        <option value="7" <?= ($ad['orig'] ?? '2') === '7' ? 'selected' : '' ?>>7 - Estrangeira adq. merc. interno s/ similar nacional</option>
        <option value="8" <?= ($ad['orig'] ?? '2') === '8' ? 'selected' : '' ?>>8 - Nacional importação &gt; 40% conteúdo estrangeiro</option>
      </select>
    </div>
  </div>

  <!-- Linha 2: descrição e quantidades -->
  <div class="row g-2 mb-2">
    <div class="col-md-6">
      <label class="form-label">Descrição do Produto *</label>
      <input type="text" class="form-control" name="<?= $p ?>[descricao]" value="<?= htmlspecialchars($ad['descricao'] ?? '') ?>" required maxlength="120">
    </div>
    <div class="col-md-2">
      <label class="form-label">Quantidade *</label>
      <input type="text" class="form-control" name="<?= $p ?>[quantidade]" value="<?= htmlspecialchars($ad['quantidade'] ?? '1.0000') ?>" required>
    </div>
    <div class="col-md-2">
      <label class="form-label">Unidade *</label>
      <input type="text" class="form-control" name="<?= $p ?>[unidade]" value="<?= htmlspecialchars($ad['unidade'] ?? 'UN') ?>" required maxlength="6">
    </div>
    <div class="col-md-2">
      <label class="form-label">Valor Total (R$) *</label>
      <input type="text" class="form-control" name="<?= $p ?>[vTotal]" value="<?= htmlspecialchars($ad['vTotal'] ?? '0.00') ?>" required>
    </div>
  </div>

  <!-- Linha 3: exportador -->
  <div class="row g-2 mb-3">
    <div class="col-md-3">
      <label class="form-label">Cód. Exportador *</label>
      <input type="text" class="form-control" name="<?= $p ?>[cExportador]" value="<?= htmlspecialchars($ad['cExportador'] ?? 'EXP001') ?>" required>
    </div>
    <div class="col-md-4">
      <label class="form-label">Nome Exportador</label>
      <input type="text" class="form-control" name="<?= $p ?>[nomeExportador]" value="<?= htmlspecialchars($ad['nomeExportador'] ?? '') ?>">
    </div>
    <div class="col-md-3">
      <label class="form-label">Cód. Fabricante *</label>
      <input type="text" class="form-control" name="<?= $p ?>[cFabricante]" value="<?= htmlspecialchars($ad['cFabricante'] ?? 'FAB001') ?>" required>
    </div>
    <div class="col-md-2">
      <label class="form-label">Nº Draw</label>
      <input type="text" class="form-control" name="<?= $p ?>[nDraw]" value="<?= htmlspecialchars($ad['nDraw'] ?? '') ?>">
    </div>
  </div>

  <!-- Linha 4: despesas -->
  <div class="row g-2 mb-3">
    <div class="col-md-2">
      <label class="form-label">IOF (R$)</label>
      <input type="text" class="form-control" name="<?= $p ?>[vIOF]" value="<?= htmlspecialchars($ad['vIOF'] ?? '0.00') ?>">
    </div>
    <div class="col-md-2">
      <label class="form-label">Desp. Adu. (R$)</label>
      <input type="text" class="form-control" name="<?= $p ?>[vDespAdu]" value="<?= htmlspecialchars($ad['vDespAdu'] ?? '0.00') ?>">
    </div>
    <div class="col-md-2">
      <label class="form-label">Frete (R$)</label>
      <input type="text" class="form-control" name="<?= $p ?>[vFrete]" value="<?= htmlspecialchars($ad['vFrete'] ?? '0.00') ?>">
    </div>
    <div class="col-md-2">
      <label class="form-label">Seguro (R$)</label>
      <input type="text" class="form-control" name="<?= $p ?>[vSeg]" value="<?= htmlspecialchars($ad['vSeg'] ?? '0.00') ?>">
    </div>
    <div class="col-md-2">
      <label class="form-label">Outros (R$)</label>
      <input type="text" class="form-control" name="<?= $p ?>[vOutro]" value="<?= htmlspecialchars($ad['vOutro'] ?? '0.00') ?>">
    </div>
    <div class="col-md-2">
      <label class="form-label">Desc. DI (R$)</label>
      <input type="text" class="form-control" name="<?= $p ?>[vDescDI]" value="<?= htmlspecialchars($ad['vDescDI'] ?? '0.00') ?>">
    </div>
  </div>

  <!-- Tributos -->
  <div class="section-title">Tributos</div>
  <div class="row g-2">
    <!-- Cabeçalho -->
    <div class="col-12">
      <div class="tax-header px-1 mb-1">
        <span class="tax-label">Imposto</span>
        <span class="tax-label">Base Cálculo</span>
        <span class="tax-label">Alíquota %</span>
        <span class="tax-label">Valor</span>
      </div>
    </div>

    <!-- II -->
    <div class="col-12">
      <div class="imposto-grid align-items-center">
        <div class="input-group input-group-sm">
          <span class="input-group-text fw-bold" style="width:80px">II</span>
          <input type="text" class="form-control" name="<?= $p ?>[ii_base]" value="<?= htmlspecialchars($ad['ii_base'] ?? '0.00') ?>" placeholder="Base">
        </div>
        <input type="text" class="form-control form-control-sm" name="<?= $p ?>[ii_aliq]" value="<?= htmlspecialchars($ad['ii_aliq'] ?? '0.00') ?>" placeholder="Alíq %">
        <input type="text" class="form-control form-control-sm" name="<?= $p ?>[ii_valor]" value="<?= htmlspecialchars($ad['ii_valor'] ?? '0.00') ?>" placeholder="Valor">
      </div>
    </div>

    <!-- IPI -->
    <div class="col-12">
      <div class="imposto-grid align-items-center">
        <div class="input-group input-group-sm">
          <span class="input-group-text fw-bold" style="width:80px">IPI</span>
          <input type="text" class="form-control" name="<?= $p ?>[ipi_base]" value="<?= htmlspecialchars($ad['ipi_base'] ?? '0.00') ?>" placeholder="Base">
        </div>
        <input type="text" class="form-control form-control-sm" name="<?= $p ?>[ipi_aliq]" value="<?= htmlspecialchars($ad['ipi_aliq'] ?? '0.00') ?>" placeholder="Alíq %">
        <input type="text" class="form-control form-control-sm" name="<?= $p ?>[ipi_valor]" value="<?= htmlspecialchars($ad['ipi_valor'] ?? '0.00') ?>" placeholder="Valor">
      </div>
    </div>

    <!-- PIS -->
    <div class="col-12">
      <div class="imposto-grid align-items-center">
        <div class="input-group input-group-sm">
          <span class="input-group-text fw-bold" style="width:80px">PIS</span>
          <input type="text" class="form-control" name="<?= $p ?>[pis_base]" value="<?= htmlspecialchars($ad['pis_base'] ?? '0.00') ?>" placeholder="Base">
        </div>
        <input type="text" class="form-control form-control-sm" name="<?= $p ?>[pis_aliq]" value="<?= htmlspecialchars($ad['pis_aliq'] ?? '0.00') ?>" placeholder="Alíq %">
        <input type="text" class="form-control form-control-sm" name="<?= $p ?>[pis_valor]" value="<?= htmlspecialchars($ad['pis_valor'] ?? '0.00') ?>" placeholder="Valor">
      </div>
    </div>

    <!-- COFINS -->
    <div class="col-12">
      <div class="imposto-grid align-items-center">
        <div class="input-group input-group-sm">
          <span class="input-group-text fw-bold" style="width:80px">COFINS</span>
          <input type="text" class="form-control" name="<?= $p ?>[cofins_base]" value="<?= htmlspecialchars($ad['cofins_base'] ?? '0.00') ?>" placeholder="Base">
        </div>
        <input type="text" class="form-control form-control-sm" name="<?= $p ?>[cofins_aliq]" value="<?= htmlspecialchars($ad['cofins_aliq'] ?? '0.00') ?>" placeholder="Alíq %">
        <input type="text" class="form-control form-control-sm" name="<?= $p ?>[cofins_valor]" value="<?= htmlspecialchars($ad['cofins_valor'] ?? '0.00') ?>" placeholder="Valor">
      </div>
    </div>

    <!-- ICMS -->
    <div class="col-12">
      <div class="imposto-grid align-items-center">
        <div class="input-group input-group-sm">
          <span class="input-group-text fw-bold" style="width:80px">ICMS</span>
          <input type="text" class="form-control" name="<?= $p ?>[icms_base]" value="<?= htmlspecialchars($ad['icms_base'] ?? '0.00') ?>" placeholder="Base">
        </div>
        <input type="text" class="form-control form-control-sm" name="<?= $p ?>[icms_aliq]" value="<?= htmlspecialchars($ad['icms_aliq'] ?? '0.00') ?>" placeholder="Alíq %">
        <input type="text" class="form-control form-control-sm" name="<?= $p ?>[icms_valor]" value="<?= htmlspecialchars($ad['icms_valor'] ?? '0.00') ?>" placeholder="Valor">
      </div>
    </div>

    <!-- Hidden fields -->
    <input type="hidden" name="<?= $p ?>[ipi_cst]" value="<?= htmlspecialchars($ad['ipi_cst'] ?? '49') ?>">
    <input type="hidden" name="<?= $p ?>[ipi_cenq]" value="<?= htmlspecialchars($ad['ipi_cenq'] ?? '999') ?>">
    <input type="hidden" name="<?= $p ?>[pis_cst]" value="<?= htmlspecialchars($ad['pis_cst'] ?? '07') ?>">
    <input type="hidden" name="<?= $p ?>[cofins_cst]" value="<?= htmlspecialchars($ad['cofins_cst'] ?? '07') ?>">
    <input type="hidden" name="<?= $p ?>[icms_cst]" value="<?= htmlspecialchars($ad['icms_cst'] ?? '90') ?>">
  </div>
</div>
