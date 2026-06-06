<?php
$pageTitle = $pageTitle ?? 'Navagio Comex System';
$extraCss  = $extraCss ?? '';
?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= htmlspecialchars($pageTitle) ?></title>
<link rel="icon" type="image/png" href="assets/img/navagio-logo-navy.png?v=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link href="assets/css/theme-aduaneiro.css?v=7" rel="stylesheet">
<?= $extraCss ?>
