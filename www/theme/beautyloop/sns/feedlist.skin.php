<?php
/**
 * 카드 목록 + 무한 스크롤 — $cards, $next(다음 묶음 주소 또는 ''), $empty(비었을 때 문구)
 * 다음 묶음은 beautyloop.js 가 화면 끝에 닿으면 불러와 붙인다(자바스크립트가 꺼져 있으면 「더 보기」 링크).
 */
if (!defined('_GNUBOARD_')) exit;
?>
<div class="feed" data-feed>
  <?php echo $cards ? bsns_cards_html($cards) : '<p class="empty">' . bsns_h(isset($empty) ? $empty : '표시할 글이 없어요.') . '</p>'; ?>
</div>
<?php if (!empty($next)) { ?>
<p class="feed-more" data-feed-more="<?php echo bsns_h($next); ?>"><a class="pill" href="<?php echo bsns_h(str_replace('/ajax/feed.php', '/feed.php', $next)); ?>">더 보기</a><span class="loading" hidden><i class="fa fa-circle-o-notch fa-spin" aria-hidden="true"></i> 불러오는 중</span></p>
<?php } ?>
