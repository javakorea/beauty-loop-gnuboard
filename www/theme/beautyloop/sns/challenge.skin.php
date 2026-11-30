<?php
/** 챌린지 — $list, $ch(상세), $mine, $shared */
if (!defined('_GNUBOARD_')) exit;
?>
<?php if ($ch) { $pg = $ch['progress']; ?>
<p class="back-link"><a href="<?php echo BSNS_URL; ?>/challenge.php"><i class="fa fa-angle-left" aria-hidden="true"></i> 챌린지 목록</a></p>
<section class="challenge" style="<?php echo $ch['ch_color'] ? '--ch:' . bsns_h($ch['ch_color']) : ''; ?>;margin-bottom:14px">
  <span><?php echo (int) $ch['ch_days']; ?> DAYS CHALLENGE</span>
  <h2 style="font-size:24px"><?php echo get_text($ch['ch_title']); ?></h2>
  <p><?php echo nl2br(get_text($ch['ch_desc'])); ?></p>
  <small>참여 <?php echo number_format($pg['participants']); ?>명</small>
  <?php if ($pg['joined']) { ?>
  <div class="meter" role="img" aria-label="진행 <?php echo $pg['percent']; ?>%"><i style="width:<?php echo $pg['percent']; ?>%"></i></div>
  <small>내 진행: <?php echo $pg['done']; ?>/<?php echo $pg['days']; ?>일 (<?php echo $pg['percent']; ?>%) · <?php echo bsns_h($pg['joined_at']); ?> 참여<?php echo $pg['done'] >= $pg['days'] ? ' · 🎉 완주!' : ''; ?></small>
  <div class="form-row">
    <a href="<?php echo BSNS_URL; ?>/journal.php?ch=<?php echo (int) $ch['ch_id']; ?>#journal-form">오늘 기록하기 →</a>
    <button type="button" class="btn-ghost" style="color:#f7e6ef" data-action="challenge" data-ch="<?php echo (int) $ch['ch_id']; ?>" data-mode="leave">참여 그만두기</button>
  </div>
  <?php } else { ?>
  <button type="button" class="primary" style="justify-self:start;background:var(--lime);color:var(--plum)!important" data-action="challenge" data-ch="<?php echo (int) $ch['ch_id']; ?>">챌린지 참여하기</button>
  <?php } ?>
</section>

<?php if ($mine) { ?>
<h2 class="section-title">내 기록</h2>
<div class="feed" style="margin-bottom:16px">
  <?php foreach ($mine as $r) { ?>
  <article class="view-box journal-item"><div><h3><?php echo bsns_h($r['jn_date']); ?></h3><p class="memo"><?php echo get_text($r['jn_memo']); ?></p></div><?php if ($r['photo_url']) { ?><img src="<?php echo bsns_h($r['photo_url']); ?>" alt="" loading="lazy"><?php } ?></article>
  <?php } ?>
</div>
<?php } ?>
<h2 class="section-title">함께하는 사람들의 공개 기록</h2>
<div class="feed">
  <?php foreach ($shared as $r) { ?>
  <article class="view-box journal-item">
    <div><h3><a href="<?php echo bsns_h(bsns_profile_url($r['mb_id'])); ?>"><?php echo get_text($r['mb_nick']); ?></a> <span class="muted" style="font-weight:500">· <?php echo bsns_h($r['jn_date']); ?></span></h3><p class="memo"><?php echo get_text($r['jn_memo']); ?></p></div>
    <?php if ($r['photo_url']) { ?><img src="<?php echo bsns_h($r['photo_url']); ?>" alt="" loading="lazy"><?php } ?>
  </article>
  <?php } ?>
  <?php if (!$shared) { ?><p class="empty">아직 공개된 기록이 없어요.</p><?php } ?>
</div>
<?php } else { ?>
<div class="feed-heading"><div><h1>챌린지</h1><p class="sub">작은 습관을 기록으로 이어 가요. 참여하면 나의 기록에서 날마다 체크할 수 있어요.</p></div></div>
<div class="ch-list">
  <?php foreach ($list as $c) { $pg = $c['progress']; ?>
  <section class="challenge" style="<?php echo $c['ch_color'] ? '--ch:' . bsns_h($c['ch_color']) : ''; ?>">
    <span><?php echo (int) $c['ch_days']; ?> DAYS CHALLENGE</span>
    <h2><?php echo get_text($c['ch_title']); ?></h2>
    <p><?php echo get_text(cut_str($c['ch_desc'], 80)); ?></p>
    <?php if ($pg['joined']) { ?><div class="meter"><i style="width:<?php echo $pg['percent']; ?>%"></i></div><small>내 진행 <?php echo $pg['done']; ?>/<?php echo $pg['days']; ?>일 · 참여 <?php echo number_format($pg['participants']); ?>명</small>
    <?php } else { ?><small>참여 <?php echo number_format($pg['participants']); ?>명</small><?php } ?>
    <a href="?ch_id=<?php echo (int) $c['ch_id']; ?>"><?php echo $pg['joined'] ? '진행 현황 보기 →' : '자세히 보고 참여하기 →'; ?></a>
  </section>
  <?php } ?>
  <?php if (!$list) { ?><p class="empty">진행 중인 챌린지가 없어요.</p><?php } ?>
</div>
<?php } ?>
