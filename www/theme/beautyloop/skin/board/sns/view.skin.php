<?php
/** SNS 게시판 글 보기 — 사진 전체 · 본문 · 투표 · 태그 · 좋아요/저장/공유/신고 · 수정/삭제 · 댓글(대댓글·답변 채택) */
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

$viewer = $is_member ? $member['mb_id'] : '';
$bl_blind = bsns_is_blind($bo_table, $view['wr_id']);
$bl_card = bsns_prepare_cards(array(array_merge($view, array('bo_table' => $bo_table))), $viewer, array('images' => 0, 'comments' => 0, 'excerpt' => 0));
$bl_card = $bl_card[0];
$bl_images = bsns_post_images($bo_table, $view['wr_id'], 10, 1080);
$bl_tags = bsns_post_tags($bo_table, $view['wr_id']);
$bl_author = bsns_member($view['mb_id']);
$bl_profile = bsns_profile_url($view['mb_id']);
$bl_accept = $bo_table === bsns_qna_board() ? bsns_accept_get($bo_table, $view['wr_id']) : null;
$bl_content = bsns_linkify_tags($view['content']); // conv_content 로 이미 이스케이프·자동 링크된 본문
?>
<p class="back-link"><a href="<?php echo $list_href; ?>"><i class="fa fa-angle-left" aria-hidden="true"></i> <?php echo get_text($board['bo_subject']); ?></a></p>

