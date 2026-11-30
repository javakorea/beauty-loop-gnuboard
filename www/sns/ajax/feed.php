<?php
/** 피드 다음 묶음(무한 스크롤) — GET, 카드 HTML 과 다음 주소를 JSON 으로 */
include_once('./_common.php');
$viewer = $is_member ? $member['mb_id'] : '';
$o = array(
    'tab'    => bsns_in('tab', 'get', 'latest'),
    'ca'     => bsns_in('ca', 'get', ''),
    'bo'     => bsns_id(bsns_in('bo', 'get', '')),
    'author' => bsns_id(bsns_in('author', 'get', '')),
    'q'      => cut_str(bsns_in('q', 'get', ''), 60, ''),
    'tag'    => cut_str(bsns_in('tag', 'get', ''), 50, ''),
    'offset' => max(0, bsns_int('offset', 'get', 0)),
    'now'    => bsns_in('now', 'get', ''),
);
if (!in_array($o['tab'], array('recommended', 'popular', 'latest', 'following'), true)) $o['tab'] = 'latest';
$mine = bsns_in('mine', 'get', '');
if ($mine === 'saved' || $mine === 'liked') {
    if (!$viewer) bsns_fail('로그인이 필요합니다.', 401);
    $o[$mine === 'saved' ? 'saved_by' : 'liked_by'] = $viewer;
}
$per = max(4, (int) bsns_cfg('feed_page_rows', '8'));
$o['limit'] = $per + 1;
$o['viewer'] = $viewer;
$rows = bsns_feed_query($o);
$has_more = count($rows) > $per;
$cards = bsns_prepare_cards(array_slice($rows, 0, $per), $viewer);
$next = '';
if ($has_more) {
    $q = array_filter(array('tab' => $o['tab'], 'ca' => $o['ca'], 'bo' => $o['bo'], 'author' => $o['author'], 'q' => $o['q'], 'tag' => $o['tag'], 'mine' => $mine, 'now' => $o['now']), 'strlen');
    $q['offset'] = $o['offset'] + $per;
    $next = BSNS_URL . '/ajax/feed.php?' . http_build_query($q);
}
bsns_json(array('ok' => true, 'html' => bsns_cards_html($cards), 'next' => $next, 'count' => count($cards)));
