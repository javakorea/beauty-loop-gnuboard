<?php
/** 뷰티 SNS › 챌린지 관리 — 제목·설명·기간(일)·색·순서·사용, 참여자·기록 수 */
$sub_menu = '810600';
include_once('./_common.php');
auth_check_menu($auth, $sub_menu, 'r');
add_stylesheet('<link rel="stylesheet" href="' . G5_PLUGIN_URL . '/bsns/adm.css">', 10);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_admin_token();
    $mode = bsns_in('mode', 'post');
    $id = bsns_int('ch_id', 'post');
    if ($mode === 'delete') {
        auth_check_menu($auth, $sub_menu, 'd');
        sql_query(" delete from {$g5['bsns_challenge_join_table']} where ch_id = '$id' ");
        sql_query(" update {$g5['bsns_journal_table']} set ch_id = 0 where ch_id = '$id' ");  // 기록은 남기고 챌린지 연결만 끊는다
        sql_query(" delete from {$g5['bsns_challenge_table']} where ch_id = '$id' ");
        bsns_admin_done('챌린지를 삭제했습니다(회원의 기록은 남아 있습니다).', './bsns_challenges.php');
    }
    auth_check_menu($auth, $sub_menu, 'w');
    $title = cut_str(bsns_in('ch_title', 'post'), 100, '');
    $days = max(1, min(365, bsns_int('ch_days', 'post', 7)));
    if ($title === '') alert('제목을 입력하세요.');
    $color = preg_match('/^#[0-9a-f]{3,8}$/i', bsns_in('ch_color', 'post')) ? bsns_in('ch_color', 'post') : '';
    $set = " ch_title = '" . bsns_esc($title) . "', ch_desc = '" . bsns_esc(cut_str(bsns_in('ch_desc', 'post'), 1000, '')) . "', ch_days = '$days',
             ch_color = '" . bsns_esc($color) . "', ch_order = '" . bsns_int('ch_order', 'post') . "', ch_use = '" . (bsns_in('ch_use', 'post') ? 1 : 0) . "' ";
    if ($id) sql_query(" update {$g5['bsns_challenge_table']} set $set where ch_id = '$id' ");
    else sql_query(" insert into {$g5['bsns_challenge_table']} set $set, ch_datetime = '" . G5_TIME_YMDHIS . "' ");
    bsns_admin_done('챌린지를 저장했습니다.', './bsns_challenges.php');
}
$edit = bsns_int('ch_id', 'get') ? bsns_challenge(bsns_int('ch_id', 'get')) : null;
$v = function ($k, $d = '') use ($edit) { return $edit && isset($edit[$k]) ? $edit[$k] : $d; };
$list = bsns_challenges(false);

