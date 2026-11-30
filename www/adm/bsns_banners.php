<?php
/** 뷰티 SNS › 배너 관리 — 위치(오른쪽 사이드 / 피드 위) · 이미지 · 링크 · 기간 · 순서 · 사용 여부 */
$sub_menu = '810500';
include_once('./_common.php');
auth_check_menu($auth, $sub_menu, 'r');
add_stylesheet('<link rel="stylesheet" href="' . G5_PLUGIN_URL . '/bsns/adm.css">', 10);
$positions = array('rail' => '오른쪽 사이드(PC)', 'feed_top' => '홈 피드 위(PC·모바일)');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_admin_token();
    $mode = bsns_in('mode', 'post');
    $id = bsns_int('bn_id', 'post');
    if ($mode === 'delete') {
        auth_check_menu($auth, $sub_menu, 'd');
        $b = sql_fetch(" select bn_image from {$g5['bsns_banner_table']} where bn_id = '$id' ");
        if (!empty($b)) { bsns_delete_data_file($b['bn_image']); sql_query(" delete from {$g5['bsns_banner_table']} where bn_id = '$id' "); }
        bsns_admin_done('배너를 삭제했습니다.', './bsns_banners.php');
    }
    auth_check_menu($auth, $sub_menu, 'w');
    $title = cut_str(bsns_in('bn_title', 'post'), 100, '');
    if ($title === '') alert('제목을 입력하세요.');
    $pos = isset($positions[bsns_in('bn_position', 'post')]) ? bsns_in('bn_position', 'post') : 'rail';
    $link = bsns_in('bn_link', 'post');
    if ($link !== '' && (!preg_match('#^(https?://|/)#i', $link) || in_array(substr($link, 0, 2), array('//', '/' . chr(92)), true))) alert('링크는 http(s):// 또는 / 로 시작해야 합니다(// 로 시작하는 주소는 안 됩니다).');
    $bg = preg_match('/^#[0-9a-f]{3,8}$/i', bsns_in('bn_bg', 'post')) ? bsns_in('bn_bg', 'post') : '';
    $dt = function ($v) { $v = str_replace('T', ' ', $v); return preg_match('/^\d{4}-\d{2}-\d{2}( \d{2}:\d{2})?$/', $v) ? "'" . bsns_esc(strlen($v) === 10 ? $v . ' 00:00:00' : $v . ':00') . "'" : 'NULL'; };
    try { $img = isset($_FILES['bn_image']) ? bsns_save_upload_image($_FILES['bn_image'], 'banner', 5242880, 1600) : null; }
    catch (Exception $e) { alert($e->getMessage()); }
    $set = " bn_position = '$pos', bn_title = '" . bsns_esc($title) . "', bn_desc = '" . bsns_esc(cut_str(bsns_in('bn_desc', 'post'), 200, '')) . "',
             bn_link = '" . bsns_esc($link) . "', bn_new_win = '" . (bsns_in('bn_new_win', 'post') ? 1 : 0) . "', bn_bg = '" . bsns_esc($bg) . "',
             bn_order = '" . bsns_int('bn_order', 'post') . "', bn_use = '" . (bsns_in('bn_use', 'post') ? 1 : 0) . "',
             bn_start = " . $dt(bsns_in('bn_start', 'post')) . ", bn_end = " . $dt(bsns_in('bn_end', 'post')) . " ";
    if ($id) {
        $old = sql_fetch(" select bn_image from {$g5['bsns_banner_table']} where bn_id = '$id' ");
        if ($img || bsns_in('del_image', 'post')) bsns_delete_data_file($old['bn_image']);
        if ($img) $set .= ", bn_image = '" . bsns_esc($img['file']) . "' ";
        elseif (bsns_in('del_image', 'post')) $set .= ", bn_image = '' ";
        sql_query(" update {$g5['bsns_banner_table']} set $set where bn_id = '$id' ");
    } else {
        sql_query(" insert into {$g5['bsns_banner_table']} set $set, bn_image = '" . ($img ? bsns_esc($img['file']) : '') . "', bn_datetime = '" . G5_TIME_YMDHIS . "' ");
    }
    bsns_admin_done('배너를 저장했습니다.', './bsns_banners.php');
}

$edit = null;
if (bsns_int('bn_id', 'get')) $edit = sql_fetch(" select * from {$g5['bsns_banner_table']} where bn_id = '" . bsns_int('bn_id', 'get') . "' ");
$list = array();
$r = sql_query(" select * from {$g5['bsns_banner_table']} order by bn_position, bn_order, bn_id desc ");
while ($row = sql_fetch_array($r)) $list[] = $row;
$v = function ($k, $d = '') use ($edit) { return $edit && isset($edit[$k]) ? $edit[$k] : $d; };

