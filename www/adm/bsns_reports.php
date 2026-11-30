<?php
/** 뷰티 SNS › 신고 관리 — 대상(글·댓글)별로 묶어 사유·신고자를 보고 블라인드 / 삭제 / 반려로 처리. 처리하면 신고자에게 알림 */
$sub_menu = '810300';
include_once('./_common.php');
auth_check_menu($auth, $sub_menu, 'r');
add_stylesheet('<link rel="stylesheet" href="' . G5_PLUGIN_URL . '/bsns/adm.css">', 10);
$reasons = bsns_report_reasons();
$status = in_array(bsns_in('st', 'request'), array('open', 'done', 'reject', 'all'), true) ? bsns_in('st', 'request') : 'open';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_admin_token();
    $act = bsns_in('act', 'post');
    auth_check_menu($auth, $sub_menu, $act === 'delete' ? 'd' : 'w');
    $bo = bsns_id(bsns_in('bo_table', 'post')); $id = bsns_int('wr_id', 'post');
    $memo = cut_str(bsns_in('memo', 'post'), 200, '');
    $actions = array('blind' => '블라인드', 'unblind' => '블라인드 해제', 'delete' => '삭제', 'reject' => '반려');
    if (!isset($actions[$act]) || !$bo || !$id) alert('잘못된 요청입니다.', './bsns_reports.php');
    if ($act === 'blind') bsns_blind_set($bo, $id, true, '신고 처리', $member['mb_id']);
    if ($act === 'unblind') bsns_blind_set($bo, $id, false);
    // 삭제 전에 신고자 목록을 잡아 둔다(삭제 정리 때 신고가 「처리 완료」로 바뀐다)
    $reporters = array();
    $r = sql_query(" select distinct mb_id from {$g5['bsns_report_table']} where bo_table = '" . bsns_esc($bo) . "' and wr_id = '$id' and rp_status = 'open' ");
    while ($row = sql_fetch_array($r)) $reporters[] = $row['mb_id'];
    if ($act === 'delete') bsns_admin_delete_post($bo, $id);
    $st = $act === 'reject' ? 'reject' : 'done';
    sql_query(" update {$g5['bsns_report_table']} set rp_status = '$st', rp_action = '" . bsns_esc($act) . "', rp_admin_memo = '" . bsns_esc($memo) . "',
                rp_handled_datetime = '" . G5_TIME_YMDHIS . "', rp_handled_by = '" . bsns_esc($member['mb_id']) . "'
                where bo_table = '" . bsns_esc($bo) . "' and wr_id = '$id' and (rp_status = 'open' or rp_action = 'deleted') ");
    if ($act !== 'unblind') foreach ($reporters as $rp_mb) bsns_notify($rp_mb, '', 'report', $act === 'delete' ? '' : $bo, $act === 'delete' ? 0 : $id);
    bsns_admin_done($actions[$act] . ' 처리했습니다.', './bsns_reports.php?st=' . $status);
}

