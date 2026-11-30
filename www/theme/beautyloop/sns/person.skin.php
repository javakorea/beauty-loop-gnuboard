<?php
/** 회원 한 줄 — $person (bsns_member), $compact */
if (!defined('_GNUBOARD_')) exit;
$pp = $person;
$me = $is_member ? $member['mb_id'] : '';
$following = $me && bsns_is_following($me, $pp['mb_id']);
?>
<div class="person">
  <a href="<?php echo bsns_h(bsns_profile_url($pp['mb_id'])); ?>" tabindex="-1" aria-hidden="true"><?php echo bsns_avatar_html($pp['mb_id'], $pp['mb_nick'], empty($compact) ? 44 : 34); ?></a>
  <div class="who">
    <a href="<?php echo bsns_h(bsns_profile_url($pp['mb_id'])); ?>"><strong><?php echo get_text($pp['mb_nick']); ?></strong></a>
    <small><?php echo $pp['mb_profile'] !== '' ? get_text(cut_str(strip_tags($pp['mb_profile']), 28)) : ($pp['skin_type'] ? bsns_h($pp['skin_type']) . ' 피부' : '뷰티루프 멤버'); ?></small>
  </div>
  <?php if ($me !== $pp['mb_id']) { ?>
  <button class="pill follow-btn" type="button" data-action="follow" data-mb="<?php echo bsns_h($pp['mb_id']); ?>" aria-pressed="<?php echo $following ? 'true' : 'false'; ?>"><?php echo $following ? '팔로잉' : '팔로우'; ?></button>
  <?php } ?>
</div>
