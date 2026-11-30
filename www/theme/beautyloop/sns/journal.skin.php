<?php
/** 나의 기록 — $records, $photos, $cmp_a, $cmp_b, $ym, $days, $challenges, $joined, $ch_filter */
if (!defined('_GNUBOARD_')) exit;
$first = strtotime($ym . '-01');
$lead = (int) date('w', $first);
$dim = (int) date('t', $first);
$prev = date('Y-m', strtotime('-1 month', $first));
$next = date('Y-m', strtotime('+1 month', $first));
$is_this_month = $ym === date('Y-m');
$ch_names = array();
foreach ($challenges as $c) $ch_names[(int) $c['ch_id']] = $c['ch_title'];
?>
<div class="feed-heading">
  <div><h1>나의 기록</h1><p class="sub">날짜별로 기록하고, 사진으로 변화를 비교해요.</p></div>
  <a class="secondary" href="<?php echo BSNS_URL; ?>/challenge.php"><i class="fa fa-trophy" aria-hidden="true"></i> 챌린지</a>
</div>
<?php if (isset($_GET['saved'])) { ?><p class="notice-strip"><b>저장</b> 오늘의 기록을 남겼어요!</p><?php } ?>

<?php if ($joined) { ?>
<section class="view-box">
  <h2>참여 중인 챌린지</h2>
  <div class="ch-list">
  <?php foreach ($joined as $c) { $pg = $c['progress']; ?>
    <div>
      <p><a href="<?php echo BSNS_URL; ?>/challenge.php?ch_id=<?php echo (int) $c['ch_id']; ?>"><strong><?php echo get_text($c['ch_title']); ?></strong></a> <span class="muted">· <?php echo $pg['done']; ?>/<?php echo $pg['days']; ?>일 (<?php echo $pg['percent']; ?>%)</span></p>
      <div class="meter" role="img" aria-label="진행 <?php echo $pg['percent']; ?>%"><i style="width:<?php echo $pg['percent']; ?>%"></i></div>
    </div>
  <?php } ?>
  </div>
</section>
<?php } ?>

<section class="view-box" id="journal-form">
  <h2>오늘의 기록</h2>
  <form class="bl-form" method="post" action="<?php echo BSNS_URL; ?>/journal_update.php" enctype="multipart/form-data">
    <input type="hidden" name="bsns_token" value="<?php echo bsns_token(); ?>">
    <input type="hidden" name="mode" value="save">
    <div class="form-row">
      <label>날짜<input type="date" name="jn_date" value="<?php echo G5_TIME_YMD; ?>" max="<?php echo G5_TIME_YMD; ?>" required></label>
      <?php if ($joined) { ?>
      <label>챌린지
        <select name="ch_id"><option value="0">챌린지 없이</option>
          <?php foreach ($joined as $c) { ?><option value="<?php echo (int) $c['ch_id']; ?>"<?php echo $ch_filter === (int) $c['ch_id'] ? ' selected' : ''; ?>><?php echo get_text($c['ch_title']); ?></option><?php } ?>
        </select>
      </label>
      <?php } ?>
    </div>
    <label>기록<textarea name="jn_memo" rows="3" maxlength="1000" required placeholder="오늘 피부 상태, 쓴 제품, 느낀 점을 적어 보세요."></textarea></label>
    <label>사진(선택) <span class="hint">비교용으로 같은 각도·조명에서 찍으면 좋아요 · 10MB 이하</span><input type="file" name="jn_photo" accept="image/jpeg,image/png,image/webp,image/gif"></label>
    <label class="switch"><input type="checkbox" name="jn_public" value="1"> 챌린지 참여자에게 공개</label>
    <div class="write-foot"><button class="primary" type="submit">기록 저장</button></div>
  </form>
</section>

