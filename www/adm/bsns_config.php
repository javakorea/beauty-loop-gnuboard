<?php
/** 뷰티 SNS › SNS 설정 — 운영 값 · 설치·점검 실행 · 샘플 데이터 · 서버 환경 점검 */
$sub_menu = '810800';
include_once('./_common.php');
auth_check_menu($auth, $sub_menu, 'r');
add_stylesheet('<link rel="stylesheet" href="' . G5_PLUGIN_URL . '/bsns/adm.css">', 10);
$keys = array(
    'site_slogan'        => array('한 줄 소개', '검색엔진 설명·사이드 아래에 보입니다.'),
    'feed_page_rows'     => array('피드 한 번에 불러올 글 수', '무한 스크롤 한 묶음(4~30).'),
    'accept_point'       => array('답변 채택 포인트', '채택된 답변 작성자에게 주는 포인트(0이면 안 줌).'),
    'report_blind_count' => array('자동 블라인드 신고 수', '같은 글·댓글에 미처리 신고가 이 수 이상이면 자동으로 가립니다(0이면 끔).'),
    'poll_boards'        => array('투표를 붙일 수 있는 게시판', '게시판 아이디를 쉼표로(예: talk,pick).'),
    'qna_board'          => array('답변 채택 게시판', '게시판 아이디 하나(예: qna).'),
);
$log = array();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_admin_token();
    if ($is_admin !== 'super') alert('최고관리자만 바꿀 수 있습니다.');
    $mode = bsns_in('mode', 'post');
    if ($mode === 'install') {
        include_once G5_PLUGIN_PATH . '/bsns/install.php';
        bsns_install(function ($m) use (&$log) { $log[] = $m; });
    } elseif ($mode === 'seed') {
        include_once G5_PLUGIN_PATH . '/bsns/seed.php';
        bsns_seed(function ($m) use (&$log) { $log[] = $m; });
    } else {
        foreach ($keys as $k => $x) {
            $v = bsns_in($k, 'post');
            if ($k === 'feed_page_rows') $v = (string) max(4, min(30, (int) $v));
            if (in_array($k, array('accept_point', 'report_blind_count'), true)) $v = (string) max(0, (int) $v);
            if (in_array($k, array('poll_boards', 'qna_board'), true)) $v = implode(',', array_filter(array_map('bsns_id', explode(',', $v))));
            bsns_set_cfg($k, cut_str($v, 200, ''));
        }
        bsns_admin_done('설정을 저장했습니다.', './bsns_config.php');
    }
}
$g5['title'] = 'SNS 설정';
include_once('./admin.head.php');
echo bsns_admin_flash();
$seeded = bsns_cfg('seeded');
$ext = array('gd', 'mbstring', 'mysqli', 'openssl', 'fileinfo', 'exif', 'curl');
?>
<?php if ($log) { ?><div class="local_desc01 local_desc"><p><b>실행 결과</b><br><?php echo implode('<br>', array_map('bsns_h', $log)); ?></p></div><?php } ?>

<form method="post" class="bsns-form">
<input type="hidden" name="token" value=""><input type="hidden" name="mode" value="save">
<section>
  <h2 class="h2_frm">운영 값</h2>
  <div class="tbl_frm01 tbl_wrap"><table>
    <?php foreach ($keys as $k => $x) { ?>
    <tr><th scope="row"><label for="cf_<?php echo $k; ?>"><?php echo $x[0]; ?></label></th>
      <td><input type="text" name="<?php echo $k; ?>" id="cf_<?php echo $k; ?>" class="frm_input" size="50" value="<?php echo bsns_h(bsns_cfg($k)); ?>"> <span class="frm_info"><?php echo $x[1]; ?></span></td></tr>
    <?php } ?>
    <tr><th scope="row">피드에 모이는 게시판</th><td><?php echo bsns_h(bsns_cfg('feed_boards')); ?> <a href="./bsns_categories.php" class="btn btn_03">카테고리 관리에서 변경</a></td></tr>
  </table></div>
  <div class="btn_confirm01 btn_confirm"><input type="submit" value="저장" class="btn_submit"></div>
