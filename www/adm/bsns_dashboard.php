<?php
/** 뷰티 SNS › 통계 대시보드 — 회원·게시글·댓글·좋아요·팔로우·신고·방문자, 최근 14일 추이, 게시판·분류별, 인기 글 */
$sub_menu = '810100';
include_once('./_common.php');
auth_check_menu($auth, $sub_menu, 'r');
add_stylesheet('<link rel="stylesheet" href="' . G5_PLUGIN_URL . '/bsns/adm.css">', 10);

$today = G5_TIME_YMD;
$boards = bsns_boards();
$cnt = function ($sql) { $r = sql_fetch($sql); return (int) $r['cnt']; };

$kpi = array();
$kpi['members'] = $cnt(" select count(*) as cnt from {$g5['member_table']} where mb_leave_date = '' ");
$kpi['members_today'] = $cnt(" select count(*) as cnt from {$g5['member_table']} where mb_datetime >= '$today 00:00:00' ");
$kpi['posts'] = $kpi['posts_today'] = $kpi['comments'] = $kpi['comments_today'] = 0;
$daily = array();
for ($i = 13; $i >= 0; $i--) $daily[date('Y-m-d', strtotime("-$i day"))] = array('p' => 0, 'c' => 0, 'm' => 0);
$from = date('Y-m-d', strtotime('-13 day')) . ' 00:00:00';
$by_board = array(); $by_cat = array();
foreach ($boards as $bo => $b) {
    $t = bsns_write_table($bo);
    $kpi['posts'] += $n = $cnt(" select count(*) as cnt from $t where wr_is_comment = 0 ");
    $by_board[$b['bo_subject']] = $n;
    $kpi['posts_today'] += $cnt(" select count(*) as cnt from $t where wr_is_comment = 0 and wr_datetime >= '$today 00:00:00' ");
    $kpi['comments'] += $cnt(" select count(*) as cnt from $t where wr_is_comment = 1 ");
    $kpi['comments_today'] += $cnt(" select count(*) as cnt from $t where wr_is_comment = 1 and wr_datetime >= '$today 00:00:00' ");
    $r = sql_query(" select substr(wr_datetime, 1, 10) as d, wr_is_comment as c, count(*) as n from $t where wr_datetime >= '$from' group by d, c ");
    while ($row = sql_fetch_array($r)) if (isset($daily[$row['d']])) $daily[$row['d']][$row['c'] ? 'c' : 'p'] += (int) $row['n'];
    $r = sql_query(" select ca_name, count(*) as n from $t where wr_is_comment = 0 and ca_name <> '' group by ca_name ");
    while ($row = sql_fetch_array($r)) $by_cat[$row['ca_name']] = (isset($by_cat[$row['ca_name']]) ? $by_cat[$row['ca_name']] : 0) + (int) $row['n'];
}
$r = sql_query(" select substr(mb_datetime, 1, 10) as d, count(*) as n from {$g5['member_table']} where mb_datetime >= '$from' group by d ");
while ($row = sql_fetch_array($r)) if (isset($daily[$row['d']])) $daily[$row['d']]['m'] = (int) $row['n'];
$kpi['likes'] = $cnt(" select count(*) as cnt from {$g5['board_good_table']} where bg_flag = 'good' ");
$kpi['follows'] = $cnt(" select count(*) as cnt from {$g5['bsns_follow_table']} ");
$kpi['reports_open'] = $cnt(" select count(distinct bo_table, wr_id) as cnt from {$g5['bsns_report_table']} where rp_status = 'open' ");
$kpi['blind'] = $cnt(" select count(*) as cnt from {$g5['bsns_blind_table']} ");
$kpi['journal'] = $cnt(" select count(*) as cnt from {$g5['bsns_journal_table']} ");
$v = sql_fetch(" select vs_count from {$g5['visit_sum_table']} where vs_date = '$today' ");
$kpi['visit_today'] = isset($v['vs_count']) ? (int) $v['vs_count'] : 0;
$max = 1;
foreach ($daily as $d) $max = max($max, $d['p'], $d['c'], $d['m']);
arsort($by_cat);
$top = bsns_prepare_cards(bsns_feed_query(array('tab' => 'popular', 'limit' => 5)), '', array('images' => 0, 'comments' => 0, 'excerpt' => 40));
$reports = array();
$r = sql_query(" select bo_table, wr_id, count(*) as n, max(rp_datetime) as last from {$g5['bsns_report_table']} where rp_status = 'open' group by bo_table, wr_id order by last desc limit 5 ");
while ($row = sql_fetch_array($r)) { $w = bsns_get_post($row['bo_table'], $row['wr_id']); $row['title'] = $w ? ($w['wr_is_comment'] ? '[댓글] ' . cut_str(strip_tags($w['wr_content']), 30) : $w['wr_subject']) : '(삭제됨)'; $reports[] = $row; }

