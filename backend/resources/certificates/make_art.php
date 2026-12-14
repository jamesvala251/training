<?php

$out = __DIR__;
$serif = dirname(__DIR__, 2).'/vendor/dompdf/dompdf/lib/fonts/DejaVuSerif-Bold.ttf';
$serifRegular = dirname(__DIR__, 2).'/vendor/dompdf/dompdf/lib/fonts/DejaVuSerif.ttf';
$logoPath = $out.'/logo-mark.png';

function alphaCanvas(int $w, int $h)
{
    $im = imagecreatetruecolor($w, $h);
    imagesavealpha($im, true);
    imagealphablending($im, true);
    $clear = imagecolorallocatealpha($im, 0, 0, 0, 127);
    imagefill($im, 0, 0, $clear);

    return $im;
}

function star($im, float $cx, float $cy, float $outer, float $inner, int $color): void
{
    $pts = [];
    for ($i = 0; $i < 10; $i++) {
        $radius = $i % 2 === 0 ? $outer : $inner;
        $angle = deg2rad(-90 + $i * 36);
        $pts[] = (int) round($cx + cos($angle) * $radius);
        $pts[] = (int) round($cy + sin($angle) * $radius);
    }
    imagefilledpolygon($im, $pts, $color);
}

function arcText($im, string $text, float $cx, float $cy, float $radius, float $start, float $sweep, string $font, int $size, int $color, bool $outward = true): void
{
    $letters = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY);
    $count = count($letters);
    if ($count === 0) {
        return;
    }
    foreach ($letters as $index => $letter) {
        $t = $count === 1 ? 0.5 : $index / ($count - 1);
        $angle = $start + $sweep * $t;
        $rad = deg2rad($angle);
        $x = $cx + cos($rad) * $radius;
        $y = $cy + sin($rad) * $radius;
        $box = imagettfbbox($size, 0, $font, $letter);
        $width = abs($box[2] - $box[0]);
        $rotation = $outward ? $angle + 90 : $angle - 90;
        imagettftext($im, $size, $rotation, (int) round($x - $width / 2), (int) round($y), $color, $font, $letter);
    }
}

function leaf($im, int $x, int $y, float $angle, int $color): void
{
    $size = 18;
    $leaf = imagecreatetruecolor($size, $size);
    imagesavealpha($leaf, true);
    imagefill($leaf, 0, 0, imagecolorallocatealpha($leaf, 0, 0, 0, 127));
    $gold = imagecolorallocate($leaf, 184, 146, 62);
    imagefilledellipse($leaf, 9, 10, 7, 16, $gold);
    $rotated = imagerotate($leaf, $angle, imagecolorallocatealpha($leaf, 0, 0, 0, 127));
    imagesavealpha($rotated, true);
    $rw = imagesx($rotated);
    $rh = imagesy($rotated);
    imagecopy($im, $rotated, $x - (int) ($rw / 2), $y - (int) ($rh / 2), 0, 0, $rw, $rh);
    imagedestroy($leaf);
    imagedestroy($rotated);
}

$w = 2244;
$h = 1588;
$bg = imagecreatetruecolor($w, $h);
$cream = imagecolorallocate($bg, 255, 252, 247);
$gold = imagecolorallocate($bg, 198, 161, 90);
$goldSoft = imagecolorallocatealpha($bg, 198, 168, 110, 100);
$wave = imagecolorallocatealpha($bg, 176, 154, 112, 108);
$burgundy = imagecolorallocate($bg, 122, 24, 40);
$burgundyDeep = imagecolorallocate($bg, 92, 16, 30);
imagefilledrectangle($bg, 0, 0, $w, $h, $cream);

