<?php
/** 둘러보기 — $ca, $cards, $tags */
if (!defined('_GNUBOARD_')) exit;
$icons = array('feed' => 'fa-camera', 'talk' => 'fa-comments-o', 'qna' => 'fa-question-circle-o', 'pick' => 'fa-star-o');
$desc = array('feed' => '사진 중심 뷰티 피드', 'talk' => '주제별 토론·투표', 'qna' => '묻고 답하고 채택', 'pick' => '제품·관리법 추천');
?>
<div class="feed-heading"><h1>둘러보기</h1></div>
<div class="board-tiles">
  <?php foreach (bsns_boards() as $bo => $b) { ?>
  <a href="<?php echo get_pretty_url($bo); ?>"><i class="fa <?php echo isset($icons[$bo]) ? $icons[$bo] : 'fa-th'; ?>" aria-hidden="true"></i><strong><?php echo get_text($b['bo_subject']); ?></strong><small><?php echo isset($desc[$bo]) ? $desc[$bo] : ''; ?></small></a>
  <?php } ?>
  <a href="<?php echo BSNS_URL; ?>/challenge.php"><i class="fa fa-trophy" aria-hidden="true"></i><strong>챌린지</strong><small>기록하며 함께 습관 만들기</small></a>
</div>
<?php if ($tags) { ?>
<h2 class="section-title">지금 많이 보는 태그</h2>
<div class="tag-cloud" style="margin-bottom:14px"><?php foreach ($tags as $t) { ?><a href="<?php echo bsns_h(bsns_tag_url($t['tg_name'])); ?>">#<?php echo bsns_h($t['tg_name']); ?> <small class="muted"><?php echo (int) $t['cnt']; ?></small></a><?php } ?></div>
<?php } ?>
<nav class="feed-controls chips" aria-label="분류">
  <a class="chip" href="?"<?php echo $ca === '' ? ' aria-current="page"' : ''; ?>>전체</a>
  <?php foreach (bsns_categories() as $c) { ?><a class="chip" href="?ca=<?php echo urlencode($c); ?>"<?php echo $ca === $c ? ' aria-current="page"' : ''; ?>><?php echo bsns_h($c); ?></a><?php } ?>
</nav>
<h2 class="section-title">인기 게시물</h2>
<?php if ($cards) { ?>
<div class="grid-3">
  <?php foreach ($cards as $c) { ?>
  <a href="<?php echo bsns_h($c['url']); ?>" aria-label="<?php echo bsns_h($c['subject']); ?>">
    <?php if ($c['images']) { ?><img src="<?php echo bsns_h($c['images'][0]['thumb']); ?>" alt="" loading="lazy"><?php } else { ?><span class="txt"><?php echo get_text(cut_str($c['subject'], 34)); ?></span><?php } ?>
    <span class="stat"><i class="fa fa-heart" aria-hidden="true"></i> <?php echo number_format($c['likes']); ?> · <?php echo bsns_h($c['board']); ?></span>
  </a>
  <?php } ?>
</div>
<?php } else { ?><p class="empty">이 분류에는 아직 글이 없어요.</p><?php } ?>
