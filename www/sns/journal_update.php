<?php
/** 기록 저장·삭제 — POST + CSRF 토큰 + 로그인. 사진은 bsns_save_upload_image(확장자·MIME·이미지 해석·GD 재인코딩) */
include_once('./_common.php');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') alert('잘못된 요청입니다.', BSNS_URL . '/journal.php');
if (!$is_member) alert('로그인이 필요합니다.', G5_BBS_URL . '/login.php');
if (!bsns_check_token()) alert('보안 토큰이 맞지 않습니다. 새로고침 후 다시 시도해 주세요.', BSNS_URL . '/journal.php');
$me = $member['mb_id'];
$mode = bsns_in('mode', 'post');
$back = BSNS_URL . '/journal.php';

if ($mode === 'delete') {
    $jn = sql_fetch(" select * from {$g5['bsns_journal_table']} where jn_id = '" . bsns_int('jn_id', 'post') . "' and mb_id = '" . bsns_esc($me) . "' ");
    if (empty($jn['jn_id'])) alert('기록을 찾을 수 없습니다.', $back);
    bsns_delete_data_file($jn['jn_photo']);
    sql_query(" delete from {$g5['bsns_journal_table']} where jn_id = '{$jn['jn_id']}' ");
    goto_url($back);
}

$date = bsns_in('jn_date', 'post');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $date > G5_TIME_YMD) alert('날짜를 확인해 주세요(오늘 이후 날짜는 기록할 수 없어요).', $back);
$memo = bsns_in('jn_memo', 'post');
if ($memo === '' || bsns_len($memo) > 1000) alert('기록 내용은 1~1000자로 써 주세요.', $back);
$ch_id = bsns_int('ch_id', 'post', 0);
if ($ch_id) {
    $j = sql_fetch(" select count(*) as cnt from {$g5['bsns_challenge_join_table']} where ch_id = '$ch_id' and mb_id = '" . bsns_esc($me) . "' ");
    if (!(int) $j['cnt']) $ch_id = 0; // 참여하지 않은 챌린지는 무시
}
$public = bsns_in('jn_public', 'post') === '1' ? 1 : 0;
try {
    $img = isset($_FILES['jn_photo']) ? bsns_save_upload_image($_FILES['jn_photo'], 'journal', 10485760, 1600) : null;
} catch (Exception $e) {
    alert($e->getMessage(), $back);
}
sql_query(" insert into {$g5['bsns_journal_table']} set mb_id = '" . bsns_esc($me) . "', jn_date = '" . bsns_esc($date) . "', ch_id = '$ch_id',
            jn_memo = '" . bsns_esc($memo) . "', jn_photo = '" . ($img ? bsns_esc($img['file']) : '') . "', jn_photo_w = '" . ($img ? (int) $img['w'] : 0) . "',
            jn_photo_h = '" . ($img ? (int) $img['h'] : 0) . "', jn_public = '$public', jn_datetime = '" . G5_TIME_YMDHIS . "' ");
goto_url($back . ($ch_id ? '?saved=1&ch=' . $ch_id : '?saved=1'));
