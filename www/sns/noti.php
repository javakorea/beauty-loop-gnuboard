<?php
/** 알림 — 댓글·답글·답변·좋아요·팔로우·채택·블라인드. 이 화면을 열면 모두 읽음으로 바뀐다(읽지 않은 것은 강조해서 보여 준 뒤) */
include_once('./_common.php');
if (!$is_member) goto_url(G5_BBS_URL . '/login.php?url=' . urlencode(BSNS_URL . '/noti.php'));
$list = bsns_noti_list($member['mb_id'], 60);
bsns_noti_mark_read($member['mb_id']);
$g5['title'] = '알림';
$bl_page = 'noti';
include_once(G5_THEME_PATH . '/head.php');
bsns_render('noti', compact('list'));
include_once(G5_THEME_PATH . '/tail.php');
