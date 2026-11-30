<?php
// 2026-11-30 팀모카(teammoca) 수정 — 폼 필드·제출 검사 로직을 바탕으로 사진 여러 장·투표 칸을 더해 새로 씀. 원본: 그누보드 5.6.57 theme/basic/skin/board/basic/write.skin.php (LGPL-2.1, LICENSE.txt)
/**
 * SNS 글쓰기 — 분류 · 제목 · 내용(#해시태그) · 사진 여러 장(미리보기) · (토론·추천 게시판) 투표 만들기
 * 사진은 「사진 추가」에서 한꺼번에 고르면 스크립트가 그누보드 첨부 칸(bf_file[0..n])에 나눠 담는다 — 저장은 그누보드 write_update.php 그대로.
 */
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

$bl_poll_board = in_array($bo_table, bsns_poll_boards(), true);
$bl_poll = ($bl_poll_board && $w === 'u') ? bsns_poll_get($bo_table, $wr_id) : null;
$bl_poll_locked = $bl_poll && $bl_poll['total'] > 0;
$bl_place = array(
    'feed' => "오늘의 루틴이나 써 본 제품 이야기를 들려주세요.\n#해시태그 를 붙이면 같은 관심사끼리 모여요.",
    'talk' => "이야기하고 싶은 주제를 적어 주세요. 아래에서 투표를 붙일 수 있어요.",
    'qna'  => "피부 타입·사용 중인 제품·궁금한 점을 함께 적으면 더 좋은 답변을 받을 수 있어요.",
    'pick' => "추천하는 제품·관리법과 그 이유를 적어 주세요.",
);
$bl_upload_mb = round($board['bo_upload_size'] / 1048576);
?>
<div class="feed-heading">
  <h1><?php echo $w === 'u' ? '글 수정' : get_text($board['bo_subject']) . ' 글쓰기'; ?></h1>
  <a class="btn-ghost" href="<?php echo get_pretty_url($bo_table); ?>">취소</a>
</div>

