<?php
/** 챌린지 — 목록(진행률·참여자 수) · 상세(설명·내 진행 현황·참여/그만두기·참여자 공개 기록) */
include_once('./_common.php');
$me = $is_member ? $member['mb_id'] : '';
$ch_id = bsns_int('ch_id', 'get', 0);
$list = array();
foreach (bsns_challenges(true) as $c) { $c['progress'] = bsns_challenge_progress($c, $me); $list[] = $c; }
$ch = null; $mine = array(); $shared = array();
if ($ch_id) {
    $ch = bsns_challenge($ch_id);
    if (!$ch || !$ch['ch_use']) alert('챌린지를 찾을 수 없습니다.', BSNS_URL . '/challenge.php');
    $ch['progress'] = bsns_challenge_progress($ch, $me);
    if ($me) $mine = bsns_journal_list($me, $ch_id, 60);
    $r = sql_query(" select j.*, m.mb_nick from {$g5['bsns_journal_table']} j join {$g5['member_table']} m on m.mb_id = j.mb_id
                     where j.ch_id = '$ch_id' and j.jn_public = 1 order by j.jn_date desc, j.jn_id desc limit 20 ");
    while ($row = sql_fetch_array($r)) { $row['photo_url'] = bsns_data_url($row['jn_photo']); $shared[] = $row; }
}
$g5['title'] = $ch ? $ch['ch_title'] : '챌린지';
$bl_page = 'journal';
include_once(G5_THEME_PATH . '/head.php');
bsns_render('challenge', compact('list', 'ch', 'mine', 'shared'));
include_once(G5_THEME_PATH . '/tail.php');
