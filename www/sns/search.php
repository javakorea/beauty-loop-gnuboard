<?php
/** 통합 검색 — 게시글 · 회원 · 분류 · #태그 */
include_once('./_common.php');
$q = cut_str(bsns_in('q', 'get'), 60, '');
$viewer = $is_member ? $member['mb_id'] : '';
$tag = '';
if (preg_match('/^#([0-9A-Za-z_\x{AC00}-\x{D7A3}]{1,30})$/u', $q, $m)) $tag = $m[1];
$people = $cats = $cards = array();
$next = '';
if ($q !== '') {
    $word = $tag !== '' ? $tag : $q;
    // 회원(닉네임·소개)
    $like = bsns_esc(str_replace(array('\\', '%', '_'), array('\\\\', '\\%', '\\_'), $word));
    $r = sql_query(" select mb_id from {$g5['member_table']} where (mb_nick like '%$like%' or mb_profile like '%$like%')
                     and mb_leave_date = '' and mb_intercept_date = '' and mb_level < 10 order by mb_today_login desc limit 6 ");
    while ($row = sql_fetch_array($r)) if ($p = bsns_member($row['mb_id'])) $people[] = $p;
    // 분류
    foreach (bsns_categories() as $c) if (mb_stripos($c, $word, 0, 'UTF-8') !== false || mb_stripos($word, $c, 0, 'UTF-8') !== false) $cats[] = $c;
    // 글(#태그는 태그 색인으로, 그 밖은 제목·내용·분류·작성자)
    $per = 8;
    $o = array('tab' => 'latest', 'viewer' => $viewer, 'limit' => $per + 1);
    if ($tag !== '') $o['tag'] = $tag; else $o['q'] = $q;
    $rows = bsns_feed_query($o);
    $cards = bsns_prepare_cards(array_slice($rows, 0, $per), $viewer);
    if (count($rows) > $per) $next = BSNS_URL . '/ajax/feed.php?' . http_build_query(array_merge(array('tab' => 'latest', 'offset' => $per), $tag !== '' ? array('tag' => $tag) : array('q' => $q)));
}
$tags = bsns_trending_tags(30, 16);
$g5['title'] = $q !== '' ? '“' . $q . '” 검색' : '검색';
$bl_page = 'search';
$bl_q = $q;
include_once(G5_THEME_PATH . '/head.php');
bsns_render('search', compact('q', 'tag', 'people', 'cats', 'cards', 'next', 'tags'));
include_once(G5_THEME_PATH . '/tail.php');
