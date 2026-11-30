<?php
/** 팔로워·팔로잉 목록 */
include_once('./_common.php');
$id = bsns_id(bsns_in('id', 'get'));
$person = bsns_member($id);
if (!$person) alert('회원을 찾을 수 없습니다.', G5_URL);
$type = bsns_in('type', 'get') === 'following' ? 'following' : 'followers';
$people = bsns_follow_list($id, $type, 200);
$counts = bsns_follow_counts($id);
$g5['title'] = $person['mb_nick'] . ' · ' . ($type === 'followers' ? '팔로워' : '팔로잉');
$bl_page = 'profile';
include_once(G5_THEME_PATH . '/head.php');
bsns_render('follows', compact('person', 'type', 'people', 'counts'));
include_once(G5_THEME_PATH . '/tail.php');
