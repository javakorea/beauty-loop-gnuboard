<?php
/** 프로필 — $person, $counts, $post_count, $cards, $next, $view(grid|list), $viewer */
if (!defined('_GNUBOARD_')) exit;
$pid = $person['mb_id'];
$is_me = $viewer === $pid;
$following = $viewer && !$is_me && bsns_is_following($viewer, $pid);
$base = BSNS_URL . '/profile.php?id=' . urlencode($pid);
?>
<section class="view-box profile-card">
  <?php echo bsns_avatar_html($pid, $person['mb_nick'], 96); ?>
  <div>
    <h1><?php echo get_text($person['mb_nick']); ?></h1>
    <?php if ($person['skin_type']) { ?><p class="muted"><?php echo bsns_h($person['skin_type']); ?> 피부</p><?php } ?>
    <div class="stats">
      <span><b><?php echo number_format($post_count); ?></b>게시글</span>
      <a href="<?php echo BSNS_URL; ?>/follows.php?id=<?php echo urlencode($pid); ?>&amp;type=followers"><b data-follower-count="<?php echo bsns_h($pid); ?>"><?php echo number_format($counts['followers']); ?></b>팔로워</a>
      <a href="<?php echo BSNS_URL; ?>/follows.php?id=<?php echo urlencode($pid); ?>&amp;type=following"><b><?php echo number_format($counts['following']); ?></b>팔로잉</a>
    </div>
    <?php if ($person['mb_profile'] !== '') { ?><p class="bio"><?php echo get_text($person['mb_profile']); ?></p><?php } ?>
    <div class="profile-actions">
      <?php if ($is_me) { ?>
      <a class="secondary" href="<?php echo G5_BBS_URL; ?>/member_confirm.php?url=<?php echo urlencode(G5_BBS_URL . '/register_form.php'); ?>">프로필 수정</a>
      <a class="secondary" href="<?php echo BSNS_URL; ?>/mypage.php">마이페이지</a>
      <?php } elseif ($viewer) { ?>
      <button class="primary follow-btn" type="button" data-action="follow" data-mb="<?php echo bsns_h($pid); ?>" aria-pressed="<?php echo $following ? 'true' : 'false'; ?>"><?php echo $following ? '팔로잉' : '팔로우'; ?></button>
      <?php } else { ?>
      <a class="primary" href="<?php echo G5_BBS_URL; ?>/login.php?url=<?php echo urlencode($base); ?>">로그인하고 팔로우</a>
      <?php } ?>
    </div>
  </div>
</section>

<nav class="tabs" aria-label="보기 방식">
  <a href="<?php echo bsns_h($base); ?>"<?php echo $view === 'grid' ? ' aria-current="page"' : ''; ?>><i class="fa fa-th" aria-hidden="true"></i> 사진</a>
  <a href="<?php echo bsns_h($base . '&view=list'); ?>"<?php echo $view === 'list' ? ' aria-current="page"' : ''; ?>><i class="fa fa-list" aria-hidden="true"></i> 게시글</a>
</nav>

<?php if ($view === 'grid') { ?>
  <?php if ($cards) { ?>
  <div class="grid-3">
    <?php foreach ($cards as $c) { ?>
    <a href="<?php echo bsns_h($c['url']); ?>" aria-label="<?php echo bsns_h($c['subject']); ?>">
      <?php if ($c['images']) { ?><img src="<?php echo bsns_h($c['images'][0]['thumb']); ?>" alt="" loading="lazy"><?php } else { ?><span class="txt"><?php echo get_text(cut_str($c['subject'], 30)); ?></span><?php } ?>
      <span class="stat"><i class="fa fa-heart" aria-hidden="true"></i> <?php echo number_format($c['likes']); ?> · <i class="fa fa-comment" aria-hidden="true"></i> <?php echo number_format($c['comment_count']); ?></span>
    </a>
    <?php } ?>
  </div>
  <?php if ($has_more) { ?><p class="feed-more"><a class="pill" href="<?php echo bsns_h($base . '&view=list'); ?>">게시글 모두 보기</a></p><?php } ?>
  <?php } else { ?><p class="empty">아직 올린 글이 없어요.</p><?php } ?>
<?php } else {
    bsns_render('feedlist', array('cards' => $cards, 'next' => $next, 'empty' => '아직 올린 글이 없어요.'));
} ?>
