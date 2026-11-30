<?php
/** 피드 다음 묶음 — 스크립트를 끈 브라우저용 「더 보기」 링크(스크립트가 켜져 있으면 ajax/feed.php 로 이어 붙인다) */
include_once('./_common.php');
$viewer = $is_member ? $member['mb_id'] : '';
$o = array('tab' => bsns_in('tab', 'get', 'latest'), 'ca' => bsns_in('ca', 'get', ''), 'bo' => bsns_id(bsns_in('bo', 'get', '')),
           'author' => bsns_id(bsns_in('author', 'get', '')), 'q' => cut_str(bsns_in('q', 'get', ''), 60, ''), 'tag' => cut_str(bsns_in('tag', 'get', ''), 50, ''),
           'offset' => max(0, bsns_int('offset', 'get', 0)));
if (!in_array($o['tab'], array('recommended', 'popular', 'latest', 'following'), true)) $o['tab'] = 'latest';
$per = max(4, (int) bsns_cfg('feed_page_rows', '8'));
$rows = bsns_feed_query($o + array('viewer' => $viewer, 'limit' => $per + 1));
$cards = bsns_prepare_cards(array_slice($rows, 0, $per), $viewer);
$q = array_filter($o, 'strlen');
$q['offset'] = $o['offset'] + $per;
$next = count($rows) > $per ? BSNS_URL . '/ajax/feed.php?' . http_build_query($q) : '';
$g5['title'] = '피드';
include_once(G5_THEME_PATH . '/head.php');
echo '<div class="feed-heading"><h1>피드</h1></div>';
bsns_render('feedlist', array('cards' => $cards, 'next' => $next));
include_once(G5_THEME_PATH . '/tail.php');
