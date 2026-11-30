<?php
/**
 * 뷰티 SNS(bsns) — 그누보드5 hook 연결.
 * 그누보드 원본 파일은 고치지 않고, 이 파일과 plugin/bsns · sns/ · adm/bsns_* · theme/beautyloop 로만 확장한다.
 */
if (!defined('_GNUBOARD_')) exit;

include_once G5_PLUGIN_PATH . '/bsns/bsns.lib.php';

// 설치 전(테이블 없음)에는 hook 을 걸지 않는다
if (!isset($config['cf_theme'])) return;

/* 글 저장 전 — SNS 게시판 첨부는 이미지(JPG·PNG·WebP·GIF)만, 실제 내용까지 확인 */
add_event('write_update_before', 'bsns_hook_write_before', 10, 4);
function bsns_hook_write_before($board, $wr_id, $w, $qstr)
{
    if (!bsns_is_sns_board($board['bo_table']) || empty($_FILES['bf_file']['name']) || !is_array($_FILES['bf_file']['name'])) return;
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    foreach ($_FILES['bf_file']['name'] as $i => $name) {
        if ($name === '' || empty($_FILES['bf_file']['tmp_name'][$i]) || !is_uploaded_file($_FILES['bf_file']['tmp_name'][$i])) continue;
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $mime = $finfo->file($_FILES['bf_file']['tmp_name'][$i]);
        $img = @getimagesize($_FILES['bf_file']['tmp_name'][$i]);
        if (!in_array($ext, array('jpg', 'jpeg', 'png', 'webp', 'gif'), true)
            || !in_array($mime, array('image/jpeg', 'image/png', 'image/webp', 'image/gif'), true)
            || !$img || !in_array($img[2], array(IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_GIF), true)) {
            alert('사진(JPG·PNG·WebP·GIF)만 올릴 수 있습니다: ' . get_text($name));
        }
    }
}

/* 글 저장 뒤 — 해시태그 · 투표 */
add_event('write_update_after', 'bsns_hook_write_after', 10, 5);
function bsns_hook_write_after($board, $wr_id, $w, $qstr, $redirect_url)
{
    $bo_table = $board['bo_table'];
    if (!bsns_is_sns_board($bo_table)) return;
    $post = bsns_get_post($bo_table, $wr_id);
    if (!$post) return;
    bsns_save_tags($bo_table, $wr_id, $post['wr_subject'] . "\n" . $post['wr_content']);
    if (in_array($bo_table, bsns_poll_boards(), true) && isset($_POST['bsns_poll_on'])) {
        $on = bsns_in('bsns_poll_on', 'post') === '1';
        $q  = $on ? bsns_in('bsns_poll_question', 'post') : '';
        $op = $on ? (array) bsns_in('bsns_poll_option', 'post', array()) : array();
        bsns_poll_save($bo_table, $wr_id, $q, $op, bsns_in('bsns_poll_end', 'post'));
    }
}

/* 댓글 저장 뒤 — 알림(글쓴이: 댓글/답변, 원댓글 작성자: 답글) */
add_event('comment_update_after', 'bsns_hook_comment_after', 10, 7);
function bsns_hook_comment_after($board, $wr_id, $w, $qstr, $redirect_url, $comment_id, $reply_array)
{
    global $member;
    if ($w !== 'c' || !$member['mb_id'] || !bsns_is_sns_board($board['bo_table'])) return;
    $post = bsns_get_post($board['bo_table'], $wr_id);
    if (!$post) return;
    $type = $board['bo_table'] === bsns_qna_board() ? 'answer' : 'comment';
    if (!empty($reply_array['wr_id']) && !empty($reply_array['mb_id'])) {
        bsns_notify($reply_array['mb_id'], $member['mb_id'], 'reply', $board['bo_table'], $wr_id, $comment_id, $post['wr_subject']);
        if ($post['mb_id'] !== $reply_array['mb_id']) bsns_notify($post['mb_id'], $member['mb_id'], $type, $board['bo_table'], $wr_id, $comment_id, $post['wr_subject']);
    } else {
        bsns_notify($post['mb_id'], $member['mb_id'], $type, $board['bo_table'], $wr_id, $comment_id, $post['wr_subject']);
    }
}

/* 삭제 — 우리 테이블 정리 */
add_event('bbs_delete', 'bsns_hook_delete', 10, 2);
function bsns_hook_delete($write, $board)
{
    if (!empty($write['wr_id'])) bsns_cleanup($board['bo_table'], $write['wr_id']);
}
add_event('bbs_delete_comment', 'bsns_hook_delete_comment', 10, 2);
function bsns_hook_delete_comment($comment_id, $board)
{
    bsns_cleanup($board['bo_table'], $comment_id, true);
}
add_event('bbs_delete_all', 'bsns_hook_delete_all', 10, 2);
function bsns_hook_delete_all($ids, $board)
{
    foreach ((array) $ids as $id) bsns_cleanup($board['bo_table'], (int) $id);
}

/* 관리자 메뉴 — 「뷰티 SNS」 묶음 추가 */
add_replace('admin_menu', 'bsns_admin_menu', 10, 1);
function bsns_admin_menu($menu)
{
    $menu['menu810'] = array(
        array('810000', '뷰티 SNS', G5_ADMIN_URL . '/bsns_dashboard.php', 'bsns'),
        array('810100', '통계 대시보드', G5_ADMIN_URL . '/bsns_dashboard.php', 'bsns_dashboard'),
        array('810200', '게시글·댓글 관리', G5_ADMIN_URL . '/bsns_posts.php', 'bsns_posts'),
        array('810300', '신고 관리', G5_ADMIN_URL . '/bsns_reports.php', 'bsns_reports'),
        array('810400', '카테고리 관리', G5_ADMIN_URL . '/bsns_categories.php', 'bsns_categories'),
        array('810500', '배너 관리', G5_ADMIN_URL . '/bsns_banners.php', 'bsns_banners'),
        array('810600', '챌린지 관리', G5_ADMIN_URL . '/bsns_challenges.php', 'bsns_challenges'),
        array('810700', '공지 관리', G5_BBS_URL . '/board.php?bo_table=notice', 'bsns_notice'),
        array('810800', 'SNS 설정', G5_ADMIN_URL . '/bsns_config.php', 'bsns_config'),
    );
    return $menu;
}
add_replace('admin_amenu', 'bsns_admin_amenu', 10, 1);
function bsns_admin_amenu($amenu)
{
    $amenu['810'] = 'bsns';
    ksort($amenu);
    return $amenu;
}
