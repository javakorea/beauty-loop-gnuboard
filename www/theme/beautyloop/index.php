<?php
/** 홈 피드 — 추천·인기·최신·팔로잉 탭 + 분류 + 무한 스크롤 */
if (!defined('_INDEX_')) define('_INDEX_', true);
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

$tabs = array('recommended' => '추천', 'popular' => '인기', 'latest' => '최신', 'following' => '팔로잉');
$tab = bsns_in('tab', 'get', 'recommended');
if (!isset($tabs[$tab])) $tab = 'recommended';
$ca = bsns_in('ca', 'get', '');
if ($ca !== '' && !in_array($ca, bsns_categories(), true)) $ca = '';
$viewer = $is_member ? $member['mb_id'] : '';
$rows_per = max(4, (int) bsns_cfg('feed_page_rows', '8'));

$now = G5_TIME_YMDHIS;
$rows = bsns_feed_query(array('tab' => $tab, 'ca' => $ca, 'viewer' => $viewer, 'limit' => $rows_per + 1, 'now' => $now));
$has_more = count($rows) > $rows_per;
$cards = bsns_prepare_cards(array_slice($rows, 0, $rows_per), $viewer);
$next = $has_more ? BSNS_URL . '/ajax/feed.php?' . http_build_query(array('tab' => $tab, 'ca' => $ca, 'offset' => $rows_per, 'now' => $now)) : '';

$g5['title'] = '홈 피드';
$bl_page = 'home';
include_once(G5_THEME_PATH . '/head.php');

$feed_banners = bsns_banners('feed_top');
$notice = sql_fetch(" select wr_id, wr_subject from {$g5['write_prefix']}notice where wr_is_comment = 0 order by wr_id desc limit 1 ", false);
?>
<div class="feed-heading">
  <h1>오늘의 뷰티 피드</h1>
  <button class="mobile-compose primary" type="button" data-compose>＋ 글 작성</button>
</div>

<?php if (!empty($notice['wr_id'])) { ?>
<a class="notice-strip" href="<?php echo get_pretty_url('notice', $notice['wr_id']); ?>"><b>공지</b> <?php echo get_text(cut_str($notice['wr_subject'], 50)); ?> <i class="fa fa-angle-right" aria-hidden="true"></i></a>
<?php } ?>

<?php foreach ($feed_banners as $bn) { ?>
<a class="banner banner-wide" href="<?php echo bsns_h($bn['bn_link'] ? $bn['bn_link'] : '#'); ?>"<?php echo $bn['bn_new_win'] ? ' target="_blank" rel="noopener"' : ''; ?> style="<?php echo $bn['bn_bg'] ? '--bn-bg:' . bsns_h($bn['bn_bg']) : ''; ?>">
  <?php if ($bn['image_url']) { ?><img src="<?php echo bsns_h($bn['image_url']); ?>" alt="" loading="lazy"><?php } ?>
  <span><strong><?php echo get_text($bn['bn_title']); ?></strong><?php if ($bn['bn_desc']) { ?><small><?php echo get_text($bn['bn_desc']); ?></small><?php } ?></span>
</a>
<?php } ?>

<nav class="feed-controls" aria-label="피드 정렬">
  <?php foreach ($tabs as $k => $label) { ?>
  <a class="pill" href="?<?php echo bsns_h(http_build_query(array_filter(array('tab' => $k, 'ca' => $ca)))); ?>"<?php echo $tab === $k ? ' aria-current="page"' : ''; ?>><?php echo $label; ?></a>
  <?php } ?>
</nav>
<nav class="feed-controls chips" aria-label="분류">
  <a class="chip" href="?<?php echo bsns_h(http_build_query(array('tab' => $tab))); ?>"<?php echo $ca === '' ? ' aria-current="page"' : ''; ?>>전체</a>
  <?php foreach (bsns_categories() as $cat) { ?>
  <a class="chip" href="?<?php echo bsns_h(http_build_query(array('tab' => $tab, 'ca' => $cat))); ?>"<?php echo $ca === $cat ? ' aria-current="page"' : ''; ?>><?php echo bsns_h($cat); ?></a>
  <?php } ?>
</nav>

<?php
if ($tab === 'following' && !$is_member) {
    echo '<p class="empty">로그인하면 팔로우한 사람들의 글만 모아 볼 수 있어요. <a href="' . G5_BBS_URL . '/login.php?url=' . urlencode(G5_URL . '/?tab=following') . '">로그인</a></p>';
} else {
    bsns_render('feedlist', array('cards' => $cards, 'next' => $next,
        'empty' => $tab === 'following' ? '팔로우한 사람의 글이 아직 없어요. 오른쪽 「함께 루틴을 나눠요」에서 팔로우해 보세요.' : '표시할 글이 없어요.'));
}
include_once(G5_THEME_PATH . '/tail.php');