$g5['title'] = '뷰티 SNS 통계';
include_once('./admin.head.php');
echo bsns_admin_flash();
?>
<div class="local_desc01 local_desc"><p>오늘(<?php echo $today; ?>) 기준입니다. 게시글·댓글은 SNS 게시판(<?php echo implode(', ', array_map(function ($b) { return get_text($b['bo_subject']); }, $boards)); ?>)을 합친 수입니다. 방문자는 그누보드 <a href="./visit_list.php">접속자집계</a>와 같습니다.</p></div>

<div class="bsns-kpi">
  <div><small>전체 회원</small><b><?php echo number_format($kpi['members']); ?></b><small>오늘 가입 <?php echo number_format($kpi['members_today']); ?></small></div>
  <div><small>게시글</small><b><?php echo number_format($kpi['posts']); ?></b><small>오늘 <?php echo number_format($kpi['posts_today']); ?></small></div>
  <div><small>댓글·답변</small><b><?php echo number_format($kpi['comments']); ?></b><small>오늘 <?php echo number_format($kpi['comments_today']); ?></small></div>
  <div><small>좋아요</small><b><?php echo number_format($kpi['likes']); ?></b></div>
  <div><small>팔로우 관계</small><b><?php echo number_format($kpi['follows']); ?></b></div>
  <div><small>기록(챌린지)</small><b><?php echo number_format($kpi['journal']); ?></b></div>
  <div class="<?php echo $kpi['reports_open'] ? 'warn' : ''; ?>"><small>미처리 신고</small><b><?php echo number_format($kpi['reports_open']); ?></b><small><a href="./bsns_reports.php">신고 관리 →</a></small></div>
  <div><small>블라인드</small><b><?php echo number_format($kpi['blind']); ?></b></div>
  <div><small>오늘 방문자</small><b><?php echo number_format($kpi['visit_today']); ?></b></div>
</div>

<div class="bsns-box">
  <h2>최근 14일 추이</h2>
  <div class="bsns-bars" role="img" aria-label="최근 14일 게시글·댓글·가입 수">
    <?php foreach ($daily as $d => $x) { ?>
    <div class="col" title="<?php echo $d; ?> 게시글 <?php echo $x['p']; ?> · 댓글 <?php echo $x['c']; ?> · 가입 <?php echo $x['m']; ?>">
      <i class="p" style="height:<?php echo round($x['p'] * 100 / $max); ?>%"></i><i class="c" style="height:<?php echo round($x['c'] * 100 / $max); ?>%"></i><i class="m" style="height:<?php echo round($x['m'] * 100 / $max); ?>%"></i>
    </div>
    <?php } ?>
  </div>
  <div class="bsns-days"><?php foreach ($daily as $d => $x) echo '<span>' . substr($d, 5) . '</span>'; ?></div>
  <p class="bsns-legend"><i class="p" style="background:#a32e5a"></i>게시글<i style="background:#e2b9c8"></i>댓글<i style="background:#391e40"></i>가입</p>
</div>

<div class="bsns-grid2">
  <div class="bsns-box">
    <h2>게시판별 게시글</h2>
    <?php $m = max(1, max($by_board ?: array(1))); foreach ($by_board as $k => $n) { ?>
    <div class="bsns-hbar"><b><?php echo get_text($k); ?></b><span><i style="width:<?php echo round($n * 100 / $m); ?>%"></i></span><em><?php echo number_format($n); ?></em></div>
    <?php } ?>
  </div>
  <div class="bsns-box">
    <h2>분류별 게시글</h2>
    <?php $m = max(1, max($by_cat ?: array(1))); foreach (array_slice($by_cat, 0, 10, true) as $k => $n) { ?>
    <div class="bsns-hbar"><b><?php echo get_text($k); ?></b><span><i style="width:<?php echo round($n * 100 / $m); ?>%"></i></span><em><?php echo number_format($n); ?></em></div>
    <?php } ?>
  </div>
  <div class="bsns-box">
    <h2>인기 게시글 TOP 5</h2>
    <ol>
      <?php foreach ($top as $c) { ?><li><a href="<?php echo bsns_h($c['url']); ?>" target="_blank"><?php echo get_text($c['subject']); ?></a> <small>· <?php echo get_text($c['nick']); ?> · ♥ <?php echo $c['likes']; ?> · 댓글 <?php echo $c['comment_count']; ?></small></li><?php } ?>
    </ol>
  </div>
  <div class="bsns-box">
    <h2>최근 신고</h2>
    <?php if ($reports) { ?><ul><?php foreach ($reports as $rp) { ?><li><span class="bsns-badge open"><?php echo $rp['n']; ?>건</span> <?php echo get_text(cut_str($rp['title'], 40)); ?> <small><?php echo substr($rp['last'], 5, 11); ?></small></li><?php } ?></ul><?php } else { ?><p>미처리 신고가 없습니다.</p><?php } ?>
  </div>
</div>
<?php
include_once('./admin.tail.php');