<article class="post post-view" id="post-<?php echo $bo_table . '-' . (int) $view['wr_id']; ?>" data-bo="<?php echo $bo_table; ?>" data-wr="<?php echo (int) $view['wr_id']; ?>">
  <header class="post-head">
    <a href="<?php echo bsns_h($bl_profile); ?>" tabindex="-1" aria-hidden="true"><?php echo bsns_avatar_html($view['mb_id'], $bl_card['nick'], 44); ?></a>
    <div class="who">
      <a href="<?php echo bsns_h($bl_profile); ?>"><strong><?php echo get_text($bl_card['nick']); ?></strong></a>
      <small><time datetime="<?php echo date('c', strtotime($view['wr_datetime'])); ?>"><?php echo bsns_h($bl_card['ago']); ?></time> · 조회 <?php echo number_format($view['wr_hit']); ?><?php if ($bl_card['skin_type']) { ?> · <?php echo bsns_h($bl_card['skin_type']); ?> 피부<?php } ?></small>
    </div>
    <?php if ($view['ca_name'] !== '') { ?><a class="category" href="<?php echo bsns_h(get_pretty_url($bo_table, '', 'sca=' . urlencode($view['ca_name']))); ?>"><?php echo bsns_h($view['ca_name']); ?></a><?php } ?>
    <?php if ($viewer && $viewer !== $view['mb_id']) { $bl_following = bsns_is_following($viewer, $view['mb_id']); ?>
    <button class="pill follow-btn" type="button" data-action="follow" data-mb="<?php echo bsns_h($view['mb_id']); ?>" aria-pressed="<?php echo $bl_following ? 'true' : 'false'; ?>"><?php echo $bl_following ? '팔로잉' : '팔로우'; ?></button>
    <?php } ?>
  </header>

  <h1 class="post-title view-title"><?php echo get_text($view['wr_subject']); ?><?php if ($bl_accept) { ?> <span class="badge-accepted">채택 완료</span><?php } ?></h1>

  <?php if ($bl_blind && !$is_admin) { ?>
  <p class="empty">운영 정책에 따라 가려진 글이에요.</p>
  <?php } else { ?>
  <?php if ($bl_blind) { ?><p class="notice-strip"><b>블라인드</b> 관리자에게만 보이는 글이에요(관리자 › 신고 관리에서 해제).</p><?php } ?>
  <?php if ($bl_images) { $n = count($bl_images); ?>
  <div class="media-wrap">
    <div class="media" data-media tabindex="0" aria-label="사진 <?php echo $n; ?>장<?php echo $n > 1 ? ', 옆으로 넘겨 보기' : ''; ?>">
      <?php foreach ($bl_images as $i => $im) { ?>
      <img src="<?php echo bsns_h($im['thumb']); ?>" width="<?php echo (int) $im['w']; ?>" height="<?php echo (int) $im['h']; ?>" alt="<?php echo bsns_h($im['alt'] ? $im['alt'] : $view['wr_subject'] . ' 사진 ' . ($i + 1)); ?>"<?php echo $i ? ' loading="lazy"' : ''; ?> decoding="async">
      <?php } ?>
    </div>
    <?php if ($n > 1) { ?>
    <span class="media-count" data-media-count>1/<?php echo $n; ?></span>
    <div class="media-dots" aria-hidden="true"><?php for ($i = 0; $i < $n; $i++) { ?><i<?php echo $i === 0 ? ' class="on"' : ''; ?>></i><?php } ?></div>
    <?php } ?>
  </div>
  <?php } ?>
  <div class="post-body view-body"><?php echo $bl_content; ?></div>
  <?php if ($bl_card['poll']) bsns_render('poll', array('poll' => $bl_card['poll'])); ?>
  <?php if ($bl_tags) { ?>
  <div class="tag-cloud view-tags"><?php foreach ($bl_tags as $t) { ?><a href="<?php echo bsns_h(bsns_tag_url($t)); ?>">#<?php echo bsns_h($t); ?></a><?php } ?></div>
  <?php } ?>
  <?php } ?>

  <div class="actions">
    <button type="button" data-action="like" aria-pressed="<?php echo $bl_card['liked'] ? 'true' : 'false'; ?>" aria-label="좋아요">
      <i class="fa <?php echo $bl_card['liked'] ? 'fa-heart' : 'fa-heart-o'; ?>" aria-hidden="true"></i> <span data-like-count><?php echo number_format($bl_card['likes']); ?></span>
    </button>
    <a href="#bo_vc"><i class="fa fa-comment-o" aria-hidden="true"></i> <?php echo number_format($view['wr_comment']); ?></a>
    <button type="button" data-action="save" aria-pressed="<?php echo $bl_card['saved'] ? 'true' : 'false'; ?>"><i class="fa <?php echo $bl_card['saved'] ? 'fa-bookmark' : 'fa-bookmark-o'; ?>" aria-hidden="true"></i><span class="label"> <?php echo $bl_card['saved'] ? '저장됨' : '저장'; ?></span></button>
    <button type="button" data-action="share" data-url="<?php echo bsns_h(get_pretty_url($bo_table, $view['wr_id'])); ?>" data-title="<?php echo bsns_h($view['wr_subject']); ?>"><i class="fa fa-share-alt" aria-hidden="true"></i><span class="label"> 공유</span></button>
    <span class="spacer"></span>
    <?php if ($update_href) { ?><a class="subtle" href="<?php echo $update_href; ?>">수정</a><?php } ?>
    <?php if ($delete_href) { ?><a class="subtle danger" href="<?php echo $delete_href; ?>" onclick="del(this.href); return false;">삭제</a><?php } ?>
    <?php if ($viewer && $viewer !== $view['mb_id']) { ?><button type="button" class="subtle" data-action="report">신고</button><?php } ?>
  </div>
</article>

<?php if ($prev_href || $next_href) { ?>
<nav class="prev-next" aria-label="이전·다음 글">
  <?php if ($prev_href) { ?><a href="<?php echo $prev_href; ?>"><small>이전 글</small><?php echo get_text(cut_str($prev_wr_subject, 40)); ?></a><?php } ?>
  <?php if ($next_href) { ?><a href="<?php echo $next_href; ?>"><small>다음 글</small><?php echo get_text(cut_str($next_wr_subject, 40)); ?></a><?php } ?>
</nav>
<?php } ?>

<?php
// 댓글(그누보드 view_comment.php → 이 스킨의 view_comment.skin.php)
$bl_view_mb_id = $view['mb_id'];
if (!($bl_blind && !$is_admin)) include_once(G5_BBS_PATH . '/view_comment.php');
