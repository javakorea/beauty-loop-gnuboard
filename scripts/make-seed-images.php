<?php
/**
 * 시드용 사진 만들기 → www/plugin/bsns/seed/img/
 *  - 데모 사진 2장(skincare.jpg · makeup.jpg — 팀모카 포트폴리오 「뷰티루프」 데모용 이미지)을 잘라 8장
 *  - GD 로 그린 제품 일러스트 8장(세럼·크림·선크림·네일·향수·헤어·루틴 단계·클렌징)
 *   php scripts/make-seed-images.php <데모 assets 폴더>
 */
if (PHP_SAPI !== 'cli') exit(1);
$src = rtrim($argv[1] ?? '', '/\\');
$out = __DIR__ . '/../www/plugin/bsns/seed/img';
if (!is_dir($out)) mkdir($out, 0777, true);

function save_jpg($im, $path, $w = null, $h = null) {
    $sw = imagesx($im); $sh = imagesy($im);
    if ($w) { $dst = imagecreatetruecolor($w, $h); imagecopyresampled($dst, $im, 0, 0, 0, 0, $w, $h, $sw, $sh); $im = $dst; }
    imagejpeg($im, $path, 84);
    echo basename($path), ' ', imagesx($im), 'x', imagesy($im), "\n";
}
function crop($im, $x, $y, $w, $h, $ow, $oh) {
    $dst = imagecreatetruecolor($ow, $oh);
    imagecopyresampled($dst, $im, 0, 0, $x, $y, $ow, $oh, $w, $h);
    return $dst;
}

/* 1) 사진 잘라내기 */
if ($src && is_file("$src/skincare.jpg") && is_file("$src/makeup.jpg")) {
    $sk = imagecreatefromjpeg("$src/skincare.jpg");
    $mk = imagecreatefromjpeg("$src/makeup.jpg");
    save_jpg($sk, "$out/photo-skincare.jpg", 1080, 720);
    save_jpg($mk, "$out/photo-makeup.jpg", 1080, 720);
    save_jpg(crop($sk, 1110, 470, 426, 426, 900, 900), "$out/photo-skincare-products.jpg");
    save_jpg(crop($sk, 470, 110, 660, 660, 900, 900), "$out/photo-skincare-face.jpg");
    save_jpg(crop($mk, 160, 80, 660, 660, 900, 900), "$out/photo-tints.jpg");
    save_jpg(crop($mk, 680, 10, 540, 540, 900, 900), "$out/photo-blusher.jpg");
    save_jpg(crop($mk, 1080, 170, 456, 608, 720, 960), "$out/photo-lipstick.jpg");
    save_jpg(crop($mk, 760, 600, 520, 390, 960, 720), "$out/photo-swatch.jpg");
    // 프로필 사진(정사각) 2장
    save_jpg(crop($sk, 560, 200, 460, 460, 240, 240), "$out/avatar-1.jpg");
    save_jpg(crop($mk, 720, 50, 460, 460, 240, 240), "$out/avatar-2.jpg");
    save_jpg(crop($sk, 1180, 520, 330, 330, 900, 900), "$out/banner-skin.jpg");
} else {
    echo "데모 사진 폴더를 찾지 못해 잘라내기는 건너뜀\n";
}

