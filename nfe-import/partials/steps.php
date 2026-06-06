<?php
/** @var int $currentStep 1|2|3 */
$currentStep = $currentStep ?? 1;
$steps = [
  1 => ['icon' => 'bi-building', 'label' => 'Dados da Empresa'],
  2 => ['icon' => 'bi-box-seam', 'label' => 'Revisar Itens'],
  3 => ['icon' => 'bi-file-earmark-code', 'label' => 'Baixar Arquivos'],
];
?>
<div class="steps-track mb-4" data-step="<?= (int)$currentStep ?>" aria-label="Progresso da emissão">
  <?php foreach ($steps as $num => $step): ?>
    <?php if ($num > 1): ?>
      <i class="bi bi-chevron-right step-chevron"></i>
    <?php endif; ?>
    <?php
      $cls = 'step-item';
      if ($num === $currentStep) $cls .= ' active';
      elseif ($num < $currentStep) $cls .= ' done';
      $badgeCls = 'step-badge';
      if ($num > $currentStep) $badgeCls .= ' step-inactive';
    ?>
    <span class="<?= $cls ?>" aria-current="<?= $num === $currentStep ? 'step' : 'false' ?>">
      <span class="<?= $badgeCls ?>"><i class="bi <?= $step['icon'] ?>" aria-hidden="true"></i></span>
      <?php if ($num === $currentStep): ?>
        <strong><?= $step['label'] ?></strong>
      <?php else: ?>
        <span class="text-muted"><?= $step['label'] ?></span>
      <?php endif; ?>
    </span>
  <?php endforeach; ?>
</div>
