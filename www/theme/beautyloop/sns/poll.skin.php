<?php
/** 글 속 투표 — $poll (bsns_poll_get) */
if (!defined('_GNUBOARD_')) exit;
$p = $poll;
$voted = $p['my_vote'] !== null;
$show_result = $voted || $p['ended'];
?>
<div class="poll" data-poll="<?php echo (int) $p['po_id']; ?>" role="group" aria-label="투표: <?php echo bsns_h($p['po_question']); ?>">
  <p class="poll-q"><i class="fa fa-bar-chart" aria-hidden="true"></i> <?php echo get_text($p['po_question']); ?></p>
  <?php foreach ($p['options'] as $o) {
      $pct = $p['total'] ? round($o['op_count'] * 100 / $p['total']) : 0;
      $mine = $voted && (int) $o['op_no'] === (int) $p['my_vote']; ?>
  <button type="button" class="poll-opt<?php echo $show_result ? ' show' : ''; ?>" data-action="vote" data-op="<?php echo (int) $o['op_no']; ?>" aria-pressed="<?php echo $mine ? 'true' : 'false'; ?>"<?php echo $p['ended'] ? ' disabled' : ''; ?> style="--pct:<?php echo $show_result ? $pct : 0; ?>%">
    <span class="poll-label"><?php echo get_text($o['op_label']); ?><?php if ($mine) { ?> <i class="fa fa-check" aria-hidden="true"></i><?php } ?></span>
    <?php if ($show_result) { ?><span class="poll-pct"><?php echo $pct; ?>%</span><?php } ?>
  </button>
  <?php } ?>
  <p class="poll-meta"><?php echo number_format($p['total']); ?>명 참여<?php if ($p['po_end'] && $p['po_end'] !== '0000-00-00') { ?> · <?php echo $p['ended'] ? '마감됨' : bsns_h(substr($p['po_end'], 5)) . ' 마감'; ?><?php } ?><?php if ($voted && !$p['ended']) { ?> · 다른 항목을 누르면 바꿀 수 있어요<?php } ?></p>
</div>
