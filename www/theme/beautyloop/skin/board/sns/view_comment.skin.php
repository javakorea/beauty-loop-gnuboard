<?php
// 2026-11-30 팀모카(teammoca) 수정 — 댓글 폼·토큰 로직은 유지하고 화면·답변 채택·신고·블라인드를 더함. 원본: 그누보드 5.6.57 theme/basic/skin/board/basic/view_comment.skin.php (LGPL-2.1, LICENSE.txt)
/**
 * 댓글·대댓글(질문 게시판은 「답변」) — 그누보드 댓글 폼·토큰·답글 위치 이동 로직은 basic 스킨 그대로 두고 모양만 바꿨다.
 * 더한 것: 프로필 사진 · 답변 채택(질문 작성자) · 신고 · 블라인드 댓글 가림
 */
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

$bl_is_qna = $bo_table === bsns_qna_board();
$bl_word = $bl_is_qna ? '답변' : '댓글';
$bl_accept = $bl_is_qna ? bsns_accept_get($bo_table, $wr_id) : null;
$bl_owner = isset($bl_view_mb_id) ? $bl_view_mb_id : $view['mb_id'];
$bl_can_accept = $bl_is_qna && !$bl_accept && $is_member && $member['mb_id'] === $bl_owner;
$bl_blind = bsns_blind_keys();
?>
<script>
// 글자수 제한
var char_min = parseInt(<?php echo $comment_min ?>); // 최소
var char_max = parseInt(<?php echo $comment_max ?>); // 최대
</script>
<section id="bo_vc" class="comments-box" data-bo="<?php echo $bo_table; ?>" data-wr="<?php echo (int) $wr_id; ?>" aria-label="<?php echo $bl_word; ?> 목록">
  <h2 class="section-title"><?php echo $bl_word; ?> <?php echo number_format($view['wr_comment']); ?></h2>
  <?php if ($bl_can_accept && count($list)) { ?><p class="hint">도움이 된 답변에 「채택」을 눌러 주세요. 답변자에게 포인트가 지급돼요.</p><?php } ?>
  <?php
  $cmt_amt = count($list);
  // 채택된 답변을 맨 위에 한 번 더 보여 준다
  if ($bl_accept) {
      foreach ($list as $row) if ((int) $row['wr_id'] === (int) $bl_accept['co_id']) { ?>
  <div class="accepted-box">
    <span class="badge-accepted">채택된 답변</span>
    <p><strong><?php echo get_text($row['wr_name']); ?></strong> · <?php echo $row['content']; ?></p>
  </div>
  <?php } } ?>
  <?php
  for ($i = 0; $i < $cmt_amt; $i++) {
      $comment_id = $list[$i]['wr_id'];
      $cmt_depth = strlen($list[$i]['wr_comment_reply']);
      $comment = $list[$i]['content'];
      $c_reply_href = $comment_common_url . '&amp;c_id=' . $comment_id . '&amp;w=c#bo_vc_w';
      $c_edit_href = $comment_common_url . '&amp;c_id=' . $comment_id . '&amp;w=cu#bo_vc_w';
      $is_accepted = $bl_accept && (int) $bl_accept['co_id'] === (int) $comment_id;
      $is_blind = isset($bl_blind[$bo_table . ':' . $comment_id]);
      $c_mb = bsns_member($list[$i]['mb_id']);
      $c_nick = $c_mb ? $c_mb['mb_nick'] : $list[$i]['wr_name'];
  ?>
  <article id="c_<?php echo $comment_id ?>" class="comment<?php echo $cmt_depth ? ' reply depth-' . min($cmt_depth, 3) : ''; ?><?php echo $is_accepted ? ' is-accepted' : ''; ?>">
    <a class="c-avatar" href="<?php echo $list[$i]['mb_id'] ? bsns_h(bsns_profile_url($list[$i]['mb_id'])) : '#'; ?>" tabindex="-1" aria-hidden="true"><?php echo bsns_avatar_html($list[$i]['mb_id'], $c_nick, $cmt_depth ? 28 : 34); ?></a>
    <div class="c-main">
      <header>
        <?php if ($list[$i]['mb_id']) { ?><a href="<?php echo bsns_h(bsns_profile_url($list[$i]['mb_id'])); ?>"><strong><?php echo get_text($c_nick); ?></strong></a><?php } else { ?><strong><?php echo get_text($c_nick); ?></strong><?php } ?>
        <?php if ($list[$i]['mb_id'] && $list[$i]['mb_id'] === $bl_owner) { ?><span class="c-author">작성자</span><?php } ?>
        <?php if ($is_accepted) { ?><span class="badge-accepted">채택</span><?php } ?>
        <time datetime="<?php echo date('c', strtotime($list[$i]['datetime'])); ?>"><?php echo bsns_h(bsns_ago($list[$i]['datetime'])); ?></time>
      </header>
      <div class="cmt_contents">
        <?php if ($is_blind && !$is_admin) { ?>
        <p class="muted">운영 정책에 따라 가려진 <?php echo $bl_word; ?>이에요.</p>
        <?php } else { ?>
        <p><?php if (strstr($list[$i]['wr_option'], "secret")) { ?><i class="fa fa-lock" aria-hidden="true"></i> <?php } ?><?php echo bsns_linkify_tags($comment); ?></p>
        <?php } ?>
        <?php
        if (($list[$i]['is_reply'] || $list[$i]['is_edit'] || $list[$i]['is_del']) && $w == 'cu') {
            $sql = " select wr_id, wr_content, mb_id from $write_table where wr_id = '$c_id' and wr_is_comment = '1' ";
            $cmt = sql_fetch($sql);
            if (isset($cmt)) {
                if (!($is_admin || ($member['mb_id'] == $cmt['mb_id'] && $cmt['mb_id']))) $cmt['wr_content'] = '';
                $c_wr_content = $cmt['wr_content'];
            }
        }
        ?>
      </div>
      <div class="c-actions">
        <?php if ($list[$i]['is_reply']) { ?><a href="<?php echo $c_reply_href; ?>" onclick="comment_box('<?php echo $comment_id ?>', 'c'); return false;">답글</a><?php } ?>
        <?php if ($list[$i]['is_edit']) { ?><a href="<?php echo $c_edit_href; ?>" onclick="comment_box('<?php echo $comment_id ?>', 'cu'); return false;">수정</a><?php } ?>
        <?php if ($list[$i]['is_del']) { ?><a href="<?php echo $list[$i]['del_link']; ?>" onclick="return comment_delete();">삭제</a><?php } ?>
        <?php if ($bl_can_accept && !$cmt_depth && $list[$i]['mb_id'] && $list[$i]['mb_id'] !== $member['mb_id']) { ?><button type="button" class="accept-btn" data-action="accept" data-co="<?php echo (int) $comment_id; ?>">채택</button><?php } ?>
        <?php if ($is_member && $list[$i]['mb_id'] !== $member['mb_id']) { ?><button type="button" data-action="report" data-co="<?php echo (int) $comment_id; ?>">신고</button><?php } ?>
      </div>
      <span id="edit_<?php echo $comment_id ?>" class="bo_vc_w"></span><!-- 수정 -->
      <span id="reply_<?php echo $comment_id ?>" class="bo_vc_w"></span><!-- 답글 -->
      <input type="hidden" value="<?php echo strstr($list[$i]['wr_option'], "secret") ?>" id="secret_comment_<?php echo $comment_id ?>">
      <textarea id="save_comment_<?php echo $comment_id ?>" style="display:none"><?php echo get_text($list[$i]['content1'], 0) ?></textarea>
    </div>
  </article>
  <?php } ?>
  <?php if ($i == 0) { ?><p class="empty" id="bo_vc_empty">아직 <?php echo $bl_word; ?>이 없어요.<?php echo $is_comment_write ? ' 첫 ' . $bl_word . '을 남겨 보세요.' : ''; ?></p><?php } ?>
