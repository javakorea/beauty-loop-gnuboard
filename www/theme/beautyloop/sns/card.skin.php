<?php
/** 피드 카드 한 장 — $card (bsns_prepare_cards 의 한 항목) */
if (!defined('_GNUBOARD_')) exit;
$c = $card;
$profile = bsns_profile_url($c['mb_id']);
$img_count = count($c['images']);
?>
<article class="post" id="post-<?php echo bsns_h($c['bo_table'] . '-' . $c['wr_id']); ?>" data-bo="<?php echo bsns_h($c['bo_table']); ?>" data-wr="<?php echo (int) $c['wr_id']; ?>">
  <header class="post-head">
    <a href="<?php echo bsns_h($profile); ?>" tabindex="-1" aria-hidden="true"><?php echo bsns_avatar_html($c['mb_id'], $c['nick'], 38); ?></a>
    <div class="who">
      <a href="<?php echo bsns_h($profile); ?>"><strong><?php echo get_text($c['nick']); ?></strong></a>
      <small><time datetime="<?php echo bsns_h(date('c', strtotime($c['datetime']))); ?>"><?php echo bsns_h($c['ago']); ?></time><?php if ($c['skin_type']) { ?> · <?php echo bsns_h($c['skin_type']); ?> 피부<?php } ?></small>
    </div>
    <a class="category" href="<?php echo bsns_h(get_pretty_url($c['bo_table'], '', $c['ca_name'] !== '' ? 'sca=' . urlencode($c['ca_name']) : '')); ?>">
      <?php echo bsns_h($c['board']); ?><?php if ($c['ca_name'] !== '') { ?> · <?php echo bsns_h($c['ca_name']); ?><?php } ?>
    </a>
  </header>
  <h2 class="post-title"><a href="<?php echo bsns_h($c['url']); ?>"><?php echo get_text($c['subject']); ?></a><?php if ($c['accepted']) { ?> <span class="badge-accepted">채택 완료</span><?php } ?></h2>
  <p class="post-body"><?php echo $c['body']; ?><?php if ($c['more']) { ?> <a class="more" href="<?php echo bsns_h($c['url']); ?>">더 보기</a><?php } ?></p>
  <?php if ($img_count) { ?>
  <div class="media-wrap">
    <div class="media" data-media tabindex="0" aria-label="사진 <?php echo $img_count; ?>장<?php echo $img_count > 1 ? ', 옆으로 넘겨 보기' : ''; ?>">
      <?php foreach ($c['images'] as $i => $im) { ?>
      <img src="<?php echo bsns_h($im['thumb']); ?>" width="<?php echo (int) $im['w']; ?>" height="<?php echo (int) $im['h']; ?>" alt="<?php echo bsns_h($im['alt'] ? $im['alt'] : $c['subject'] . ' 사진 ' . ($i + 1)); ?>" loading="lazy" decoding="async">
      <?php } ?>
    </div>
    <?php if ($img_count > 1) { ?>
    <span class="media-count" data-media-count>1/<?php echo $img_count; ?></span>
    <div class="media-dots" aria-hidden="true"><?php for ($i = 0; $i < $img_count; $i++) { ?><i<?php echo $i === 0 ? ' class="on"' : ''; ?>></i><?php } ?></div>
    <?php } ?>
  </div>
  <?php } ?>
  <?php if ($c['poll']) bsns_render('poll', array('poll' => $c['poll'])); ?>
  <div class="actions">
    <button type="button" data-action="like" aria-pressed="<?php echo $c['liked'] ? 'true' : 'false'; ?>" aria-label="좋아요">
      <i class="fa <?php echo $c['liked'] ? 'fa-heart' : 'fa-heart-o'; ?>" aria-hidden="true"></i> <span data-like-count><?php echo number_format($c['likes']); ?></span>
    </button>
    <a href="<?php echo bsns_h($c['url']); ?>#bo_vc" aria-label="<?php echo $c['bo_table'] === bsns_qna_board() ? '답변' : '댓글'; ?> <?php echo $c['comment_count']; ?>개">
      <i class="fa fa-comment-o" aria-hidden="true"></i> <?php echo number_format($c['comment_count']); ?>
    </a>
    <button type="button" data-action="save" aria-pressed="<?php echo $c['saved'] ? 'true' : 'false'; ?>" aria-label="저장">
      <i class="fa <?php echo $c['saved'] ? 'fa-bookmark' : 'fa-bookmark-o'; ?>" aria-hidden="true"></i><span class="label"> <?php echo $c['saved'] ? '저장됨' : '저장'; ?></span>
    </button>
    <button type="button" data-action="share" data-url="<?php echo bsns_h($c['url']); ?>" data-title="<?php echo bsns_h($c['subject']); ?>" aria-label="공유">
      <i class="fa fa-share-alt" aria-hidden="true"></i><span class="label"> 공유</span>
    </button>
    <span class="spacer"></span>
    <?php if ($c['can_edit']) { ?>
    <a href="<?php echo G5_BBS_URL; ?>/write.php?w=u&amp;bo_table=<?php echo bsns_h($c['bo_table']); ?>&amp;wr_id=<?php echo (int) $c['wr_id']; ?>" class="subtle">수정</a>
    <?php } elseif (!$c['is_mine']) { ?>
    <button type="button" class="subtle" data-action="report" aria-label="신고">신고</button>
    <?php } ?>
  </div>
  <?php if ($c['comments']) { ?>
  <ul class="comment-preview">
    <?php foreach ($c['comments'] as $cm) { ?>
    <li<?php echo $cm['reply'] ? ' class="reply"' : ''; ?>><a href="<?php echo bsns_h(bsns_profile_url($cm['mb_id'])); ?>"><strong><?php echo get_text($cm['nick']); ?></strong></a> <?php echo bsns_h($cm['text']); ?></li>
    <?php } ?>
    <?php if ($c['comment_count'] > count($c['comments'])) { ?><li><a class="muted" href="<?php echo bsns_h($c['url']); ?>#bo_vc"><?php echo $c['bo_table'] === bsns_qna_board() ? '답변' : '댓글'; ?> <?php echo number_format($c['comment_count']); ?>개 모두 보기</a></li><?php } ?>
  </ul>
  <?php } ?>
</article>
