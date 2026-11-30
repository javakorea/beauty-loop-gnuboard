<?php
/** 답변 채택 — 질문 작성자만, 한 번만. 채택된 답변 작성자에게 포인트와 알림 */
include_once('./_common.php');
bsns_ajax_guard();
try {
    $r = bsns_accept($member['mb_id'], bsns_id(bsns_in('bo_table', 'post')), bsns_int('wr_id', 'post'), bsns_int('co_id', 'post'));
    bsns_json(array('ok' => true) + $r);
} catch (Exception $e) { bsns_fail($e->getMessage()); }