</section>

<?php if ($is_comment_write) {
    if ($w == '') $w = 'c';
?>
<aside id="bo_vc_w" class="bo_vc_w comment-write">
  <h2 class="sound_only"><?php echo $bl_word; ?> 쓰기</h2>
  <form name="fviewcomment" id="fviewcomment" action="<?php echo $comment_action_url; ?>" onsubmit="return fviewcomment_submit(this);" method="post" autocomplete="off">
  <input type="hidden" name="w" value="<?php echo $w ?>" id="w">
  <input type="hidden" name="bo_table" value="<?php echo $bo_table ?>">
  <input type="hidden" name="wr_id" value="<?php echo $wr_id ?>">
  <input type="hidden" name="comment_id" value="<?php echo $c_id ?>" id="comment_id">
  <input type="hidden" name="sca" value="<?php echo $sca ?>">
  <input type="hidden" name="sfl" value="<?php echo $sfl ?>">
  <input type="hidden" name="stx" value="<?php echo $stx ?>">
  <input type="hidden" name="spt" value="<?php echo $spt ?>">
  <input type="hidden" name="page" value="<?php echo $page ?>">
  <input type="hidden" name="is_good" value="">
  <label for="wr_content" class="sound_only"><?php echo $bl_word; ?> 내용</label>
  <?php if ($comment_min || $comment_max) { ?><strong id="char_cnt"><span id="char_count"></span>글자</strong><?php } ?>
  <textarea id="wr_content" name="wr_content" maxlength="2000" required class="required" rows="3" placeholder="<?php echo $bl_is_qna ? '경험을 바탕으로 답변해 주세요' : '따뜻한 댓글을 남겨 주세요'; ?>"
  <?php if ($comment_min || $comment_max) { ?>onkeyup="check_byte('wr_content', 'char_count');"<?php } ?>><?php echo get_text($c_wr_content); ?></textarea>
  <?php if ($comment_min || $comment_max) { ?><script> check_byte('wr_content', 'char_count'); </script><?php } ?>
  <div class="comment-write-foot">
    <?php if ($is_guest) { ?>
    <input type="text" name="wr_name" value="<?php echo get_cookie("ck_sns_name"); ?>" id="wr_name" required class="frm_input required" size="12" placeholder="이름">
    <input type="password" name="wr_password" id="wr_password" required class="frm_input required" size="12" placeholder="비밀번호">
    <?php echo $captcha_html; ?>
    <?php } ?>
    <label class="secret-chk"><input type="checkbox" name="wr_secret" value="secret" id="wr_secret"> 비밀<?php echo $bl_word; ?></label>
    <button type="submit" id="btn_submit" class="primary"><?php echo $bl_word; ?> 등록</button>
  </div>
  </form>
</aside>

<script>
var save_before = '';
var save_html = document.getElementById('bo_vc_w').innerHTML;

function fviewcomment_submit(f)
{
    var pattern = /(^\s*)|(\s*$)/g;
    f.is_good.value = 0;
    var content = "";
    $.ajax({
        url: g5_bbs_url+"/ajax.filter.php", type: "POST",
        data: { "subject": "", "content": f.wr_content.value },
        dataType: "json", async: false, cache: false,
        success: function(data) { content = data.content; }
    });
    if (content) { alert("내용에 금지단어('"+content+"')가 포함되어있습니다"); f.wr_content.focus(); return false; }
    document.getElementById('wr_content').value = document.getElementById('wr_content').value.replace(pattern, "");
    if (char_min > 0 || char_max > 0) {
        check_byte('wr_content', 'char_count');
        var cnt = parseInt(document.getElementById('char_count').innerHTML);
        if (char_min > 0 && char_min > cnt) { alert("<?php echo $bl_word; ?>은 "+char_min+"글자 이상 쓰셔야 합니다."); return false; }
        else if (char_max > 0 && char_max < cnt) { alert("<?php echo $bl_word; ?>은 "+char_max+"글자 이하로 쓰셔야 합니다."); return false; }
    } else if (!document.getElementById('wr_content').value) {
        alert("<?php echo $bl_word; ?>을 입력해 주세요."); return false;
    }
    if (typeof(f.wr_name) != 'undefined') {
        f.wr_name.value = f.wr_name.value.replace(pattern, "");
        if (f.wr_name.value == '') { alert('이름이 입력되지 않았습니다.'); f.wr_name.focus(); return false; }
    }
    if (typeof(f.wr_password) != 'undefined') {
        f.wr_password.value = f.wr_password.value.replace(pattern, "");
        if (f.wr_password.value == '') { alert('비밀번호가 입력되지 않았습니다.'); f.wr_password.focus(); return false; }
    }
    <?php if ($is_guest) echo chk_captcha_js(); ?>
    set_comment_token(f);
    document.getElementById("btn_submit").disabled = "disabled";
    return true;
}

function comment_box(comment_id, work)
{
    var el_id, respond = document.getElementById('fviewcomment');
    if (comment_id) el_id = (work == 'c') ? 'reply_' + comment_id : 'edit_' + comment_id;
    else el_id = 'bo_vc_w';
    if (save_before != el_id) {
        if (save_before) document.getElementById(save_before).style.display = 'none';
        document.getElementById(el_id).style.display = '';
        document.getElementById(el_id).appendChild(respond);
        document.getElementById('wr_content').value = '';
        if (work == 'cu') {
            document.getElementById('wr_content').value = document.getElementById('save_comment_' + comment_id).value;
            if (typeof char_count != 'undefined') check_byte('wr_content', 'char_count');
            document.getElementById('wr_secret').checked = !!document.getElementById('secret_comment_'+comment_id).value;
        }
        document.getElementById('comment_id').value = comment_id;
        document.getElementById('w').value = work;
        document.getElementById('btn_submit').textContent = work == 'cu' ? '수정 완료' : (comment_id ? '답글 등록' : '<?php echo $bl_word; ?> 등록');
        if (save_before) $("#captcha_reload").trigger("click");
        save_before = el_id;
        if (comment_id) document.getElementById('wr_content').focus();
    }
}

function comment_delete()
{
    return confirm("이 <?php echo $bl_word; ?>을 삭제할까요?");
}

comment_box('', 'c');
</script>
<?php } elseif (!$is_member) { ?>
<p class="empty"><a href="<?php echo G5_BBS_URL; ?>/login.php?url=<?php echo urlencode(get_pretty_url($bo_table, $wr_id)); ?>">로그인</a>하면 <?php echo $bl_word; ?>을 남길 수 있어요.</p>
<?php } ?>
