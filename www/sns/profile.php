<?php
/** 회원 프로필 — 사진·닉네임·소개·피부 타입·팔로워/팔로잉·글(사진 그리드/카드 목록) */
include_once('./_common.php');
$id = bsns_id(bsns_in('id', 'get'));
$person = bsns_member($id);
if (!$person) alert('회원을 찾을 수 없습니다.', G5_URL);
$viewer = $is_member ? $member['mb_id'] : '';
$view = bsns_in('view', 'get', 'grid') === 'list' ? 'list' : 'grid';
$counts = bsns_follow_counts($id);
$post_count = bsns_member_post_count($id);
$per = 12;
$rows = bsns_feed_query(array('tab' => 'latest', 'author' => $id, 'viewer' => $viewer, 'limit' => $per + 1));
$has_more = count($rows) > $per;
$cards = bsns_prepare_cards(array_slice($rows, 0, $per), $viewer, array('comments' => $view === 'list' ? 2 : 0, 'images' => $view === 'list' ? 10 : 1));
$next = $has_more && $view === 'list' ? BSNS_URL . '/ajax/feed.php?' . http_build_query(array('tab' => 'latest', 'author' => $id, 'offset' => $per)) : '';
$g5['title'] = $person['mb_nick'] . '님의 프로필';
$bl_page = ($viewer === $id) ? 'me' : 'profile';
include_once(G5_THEME_PATH . '/head.php');
bsns_render('profile', compact('person', 'counts', 'post_count', 'cards', 'next', 'view', 'viewer', 'has_more'));
include_once(G5_THEME_PATH . '/tail.php');
