<?php
/** 알림 — GET: 안 읽은 수, POST(read): 읽음 처리 */
include_once('./_common.php');
if (!$is_member) bsns_json(array('ok' => true, 'unread' => 0));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    bsns_ajax_guard();
    bsns_noti_mark_read($member['mb_id'], bsns_int('no_id', 'post'));
}
bsns_json(array('ok' => true, 'unread' => bsns_noti_unread($member['mb_id'])));