$g5['title'] = '챌린지 관리';
include_once('./admin.head.php');
echo bsns_admin_flash();
?>
<div class="tbl_head01 tbl_wrap">
  <table>
    <caption>챌린지 목록</caption>
    <thead><tr><th scope="col">제목</th><th scope="col">기간</th><th scope="col">참여자</th><th scope="col">기록</th><th scope="col">완주</th><th scope="col">순서</th><th scope="col">사용</th><th scope="col">관리</th></tr></thead>
    <tbody>
    <?php foreach ($list as $c) {
        $p = sql_fetch(" select count(*) as cnt from {$g5['bsns_challenge_join_table']} where ch_id = '{$c['ch_id']}' ");
        $j = sql_fetch(" select count(*) as cnt from {$g5['bsns_journal_table']} where ch_id = '{$c['ch_id']}' ");
        $done = sql_fetch(" select count(*) as cnt from (select mb_id from {$g5['bsns_journal_table']} where ch_id = '{$c['ch_id']}' group by mb_id having count(distinct jn_date) >= {$c['ch_days']}) x "); ?>
    <tr>
      <td class="td_left"><span class="bsns-thumb" style="display:inline-block;width:12px;height:12px;vertical-align:middle;background:<?php echo bsns_h($c['ch_color'] ?: '#391e40'); ?>"></span> <b><?php echo get_text($c['ch_title']); ?></b><br><small><?php echo get_text(cut_str($c['ch_desc'], 60)); ?></small></td>
      <td class="td_num"><?php echo (int) $c['ch_days']; ?>일</td>
      <td class="td_num"><?php echo number_format($p['cnt']); ?></td>
      <td class="td_num"><?php echo number_format($j['cnt']); ?></td>
      <td class="td_num"><?php echo number_format($done['cnt']); ?></td>
      <td class="td_num"><?php echo (int) $c['ch_order']; ?></td>
      <td class="td_mng"><?php echo $c['ch_use'] ? '사용' : '<span class="bsns-badge">중지</span>'; ?></td>
      <td class="td_mng">
        <a href="<?php echo G5_URL; ?>/sns/challenge.php?ch_id=<?php echo (int) $c['ch_id']; ?>" target="_blank" class="btn btn_03">보기</a>
        <a href="?ch_id=<?php echo (int) $c['ch_id']; ?>#ch-form" class="btn btn_03">수정</a>
        <form method="post" style="display:inline" onsubmit="return confirm('이 챌린지를 삭제할까요? 참여 정보는 지워지고 회원의 기록은 남습니다.');"><input type="hidden" name="token" value=""><input type="hidden" name="mode" value="delete"><input type="hidden" name="ch_id" value="<?php echo (int) $c['ch_id']; ?>"><button type="submit" class="btn btn_02">삭제</button></form>
      </td>
    </tr>
    <?php } ?>
    <?php if (!$list) { ?><tr><td colspan="8" class="empty_table">챌린지가 없습니다.</td></tr><?php } ?>
    </tbody>
  </table>
</div>
<h2 class="h2_frm" id="ch-form"><?php echo $edit ? '챌린지 수정' : '챌린지 추가'; ?></h2>
<form method="post" class="bsns-form">
<input type="hidden" name="token" value=""><input type="hidden" name="mode" value="save"><input type="hidden" name="ch_id" value="<?php echo (int) $v('ch_id', 0); ?>">
<div class="tbl_frm01 tbl_wrap"><table>
  <tr><th scope="row"><label for="ch_title">제목</label></th><td><input type="text" name="ch_title" id="ch_title" class="frm_input" size="50" maxlength="100" required value="<?php echo bsns_h($v('ch_title')); ?>"></td></tr>
  <tr><th scope="row"><label for="ch_desc">설명</label></th><td><textarea name="ch_desc" id="ch_desc" rows="4" style="width:100%"><?php echo bsns_h($v('ch_desc')); ?></textarea></td></tr>
  <tr><th scope="row"><label for="ch_days">기간(일)</label></th><td><input type="number" name="ch_days" id="ch_days" class="frm_input" min="1" max="365" value="<?php echo (int) $v('ch_days', 7); ?>" style="width:80px"> <span class="frm_info">참여한 날부터 이 일수만큼 기록하면 완주</span></td></tr>
  <tr><th scope="row"><label for="ch_color">카드 색</label></th><td><input type="text" name="ch_color" id="ch_color" class="frm_input" size="10" value="<?php echo bsns_h($v('ch_color', '#391e40')); ?>"></td></tr>
  <tr><th scope="row"><label for="ch_order">순서</label></th><td><input type="number" name="ch_order" id="ch_order" class="frm_input" value="<?php echo (int) $v('ch_order', 0); ?>" style="width:80px"> <label><input type="checkbox" name="ch_use" value="1"<?php echo $v('ch_use', 1) ? ' checked' : ''; ?>> 사용</label></td></tr>
</table></div>
<div class="btn_confirm01 btn_confirm"><input type="submit" value="저장" class="btn_submit"><?php if ($edit) { ?> <a href="./bsns_challenges.php" class="btn btn_02">새로 추가</a><?php } ?></div>
</form>
<?php
include_once('./admin.tail.php');