for ($band = 0; $band < 4; $band++) {
    $base = 430 + $band * 70;
    $amp = 18 + $band * 4;
    $prev = null;
    for ($x = 80; $x < $w - 80; $x += 4) {
        $y = (int) ($base + sin($x / 90 + $band) * $amp);
        if ($prev) {
            imageline($bg, $prev[0], $prev[1], $x, $y, $wave);
        }
        $prev = [$x, $y];
    }
}
for ($band = 0; $band < 3; $band++) {
    $base = 1080 + $band * 55;
    $prev = null;
    for ($x = 120; $x < $w - 160; $x += 4) {
        $y = (int) ($base + sin($x / 80 + $band * 1.4) * 16);
        if ($prev) {
            imageline($bg, $prev[0], $prev[1], $x, $y, $goldSoft);
        }
        $prev = [$x, $y];
    }
}

imagefilledpolygon($bg, [0, 0, 620, 0, 0, 460], $burgundy);
imagefilledpolygon($bg, [0, 78, 470, 0, 560, 0, 0, 150], $gold);
imagefilledpolygon($bg, [0, 0, 250, 0, 0, 190], $burgundyDeep);
imagefilledpolygon($bg, [$w, $h, $w - 640, $h, $w, $h - 470], $burgundy);
imagefilledpolygon($bg, [$w, $h - 86, $w - 500, $h, $w - 580, $h, $w, $h - 160], $gold);
imagefilledpolygon($bg, [$w, $h, $w - 260, $h, $w, $h - 200], $burgundyDeep);

imagesetthickness($bg, 6);
imagerectangle($bg, 28, 28, $w - 29, $h - 29, $gold);
imagesetthickness($bg, 2);
imagerectangle($bg, 42, 42, $w - 43, $h - 43, $gold);
imagepng($bg, $out.'/certificate-bg.png');
imagedestroy($bg);

$ow = 1588;
$oh = 2244;
$offer = imagecreatetruecolor($ow, $oh);
$cream = imagecolorallocate($offer, 255, 252, 247);
$gold = imagecolorallocate($offer, 198, 161, 90);
$wave = imagecolorallocatealpha($offer, 176, 154, 112, 108);
$burgundy = imagecolorallocate($offer, 122, 24, 40);
$burgundyDeep = imagecolorallocate($offer, 92, 16, 30);
imagefilledrectangle($offer, 0, 0, $ow, $oh, $cream);
for ($band = 0; $band < 3; $band++) {
    $base = 520 + $band * 70;
    $prev = null;
    for ($x = 90; $x < $ow - 90; $x += 4) {
        $y = (int) ($base + sin($x / 80 + $band) * 16);
        if ($prev) {
            imageline($offer, $prev[0], $prev[1], $x, $y, $wave);
        }
        $prev = [$x, $y];
    }
}
for ($band = 0; $band < 3; $band++) {
    $base = 1680 + $band * 60;
    $prev = null;
    for ($x = 110; $x < $ow - 110; $x += 4) {
        $y = (int) ($base + sin($x / 74 + $band * 1.3) * 14);
        if ($prev) {
            imageline($offer, $prev[0], $prev[1], $x, $y, $wave);
        }
        $prev = [$x, $y];
    }
}
imagefilledpolygon($offer, [0, 0, 520, 0, 0, 400], $burgundy);
imagefilledpolygon($offer, [0, 70, 390, 0, 470, 0, 0, 130], $gold);
imagefilledpolygon($offer, [0, 0, 210, 0, 0, 160], $burgundyDeep);
imagefilledpolygon($offer, [$ow, $oh, $ow - 540, $oh, $ow, $oh - 410], $burgundy);
imagefilledpolygon($offer, [$ow, $oh - 78, $ow - 420, $oh, $ow - 500, $oh, $ow, $oh - 140], $gold);
imagefilledpolygon($offer, [$ow, $oh, $ow - 220, $oh, $ow, $oh - 170], $burgundyDeep);
imagesetthickness($offer, 6);
imagerectangle($offer, 28, 28, $ow - 29, $oh - 29, $gold);
imagesetthickness($offer, 2);
imagerectangle($offer, 42, 42, $ow - 43, $oh - 43, $gold);
imagepng($offer, $out.'/offer-bg.png');
imagedestroy($offer);

