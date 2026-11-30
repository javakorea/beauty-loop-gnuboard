<?php
/** 마이페이지 — $person, $counts, $post_count, $tabs, $tab, $cards, $next, $comments */
if (!defined('_GNUBOARD_')) exit;
$me = $person['mb_id'];
?>
<section class="view-box profile-card">
  <?php echo bsns_avatar_html($me, $person['mb_nick'], 96); ?>
  <div>
    <h1><?php echo get_text($person['mb_nick']); ?> <small class="muted" style="font-size:14px;font-weight:500">@<?php echo bsns_h($me); ?></small></h1>
    <?php if ($person['skin_type']) { ?><p class="muted"><?php echo bsns_h($person['skin_type']); ?> 피부</p><?php } ?>
    <div class="stats">
      <span><b><?php echo number_format($post_count); ?></b>게시글</span>
      <a href="<?php echo BSNS_URL; ?>/follows.php?id=<?php echo urlencode($me); ?>&amp;type=followers"><b><?php echo number_format($counts['followers']); ?></b>팔로워</a>
      <a href="<?php echo BSNS_URL; ?>/follows.php?id=<?php echo urlencode($me); ?>&amp;type=following"><b><?php echo number_format($counts['following']); ?></b>팔로잉</a>
      <a href="<?php echo G5_BBS_URL; ?>/point.php" target="_blank" onclick="win_point(this.href); return false;"><b><?php echo number_format($member['mb_point']); ?></b>포인트</a>
    </div>
    <?php if ($person['mb_profile'] !== '') { ?><p class="bio"><?php echo get_text($person['mb_profile']); ?></p><?php } ?>
    <div class="profile-actions">
      <a class="secondary" href="<?php echo bsns_h(bsns_profile_url($me)); ?>">내 프로필 보기</a>
      <a class="secondary" href="<?php echo G5_BBS_URL; ?>/member_confirm.php?url=<?php echo urlencode(G5_BBS_URL . '/register_form.php'); ?>">회원정보·사진 수정</a>
      <a class="secondary" href="<?php echo BSNS_URL; ?>/journal.php">나의 기록</a>
      <?php if ($is_admin) { ?><a class="secondary" href="<?php echo G5_ADMIN_URL; ?>/bsns_dashboard.php">관리자</a><?php } ?>
      <a class="btn-ghost" href="<?php echo G5_BBS_URL; ?>/logout.php">로그아웃</a>
    </div>
  </div>
</section>

<nav class="tabs" aria-label="내 활동">
  <?php foreach ($tabs as $k => $label) { ?><a href="?tab=<?php echo $k; ?>"<?php echo $tab === $k ? ' aria-current="page"' : ''; ?>><?php echo $label; ?></a><?php } ?>
</nav>

<?php if ($tab === 'comments') { ?>
  <?php if ($comments) { ?>
  <ul class="noti-list">
    <?php foreach ($comments as $c) { ?>
    <li><a href="<?php echo bsns_h(get_pretty_url($c['bo_table'], $c['wr_parent'])); ?>#c_<?php echo (int) $c['wr_id']; ?>">
      <span class="noti-icon"><i class="fa fa-comment-o" aria-hidden="true"></i></span>
      <span class="noti-text"><?php echo get_text(cut_str(strip_tags($c['wr_content']), 80)); ?><small><?php echo bsns_h(bsns_board_label($c['bo_table'])); ?> · <?php echo get_text(cut_str($c['wr_subject'], 30)); ?> · <?php echo bsns_h(bsns_ago($c['wr_datetime'])); ?></small></span>
    </a></li>
    <?php } ?>
  </ul>
  <?php } else { ?><p class="empty">아직 남긴 댓글이 없어요.</p><?php } ?>
<?php } else {
    $empty = array('posts' => '아직 올린 글이 없어요. 왼쪽 「새 글 작성」으로 첫 글을 남겨 보세요.', 'liked' => '좋아요한 글이 없어요.', 'saved' => '저장한 글이 없어요. 글의 「저장」을 누르면 여기 모여요.');
    bsns_render('feedlist', array('cards' => $cards, 'next' => $next, 'empty' => $empty[$tab]));
} ?>
