<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

include_once(G5_THEME_PATH . '/head.sub.php');
include_once(G5_LIB_PATH . '/latest.lib.php');

// 지금 화면이 어느 메뉴인지(왼쪽 메뉴·아래 탭 강조)
if (!isset($bl_page)) {
    if (defined('_INDEX_')) $bl_page = 'home';
    elseif (!empty($bo_table)) $bl_page = $bo_table;
    else $bl_page = '';
}
$bl_unread = $is_member ? bsns_noti_unread($member['mb_id']) : 0;
$bl_q = isset($bl_q) ? $bl_q : '';
$bl_nav = array(
    array('home', '홈 피드', G5_URL . '/', 'fa-home'),
    array('discover', '둘러보기', BSNS_URL . '/discover.php', 'fa-compass'),
    array('talk', '자유 소통', get_pretty_url('talk'), 'fa-comments-o'),
    array('qna', '질문·답변', get_pretty_url('qna'), 'fa-question-circle-o'),
    array('pick', '추천 콘텐츠', get_pretty_url('pick'), 'fa-star-o'),
    array('journal', '기록·챌린지', BSNS_URL . '/journal.php', 'fa-calendar-check-o'),
    array('saved', '저장한 글', BSNS_URL . '/mypage.php?tab=saved', 'fa-bookmark-o'),
    array('noti', '알림', BSNS_URL . '/noti.php', 'fa-bell-o'),
    array('me', '마이페이지', BSNS_URL . '/mypage.php', 'fa-user-o'),
);
if (defined('_INDEX_')) include G5_BBS_PATH . '/newwin.inc.php'; // 관리자 › 팝업레이어 관리
?>
<a class="skip" href="#bl-main">본문 바로가기</a>
<header class="top">
  <div class="top-inner">
    <a class="brand" href="<?php echo G5_URL; ?>/" aria-label="<?php echo bsns_h($config['cf_title']); ?> 홈">beauty<span>loop</span><b aria-hidden="true">✦</b></a>
    <form class="search-box" role="search" action="<?php echo BSNS_URL; ?>/search.php" method="get">
      <label for="top-q" class="sound_only">검색어</label>
      <i class="fa fa-search" aria-hidden="true"></i>
      <input id="top-q" name="q" type="search" value="<?php echo bsns_h($bl_q); ?>" placeholder="게시글, 회원, 카테고리, #태그 검색" maxlength="60" autocomplete="off">
    </form>
    <div class="top-actions">
      <a class="icon-btn search-mobile" href="<?php echo BSNS_URL; ?>/search.php" aria-label="검색"><i class="fa fa-search" aria-hidden="true"></i></a>
      <?php if ($is_member) { ?>
      <a class="icon-btn" href="<?php echo BSNS_URL; ?>/noti.php" aria-label="알림<?php echo $bl_unread ? ' ' . $bl_unread . '개 읽지 않음' : ''; ?>">
        <i class="fa fa-bell-o" aria-hidden="true"></i><b class="badge" data-noti-badge<?php echo $bl_unread ? '' : ' hidden'; ?>><?php echo $bl_unread > 99 ? '99+' : $bl_unread; ?></b>
      </a>
      <a class="top-profile" href="<?php echo BSNS_URL; ?>/mypage.php">
        <?php echo bsns_avatar_html($member['mb_id'], $member['mb_nick'], 32); ?>
        <span class="top-name"><?php echo get_text($member['mb_nick']); ?></span>
      </a>
      <?php } else { ?>
      <a class="btn-ghost" href="<?php echo G5_BBS_URL; ?>/login.php?url=<?php echo urlencode($_SERVER['REQUEST_URI']); ?>">로그인</a>
      <a class="primary btn-join" href="<?php echo G5_BBS_URL; ?>/register.php">회원가입</a>
      <?php } ?>
    </div>
  </div>
</header>
<div class="shell">
  <aside class="sidebar" aria-label="주 메뉴">
    <nav class="nav">
      <?php foreach ($bl_nav as $n) { ?>
      <a href="<?php echo bsns_h($n[2]); ?>"<?php echo $bl_page === $n[0] ? ' aria-current="page"' : ''; ?>>
        <i class="fa <?php echo $n[3]; ?>" aria-hidden="true"></i><?php echo $n[1]; ?>
        <?php if ($n[0] === 'noti' && $bl_unread) { ?><b class="badge" data-noti-badge><?php echo $bl_unread; ?></b><?php } ?>
      </a>
      <?php } ?>
      <?php if ($is_admin) { ?>
      <a href="<?php echo G5_ADMIN_URL; ?>/bsns_dashboard.php"><i class="fa fa-cog" aria-hidden="true"></i>관리자</a>
      <?php } ?>
    </nav>
    <button class="primary compose" type="button" data-compose><i class="fa fa-pencil" aria-hidden="true"></i> 새 글 작성</button>
    <div class="sidebar-foot">
      <a href="<?php echo get_pretty_url('notice'); ?>">공지사항</a> ·
      <a href="<?php echo get_pretty_url('content', 'provision'); ?>">이용약관</a> ·
      <a href="<?php echo get_pretty_url('content', 'privacy'); ?>">개인정보처리방침</a>
      <?php if ($is_member) { ?><p><a href="<?php echo G5_BBS_URL; ?>/logout.php">로그아웃</a></p><?php } ?>
    </div>
  </aside>
  <main id="bl-main" tabindex="-1">