$w = $status === 'all' ? '' : " where rp_status = '" . bsns_esc($status) . "' ";
$r = sql_query(" select bo_table, wr_id, count(*) as n, max(rp_datetime) as last, min(rp_status) as st, max(rp_action) as act, max(rp_handled_datetime) as handled
                 from {$g5['bsns_report_table']} $w group by bo_table, wr_id order by last desc limit 100 ");
$groups = array();
while ($row = sql_fetch_array($r)) {
    $row['post'] = bsns_get_post($row['bo_table'], $row['wr_id']);
    $row['blind'] = bsns_is_blind($row['bo_table'], $row['wr_id']);
    $row['items'] = array();
    $r2 = sql_query(" select * from {$g5['bsns_report_table']} where bo_table = '" . bsns_esc($row['bo_table']) . "' and wr_id = '{$row['wr_id']}' order by rp_id ");
    while ($it = sql_fetch_array($r2)) $row['items'][] = $it;
    $groups[] = $row;
}
$counts = array();
$r = sql_query(" select rp_status, count(distinct bo_table, wr_id) as n from {$g5['bsns_report_table']} group by rp_status ");
while ($row = sql_fetch_array($r)) $counts[$row['rp_status']] = (int) $row['n'];

$g5['title'] = '신고 관리';
include_once('./admin.head.php');
echo bsns_admin_flash();
?>
<div class="local_desc01 local_desc"><p>같은 대상에 미처리 신고가 <b><?php echo (int) bsns_cfg('report_blind_count', '5'); ?>건</b> 쌓이면 자동으로 블라인드됩니다(<a href="./bsns_config.php">SNS 설정</a>에서 변경). 처리하면 신고한 회원에게 알림이 갑니다.</p></div>
<div class="local_ov01 local_ov">
  <?php foreach (array('open' => '미처리', 'done' => '처리 완료', 'reject' => '반려', 'all' => '전체') as $k => $label) { ?>
  <a href="?st=<?php echo $k; ?>" class="btn_ov01"<?php echo $status === $k ? ' style="font-weight:bold"' : ''; ?>><span class="ov_txt"><?php echo $label; ?></span><span class="ov_num"> <?php echo $k === 'all' ? array_sum($counts) : (isset($counts[$k]) ? $counts[$k] : 0); ?></span></a>
  <?php } ?>
</div>
<div class="tbl_head01 tbl_wrap">
  <table>
    <caption>신고 대상 목록</caption>
    <thead><tr><th scope="col">대상</th><th scope="col">신고 내용</th><th scope="col">상태</th><th scope="col">처리</th></tr></thead>
    <tbody>
    <?php foreach ($groups as $g) { $p = $g['post']; ?>
    <tr>
      <td class="td_left bsns-preview">
        <?php if ($p) { $url = get_pretty_url($g['bo_table'], $p['wr_parent']) . ($p['wr_is_comment'] ? '#c_' . $p['wr_id'] : ''); ?>
        <span class="bsns-badge"><?php echo bsns_h(bsns_board_label($g['bo_table'])); ?> · <?php echo $p['wr_is_comment'] ? '댓글' : '글'; ?></span>
        <a href="<?php echo bsns_h($url); ?>" target="_blank"><?php echo $p['wr_is_comment'] ? get_text(cut_str(strip_tags($p['wr_content']), 60)) : get_text($p['wr_subject']); ?></a>
        <small>작성자 <?php echo get_text($p['wr_name']); ?> (<?php echo bsns_h($p['mb_id']); ?>) · <?php echo get_text(cut_str(strip_tags($p['wr_content']), 80)); ?></small>
        <?php } else { ?><em>(삭제된 대상)</em><?php } ?>
      </td>
      <td class="td_left">
        <b><?php echo (int) $g['n']; ?>건</b>
        <?php foreach ($g['items'] as $it) { ?><small style="display:block">· <?php echo bsns_h($reasons[$it['rp_reason']] ?? $it['rp_reason']); ?> — <?php echo bsns_h($it['mb_id']); ?><?php echo $it['rp_memo'] !== '' ? ' : ' . get_text($it['rp_memo']) : ''; ?> <span style="color:#999"><?php echo substr($it['rp_datetime'], 5, 11); ?></span></small><?php } ?>
      </td>
      <td class="td_mng">
        <span class="bsns-badge <?php echo bsns_h($g['st']); ?>"><?php echo array('open' => '미처리', 'done' => '처리 완료', 'reject' => '반려')[$g['st']] ?? $g['st']; ?></span>
        <?php if ($g['blind']) { ?><br><span class="bsns-badge blind">블라인드</span><?php } ?>
        <?php if ($g['act']) { ?><br><small><?php echo bsns_h($g['act']); ?> <?php echo substr((string) $g['handled'], 5, 11); ?></small><?php } ?>
      </td>
      <td class="td_mng" style="min-width:230px">
        <?php if ($p) { ?>
        <form method="post" style="display:flex;flex-wrap:wrap;gap:4px" onsubmit="return this.act.value!=='delete' || confirm('이 대상을 삭제할까요? 되돌릴 수 없습니다.');">
          <input type="hidden" name="token" value=""><input type="hidden" name="act" value="">
          <input type="hidden" name="bo_table" value="<?php echo bsns_h($g['bo_table']); ?>"><input type="hidden" name="wr_id" value="<?php echo (int) $g['wr_id']; ?>">
          <input type="text" name="memo" class="frm_input" placeholder="처리 메모(선택)" style="width:100%">
          <?php if ($g['blind']) { ?><button type="submit" class="btn btn_02" onclick="this.form.act.value='unblind'">블라인드 해제</button><?php } else { ?><button type="submit" class="btn btn_03" onclick="this.form.act.value='blind'">블라인드</button><?php } ?>
          <button type="submit" class="btn btn_01" onclick="this.form.act.value='delete'">삭제</button>
          <?php if ($g['st'] === 'open') { ?><button type="submit" class="btn btn_02" onclick="this.form.act.value='reject'">반려</button><?php } ?>
        </form>
        <?php } ?>
      </td>
    </tr>
    <?php } ?>
    <?php if (!$groups) { ?><tr><td colspan="4" class="empty_table">신고가 없습니다.</td></tr><?php } ?>
    </tbody>
  </table>
</div>
<?php
include_once('./admin.tail.php');
