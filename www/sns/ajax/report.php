<?php
/** 신고 접수(글·댓글) */
include_once('./_common.php');
bsns_ajax_guard();
try {
    $r = bsns_report($member['mb_id'], bsns_id(bsns_in('bo_table', 'post')), bsns_int('wr_id', 'post'), bsns_in('reason', 'post'), bsns_in('memo', 'post'));
    bsns_json(array('ok' => true) + $r);
} catch (Exception $e) { bsns_fail($e->getMessage()); }
