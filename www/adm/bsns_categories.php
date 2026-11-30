<?php
/** 뷰티 SNS › 카테고리 관리 — 게시판별 분류 목록 · 피드 포함 여부 · 분류 이름 바꾸기(기존 글까지) */
$sub_menu = '810400';
include_once('./_common.php');
auth_check_menu($auth, $sub_menu, 'r');
add_stylesheet('<link rel="stylesheet" href="' . G5_PLUGIN_URL . '/bsns/adm.css">', 10);

// 대상: SNS 로 쓰는 게시판(스킨 theme/sns) 전부
$all = array();
$r = sql_query(" select bo_table, bo_subject, bo_category_list, bo_use_category from {$g5['board_table']} where bo_skin = 'theme/sns' and bo_table <> 'notice' order by bo_order, bo_table ");
while ($row = sql_fetch_array($r)) $all[$row['bo_table']] = $row;
$feed_ids = array_keys(bsns_boards());

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_admin_token();
    auth_check_menu($auth, $sub_menu, 'w');
    $mode = bsns_in('mode', 'post');
    if ($mode === 'rename') {
        $bo = bsns_id(bsns_in('bo_table', 'post'));
        $from = bsns_in('from', 'post'); $to = bsns_in('to', 'post');
        if (!isset($all[$bo]) || $from === '' || $to === '' || strpos($to, '|') !== false) alert('게시판과 바꿀 이름을 확인해 주세요.');
        $list = array_map('trim', explode('|', $all[$bo]['bo_category_list']));
        $list = array_map(function ($c) use ($from, $to) { return $c === $from ? $to : $c; }, $list);
        sql_query(" update {$g5['board_table']} set bo_category_list = '" . bsns_esc(implode('|', array_unique(array_filter($list, 'strlen')))) . "' where bo_table = '$bo' ");
        sql_query(" update " . bsns_write_table($bo) . " set ca_name = '" . bsns_esc($to) . "' where ca_name = '" . bsns_esc($from) . "' ");
        bsns_admin_done("「{$from}」→「{$to}」로 바꿨습니다(기존 글 포함).", './bsns_categories.php');
    }
    $in_feed = array();
    foreach ($all as $bo => $b) {
        $raw = bsns_in('cat_' . $bo, 'post');
        $cats = array_values(array_unique(array_filter(array_map(function ($c) { return cut_str(trim(str_replace('|', '', $c)), 20, ''); }, preg_split('/\r\n|\r|\n|,/', $raw)), 'strlen')));
        sql_query(" update {$g5['board_table']} set bo_category_list = '" . bsns_esc(implode('|', $cats)) . "', bo_use_category = '" . ($cats ? 1 : 0) . "' where bo_table = '$bo' ");
        if (bsns_in('feed_' . $bo, 'post') === '1') $in_feed[] = $bo;
    }
    // 피드 순서는 화면 순서(bo_order)를 따른다
    bsns_set_cfg('feed_boards', implode(',', $in_feed));
    bsns_admin_done('저장했습니다.', './bsns_categories.php');
}

$g5['title'] = '카테고리 관리';
include_once('./admin.head.php');
echo bsns_admin_flash();
?>
<div class="local_desc01 local_desc"><p>분류는 한 줄에 하나씩 적습니다. 분류를 지우면 그 분류의 기존 글은 「분류 없음」처럼 보이므로, 이름만 바꿀 때는 아래 <b>분류 이름 바꾸기</b>를 쓰세요(기존 글도 함께 바뀝니다). 「피드에 포함」을 끄면 홈 피드·검색에서 빠지고 게시판으로만 보입니다.</p></div>
<form method="post" class="bsns-form">
<input type="hidden" name="token" value="">
<div class="tbl_head01 tbl_wrap">
  <table>
    <caption>게시판별 분류</caption>
    <thead><tr><th scope="col">게시판</th><th scope="col">분류(한 줄에 하나)</th><th scope="col">분류별 글 수</th><th scope="col">피드에 포함</th></tr></thead>
    <tbody>
    <?php foreach ($all as $bo => $b) {
        $counts = array();
        $r = sql_query(" select ca_name, count(*) as n from " . bsns_write_table($bo) . " where wr_is_comment = 0 group by ca_name ");
        while ($row = sql_fetch_array($r)) $counts[$row['ca_name'] === '' ? '(분류 없음)' : $row['ca_name']] = (int) $row['n']; ?>
    <tr>
      <td class="td_left"><b><?php echo get_text($b['bo_subject']); ?></b><br><small><?php echo $bo; ?> · <a href="./board_form.php?w=u&amp;bo_table=<?php echo $bo; ?>">게시판 설정</a></small></td>
      <td><textarea name="cat_<?php echo $bo; ?>" rows="5" style="width:100%"><?php echo bsns_h(str_replace('|', "\n", $b['bo_category_list'])); ?></textarea></td>
      <td class="td_left"><?php foreach ($counts as $c => $n) echo bsns_h($c) . ' <b>' . $n . '</b><br>'; ?></td>
      <td class="td_chk"><input type="checkbox" name="feed_<?php echo $bo; ?>" value="1"<?php echo in_array($bo, $feed_ids, true) ? ' checked' : ''; ?> aria-label="<?php echo bsns_h($b['bo_subject']); ?> 피드에 포함"></td>
    </tr>
    <?php } ?>
    </tbody>
  </table>
</div>
<div class="btn_fixed_top"><input type="submit" value="저장" class="btn_submit btn"></div>
</form>

<h2 class="h2_frm">분류 이름 바꾸기(기존 글 포함)</h2>
<form method="post" class="local_sch01 local_sch">
  <input type="hidden" name="token" value=""><input type="hidden" name="mode" value="rename">
  <select name="bo_table"><?php foreach ($all as $bo => $b) { ?><option value="<?php echo $bo; ?>"><?php echo get_text($b['bo_subject']); ?></option><?php } ?></select>
  <input type="text" name="from" class="frm_input" placeholder="지금 이름" required>
  →
  <input type="text" name="to" class="frm_input" placeholder="바꿀 이름" required maxlength="20">
  <input type="submit" value="바꾸기" class="btn_submit">
</form>
<?php
include_once('./admin.tail.php');
