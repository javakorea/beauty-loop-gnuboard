<?php
/** 둘러보기 — 게시판 바로가기 · 분류 · 인기 태그 · 사진 모아 보기(인기순) */
include_once('./_common.php');
$viewer = $is_member ? $member['mb_id'] : '';
$ca = bsns_in('ca', 'get', '');
if ($ca !== '' && !in_array($ca, bsns_categories(), true)) $ca = '';
$rows = bsns_feed_query(array('tab' => 'popular', 'ca' => $ca, 'viewer' => $viewer, 'limit' => 30));
$cards = bsns_prepare_cards($rows, $viewer, array('comments' => 0, 'images' => 1));
$tags = bsns_trending_tags(30, 16);
$g5['title'] = '둘러보기';
$bl_page = 'discover';
include_once(G5_THEME_PATH . '/head.php');
bsns_render('discover', compact('ca', 'cards', 'tags'));
include_once(G5_THEME_PATH . '/tail.php');