/* 2) 일러스트 — 2배 크기로 그린 뒤 줄여 가장자리를 부드럽게 */
const S = 2;
function hexc($im, $hex, $alpha = 0) {
    $hex = ltrim($hex, '#');
    return imagecolorallocatealpha($im, hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2)), $alpha);
}
function gradient($im, $top, $bottom) {
    $h = imagesy($im); $w = imagesx($im);
    $t = array_map('hexdec', str_split(ltrim($top, '#'), 2));
    $b = array_map('hexdec', str_split(ltrim($bottom, '#'), 2));
    for ($y = 0; $y < $h; $y++) {
        $k = $y / $h;
        $c = imagecolorallocate($im, (int) ($t[0] + ($b[0] - $t[0]) * $k), (int) ($t[1] + ($b[1] - $t[1]) * $k), (int) ($t[2] + ($b[2] - $t[2]) * $k));
        imageline($im, 0, $y, $w, $y, $c);
    }
}
function rrect($im, $x1, $y1, $x2, $y2, $r, $c) {
    $r = min($r, ($x2 - $x1) / 2, ($y2 - $y1) / 2);
    imagefilledrectangle($im, $x1 + $r, $y1, $x2 - $r, $y2, $c);
    imagefilledrectangle($im, $x1, $y1 + $r, $x2, $y2 - $r, $c);
    foreach (array(array($x1 + $r, $y1 + $r), array($x2 - $r, $y1 + $r), array($x1 + $r, $y2 - $r), array($x2 - $r, $y2 - $r)) as $p) imagefilledellipse($im, (int) $p[0], (int) $p[1], (int) ($r * 2), (int) ($r * 2), $c);
}
function shadow($im, $cx, $y, $w) {
    for ($i = 6; $i >= 1; $i--) imagefilledellipse($im, (int) $cx, (int) $y, (int) ($w * (1 + $i * .08)), (int) ($w * .22 * (1 + $i * .05)), hexc($im, '#3a1e2a', 118));
}
function shine($im, $x1, $y1, $x2, $y2) { rrect($im, $x1, $y1, $x2, $y2, ($x2 - $x1) / 2, hexc($im, '#ffffff', 85)); }
function bottle($im, $cx, $base, $w, $h, $body, $cap, $pump = false) {
    shadow($im, $cx, $base, $w);
    rrect($im, $cx - $w / 2, $base - $h, $cx + $w / 2, $base, $w * .18, hexc($im, $body));
    $nw = $w * .36;
    rrect($im, $cx - $nw / 2, $base - $h - $h * .1, $cx + $nw / 2, $base - $h + 6, 6, hexc($im, $cap));
    if ($pump) { rrect($im, $cx - $nw * .25, $base - $h * 1.28, $cx + $nw * .25, $base - $h * 1.08, 4, hexc($im, $cap)); rrect($im, $cx - $nw * .2, $base - $h * 1.3, $cx + $nw * 1.3, $base - $h * 1.24, 6, hexc($im, $cap)); }
    else rrect($im, $cx - $nw * .7, $base - $h * 1.3, $cx + $nw * .7, $base - $h * 1.08, 10, hexc($im, $cap));
    shine($im, $cx - $w * .32, $base - $h * .88, $cx - $w * .2, $base - $h * .18);
    rrect($im, $cx - $w * .3, $base - $h * .55, $cx + $w * .3, $base - $h * .32, 8, hexc($im, '#ffffff', 60));
}
function jar($im, $cx, $base, $w, $h, $body, $lid) {
    shadow($im, $cx, $base, $w);
    rrect($im, $cx - $w / 2, $base - $h, $cx + $w / 2, $base, 22, hexc($im, $body));
    rrect($im, $cx - $w / 2 - 6, $base - $h - $h * .45, $cx + $w / 2 + 6, $base - $h + 10, 22, hexc($im, $lid));
    shine($im, $cx - $w * .4, $base - $h * .8, $cx - $w * .32, $base - $h * .2);
}
function dropper($im, $cx, $base, $w, $h, $glass, $bulb) {
    shadow($im, $cx, $base, $w);
    rrect($im, $cx - $w / 2, $base - $h, $cx + $w / 2, $base, $w * .3, hexc($im, $glass));
    rrect($im, $cx - $w * .2, $base - $h - 26 * S, $cx + $w * .2, $base - $h + 4, 6, hexc($im, '#d9c3a6'));
    rrect($im, $cx - $w * .17, $base - $h - $h * .55, $cx + $w * .17, $base - $h - 20 * S, $w * .17, hexc($im, $bulb));
    shine($im, $cx - $w * .3, $base - $h * .85, $cx - $w * .18, $base - $h * .2);
}
function tube($im, $cx, $base, $w, $h, $body, $cap) {
    shadow($im, $cx, $base, $w * 1.1);
    imagefilledpolygon($im, array((int) ($cx - $w / 2), (int) ($base - $h), (int) ($cx + $w / 2), (int) ($base - $h), (int) ($cx + $w * .36), (int) ($base - 30 * S), (int) ($cx - $w * .36), (int) ($base - 30 * S)), hexc($im, $body));
    rrect($im, $cx - $w * .5, $base - $h - 12, $cx + $w * .5, $base - $h + 12, 6, hexc($im, $body));
    rrect($im, $cx - $w * .3, $base - 34 * S, $cx + $w * .3, $base, 10, hexc($im, $cap));
    rrect($im, $cx - $w * .28, $base - $h * .7, $cx + $w * .28, $base - $h * .45, 6, hexc($im, '#ffffff', 55));
}
function polish($im, $cx, $base, $w, $color) {
    shadow($im, $cx, $base, $w);
    rrect($im, $cx - $w / 2, $base - $w * 1.05, $cx + $w / 2, $base, $w * .22, hexc($im, $color));
    rrect($im, $cx - $w * .22, $base - $w * 2.15, $cx + $w * .22, $base - $w * 1.0, 10, hexc($im, '#2b2228'));
    shine($im, $cx - $w * .36, $base - $w * .9, $cx - $w * .24, $base - $w * .2);
}
function perfume($im, $cx, $base, $w, $glass, $cap) {
    shadow($im, $cx, $base, $w);
    rrect($im, $cx - $w / 2, $base - $w * 1.15, $cx + $w / 2, $base, $w * .2, hexc($im, $glass, 25));
    rrect($im, $cx - $w * .38, $base - $w * .95, $cx + $w * .38, $base - $w * .12, $w * .14, hexc($im, $glass, 0));
    rrect($im, $cx - $w * .12, $base - $w * 1.3, $cx + $w * .12, $base - $w * 1.12, 4, hexc($im, '#c9a86a'));
    imagefilledellipse($im, (int) $cx, (int) ($base - $w * 1.5), (int) ($w * .55), (int) ($w * .55), hexc($im, $cap));
    shine($im, $cx - $w * .3, $base - $w * .9, $cx - $w * .2, $base - $w * .25);
}
function leaf($im, $x, $y, $len, $angle, $color) {
    $pts = array(); $n = 24;
    for ($i = 0; $i <= $n; $i++) { $t = $i / $n; $pts[] = array($t * $len, sin($t * M_PI) * $len * .22); }
    for ($i = $n; $i >= 0; $i--) { $t = $i / $n; $pts[] = array($t * $len, -sin($t * M_PI) * $len * .22); }
    $flat = array(); $a = deg2rad($angle);
    foreach ($pts as $p) { $flat[] = (int) ($x + $p[0] * cos($a) - $p[1] * sin($a)); $flat[] = (int) ($y + $p[0] * sin($a) + $p[1] * cos($a)); }
    imagefilledpolygon($im, $flat, hexc($im, $color, 20));
}
function bubbles($im, $seed, $color) {
    mt_srand($seed);
    for ($i = 0; $i < 9; $i++) { $r = mt_rand(18, 70) * S; imagefilledellipse($im, mt_rand(0, imagesx($im)), mt_rand(0, imagesy($im)), $r, $r, hexc($im, $color, 100)); }
}
function scene($name, $top, $bottom, $draw, $w = 1080, $h = 1080) {
    global $out;
    $im = imagecreatetruecolor($w * S, $h * S);
    imagealphablending($im, true);
    gradient($im, $top, $bottom);
    // 바닥면
    imagefilledrectangle($im, 0, (int) ($h * S * .74), $w * S, $h * S, hexc($im, '#ffffff', 95));
    $draw($im, $w * S, $h * S);
    save_jpg($im, "$out/$name.jpg", $w, $h);
}

