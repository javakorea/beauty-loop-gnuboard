<?php
// 2026-11-30 팀모카(teammoca) 수정 — 반응형 viewport 를 항상 출력, 공유 미리보기(og)·CSRF 토큰 meta·테마 CSS/JS 추가. 원본: 그누보드 5.6.57 theme/basic/head.sub.php (LGPL-2.1, LICENSE.txt)
// 이 파일은 새로운 파일 생성시 반드시 포함되어야 함
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

$g5_debug['php']['begin_time'] = $begin_time = get_microtime();

if (!isset($g5['title'])) {
    $g5['title'] = $config['cf_title'];
    $g5_head_title = $g5['title'];
} else {
    $g5_head_title = implode(' | ', array_filter(array($g5['title'], $config['cf_title'])));
}
$g5['title'] = strip_tags($g5['title']);
$g5_head_title = strip_tags($g5_head_title);

// 현재 접속자: 접속자 수만 집계하며 위치와 주소는 기록하지 않는다. (KVE-2026-3200)
$g5['lo_location'] = '';
$g5['lo_url'] = '';

$bl_desc = function_exists('bsns_cfg') ? bsns_cfg('site_slogan', '루틴과 취향을 나누는 뷰티 커뮤니티') : '';
$bl_og_title = isset($bl_og['title']) ? $bl_og['title'] : $g5_head_title;
$bl_og_desc = isset($bl_og['desc']) ? $bl_og['desc'] : $bl_desc;
$bl_og_image = isset($bl_og['image']) ? $bl_og['image'] : '';
?>
<!doctype html>
<html lang="ko">
<head>
<meta charset="utf-8">
<meta name="viewport" id="meta_viewport" content="width=device-width,initial-scale=1">
<meta name="format-detection" content="telephone=no">
<meta name="theme-color" content="#391e40">
<meta name="description" content="<?php echo bsns_h($bl_og_desc); ?>">
<meta property="og:type" content="website">
<meta property="og:title" content="<?php echo bsns_h($bl_og_title); ?>">
<meta property="og:description" content="<?php echo bsns_h($bl_og_desc); ?>">
<?php if ($bl_og_image) { ?><meta property="og:image" content="<?php echo bsns_h($bl_og_image); ?>"><?php } ?>
<?php if (function_exists('bsns_token')) { ?><meta name="bsns-token" content="<?php echo bsns_token(); ?>"><?php } ?>
<?php if ($config['cf_add_meta']) echo $config['cf_add_meta'] . PHP_EOL; ?>
<title><?php echo $g5_head_title; ?></title>
<link rel="icon" href="<?php echo G5_THEME_IMG_URL; ?>/favicon.svg" type="image/svg+xml">
<?php
// default.css = 그누보드 기본 스킨(회원·검색 등)이 쓰는 공통 클래스, beautyloop.css = 이 테마의 디자인(뒤에 실려 덮는다)
echo '<link rel="stylesheet" href="' . get_versioned_asset_url(G5_THEME_CSS_URL . '/default.css') . '">' . PHP_EOL;
echo '<link rel="stylesheet" href="' . get_versioned_asset_url(G5_THEME_CSS_URL . '/beautyloop.css') . '">' . PHP_EOL;
?>
<script>
// 자바스크립트에서 사용하는 전역변수 선언
var g5_url       = "<?php echo G5_URL ?>";
var g5_bbs_url   = "<?php echo G5_BBS_URL ?>";
var g5_is_member = "<?php echo isset($is_member) ? $is_member : ''; ?>";
var g5_is_admin  = "<?php echo isset($is_admin) ? $is_admin : ''; ?>";
var g5_is_mobile = "<?php echo G5_IS_MOBILE ?>";
var g5_bo_table  = "<?php echo isset($bo_table) ? $bo_table : ''; ?>";
var g5_sca       = "<?php echo isset($sca) ? $sca : ''; ?>";
var g5_editor    = "<?php echo ($config['cf_editor'] && isset($board['bo_use_dhtml_editor']) && $board['bo_use_dhtml_editor']) ? $config['cf_editor'] : ''; ?>";
var g5_cookie_domain = "<?php echo G5_COOKIE_DOMAIN ?>";
var bsns_url     = "<?php echo G5_URL ?>/sns";
</script>
<?php
add_javascript('<script src="' . G5_JS_URL . '/jquery-1.12.4.min.js"></script>', 0);
add_javascript('<script src="' . G5_JS_URL . '/jquery-migrate-1.4.1.min.js"></script>', 0);
add_javascript('<script src="' . G5_JS_URL . '/common.js"></script>', 0);
add_javascript('<script src="' . G5_JS_URL . '/wrest.js"></script>', 0);
add_javascript('<script src="' . G5_JS_URL . '/placeholders.min.js"></script>', 0);
add_javascript('<script src="' . get_versioned_asset_url(G5_THEME_JS_URL . '/beautyloop.js') . '" defer></script>', 10);
add_stylesheet('<link rel="stylesheet" href="' . G5_JS_URL . '/font-awesome/css/font-awesome.min.css">', 0);
if (!defined('G5_IS_ADMIN')) echo $config['cf_add_script'];
?>
</head>
<body class="bl<?php echo isset($bl_body_class) ? ' ' . bsns_h($bl_body_class) : ''; ?>"<?php echo isset($g5['body_script']) ? $g5['body_script'] : ''; ?>>
