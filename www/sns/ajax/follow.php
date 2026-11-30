<?php
/** 팔로우 켜기·끄기 */
include_once('./_common.php');
bsns_ajax_guard();
try {
    $r = bsns_follow_toggle($member['mb_id'], bsns_id(bsns_in('mb_id', 'post')));
    bsns_json(array('ok' => true) + $r);
} catch (Exception $e) { bsns_fail($e->getMessage()); }