<section class="view-box write-box">
  <form name="fwrite" id="fwrite" class="bl-form" action="<?php echo $action_url ?>" onsubmit="return fwrite_submit(this);" method="post" enctype="multipart/form-data" autocomplete="off">
  <input type="hidden" name="uid" value="<?php echo get_uniqid(); ?>">
  <input type="hidden" name="w" value="<?php echo $w ?>">
  <input type="hidden" name="bo_table" value="<?php echo $bo_table ?>">
  <input type="hidden" name="wr_id" value="<?php echo $wr_id ?>">
  <input type="hidden" name="sca" value="<?php echo $sca ?>">
  <input type="hidden" name="sfl" value="<?php echo $sfl ?>">
  <input type="hidden" name="stx" value="<?php echo $stx ?>">
  <input type="hidden" name="spt" value="<?php echo $spt ?>">
  <input type="hidden" name="sst" value="<?php echo $sst ?>">
  <input type="hidden" name="sod" value="<?php echo $sod ?>">
  <input type="hidden" name="page" value="<?php echo $page ?>">

  <?php if ($is_category) { ?>
  <label>분류
    <select name="ca_name" id="ca_name" required>
      <option value="">분류를 고르세요</option>
      <?php echo $category_option ?>
    </select>
  </label>
  <?php } ?>

  <?php if ($is_name) { ?>
  <div class="form-row">
    <input type="text" name="wr_name" value="<?php echo $name ?>" id="wr_name" required class="frm_input required" placeholder="이름">
    <?php if ($is_password) { ?><input type="password" name="wr_password" id="wr_password" <?php echo $password_required ?> class="frm_input <?php echo $password_required ?>" placeholder="비밀번호"><?php } ?>
  </div>
  <?php } ?>

  <label>제목
    <input type="text" name="wr_subject" value="<?php echo $subject ?>" id="wr_subject" required class="frm_input required" maxlength="80" placeholder="한 줄로 요약해 주세요">
  </label>

  <label>내용
    <textarea id="wr_content" name="wr_content" required rows="8" maxlength="5000" placeholder="<?php echo bsns_h(isset($bl_place[$bo_table]) ? $bl_place[$bo_table] : '내용을 입력하세요'); ?>"><?php echo $content; ?></textarea>
  </label>

  <?php if ($is_file) { ?>
  <fieldset class="photo-field">
    <legend>사진 <span class="hint">최대 <?php echo (int) $file_count; ?>장 · 장당 <?php echo $bl_upload_mb; ?>MB · JPG·PNG·WebP·GIF</span></legend>
    <div class="photo-grid" data-image-preview>
      <?php for ($i = 0; $i < $file_count; $i++) {
          if ($w === 'u' && !empty($file[$i]['file']) && in_array((int) $file[$i]['image_type'], array(1, 2, 3, 18), true)) { ?>
      <figure class="existing">
        <img src="<?php echo $file[$i]['path'] . '/' . $file[$i]['file']; ?>" alt="<?php echo bsns_h($file[$i]['source']); ?>">
        <label class="del-chk"><input type="checkbox" name="bf_file_del[<?php echo $i; ?>]" value="1" data-keep-del="<?php echo $i; ?>"> 삭제</label>
      </figure>
      <?php } } ?>
    </div>
    <label class="photo-add secondary">
      <i class="fa fa-camera" aria-hidden="true"></i> 사진 추가
      <input type="file" accept="image/jpeg,image/png,image/webp,image/gif" multiple data-image-picker data-max="<?php echo (int) $board['bo_upload_size']; ?>" class="sound_only">
    </label>
    <div class="file-slots" hidden>
      <?php for ($i = 0; $i < $file_count; $i++) {
          $keep = ($w === 'u' && !empty($file[$i]['file'])) ? ' data-keep="1"' : ''; ?>
      <input type="file" name="bf_file[]" data-slot="<?php echo $i; ?>"<?php echo $keep; ?> accept="image/*" tabindex="-1" aria-hidden="true">
      <?php } ?>
    </div>
    <noscript><p class="hint">스크립트를 켜야 사진을 여러 장 고를 수 있어요.</p></noscript>
  </fieldset>
  <?php } ?>

  <?php if ($bl_poll_board) { ?>
  <fieldset class="poll-field">
    <legend class="sound_only">투표</legend>
    <input type="hidden" name="bsns_poll_on" value="<?php echo $bl_poll ? '1' : '0'; ?>">
    <label class="switch"><input type="checkbox" data-poll-toggle <?php echo $bl_poll ? 'checked' : ''; ?>> <i class="fa fa-bar-chart" aria-hidden="true"></i> 투표 붙이기</label>
    <div data-poll-fields hidden>
      <?php if ($bl_poll_locked) { ?><p class="hint">이미 <?php echo (int) $bl_poll['total']; ?>명이 투표해 항목은 바꿀 수 없어요(질문·마감일만 수정).</p><?php } ?>
      <label>투표 질문<input type="text" name="bsns_poll_question" maxlength="120" value="<?php echo $bl_poll ? bsns_h($bl_poll['po_question']) : ''; ?>" placeholder="예: 여러분의 아침 루틴은 몇 단계인가요?"></label>
      <div class="poll-options" data-poll-options>
        <?php $opts = $bl_poll ? $bl_poll['options'] : array(array('op_label' => ''), array('op_label' => ''));
        foreach ($opts as $k => $o) { ?>
        <input type="text" name="bsns_poll_option[]" maxlength="60" value="<?php echo bsns_h($o['op_label']); ?>" placeholder="항목 <?php echo $k + 1; ?>"<?php echo $bl_poll_locked ? ' readonly' : ''; ?>>
        <?php } ?>
      </div>
      <?php if (!$bl_poll_locked) { ?><button type="button" class="btn-ghost" data-poll-add>＋ 항목 추가</button><?php } ?>
      <label>마감일(선택)<input type="date" name="bsns_poll_end" value="<?php echo $bl_poll && $bl_poll['po_end'] ? bsns_h($bl_poll['po_end']) : ''; ?>" min="<?php echo G5_TIME_YMD; ?>"></label>
    </div>
  </fieldset>
  <?php } ?>

  <?php if ($is_notice) { ?>
  <label class="switch"><input type="checkbox" id="notice" name="notice" value="1" <?php echo $notice_checked; ?>> 공지로 올리기</label>
  <?php } ?>

  <?php if ($is_use_captcha) { ?><div class="captcha-row"><?php echo $captcha_html ?></div><?php } ?>

  <div class="write-foot">
    <a class="btn-ghost" href="<?php echo get_pretty_url($bo_table); ?>">취소</a>
    <button type="submit" id="btn_submit" class="primary" accesskey="s"><?php echo $w === 'u' ? '수정 완료' : '올리기'; ?></button>
  </div>
  </form>
</section>

<script>
function fwrite_submit(f)
{
    <?php echo $editor_js; ?>
    var subject = "", content = "";
    $.ajax({
        url: g5_bbs_url+"/ajax.filter.php", type: "POST",
        data: { "subject": f.wr_subject.value, "content": f.wr_content.value },
        dataType: "json", async: false, cache: false,
        success: function(data) { subject = data.subject; content = data.content; }
    });
    if (subject) { alert("제목에 금지단어('"+subject+"')가 포함되어있습니다"); f.wr_subject.focus(); return false; }
    if (content) { alert("내용에 금지단어('"+content+"')가 포함되어있습니다"); f.wr_content.focus(); return false; }
    var poll = document.querySelector('[data-poll-toggle]');
    if (poll && poll.checked) {
        var q = f.bsns_poll_question.value.trim();
        var opts = Array.prototype.filter.call(f.querySelectorAll('input[name="bsns_poll_option[]"]'), function (i) { return i.value.trim() !== ''; });
        if (!q || opts.length < 2) { alert("투표 질문과 항목을 두 개 이상 입력하거나 「투표 붙이기」를 꺼 주세요."); return false; }
    }
    <?php echo $captcha_js; ?>
    document.getElementById("btn_submit").disabled = "disabled";
    return true;
}
</script>
