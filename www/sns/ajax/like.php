<?php
/** 좋아요 켜기·끄기 — g5_board_good 에 기록하고 글의 wr_good 을 맞춘다 */
include_once('./_common.php');
bsns_ajax_guard();
try {
    $r = bsns_like_toggle($member['mb_id'], bsns_id(bsns_in('bo_table', 'post')), bsns_int('wr_id', 'post'));
    bsns_json(array('ok' => true) + $r);
} catch (Exception $e) { bsns_fail($e->getMessage()); }
