<?php
/** 마이페이지 — 내 프로필 요약 · 내 글 · 좋아요한 글 · 저장한 글 · 내 댓글 · 기록/챌린지 · 회원정보 수정 */
include_once('./_common.php');
if (!$is_member) goto_url(G5_BBS_URL . '/login.php?url=' . urlencode(BSNS_URL . '/mypage.php' . (isset($_GET['tab']) ? '?tab=' . urlencode(bsns_in('tab', 'get')) : '')));
$me = $member['mb_id'];
$tabs = array('posts' => '내 글', 'liked' => '좋아요', 'saved' => '저장한 글', 'comments' => '내 댓글');
$tab = bsns_in('tab', 'get', 'posts');
if (!isset($tabs[$tab])) $tab = 'posts';
$person = bsns_member($me);
$counts = bsns_follow_counts($me);
$post_count = bsns_member_post_count($me);
$per = 8;
$cards = array(); $next = ''; $comments = array();
if ($tab === 'comments') {
    foreach (bsns_boards() as $bo => $b) {
        $r = sql_query(" select c.wr_id, c.wr_parent, c.wr_content, c.wr_datetime, p.wr_subject from " . bsns_write_table($bo) . " c
                         join " . bsns_write_table($bo) . " p on p.wr_id = c.wr_parent
                         where c.mb_id = '" . bsns_esc($me) . "' and c.wr_is_comment = 1 order by c.wr_id desc limit 30 ");
        while ($row = sql_fetch_array($r)) { $row['bo_table'] = $bo; $comments[] = $row; }
    }
    usort($comments, function ($a, $b) { return strcmp($b['wr_datetime'], $a['wr_datetime']); });
    $comments = array_slice($comments, 0, 40);
} else {
    $o = array('tab' => 'latest', 'viewer' => $me, 'limit' => $per + 1);
    if ($tab === 'posts') $o['author'] = $me;
    if ($tab === 'liked') $o['liked_by'] = $me;
    if ($tab === 'saved') $o['saved_by'] = $me;
    $rows = bsns_feed_query($o);
    $cards = bsns_prepare_cards(array_slice($rows, 0, $per), $me);
    if (count($rows) > $per) {
        $q = array('tab' => 'latest', 'offset' => $per);
        if ($tab === 'posts') $q['author'] = $me; else $q['mine'] = $tab;
        $next = BSNS_URL . '/ajax/feed.php?' . http_build_query($q);
    }
}
$g5['title'] = '마이페이지';
$bl_page = $tab === 'saved' ? 'saved' : 'me';
include_once(G5_THEME_PATH . '/head.php');
bsns_render('mypage', compact('person', 'counts', 'post_count', 'tabs', 'tab', 'cards', 'next', 'comments'));
include_once(G5_THEME_PATH . '/tail.php');
