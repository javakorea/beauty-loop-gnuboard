<?php
/** 검색 — $q, $tag, $people, $cats, $cards, $next, $tags */
if (!defined('_GNUBOARD_')) exit;
?>
<div class="feed-heading"><h1><?php echo $q !== '' ? '“' . bsns_h($q) . '” 검색 결과' : '검색'; ?></h1></div>
<form class="search-big" role="search" action="<?php echo BSNS_URL; ?>/search.php" method="get">
  <label for="q-big" class="sound_only">검색어</label>
  <input id="q-big" type="search" name="q" value="<?php echo bsns_h($q); ?>" placeholder="게시글, 회원, 카테고리, #태그" maxlength="60" required>
  <button class="primary" type="submit"><i class="fa fa-search" aria-hidden="true"></i> 검색</button>
</form>

<?php if ($q === '') { ?>
<section class="view-box">
  <h2>인기 태그</h2>
  <div class="tag-cloud"><?php foreach ($tags as $t) { ?><a href="<?php echo bsns_h(bsns_tag_url($t['tg_name'])); ?>">#<?php echo bsns_h($t['tg_name']); ?></a><?php } ?></div>
</section>
<section class="view-box">
  <h2>카테고리</h2>
  <div class="tag-cloud"><?php foreach (bsns_categories() as $c) { ?><a href="<?php echo G5_URL; ?>/?ca=<?php echo urlencode($c); ?>"><?php echo bsns_h($c); ?></a><?php } ?></div>
</section>
<?php } else { ?>
  <?php if ($cats) { ?>
  <h2 class="section-title">카테고리</h2>
  <div class="tag-cloud" style="margin-bottom:12px"><?php foreach ($cats as $c) { ?><a href="<?php echo G5_URL; ?>/?ca=<?php echo urlencode($c); ?>"><?php echo bsns_h($c); ?> 피드 보기</a><?php } ?></div>
  <?php } ?>
  <?php if ($people) { ?>
  <h2 class="section-title">회원 <?php echo count($people); ?></h2>
  <section class="view-box people-list"><?php foreach ($people as $p) bsns_render('person', array('person' => $p)); ?></section>
  <?php } ?>
  <h2 class="section-title"><?php echo $tag !== '' ? '#' . bsns_h($tag) . ' 게시글' : '게시글'; ?></h2>
  <?php bsns_render('feedlist', array('cards' => $cards, 'next' => $next, 'empty' => '검색 결과가 없어요. 다른 낱말이나 #태그로 찾아보세요.')); ?>
<?php } ?>