$g5['title'] = '배너 관리';
include_once('./admin.head.php');
echo bsns_admin_flash();
?>
<div class="tbl_head01 tbl_wrap">
  <table>
    <caption>배너 목록</caption>
    <thead><tr><th scope="col">이미지</th><th scope="col">위치</th><th scope="col">제목</th><th scope="col">링크</th><th scope="col">기간</th><th scope="col">순서</th><th scope="col">사용</th><th scope="col">관리</th></tr></thead>
    <tbody>
    <?php foreach ($list as $b) { ?>
    <tr>
      <td class="td_img"><?php if ($b['bn_image']) { ?><img class="bsns-thumb" src="<?php echo bsns_h(bsns_data_url($b['bn_image'])); ?>" alt=""><?php } else { ?><span class="bsns-thumb" style="display:inline-block;background:<?php echo bsns_h($b['bn_bg'] ?: '#6e203e'); ?>"></span><?php } ?></td>
      <td><?php echo bsns_h($positions[$b['bn_position']] ?? $b['bn_position']); ?></td>
      <td class="td_left"><b><?php echo get_text($b['bn_title']); ?></b><br><small><?php echo get_text($b['bn_desc']); ?></small></td>
      <td class="td_left"><small><?php echo bsns_h($b['bn_link']); ?></small></td>
      <td><small><?php echo $b['bn_start'] ? substr($b['bn_start'], 0, 16) : '제한 없음'; ?><br>~ <?php echo $b['bn_end'] ? substr($b['bn_end'], 0, 16) : '제한 없음'; ?></small></td>
      <td class="td_num"><?php echo (int) $b['bn_order']; ?></td>
      <td class="td_mng"><?php echo $b['bn_use'] ? '사용' : '<span class="bsns-badge">중지</span>'; ?></td>
      <td class="td_mng">
        <a href="?bn_id=<?php echo (int) $b['bn_id']; ?>#bn-form" class="btn btn_03">수정</a>
        <form method="post" style="display:inline" onsubmit="return confirm('이 배너를 삭제할까요?');"><input type="hidden" name="token" value=""><input type="hidden" name="mode" value="delete"><input type="hidden" name="bn_id" value="<?php echo (int) $b['bn_id']; ?>"><button type="submit" class="btn btn_02">삭제</button></form>
      </td>
    </tr>
    <?php } ?>
    <?php if (!$list) { ?><tr><td colspan="8" class="empty_table">배너가 없습니다.</td></tr><?php } ?>
    </tbody>
  </table>
</div>

<h2 class="h2_frm" id="bn-form"><?php echo $edit ? '배너 수정' : '배너 추가'; ?></h2>
<form method="post" enctype="multipart/form-data" class="bsns-form">
<input type="hidden" name="token" value=""><input type="hidden" name="mode" value="save"><input type="hidden" name="bn_id" value="<?php echo (int) $v('bn_id', 0); ?>">
<div class="tbl_frm01 tbl_wrap"><table>
  <tr><th scope="row"><label for="bn_position">위치</label></th><td><select name="bn_position" id="bn_position"><?php foreach ($positions as $k => $l) { ?><option value="<?php echo $k; ?>"<?php echo $v('bn_position', 'rail') === $k ? ' selected' : ''; ?>><?php echo $l; ?></option><?php } ?></select></td></tr>
  <tr><th scope="row"><label for="bn_title">제목</label></th><td><input type="text" name="bn_title" id="bn_title" class="frm_input" size="50" maxlength="100" required value="<?php echo bsns_h($v('bn_title')); ?>"></td></tr>
  <tr><th scope="row"><label for="bn_desc">설명</label></th><td><input type="text" name="bn_desc" id="bn_desc" class="frm_input" size="70" maxlength="200" value="<?php echo bsns_h($v('bn_desc')); ?>"></td></tr>
  <tr><th scope="row"><label for="bn_image">이미지</label></th><td><input type="file" name="bn_image" id="bn_image" accept="image/jpeg,image/png,image/webp,image/gif"> <span class="frm_info">JPG·PNG·WebP·GIF, 5MB 이하(가로 1600px 로 줄여 저장). 없으면 배경색 위에 글자만 나옵니다.</span>
    <?php if ($v('bn_image')) { ?><br><img class="bsns-thumb" src="<?php echo bsns_h(bsns_data_url($v('bn_image'))); ?>" alt=""> <label><input type="checkbox" name="del_image" value="1"> 이미지 삭제</label><?php } ?></td></tr>
  <tr><th scope="row"><label for="bn_link">링크</label></th><td><input type="text" name="bn_link" id="bn_link" class="frm_input" size="70" value="<?php echo bsns_h($v('bn_link')); ?>" placeholder="https:// 또는 /sns/challenge.php"> <label><input type="checkbox" name="bn_new_win" value="1"<?php echo $v('bn_new_win') ? ' checked' : ''; ?>> 새 창</label></td></tr>
  <tr><th scope="row"><label for="bn_bg">배경색</label></th><td><input type="text" name="bn_bg" id="bn_bg" class="frm_input" size="10" value="<?php echo bsns_h($v('bn_bg', '#6e203e')); ?>" placeholder="#6e203e"></td></tr>
  <tr><th scope="row">기간</th><td><input type="datetime-local" name="bn_start" value="<?php echo $v('bn_start') ? str_replace(' ', 'T', substr($v('bn_start'), 0, 16)) : ''; ?>"> ~ <input type="datetime-local" name="bn_end" value="<?php echo $v('bn_end') ? str_replace(' ', 'T', substr($v('bn_end'), 0, 16)) : ''; ?>"> <span class="frm_info">비우면 제한 없음</span></td></tr>
  <tr><th scope="row"><label for="bn_order">순서</label></th><td><input type="number" name="bn_order" id="bn_order" class="frm_input" value="<?php echo (int) $v('bn_order', 0); ?>" style="width:80px"> <label><input type="checkbox" name="bn_use" value="1"<?php echo $v('bn_use', 1) ? ' checked' : ''; ?>> 사용</label></td></tr>
</table></div>
<div class="btn_confirm01 btn_confirm"><input type="submit" value="저장" class="btn_submit"><?php if ($edit) { ?> <a href="./bsns_banners.php" class="btn btn_02">새로 추가</a><?php } ?></div>
</form>
<?php
include_once('./admin.tail.php');
