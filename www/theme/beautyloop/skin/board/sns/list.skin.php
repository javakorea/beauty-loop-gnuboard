<?php
/**
 * SNS 게시판 목록 — 그누보드 목록 대신 피드와 같은 카드 + 무한 스크롤로 보인다.
 * 분류(sca)·검색(stx)·정렬(최신/인기)·질문 게시판의 「답변 대기/채택 완료」 필터를 지원한다.
 */
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

$viewer = $is_member ? $member['mb_id'] : '';
$bl_sort = bsns_in('sort', 'get', 'latest') === 'popular' ? 'popular' : 'latest';
$bl_sca = bsns_in('sca', 'get', '');
$bl_stx = cut_str(bsns_in('stx', 'get', ''), 60, '');
$per = max(4, (int) bsns_cfg('feed_page_rows', '8'));
$rows = bsns_feed_query(array('tab' => $bl_sort, 'bo' => $bo_table, 'ca' => $bl_sca, 'q' => $bl_stx, 'viewer' => $viewer, 'limit' => $per + 1, 'now' => G5_TIME_YMDHIS));
$has_more = count($rows) > $per;
$cards = bsns_prepare_cards(array_slice($rows, 0, $per), $viewer);
$next = $has_more ? BSNS_URL . '/ajax/feed.php?' . http_build_query(array_filter(array('tab' => $bl_sort, 'bo' => $bo_table, 'ca' => $bl_sca, 'q' => $bl_stx, 'offset' => $per, 'now' => G5_TIME_YMDHIS), 'strlen')) : '';
$bl_desc = array(
    'feed' => '사진과 함께 나의 루틴, 제품 후기, 메이크업을 나눠요.',
    'talk' => '주제별로 이야기를 나누고 투표로 생각을 모아요.',
    'qna'  => '궁금한 것을 묻고, 가장 도움이 된 답변을 채택해요.',
    'pick' => '써 보고 좋았던 제품과 관리법을 추천해요. 회원 투표로 함께 골라요.',
    'notice' => '뷰티루프 운영 소식을 알려 드려요.',
);
$bl_base = get_pretty_url($bo_table);
$bl_qs = function ($over) use ($bl_sort, $bl_sca, $bl_stx) {
    $q = array_merge(array('sort' => $bl_sort === 'latest' ? '' : $bl_sort, 'sca' => $bl_sca, 'stx' => $bl_stx), $over);
    $q = array_filter($q, 'strlen');
    return $q ? '?' . http_build_query($q) : '';
};
$bl_board_url = G5_BBS_URL . '/board.php?bo_table=' . $bo_table;
?>
<div class="feed-heading">
  <div>
    <h1><?php echo get_text($board['bo_subject']); ?></h1>
    <?php if (isset($bl_desc[$bo_table])) { ?><p class="sub"><?php echo $bl_desc[$bo_table]; ?></p><?php } ?>
  </div>
  <?php if ($write_href) { ?><a class="primary" href="<?php echo $write_href; ?>"><i class="fa fa-pencil" aria-hidden="true"></i> 글쓰기</a><?php } ?>
</div>

<form class="search-big" method="get" action="<?php echo G5_BBS_URL; ?>/board.php" role="search">
  <input type="hidden" name="bo_table" value="<?php echo $bo_table; ?>">
  <?php if ($bl_sca !== '') { ?><input type="hidden" name="sca" value="<?php echo bsns_h($bl_sca); ?>"><?php } ?>
  <label for="bo-stx" class="sound_only"><?php echo get_text($board['bo_subject']); ?>에서 검색</label>
  <input id="bo-stx" type="search" name="stx" value="<?php echo bsns_h($bl_stx); ?>" placeholder="<?php echo get_text($board['bo_subject']); ?>에서 검색" maxlength="60">
  <button class="secondary" type="submit">검색</button>
</form>

<nav class="feed-controls" aria-label="정렬">
  <a class="pill" href="<?php echo bsns_h($bl_board_url . str_replace('?', '&', $bl_qs(array('sort' => '')))); ?>"<?php echo $bl_sort === 'latest' ? ' aria-current="page"' : ''; ?>>최신</a>
  <a class="pill" href="<?php echo bsns_h($bl_board_url . str_replace('?', '&', $bl_qs(array('sort' => 'popular')))); ?>"<?php echo $bl_sort === 'popular' ? ' aria-current="page"' : ''; ?>>인기</a>
</nav>
<?php if ($board['bo_use_category'] && $board['bo_category_list']) { ?>
<nav class="feed-controls chips" aria-label="분류">
  <a class="chip" href="<?php echo bsns_h($bl_board_url . str_replace('?', '&', $bl_qs(array('sca' => '')))); ?>"<?php echo $bl_sca === '' ? ' aria-current="page"' : ''; ?>>전체</a>
  <?php foreach (explode('|', $board['bo_category_list']) as $cat) { $cat = trim($cat); if ($cat === '') continue; ?>
  <a class="chip" href="<?php echo bsns_h($bl_board_url . str_replace('?', '&', $bl_qs(array('sca' => $cat)))); ?>"<?php echo $bl_sca === $cat ? ' aria-current="page"' : ''; ?>><?php echo bsns_h($cat); ?></a>
  <?php } ?>
</nav>
<?php } ?>
<?php if ($bl_stx !== '') { ?><p class="muted" style="margin-bottom:10px">「<?php echo bsns_h($bl_stx); ?>」 검색 결과 · <a href="<?php echo bsns_h($bl_board_url); ?>">검색 지우기</a></p><?php } ?>

<?php bsns_render('feedlist', array('cards' => $cards, 'next' => $next, 'empty' => $bl_stx !== '' ? '검색 결과가 없어요.' : '아직 글이 없어요. 첫 글을 남겨 보세요!')); ?>