</section>
</form>

<section>
  <h2 class="h2_frm">설치·점검 · 샘플 데이터</h2>
  <div class="local_desc01 local_desc">
    <p><b>설치·점검 실행</b>: SNS 테이블·게시판(feed·talk·qna·pick)·테마·환경설정을 맞춥니다. 몇 번 실행해도 같은 결과이며, 관리자가 바꾼 분류는 유지됩니다. 새 버전을 올린 뒤에도 한 번 실행하세요.</p>
    <p><b>샘플 데이터</b>: 시험 회원 8명(soyun · lumi · hari · dawon · minji · grace · jiho · tester)과 글·댓글·투표·기록·배너를 넣습니다(한 번만). <b>정식 오픈 전에는 시험 회원을 지우세요</b>(회원관리).</p>
    <?php if ($seeded && $is_admin === 'super' && bsns_cfg('seed_password')) { ?><p>시험 계정 비밀번호(최고관리자에게만 보임): <code><?php echo bsns_h(bsns_cfg('seed_password')); ?></code></p><?php } ?>
  </div>
  <form method="post" style="display:inline"><input type="hidden" name="token" value=""><input type="hidden" name="mode" value="install"><input type="submit" value="설치·점검 실행" class="btn_submit"></form>
  <form method="post" style="display:inline" onsubmit="return confirm('샘플 데이터(시험 회원·글)를 넣을까요?');"><input type="hidden" name="token" value=""><input type="hidden" name="mode" value="seed"><input type="submit" value="<?php echo $seeded ? '샘플 데이터 들어 있음(' . substr($seeded, 0, 10) . ')' : '샘플 데이터 넣기'; ?>" class="btn btn_02"<?php echo $seeded ? ' disabled' : ''; ?>></form>
</section>

<section>
  <h2 class="h2_frm">서버 환경</h2>
  <div class="tbl_frm01 tbl_wrap"><table class="bsns-env">
    <tr><th scope="row">PHP</th><td><?php echo PHP_VERSION; ?> <?php echo version_compare(PHP_VERSION, '7.4', '>=') ? '✓' : '⚠ 7.4 이상 필요'; ?></td></tr>
    <tr><th scope="row">DB</th><td><?php $d = sql_fetch(" select version() as v "); echo bsns_h($d['v']); ?> · 문자셋 <?php echo G5_DB_CHARSET; ?></td></tr>
    <tr><th scope="row">확장</th><td><?php foreach ($ext as $e) echo $e . (extension_loaded($e) ? ' ✓ ' : ' ✗ ') . ' · '; ?></td></tr>
    <tr><th scope="row">업로드 한도</th><td>upload_max_filesize <?php echo ini_get('upload_max_filesize'); ?> · post_max_size <?php echo ini_get('post_max_size'); ?> <?php echo (int) ini_get('upload_max_filesize') >= 10 ? '✓' : '⚠ 10MB 이상 권장'; ?></td></tr>
    <tr><th scope="row">HTTPS</th><td><?php echo (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? '사용 중 ✓' : '사용 안 함 — 운영 도메인에 SSL 을 연결하세요'; ?></td></tr>
    <tr><th scope="row">메일</th><td><?php echo $config['cf_email_use'] ? '사용' : '사용 안 함'; ?> · PHP mail() <?php echo function_exists('mail') ? '있음' : '없음'; ?> — <a href="./config_form.php#anc_cf_mail">기본환경설정 › 메일 환경</a></td></tr>
    <tr><th scope="row">버전</th><td>그누보드 <?php echo G5_GNUBOARD_VER; ?> · 뷰티 SNS <?php echo BSNS_VERSION; ?> · 테마 <?php echo bsns_h($config['cf_theme']); ?></td></tr>
  </table></div>
</section>
<?php
include_once('./admin.tail.php');
