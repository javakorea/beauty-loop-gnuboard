<?php
/** 뷰티 SNS › 게시글·댓글 관리 — SNS 게시판 전체를 한 목록으로: 검색 · 블라인드/해제 · 삭제(그누보드 삭제 규칙 그대로) */
$sub_menu = '810200';
include_once('./_common.php');
auth_check_menu($auth, $sub_menu, 'r');
add_stylesheet('<link rel="stylesheet" href="' . G5_PLUGIN_URL . '/bsns/adm.css">', 10);

$boards = bsns_boards();
$boards['notice'] = array('bo_table' => 'notice', 'bo_subject' => '공지사항');
$f_bo = bsns_id(bsns_in('fbo', 'request'));
if ($f_bo !== '' && !isset($boards[$f_bo])) $f_bo = '';
$f_type = in_array(bsns_in('ftype', 'request'), array('post', 'comment'), true) ? bsns_in('ftype', 'request') : '';
$f_q = cut_str(bsns_in('fq', 'request'), 40, '');
$f_blind = bsns_in('fblind', 'request') === '1';

/* 처리(선택 블라인드·해제·삭제) */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_admin_token();
    $act = bsns_in('act', 'post');
    auth_check_menu($auth, $sub_menu, $act === 'delete' ? 'd' : 'w');
    $done = 0;
    foreach ((array) bsns_in('chk', 'post', array()) as $key) {
        if (!preg_match('/^([a-z0-9_]+):(\d+)$/i', $key, $m) || !isset($boards[$m[1]])) continue;
        if ($act === 'blind') { bsns_blind_set($m[1], (int) $m[2], true, '관리자 블라인드', $member['mb_id']); $done++; }
        elseif ($act === 'unblind') { bsns_blind_set($m[1], (int) $m[2], false); $done++; }
        elseif ($act === 'delete') { if (bsns_admin_delete_post($m[1], (int) $m[2])) $done++; }
    }
    $qs = http_build_query(array_filter(array('fbo' => $f_bo, 'ftype' => $f_type, 'fq' => $f_q, 'fblind' => $f_blind ? '1' : ''), 'strlen'));
    bsns_admin_done($done . '건을 처리했습니다.', './bsns_posts.php' . ($qs ? '?' . $qs : ''));
}