scene('art-serum', '#dff3ec', '#bfe3d6', function ($im, $W, $H) {
    bubbles($im, 11, '#ffffff');
    leaf($im, $W * .08, $H * .3, 300 * S, -20, '#7fbf9f'); leaf($im, $W * .1, $H * .34, 240 * S, 15, '#5fa883');
    dropper($im, $W * .38, $H * .78, 170 * S, 300 * S, '#f0c987', '#3b3035');
    dropper($im, $W * .62, $H * .8, 150 * S, 250 * S, '#e9ddc8', '#5c8a74');
});
scene('art-cream', '#fde7dc', '#f6c9b5', function ($im, $W, $H) {
    bubbles($im, 21, '#ffffff');
    jar($im, $W * .35, $H * .8, 300 * S, 130 * S, '#ffffff', '#e8a58a');
    jar($im, $W * .67, $H * .78, 220 * S, 100 * S, '#f9d8c9', '#c97a64');
    imagefilledellipse($im, (int) ($W * .82), (int) ($H * .84), 120 * S, 50 * S, hexc($im, '#ffffff', 10));
});
scene('art-sunscreen', '#dceefc', '#a9d1f1', function ($im, $W, $H) {
    imagefilledellipse($im, (int) ($W * .78), (int) ($H * .2), 220 * S, 220 * S, hexc($im, '#ffe59a', 20));
    tube($im, $W * .36, $H * .8, 170 * S, 420 * S, '#ffffff', '#ffb547');
    tube($im, $W * .6, $H * .82, 140 * S, 330 * S, '#fff3d6', '#3f8fd1');
});
scene('art-nail', '#efe4fb', '#d8c4f2', function ($im, $W, $H) {
    $cols = array('#c2185b', '#f48fb1', '#7e57c2', '#ffccbc', '#b71c1c');
    foreach ($cols as $i => $c) polish($im, $W * (.2 + $i * .15), $H * .8, 110 * S, $c);
});
scene('art-perfume', '#f8efd9', '#ead6a8', function ($im, $W, $H) {
    leaf($im, $W * .78, $H * .25, 280 * S, 140, '#c9a86a');
    perfume($im, $W * .4, $H * .8, 230 * S, '#f6d7e3', '#c9a86a');
    perfume($im, $W * .68, $H * .82, 150 * S, '#e7f0ff', '#8aa3c9');
});
scene('art-hair', '#f3eadf', '#e2cfb8', function ($im, $W, $H) {
    bottle($im, $W * .33, $H * .8, 190 * S, 380 * S, '#5c4033', '#e9d8c3', true);
    dropper($im, $W * .58, $H * .8, 120 * S, 200 * S, '#d4a373', '#4a3b33');
    rrect($im, $W * .7, $H * .5, $W * .92, $H * .56, 14, hexc($im, '#8d6e63'));
    for ($i = 0; $i < 14; $i++) imagefilledrectangle($im, (int) ($W * .71 + $i * 22 * S / 1.6), (int) ($H * .56), (int) ($W * .71 + $i * 22 * S / 1.6 + 8 * S), (int) ($H * .66), hexc($im, '#8d6e63'));
});
scene('art-routine', '#fbe9ef', '#f3cdd9', function ($im, $W, $H) {
    $steps = array(array('#ffffff', '#a32e5a', 260), array('#f8d7e3', '#6e203e', 300), array('#ffe9d6', '#a32e5a', 240), array('#e9f5ff', '#391e40', 340));
    foreach ($steps as $i => $s) bottle($im, $W * (.18 + $i * .21), $H * .8, 120 * S, $s[2] * S, $s[0], $s[1], $i === 1);
}, 1080, 810);
scene('art-cleansing', '#e6f4f8', '#c4e2ec', function ($im, $W, $H) {
    bubbles($im, 33, '#ffffff'); bubbles($im, 34, '#ffffff');
    bottle($im, $W * .38, $H * .8, 210 * S, 360 * S, '#ffffff', '#6aa9c0', true);
    tube($im, $W * .64, $H * .82, 130 * S, 300 * S, '#dff1f7', '#2f6f86');
});
// 배너용 가로 그림
scene('banner-challenge', '#391e40', '#6e203e', function ($im, $W, $H) {
    bubbles($im, 44, '#e0f66a');
    jar($im, $W * .78, $H * .82, 230 * S, 100 * S, '#ffffff', '#e0f66a');
    bottle($im, $W * .6, $H * .82, 120 * S, 230 * S, '#f8d7e3', '#e0f66a');
}, 1200, 500);
echo "끝\n";
