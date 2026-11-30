<?php
/** 저장(북마크) 켜기·끄기 — 그누보드 스크랩(g5_scrap)을 쓴다 */
include_once('./_common.php');
bsns_ajax_guard();
try {
    $r = bsns_save_toggle($member['mb_id'], bsns_id(bsns_in('bo_table', 'post')), bsns_int('wr_id', 'post'));
    bsns_json(array('ok' => true) + $r);
} catch (Exception $e) { bsns_fail($e->getMessage()); }
