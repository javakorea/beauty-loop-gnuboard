<?php
/** 알림 — $list */
if (!defined('_GNUBOARD_')) exit;
$icons = array('comment' => 'fa-comment-o', 'answer' => 'fa-question-circle-o', 'reply' => 'fa-reply', 'like' => 'fa-heart',
               'follow' => 'fa-user-plus', 'accept' => 'fa-check', 'report' => 'fa-flag-o', 'blind' => 'fa-eye-slash');
?>
<div class="feed-heading"><h1>알림</h1></div>
<?php if ($list) { ?>
<ul class="noti-list">
  <?php foreach ($list as $n) { ?>
  <li class="<?php echo $n['no_read'] ? '' : 'unread'; ?>">
    <a href="<?php echo bsns_h($n['url']); ?>">
      <?php if ($n['actor_id'] && $n['no_type'] !== 'blind') { echo bsns_avatar_html($n['actor_id'], $n['actor_nick'], 38); } else { ?><span class="noti-icon"><i class="fa <?php echo isset($icons[$n['no_type']]) ? $icons[$n['no_type']] : 'fa-bell-o'; ?>" aria-hidden="true"></i></span><?php } ?>
      <span class="noti-text">
        <?php echo bsns_h($n['message']); ?><?php if ($n['no_text'] !== '') { ?> · <span class="muted"><?php echo get_text($n['no_text']); ?></span><?php } ?>
        <small><i class="fa <?php echo isset($icons[$n['no_type']]) ? $icons[$n['no_type']] : 'fa-bell-o'; ?>" aria-hidden="true"></i> <?php echo bsns_h(bsns_ago($n['no_datetime'])); ?><?php echo $n['no_read'] ? '' : ' · 새 알림'; ?></small>
      </span>
    </a>
  </li>
  <?php } ?>
</ul>
<?php } else { ?><p class="empty">새 알림이 없어요. 글을 올리거나 다른 사람을 팔로우해 보세요.</p><?php } ?>