/* 목록 */
$parts = array();
foreach ($boards as $bo => $b) {
    $w = array();
    if ($f_type === 'post') $w[] = 'wr_is_comment = 0';
    if ($f_type === 'comment') $w[] = 'wr_is_comment = 1';
    if ($f_q !== '') {
        $like = bsns_esc(str_replace(array('\\', '%', '_'), array('\\\\', '\\%', '\\_'), $f_q));
        $w[] = "(wr_subject like '%$like%' or wr_content like '%$like%' or wr_name like '%$like%' or mb_id like '%$like%')";
    }
    $parts[] = " select '" . bsns_esc($bo) . "' as bo_table, wr_id, wr_parent, wr_is_comment, wr_subject, wr_content, mb_id, wr_name, wr_datetime, wr_good, wr_comment, ca_name
                 from " . bsns_write_table($bo) . ($w ? ' where ' . implode(' and ', $w) : '');
}
$union = implode(' union all ', $parts);
$where = $f_blind ? " where exists (select 1 from {$g5['bsns_blind_table']} bl where bl.bo_table = t.bo_table and bl.wr_id = t.wr_id) " : '';
$total = sql_fetch(" select count(*) as cnt from ($union) t $where ");
$total = (int) $total['cnt'];
$rows_per = 30;
$page = max(1, bsns_int('page', 'get', 1));
$total_page = max(1, (int) ceil($total / $rows_per));
$r = sql_query(" select t.*, (select count(*) from {$g5['bsns_report_table']} rp where rp.bo_table = t.bo_table and rp.wr_id = t.wr_id and rp.rp_status = 'open') as reports,
                 (select count(*) from {$g5['bsns_blind_table']} bl where bl.bo_table = t.bo_table and bl.wr_id = t.wr_id) as blinded
                 from ($union) t $where order by t.wr_datetime desc limit " . (($page - 1) * $rows_per) . ", $rows_per ");
$list = array();
while ($row = sql_fetch_array($r)) $list[] = $row;

$g5['title'] = '게시글·댓글 관리';
include_once('./admin.head.php');
echo bsns_admin_flash();
$qstr_base = http_build_query(array_filter(array('fbo' => $f_bo, 'ftype' => $f_type, 'fq' => $f_q, 'fblind' => $f_blind ? '1' : ''), 'strlen'));
?>
<div class="local_ov01 local_ov"><span class="btn_ov01"><span class="ov_txt">검색 결과</span><span class="ov_num"> <?php echo number_format($total); ?>건</span></span></div>
<form class="local_sch01 local_sch" method="get">
  <select name="fbo"><option value="">모든 게시판</option><?php foreach ($boards as $bo => $b) { ?><option value="<?php echo $bo; ?>"<?php echo $f_bo === $bo ? ' selected' : ''; ?>><?php echo get_text($b['bo_subject']); ?></option><?php } ?></select>
  <select name="ftype"><option value="">글+댓글</option><option value="post"<?php echo $f_type === 'post' ? ' selected' : ''; ?>>글만</option><option value="comment"<?php echo $f_type === 'comment' ? ' selected' : ''; ?>>댓글만</option></select>
  <label><input type="checkbox" name="fblind" value="1"<?php echo $f_blind ? ' checked' : ''; ?>> 블라인드만</label>
  <input type="text" name="fq" value="<?php echo bsns_h($f_q); ?>" class="frm_input" placeholder="제목·내용·작성자">
  <input type="submit" value="검색" class="btn_submit">
</form>

<form method="post" id="fposts" onsubmit="return bsns_posts_submit(this);">
<input type="hidden" name="token" value="">
<input type="hidden" name="act" value="">
<?php foreach (array('fbo' => $f_bo, 'ftype' => $f_type, 'fq' => $f_q, 'fblind' => $f_blind ? '1' : '') as $k => $v) { ?><input type="hidden" name="<?php echo $k; ?>" value="<?php echo bsns_h($v); ?>"><?php } ?>
<div class="tbl_head01 tbl_wrap">
  <table>
    <caption>게시글·댓글 목록</caption>
    <thead><tr>
      <th scope="col"><label for="chkall" class="sound_only">전체 선택</label><input type="checkbox" id="chkall" onclick="check_all(this.form)"></th>
      <th scope="col">게시판</th><th scope="col">구분</th><th scope="col">내용</th><th scope="col">작성자</th><th scope="col">작성일</th><th scope="col">좋아요</th><th scope="col">신고</th><th scope="col">상태</th>
    </tr></thead>
    <tbody>
    <?php foreach ($list as $i => $row) {
        $key = $row['bo_table'] . ':' . $row['wr_id'];
        $url = get_pretty_url($row['bo_table'], $row['wr_parent']) . ($row['wr_is_comment'] ? '#c_' . $row['wr_id'] : ''); ?>
    <tr class="bg<?php echo $i % 2; ?>">
      <td class="td_chk"><input type="checkbox" name="chk[]" value="<?php echo bsns_h($key); ?>" id="chk_<?php echo $i; ?>"></td>
      <td class="td_category"><?php echo get_text($boards[$row['bo_table']]['bo_subject']); ?></td>
      <td class="td_num"><?php echo $row['wr_is_comment'] ? '댓글' : '글'; ?></td>
      <td class="td_left bsns-preview"><a href="<?php echo bsns_h($url); ?>" target="_blank"><?php echo $row['wr_is_comment'] ? get_text(cut_str(strip_tags($row['wr_content']), 60)) : get_text($row['wr_subject']); ?></a>
        <?php if (!$row['wr_is_comment']) { ?><small><?php echo $row['ca_name'] !== '' ? get_text($row['ca_name']) . ' · ' : ''; ?><?php echo get_text(cut_str(strip_tags($row['wr_content']), 70)); ?></small><?php } ?></td>
      <td class="td_name"><?php echo get_text($row['wr_name']); ?><br><small><?php echo bsns_h($row['mb_id']); ?></small></td>
      <td class="td_datetime"><?php echo substr($row['wr_datetime'], 2, 14); ?></td>
      <td class="td_num"><?php echo $row['wr_is_comment'] ? '-' : number_format($row['wr_good']); ?></td>
      <td class="td_num"><?php echo $row['reports'] ? '<span class="bsns-badge open">' . $row['reports'] . '</span>' : '0'; ?></td>
      <td class="td_mng"><?php echo $row['blinded'] ? '<span class="bsns-badge blind">블라인드</span>' : '<span class="bsns-badge">정상</span>'; ?></td>
    </tr>
    <?php } ?>
    <?php if (!$list) { ?><tr><td colspan="9" class="empty_table">자료가 없습니다.</td></tr><?php } ?>
    </tbody>
  </table>
</div>
<div class="btn_fixed_top">
  <button type="submit" class="btn btn_02" onclick="this.form.act.value='unblind'">선택 블라인드 해제</button>
  <button type="submit" class="btn btn_02" onclick="this.form.act.value='blind'">선택 블라인드</button>
  <button type="submit" class="btn btn_01" onclick="this.form.act.value='delete'">선택 삭제</button>
</div>
</form>
<?php echo get_paging(G5_IS_MOBILE ? $config['cf_mobile_pages'] : $config['cf_write_pages'], $page, $total_page, './bsns_posts.php?' . $qstr_base . ($qstr_base ? '&amp;' : '') . 'page='); ?>
<script>
function bsns_posts_submit(f) {
  if (!is_checked("chk[]")) { alert("처리할 항목을 하나 이상 선택하세요."); return false; }
  if (f.act.value === 'delete') return confirm("선택한 글·댓글을 삭제할까요? 글을 지우면 그 글의 댓글·사진·좋아요·투표도 함께 지워지고 되돌릴 수 없습니다.");
  return true;
}
</script>
<?php
include_once('./admin.tail.php');