$laurel = alphaCanvas(90, 320);
for ($i = 0; $i < 16; $i++) {
    $t = $i / 15;
    $x = (int) (28 + sin($t * 3.2) * 16);
    $y = (int) (16 + $t * 286);
    leaf($laurel, $x, $y, -35 + $t * 18, 0);
    leaf($laurel, $x + 18, $y + 8, 30 - $t * 12, 0);
}
imagepng($laurel, $out.'/laurel.png');
$laurelRight = imagecreatetruecolor(90, 320);
imagesavealpha($laurelRight, true);
imagefill($laurelRight, 0, 0, imagecolorallocatealpha($laurelRight, 0, 0, 0, 127));
imagecopy($laurelRight, $laurel, 0, 0, 0, 0, 90, 320);
imageflip($laurelRight, IMG_FLIP_HORIZONTAL);
imagepng($laurelRight, $out.'/laurel-right.png');
imagedestroy($laurel);
imagedestroy($laurelRight);

$seal = alphaCanvas(420, 420);
$cx = 210;
$cy = 210;
$red = imagecolorallocate($seal, 138, 28, 42);
imagefilledellipse($seal, $cx, $cy, 390, 390, $red);
imagefilledellipse($seal, $cx, $cy, 348, 348, imagecolorallocate($seal, 255, 252, 247));
imagefilledellipse($seal, $cx, $cy, 322, 322, $red);
imagefilledellipse($seal, $cx, $cy, 292, 292, imagecolorallocate($seal, 255, 252, 247));
$centerText = function (string $text, int $size, int $y) use ($seal, $serif, $red, $cx) {
    $box = imagettfbbox($size, 0, $serif, $text);
    $width = $box[2] - $box[0];
    imagettftext($seal, $size, 0, (int) round($cx - $width / 2), $y, $red, $serif, $text);
};
$centerText('TECH INCLUSIVE', 13, 150);
$centerText('INTERNSHIP HUB', 12, 292);
$mark = imagecreatefrompng($logoPath);
$mw = imagesx($mark);
$mh = imagesy($mark);
imagecopyresampled($seal, $mark, $cx - 48, $cy - 46, 0, 0, 96, (int) (96 * $mh / $mw), $mw, $mh);
imagepng($seal, $out.'/seal.png');
imagedestroy($seal);
imagedestroy($mark);

$badge = alphaCanvas(360, 420);
$g1 = imagecolorallocate($badge, 232, 196, 96);
$g2 = imagecolorallocate($badge, 184, 140, 48);
$g3 = imagecolorallocate($badge, 122, 86, 24);
$ribbon = imagecolorallocate($badge, 138, 28, 42);
$ink = imagecolorallocate($badge, 90, 58, 16);
imagefilledellipse($badge, 180, 150, 250, 250, $g2);
imagefilledellipse($badge, 180, 150, 214, 214, $g1);
imagefilledellipse($badge, 180, 150, 168, 168, imagecolorallocate($badge, 255, 248, 230));
imagefilledellipse($badge, 180, 150, 150, 150, $g1);
for ($i = 0; $i < 12; $i++) {
    $angle = deg2rad($i * 30 - 90);
    star($badge, 180 + cos($angle) * 92, 150 + sin($angle) * 92, 8, 3, $g3);
}
imagefilledrectangle($badge, 148, 112, 212, 158, $ink);
imagefilledrectangle($badge, 154, 118, 206, 146, imagecolorallocate($badge, 255, 250, 240));
imageline($badge, 162, 128, 198, 128, $ink);
imageline($badge, 162, 136, 198, 136, $ink);
imagefilledrectangle($badge, 140, 156, 220, 168, $ink);
imagefilledpolygon($badge, [128, 250, 168, 250, 148, 360], $ribbon);
imagefilledpolygon($badge, [232, 250, 192, 250, 212, 360], $ribbon);
imagefilledpolygon($badge, [150, 248, 210, 248, 180, 292], imagecolorallocate($badge, 176, 40, 52));
imagepng($badge, $out.'/badge.png');
imagedestroy($badge);

echo "art ready\n";
