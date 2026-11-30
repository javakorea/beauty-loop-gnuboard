<?php
/** 오른쪽 사이드(PC) — 공지 · 배너 · 인기 태그 · 추천 회원 · 챌린지 */
if (!defined('_GNUBOARD_')) exit;
$rail_me = $is_member ? $member['mb_id'] : '';
$rail_notice = sql_query(" select wr_id, wr_subject, wr_datetime from {$g5['write_prefix']}notice where wr_is_comment = 0 order by wr_id desc limit 3 ", false);
$rail_banners = bsns_banners('rail');
$rail_tags = bsns_trending_tags(30, 12);
$rail_people = bsns_suggest_members($rail_me, 4);
$rail_challenges = bsns_challenges(true);
$rail_ch = $rail_challenges ? $rail_challenges[0] : null;
?>
<?php foreach ($rail_banners as $bn) { ?>
<a class="banner" href="<?php echo bsns_h($bn['bn_link'] ? $bn['bn_link'] : '#'); ?>"<?php echo $bn['bn_new_win'] ? ' target="_blank" rel="noopener"' : ''; ?> style="<?php echo $bn['bn_bg'] ? '--bn-bg:' . bsns_h($bn['bn_bg']) : ''; ?>">
  <?php if ($bn['image_url']) { ?><img src="<?php echo bsns_h($bn['image_url']); ?>" alt="" loading="lazy"><?php } ?>
  <span><strong><?php echo get_text($bn['bn_title']); ?></strong><?php if ($bn['bn_desc']) { ?><small><?php echo get_text($bn['bn_desc']); ?></small><?php } ?></span>
</a>
<?php } ?>

<section class="rail-box">
  <h2><a href="<?php echo get_pretty_url('notice'); ?>">공지사항</a></h2>
  <ul class="rail-list">
    <?php $n = 0; while ($rail_notice && $row = sql_fetch_array($rail_notice)) { $n++; ?>
    <li><a href="<?php echo get_pretty_url('notice', $row['wr_id']); ?>"><?php echo get_text(cut_str($row['wr_subject'], 26)); ?></a><small><?php echo substr($row['wr_datetime'], 5, 5); ?></small></li>
    <?php } if (!$n) { ?><li class="muted">공지가 없어요.</li><?php } ?>
  </ul>
</section>

<section class="rail-box">
  <h2>지금 많이 보는 태그</h2>
  <div class="tag-cloud">
    <?php foreach ($rail_tags as $t) { ?>
    <a href="<?php echo bsns_h(bsns_tag_url($t['tg_name'])); ?>">#<?php echo bsns_h($t['tg_name']); ?></a>
    <?php } if (!$rail_tags) { ?><span class="muted">아직 태그가 없어요.</span><?php } ?>
  </div>
</section>

<?php if ($rail_people) { ?>
<section class="rail-box people-box">
  <h2>함께 루틴을 나눠요</h2>
  <?php foreach ($rail_people as $p) bsns_render('person', array('person' => $p, 'compact' => true)); ?>
</section>
<?php } ?>

<?php if ($rail_ch) { $rail_pg = bsns_challenge_progress($rail_ch, $rail_me); ?>
<section class="challenge" style="<?php echo $rail_ch['ch_color'] ? '--ch:' . bsns_h($rail_ch['ch_color']) : ''; ?>">
  <span><?php echo (int) $rail_ch['ch_days']; ?> DAYS CHALLENGE</span>
  <h2><?php echo get_text($rail_ch['ch_title']); ?></h2>
  <p><?php echo get_text(cut_str($rail_ch['ch_desc'], 60)); ?></p>
  <?php if ($rail_pg['joined']) { ?>
  <div class="meter" role="img" aria-label="진행 <?php echo $rail_pg['done']; ?>/<?php echo $rail_pg['days']; ?>일"><i style="width:<?php echo $rail_pg['percent']; ?>%"></i></div>
  <small><?php echo $rail_pg['done']; ?>/<?php echo $rail_pg['days']; ?>일 기록 · 참여 <?php echo number_format($rail_pg['participants']); ?>명</small>
  <?php } else { ?><small>참여 <?php echo number_format($rail_pg['participants']); ?>명</small><?php } ?>
  <a href="<?php echo BSNS_URL; ?>/challenge.php?ch_id=<?php echo (int) $rail_ch['ch_id']; ?>"><?php echo $rail_pg['joined'] ? '오늘 기록하기 →' : '챌린지 참여하기 →'; ?></a>
</section>
<?php } ?>

<footer class="rail-foot">
  <p>© <?php echo date('Y'); ?> <?php echo bsns_h($config['cf_title']); ?> · <?php echo bsns_h(bsns_cfg('site_slogan')); ?></p>
</footer>
