<?php
/** 팔로워·팔로잉 — $person, $type, $people, $counts */
if (!defined('_GNUBOARD_')) exit;
$pid = $person['mb_id'];
?>
<p class="back-link"><a href="<?php echo bsns_h(bsns_profile_url($pid)); ?>"><i class="fa fa-angle-left" aria-hidden="true"></i> <?php echo get_text($person['mb_nick']); ?></a></p>
<nav class="tabs" aria-label="팔로우 목록">
  <a href="<?php echo BSNS_URL; ?>/follows.php?id=<?php echo urlencode($pid); ?>&amp;type=followers"<?php echo $type === 'followers' ? ' aria-current="page"' : ''; ?>>팔로워 <?php echo number_format($counts['followers']); ?></a>
  <a href="<?php echo BSNS_URL; ?>/follows.php?id=<?php echo urlencode($pid); ?>&amp;type=following"<?php echo $type === 'following' ? ' aria-current="page"' : ''; ?>>팔로잉 <?php echo number_format($counts['following']); ?></a>
</nav>
<section class="view-box people-list">
  <?php foreach ($people as $p) bsns_render('person', array('person' => $p)); ?>
  <?php if (!$people) { ?><p class="muted"><?php echo $type === 'followers' ? '아직 팔로워가 없어요.' : '아직 팔로우한 사람이 없어요.'; ?></p><?php } ?>
</section>