<section class="view-box">
  <h2>
    <a href="?ym=<?php echo $prev; ?>" aria-label="이전 달">‹</a>
    <?php echo date('Y년 n월', $first); ?>
    <?php if (!$is_this_month) { ?><a href="?ym=<?php echo $next; ?>" aria-label="다음 달">›</a><?php } ?>
    <small class="muted" style="font-size:13px;font-weight:500"> · 기록한 날 <?php echo count($days); ?>일</small>
  </h2>
  <div class="cal" role="grid" aria-label="이달의 기록 달력">
    <?php foreach (array('일', '월', '화', '수', '목', '금', '토') as $d) { ?><b><?php echo $d; ?></b><?php } ?>
    <?php for ($i = 0; $i < $lead; $i++) { ?><span class="blank"></span><?php } ?>
    <?php for ($d = 1; $d <= $dim; $d++) {
        $cls = array();
        if (isset($days[$d])) $cls[] = 'on';
        if ($is_this_month && $d === (int) date('j')) $cls[] = 'today'; ?>
    <span class="<?php echo implode(' ', $cls); ?>"<?php echo isset($days[$d]) ? ' aria-label="' . $d . '일 기록함"' : ''; ?>><?php echo $d; ?></span>
    <?php } ?>
  </div>
</section>

<?php if ($cmp_a && $cmp_b) { ?>
<section class="view-box">
  <h2>사진 비교</h2>
  <div class="compare" data-compare style="--pos:50%">
    <img src="<?php echo bsns_h($cmp_a['photo_url']); ?>" alt="<?php echo bsns_h($cmp_a['jn_date']); ?> 사진(전)">
    <img class="after" src="<?php echo bsns_h($cmp_b['photo_url']); ?>" alt="<?php echo bsns_h($cmp_b['jn_date']); ?> 사진(후)">
    <span class="handle" aria-hidden="true"></span>
    <span class="lb l"><?php echo bsns_h($cmp_a['jn_date']); ?></span><span class="lb r"><?php echo bsns_h($cmp_b['jn_date']); ?></span>
    <input type="range" min="0" max="100" value="50" aria-label="전·후 경계 이동">
  </div>
  <form class="form-row" method="get" style="margin-top:10px">
    <label class="sound_only" for="cmp-a">전</label>
    <select id="cmp-a" name="a"><?php foreach ($photos as $p) { ?><option value="<?php echo (int) $p['jn_id']; ?>"<?php echo $p['jn_id'] === $cmp_a['jn_id'] ? ' selected' : ''; ?>>전 · <?php echo bsns_h($p['jn_date']); ?></option><?php } ?></select>
    <label class="sound_only" for="cmp-b">후</label>
    <select id="cmp-b" name="b"><?php foreach ($photos as $p) { ?><option value="<?php echo (int) $p['jn_id']; ?>"<?php echo $p['jn_id'] === $cmp_b['jn_id'] ? ' selected' : ''; ?>>후 · <?php echo bsns_h($p['jn_date']); ?></option><?php } ?></select>
    <button class="secondary" type="submit">비교</button>
  </form>
</section>
<?php } elseif (count($photos) === 1) { ?>
<p class="empty">사진 기록이 두 장 이상이면 전·후를 겹쳐 비교할 수 있어요.</p>
<?php } ?>

<h2 class="section-title">기록 <?php echo count($records); ?>건</h2>
<div class="feed">
  <?php foreach ($records as $r) { ?>
  <article class="view-box journal-item">
    <div>
      <h3><?php echo bsns_h($r['jn_date']); ?><?php if ($r['ch_id'] && isset($ch_names[(int) $r['ch_id']])) { ?><span class="ch-tag"><?php echo get_text($ch_names[(int) $r['ch_id']]); ?></span><?php } ?><?php if ($r['jn_public']) { ?><span class="ch-tag">공개</span><?php } ?></h3>
      <p class="memo"><?php echo get_text($r['jn_memo']); ?></p>
      <form method="post" action="<?php echo BSNS_URL; ?>/journal_update.php" onsubmit="return confirm('이 기록을 삭제할까요?');">
        <input type="hidden" name="bsns_token" value="<?php echo bsns_token(); ?>"><input type="hidden" name="mode" value="delete"><input type="hidden" name="jn_id" value="<?php echo (int) $r['jn_id']; ?>">
        <button class="btn-ghost" type="submit" style="font-size:12px;padding:4px 8px;border:0;background:none;color:var(--muted)">삭제</button>
      </form>
    </div>
    <?php if ($r['photo_url']) { ?><img src="<?php echo bsns_h($r['photo_url']); ?>" alt="<?php echo bsns_h($r['jn_date']); ?> 기록 사진" loading="lazy"><?php } ?>
  </article>
  <?php } ?>
  <?php if (!$records) { ?><p class="empty">아직 기록이 없어요. 위에서 오늘의 기록을 남겨 보세요.</p><?php } ?>
</div>
