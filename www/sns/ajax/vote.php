<?php
/** 글 속 투표 — 한 사람 한 표(마감 전까지 변경 가능). 결과 HTML 을 다시 그려 준다 */
include_once('./_common.php');
bsns_ajax_guard();
try {
    $poll = bsns_poll_vote(bsns_int('po_id', 'post'), $member['mb_id'], bsns_int('op_no', 'post'));
    bsns_json(array('ok' => true, 'html' => bsns_render_html('poll', array('poll' => $poll)), 'total' => $poll['total']));
} catch (Exception $e) { bsns_fail($e->getMessage()); }
