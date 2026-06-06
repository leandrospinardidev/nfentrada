<?php
/**
 * Processa o logo NAVAGIO (texto navy sobre fundo preto) e gera:
 *  - navagio-logo-white.png  (texto branco, fundo transparente) -> navbar escura
 *  - navagio-logo-navy.png   (texto navy,  fundo transparente) -> fundos claros / favicon
 *
 * Estrategia: o fundo e preto (~0). A luminancia de cada pixel vira o alpha,
 * normalizada pelo brilho maximo encontrado, recolorindo o traco.
 */

$src = $argv[1] ?? null;
$outDir = $argv[2] ?? null;
if (!$src || !$outDir) {
    fwrite(STDERR, "uso: php gerar-logo.php <origem.png> <pasta-saida>\n");
    exit(1);
}

$data = @file_get_contents($src);
$img = $data ? @imagecreatefromstring($data) : false;
if (!$img) {
    fwrite(STDERR, "nao foi possivel abrir: $src\n");
    exit(1);
}
$w = imagesx($img);
$h = imagesy($img);

// 1) luminancia + bounding box do conteudo
$lum = [];
$maxLum = 0;
$minX = $w; $minY = $h; $maxX = 0; $maxY = 0;
$threshold = 10; // ignora ruido do fundo
for ($y = 0; $y < $h; $y++) {
    for ($x = 0; $x < $w; $x++) {
        $rgb = imagecolorat($img, $x, $y);
        $r = ($rgb >> 16) & 0xFF;
        $g = ($rgb >> 8) & 0xFF;
        $b = $rgb & 0xFF;
        $l = (int) round(0.299 * $r + 0.587 * $g + 0.114 * $b);
        $lum[$y][$x] = $l;
        if ($l > $maxLum) $maxLum = $l;
        if ($l > $threshold) {
            if ($x < $minX) $minX = $x;
            if ($x > $maxX) $maxX = $x;
            if ($y < $minY) $minY = $y;
            if ($y > $maxY) $maxY = $y;
        }
    }
}
if ($maxLum < 1) $maxLum = 1;

// padding proporcional
$padX = (int) round(($maxX - $minX) * 0.06);
$padY = (int) round(($maxY - $minY) * 0.30);
$minX = max(0, $minX - $padX);
$minY = max(0, $minY - $padY);
$maxX = min($w - 1, $maxX + $padX);
$maxY = min($h - 1, $maxY + $padY);
$cw = $maxX - $minX + 1;
$ch = $maxY - $minY + 1;

function render(array $lum, int $minX, int $minY, int $cw, int $ch, int $maxLum, array $color, string $out): void
{
    $dst = imagecreatetruecolor($cw, $ch);
    imagesavealpha($dst, true);
    imagealphablending($dst, false);
    $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
    imagefilledrectangle($dst, 0, 0, $cw, $ch, $transparent);
    [$cr, $cg, $cb] = $color;
    for ($y = 0; $y < $ch; $y++) {
        for ($x = 0; $x < $cw; $x++) {
            $l = $lum[$minY + $y][$minX + $x] ?? 0;
            // alpha normalizado (0..1), com leve gamma p/ traco mais cheio
            $a = $l / $maxLum;
            if ($a <= 0) continue;
            $a = pow($a, 0.75);
            $alpha = (int) round(127 - $a * 127); // 0 = opaco, 127 = transparente
            if ($alpha > 126) continue;
            $col = imagecolorallocatealpha($dst, $cr, $cg, $cb, $alpha);
            imagesetpixel($dst, $x, $y, $col);
        }
    }
    imagepng($dst, $out);
    imagedestroy($dst);
    echo "gerado: $out ({$cw}x{$ch})\n";
}

if (!is_dir($outDir)) {
    mkdir($outDir, 0777, true);
}

render($lum, $minX, $minY, $cw, $ch, $maxLum, [255, 255, 255], $outDir . '/navagio-logo-white.png');
render($lum, $minX, $minY, $cw, $ch, $maxLum, [0x14, 0x2B, 0x63], $outDir . '/navagio-logo-navy.png');

imagedestroy($img);
echo "ok\n";
