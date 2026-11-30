<?php
/** 챌린지 참여·그만두기 */
include_once('./_common.php');
bsns_ajax_guard();
$ch = bsns_challenge(bsns_int('ch_id', 'post'));
if (!$ch || !$ch['ch_use']) bsns_fail('챌린지를 찾을 수 없습니다.', 404);
$me = bsns_esc($member['mb_id']);
$joined = sql_fetch(" select count(*) as cnt from {$g5['bsns_challenge_join_table']} where ch_id = '{$ch['ch_id']}' and mb_id = '$me' ");
if ((int) $joined['cnt'] > 0) {
    if (bsns_in('mode', 'post') !== 'leave') bsns_fail('이미 참여 중입니다.');
    sql_query(" delete from {$g5['bsns_challenge_join_table']} where ch_id = '{$ch['ch_id']}' and mb_id = '$me' ");
    $on = false;
} else {
    sql_query(" insert into {$g5['bsns_challenge_join_table']} set ch_id = '{$ch['ch_id']}', mb_id = '$me', cj_datetime = '" . G5_TIME_YMDHIS . "' ");
    $on = true;
}
bsns_json(array('ok' => true, 'joined' => $on) + bsns_challenge_progress($ch, $member['mb_id']));
