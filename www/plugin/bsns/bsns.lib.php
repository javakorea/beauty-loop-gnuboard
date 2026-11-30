<?php
/**
 * 뷰티 SNS(bsns) 핵심 라이브러리 — 그누보드5 위에 SNS 기능을 얹는다.
 *
 * - 회원·게시판·댓글·좋아요(g5_board_good)·북마크(g5_scrap)·포인트는 그누보드 것을 그대로 쓴다.
 * - 그누보드에 없는 것(팔로우·알림·글별 투표·답변 채택·신고·블라인드·해시태그·기록·챌린지·배너)만
 *   g5_bsns_* 테이블로 둔다. 스키마는 scripts/bsns-install.php.
 * - 화면(HTML)은 테마의 sns/*.skin.php 가 그린다. 이 파일은 데이터와 규칙만 다룬다.
 */
if (!defined('_GNUBOARD_')) exit;

define('BSNS_VERSION', '1.0.0');
define('BSNS_PATH', G5_PLUGIN_PATH . '/bsns');
define('BSNS_URL', G5_URL . '/sns');
define('BSNS_DATA_DIR', 'bsns');

$g5['bsns_config_table']    = G5_TABLE_PREFIX . 'bsns_config';
$g5['bsns_follow_table']    = G5_TABLE_PREFIX . 'bsns_follow';
$g5['bsns_noti_table']      = G5_TABLE_PREFIX . 'bsns_noti';
$g5['bsns_poll_table']      = G5_TABLE_PREFIX . 'bsns_poll';
$g5['bsns_poll_option_table'] = G5_TABLE_PREFIX . 'bsns_poll_option';
$g5['bsns_poll_vote_table'] = G5_TABLE_PREFIX . 'bsns_poll_vote';
$g5['bsns_accept_table']    = G5_TABLE_PREFIX . 'bsns_accept';
$g5['bsns_report_table']    = G5_TABLE_PREFIX . 'bsns_report';
$g5['bsns_blind_table']     = G5_TABLE_PREFIX . 'bsns_blind';
$g5['bsns_tag_table']       = G5_TABLE_PREFIX . 'bsns_tag';
$g5['bsns_journal_table']   = G5_TABLE_PREFIX . 'bsns_journal';
$g5['bsns_challenge_table'] = G5_TABLE_PREFIX . 'bsns_challenge';
$g5['bsns_challenge_join_table'] = G5_TABLE_PREFIX . 'bsns_challenge_join';
$g5['bsns_banner_table']    = G5_TABLE_PREFIX . 'bsns_banner';

/** 신고 사유 */
function bsns_report_reasons()
{
    return array(
        'spam'      => '스팸·홍보',
        'abuse'     => '욕설·비방',
        'adult'     => '음란·선정적인 내용',
        'privacy'   => '개인정보 노출',
        'copyright' => '저작권 침해',
        'etc'       => '기타',
    );
}

/* ---------------------------------------------------------------------------
 * 입력·출력·보안
 * ------------------------------------------------------------------------- */

/** 그누보드는 $_POST/$_GET 을 미리 addslashes 한다 — 원래 값을 돌려준다. */
function bsns_in($key, $src = 'request', $default = '')
{
    $arr = $src === 'post' ? $_POST : ($src === 'get' ? $_GET : $_REQUEST);
    if (!isset($arr[$key])) return $default;
    $v = $arr[$key];
    if (is_array($v)) return array_map(function ($x) { return is_array($x) ? '' : trim(stripslashes((string) $x)); }, $v);
    return trim(stripslashes((string) $v));
}
function bsns_int($key, $src = 'request', $default = 0)
{
    $v = bsns_in($key, $src, '');
    return ($v === '' || !is_numeric($v)) ? $default : (int) $v;
}
function bsns_id($s)
{
    return preg_replace('/[^a-z0-9_]/i', '', (string) $s);
}
function bsns_esc($s)
{
    return sql_real_escape_string((string) $s);
}
function bsns_h($s)
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}
/** 글·게시판 주소(날것) — get_pretty_url 은 HTML 용으로 & 를 &amp; 로 내주므로, 값으로 들고 다니다 출력할 때 bsns_h 로 한 번만 이스케이프하도록 되돌린다 */
function bsns_url($bo_table, $wr_id = '', $qs = '')
{
    return str_replace('&amp;', '&', get_pretty_url($bo_table, $wr_id, $qs));
}
function bsns_len($s)
{
    return mb_strlen((string) $s, 'UTF-8');
}

/** 화면 ↔ ajax 사이 CSRF 토큰(세션 하나에 하나) */
function bsns_token()
{
    $t = get_session('ss_bsns_token');
    if (!$t || strlen($t) < 32) {
        $t = bin2hex(random_bytes(16));
        set_session('ss_bsns_token', $t);
    }
    return $t;
}
function bsns_check_token()
{
    $sent = isset($_SERVER['HTTP_X_BSNS_TOKEN']) ? $_SERVER['HTTP_X_BSNS_TOKEN'] : bsns_in('bsns_token', 'post');
    $t = get_session('ss_bsns_token');
    return $t && is_string($sent) && hash_equals($t, $sent);
}
function bsns_json($data, $status = 200)
{
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
    }
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
function bsns_fail($msg, $status = 400)
{
    bsns_json(array('ok' => false, 'error' => $msg), $status);
}
/** ajax 쓰기 요청 공통 관문: POST + CSRF 토큰 + (기본) 로그인 */
function bsns_ajax_guard($need_login = true)
{
    global $is_member;
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') bsns_fail('잘못된 요청 방식입니다.', 405);
    if (!bsns_check_token()) bsns_fail('보안 토큰이 맞지 않습니다. 새로고침 후 다시 시도해 주세요.', 403);
    if ($need_login && !$is_member) bsns_fail('로그인이 필요합니다.', 401);
}

/** 관리자 처리 결과: 경고창(alert) 대신 다음 화면 위에 한 줄로 보여 준다 */
function bsns_admin_done($msg, $url)
{
    set_session('ss_bsns_flash', $msg);
    goto_url($url);
}
function bsns_admin_flash()
{
    $m = get_session('ss_bsns_flash');
    if (!$m) return '';
    set_session('ss_bsns_flash', '');
    return '<div class="local_desc01 local_desc bsns-flash" role="status"><p><b>✔ ' . bsns_h($m) . '</b></p></div>';
}

/* ---------------------------------------------------------------------------
 * 설정(g5_bsns_config)
 * ------------------------------------------------------------------------- */
function bsns_cfg($key, $default = '')
{
    global $g5;
    static $cache = null;
    if ($cache === null) {
        $cache = array();
        $r = sql_query(" select cf_key, cf_value from {$g5['bsns_config_table']} ", false);
        if ($r) while ($row = sql_fetch_array($r)) $cache[$row['cf_key']] = $row['cf_value'];
    }
    return array_key_exists($key, $cache) ? $cache[$key] : $default;
}
function bsns_set_cfg($key, $value)
{
    global $g5;
    sql_query(" insert into {$g5['bsns_config_table']} set cf_key = '" . bsns_esc($key) . "', cf_value = '" . bsns_esc($value) . "'
                on duplicate key update cf_value = values(cf_value) ");
}

/** 피드에 모이는 게시판(설정 feed_boards, 순서 유지) — 실제 있는 게시판만 */
function bsns_boards()
{
    global $g5;
    static $boards = null;
    if ($boards !== null) return $boards;
    $boards = array();
    $ids = array_filter(array_map('bsns_id', explode(',', bsns_cfg('feed_boards', 'feed,talk,qna,pick'))));
    foreach ($ids as $id) {
        $b = sql_fetch(" select bo_table, bo_subject, bo_category_list, bo_use_category, bo_read_level, bo_list_level, bo_write_level, bo_comment_level from {$g5['board_table']} where bo_table = '" . bsns_esc($id) . "' ");
        if (!empty($b['bo_table'])) $boards[$id] = $b;
    }
    return $boards;
}
function bsns_is_sns_board($bo_table)
{
    return isset(bsns_boards()[$bo_table]);
}
function bsns_poll_boards()
{
    return array_filter(array_map('bsns_id', explode(',', bsns_cfg('poll_boards', 'talk,pick'))));
}
function bsns_qna_board()
{
    return bsns_id(bsns_cfg('qna_board', 'qna'));
}
/** 모든 SNS 게시판의 분류(중복 제거, 순서 유지) */
function bsns_categories()
{
    $out = array();
    foreach (bsns_boards() as $b) {
        if (!$b['bo_use_category']) continue;
        foreach (explode('|', $b['bo_category_list']) as $c) {
            $c = trim($c);
            if ($c !== '' && !in_array($c, $out, true)) $out[] = $c;
        }
    }
    return $out;
}
/** 게시판 이름 짧은 표시(카드 머리 배지) */
function bsns_board_label($bo_table)
{
    $labels = array('feed' => '피드', 'talk' => '토론', 'qna' => '질문', 'pick' => '추천', 'notice' => '공지');
    $b = bsns_boards();
    return isset($labels[$bo_table]) ? $labels[$bo_table] : (isset($b[$bo_table]) ? $b[$bo_table]['bo_subject'] : $bo_table);
}

/* ---------------------------------------------------------------------------
 * 회원
 * ------------------------------------------------------------------------- */
function bsns_avatar_url($mb_id)
{
    static $cache = array();
    if (!$mb_id) return '';
    if (isset($cache[$mb_id])) return $cache[$mb_id];
    $file = G5_DATA_PATH . '/member_image/' . substr($mb_id, 0, 2) . '/' . get_mb_icon_name($mb_id) . '.gif';
    return $cache[$mb_id] = is_file($file) ? str_replace(G5_DATA_PATH, G5_DATA_URL, $file) . '?' . filemtime($file) : '';
}
function bsns_member($mb_id)
{
    global $g5;
    static $cache = array();
    $mb_id = bsns_id($mb_id);
    if ($mb_id === '') return null;
    if (array_key_exists($mb_id, $cache)) return $cache[$mb_id];
    $m = sql_fetch(" select mb_id, mb_nick, mb_profile, mb_level, mb_1, mb_datetime, mb_leave_date, mb_intercept_date from {$g5['member_table']} where mb_id = '" . bsns_esc($mb_id) . "' ");
    if (empty($m['mb_id']) || $m['mb_leave_date'] || $m['mb_intercept_date']) return $cache[$mb_id] = null;
    $m['avatar'] = bsns_avatar_url($m['mb_id']);
    $m['skin_type'] = $m['mb_1'];
    return $cache[$mb_id] = $m;
}
function bsns_profile_url($mb_id)
{
    return BSNS_URL . '/profile.php?id=' . urlencode($mb_id);
}
function bsns_avatar_html($mb_id, $nick, $size = 36)
{
    $url = bsns_avatar_url($mb_id);
    $s = (int) $size;
    if ($url) return '<img class="avatar" src="' . bsns_h($url) . '" alt="" width="' . $s . '" height="' . $s . '" loading="lazy" style="width:' . $s . 'px;height:' . $s . 'px">';
    $initial = $nick !== '' ? mb_substr($nick, 0, 1, 'UTF-8') : '?';
    return '<span class="avatar" aria-hidden="true" style="width:' . $s . 'px;height:' . $s . 'px;font-size:' . max(12, round($s * .42)) . 'px">' . bsns_h($initial) . '</span>';
}
function bsns_skin_types()
{
    return array('건성', '지성', '복합성', '민감성', '중성');
}

/* ---------------------------------------------------------------------------
 * 팔로우
 * ------------------------------------------------------------------------- */
function bsns_is_following($me, $target)
{
    global $g5;
    if (!$me || !$target) return false;
    $r = sql_fetch(" select count(*) as cnt from {$g5['bsns_follow_table']} where mb_id = '" . bsns_esc($me) . "' and target_id = '" . bsns_esc($target) . "' ");
    return (int) $r['cnt'] > 0;
}
function bsns_following_ids($me)
{
    global $g5;
    static $cache = array();
    if (!$me) return array();
    if (isset($cache[$me])) return $cache[$me];
    $ids = array();
    $r = sql_query(" select target_id from {$g5['bsns_follow_table']} where mb_id = '" . bsns_esc($me) . "' ");
    while ($row = sql_fetch_array($r)) $ids[] = $row['target_id'];
    return $cache[$me] = $ids;
}
function bsns_follow_counts($mb_id)
{
    global $g5;
    $e = bsns_esc($mb_id);
    $a = sql_fetch(" select count(*) as cnt from {$g5['bsns_follow_table']} where target_id = '$e' ");
    $b = sql_fetch(" select count(*) as cnt from {$g5['bsns_follow_table']} where mb_id = '$e' ");
    return array('followers' => (int) $a['cnt'], 'following' => (int) $b['cnt']);
}
function bsns_follow_toggle($me, $target)
{
    global $g5;
    if ($me === $target) throw new Exception('자기 자신은 팔로우할 수 없습니다.');
    if (!bsns_member($target)) throw new Exception('회원을 찾을 수 없습니다.');
    $em = bsns_esc($me); $et = bsns_esc($target);
    if (bsns_is_following($me, $target)) {
        sql_query(" delete from {$g5['bsns_follow_table']} where mb_id = '$em' and target_id = '$et' ");
        $on = false;
    } else {
        sql_query(" insert ignore into {$g5['bsns_follow_table']} set mb_id = '$em', target_id = '$et', fo_datetime = '" . G5_TIME_YMDHIS . "' ");
        bsns_notify($target, $me, 'follow');
        $on = true;
    }
    $c = bsns_follow_counts($target);
    return array('following' => $on, 'followers' => $c['followers']);
}
function bsns_follow_list($mb_id, $type, $limit = 100)
{
    global $g5;
    $e = bsns_esc($mb_id);
    $sql = $type === 'followers'
        ? " select mb_id as id from {$g5['bsns_follow_table']} where target_id = '$e' order by fo_id desc limit " . (int) $limit
        : " select target_id as id from {$g5['bsns_follow_table']} where mb_id = '$e' order by fo_id desc limit " . (int) $limit;
    $out = array();
    $r = sql_query($sql);
    while ($row = sql_fetch_array($r)) if ($m = bsns_member($row['id'])) $out[] = $m;
    return $out;
}
/** 추천 회원: 아직 팔로우하지 않은, 최근 글이 있는 회원(팔로워 많은 순) */
function bsns_suggest_members($me, $limit = 4)
{
    global $g5;
    $not = array_merge(bsns_following_ids($me), array($me, ''));
    $not_in = "'" . implode("','", array_map('bsns_esc', $not)) . "'";
    $sql = " select m.mb_id, (select count(*) from {$g5['bsns_follow_table']} f where f.target_id = m.mb_id) as fc
             from {$g5['member_table']} m
             where m.mb_id not in ($not_in) and m.mb_level < 10 and m.mb_leave_date = '' and m.mb_intercept_date = ''
             order by fc desc, m.mb_today_login desc limit " . (int) $limit;
    $out = array();
    $r = sql_query($sql);
    while ($row = sql_fetch_array($r)) if ($m = bsns_member($row['mb_id'])) $out[] = $m;
    return $out;
}

/* ---------------------------------------------------------------------------
 * 알림
 * ------------------------------------------------------------------------- */
function bsns_notify($to, $actor, $type, $bo_table = '', $wr_id = 0, $co_id = 0, $text = '')
{
    global $g5;
    if (!$to || $to === $actor) return;
    $to_e = bsns_esc($to); $ac_e = bsns_esc($actor); $ty = bsns_esc($type); $bo = bsns_esc($bo_table);
    // 좋아요·팔로우는 같은 대상에 대해 하루 한 번만(취소·재클릭 반복 시 알림 폭주 방지)
    if (in_array($type, array('like', 'follow'), true)) {
        $dup = sql_fetch(" select count(*) as cnt from {$g5['bsns_noti_table']} where mb_id = '$to_e' and actor_id = '$ac_e' and no_type = '$ty'
                           and bo_table = '$bo' and wr_id = '" . (int) $wr_id . "' and no_datetime > date_sub(now(), interval 1 day) ");
        if ((int) $dup['cnt'] > 0) return;
    }
    sql_query(" insert into {$g5['bsns_noti_table']} set mb_id = '$to_e', actor_id = '$ac_e', no_type = '$ty', bo_table = '$bo',
                wr_id = '" . (int) $wr_id . "', co_id = '" . (int) $co_id . "', no_text = '" . bsns_esc(cut_str($text, 120)) . "',
                no_read = 0, no_datetime = '" . G5_TIME_YMDHIS . "' ");
}
function bsns_noti_unread($mb_id)
{
    global $g5;
    if (!$mb_id) return 0;
    $r = sql_fetch(" select count(*) as cnt from {$g5['bsns_noti_table']} where mb_id = '" . bsns_esc($mb_id) . "' and no_read = 0 ");
    return (int) $r['cnt'];
}
function bsns_noti_list($mb_id, $limit = 30, $offset = 0)
{
    global $g5;
    $out = array();
    $r = sql_query(" select * from {$g5['bsns_noti_table']} where mb_id = '" . bsns_esc($mb_id) . "' order by no_id desc limit " . (int) $offset . ", " . (int) $limit);
    while ($row = sql_fetch_array($r)) {
        $actor = bsns_member($row['actor_id']);
        $row['actor_nick'] = $actor ? $actor['mb_nick'] : '알 수 없음';
        $row['message'] = bsns_noti_message($row);
        $row['url'] = bsns_noti_url($row);
        $out[] = $row;
    }
    return $out;
}
function bsns_noti_message($row)
{
    $who = isset($row['actor_nick']) ? $row['actor_nick'] : '';
    switch ($row['no_type']) {
        case 'comment': return $who . '님이 내 글에 댓글을 남겼어요';
        case 'answer':  return $who . '님이 내 질문에 답변을 남겼어요';
        case 'reply':   return $who . '님이 내 댓글에 답글을 남겼어요';
        case 'like':    return $who . '님이 내 글을 좋아해요';
        case 'follow':  return $who . '님이 나를 팔로우하기 시작했어요';
        case 'accept':  return $who . '님이 내 답변을 채택했어요';
        case 'report':  return '신고하신 내용이 처리되었어요';
        case 'blind':   return '내 글이 운영 정책에 따라 블라인드 처리되었어요';
    }
    return '새 알림';
}
function bsns_noti_url($row)
{
    if ($row['no_type'] === 'follow') return bsns_profile_url($row['actor_id']);
    if ($row['bo_table'] && $row['wr_id']) {
        $url = bsns_url($row['bo_table'], $row['wr_id']);
        return $row['co_id'] ? $url . '#c_' . (int) $row['co_id'] : $url;
    }
    return BSNS_URL . '/noti.php';
}
function bsns_noti_mark_read($mb_id, $no_id = 0)
{
    global $g5;
    $w = $no_id ? " and no_id = '" . (int) $no_id . "' " : '';
    sql_query(" update {$g5['bsns_noti_table']} set no_read = 1 where mb_id = '" . bsns_esc($mb_id) . "' $w ");
}

/* ---------------------------------------------------------------------------
 * 좋아요(g5_board_good) · 북마크(g5_scrap) — 그누보드 테이블을 그대로 쓴다
 * ------------------------------------------------------------------------- */
function bsns_write_table($bo_table)
{
    global $g5;
    return $g5['write_prefix'] . bsns_id($bo_table);
}
function bsns_get_post($bo_table, $wr_id)
{
    if (!bsns_is_sns_board($bo_table) && $bo_table !== 'notice') return null;
    $w = sql_fetch(" select * from " . bsns_write_table($bo_table) . " where wr_id = '" . (int) $wr_id . "' ");
    return empty($w['wr_id']) ? null : $w;
}
function bsns_like_toggle($mb_id, $bo_table, $wr_id)
{
    global $g5;
    $post = bsns_get_post($bo_table, $wr_id);
    if (!$post || $post['wr_is_comment']) throw new Exception('게시글을 찾을 수 없습니다.');
    $bo = bsns_esc($bo_table); $em = bsns_esc($mb_id); $id = (int) $wr_id;
    $row = sql_fetch(" select bg_id from {$g5['board_good_table']} where bo_table = '$bo' and wr_id = '$id' and mb_id = '$em' and bg_flag = 'good' ");
    if (!empty($row['bg_id'])) {
        sql_query(" delete from {$g5['board_good_table']} where bg_id = '" . (int) $row['bg_id'] . "' ");
        $liked = false;
    } else {
        sql_query(" insert into {$g5['board_good_table']} set bo_table = '$bo', wr_id = '$id', mb_id = '$em', bg_flag = 'good', bg_datetime = '" . G5_TIME_YMDHIS . "' ");
        bsns_notify($post['mb_id'], $mb_id, 'like', $bo_table, $id, 0, $post['wr_subject']);
        $liked = true;
    }
    // 카운트는 실제 행 수로 다시 맞춘다(동시 클릭에도 어긋나지 않게)
    $c = sql_fetch(" select count(*) as cnt from {$g5['board_good_table']} where bo_table = '$bo' and wr_id = '$id' and bg_flag = 'good' ");
    sql_query(" update " . bsns_write_table($bo_table) . " set wr_good = '" . (int) $c['cnt'] . "' where wr_id = '$id' ");
    delete_cache_latest($bo_table);
    return array('liked' => $liked, 'count' => (int) $c['cnt']);
}
function bsns_save_toggle($mb_id, $bo_table, $wr_id)
{
    global $g5;
    $post = bsns_get_post($bo_table, $wr_id);
    if (!$post || $post['wr_is_comment']) throw new Exception('게시글을 찾을 수 없습니다.');
    $bo = bsns_esc($bo_table); $em = bsns_esc($mb_id); $id = (int) $wr_id;
    $row = sql_fetch(" select ms_id from {$g5['scrap_table']} where mb_id = '$em' and bo_table = '$bo' and wr_id = '$id' ");
    if (!empty($row['ms_id'])) {
        sql_query(" delete from {$g5['scrap_table']} where ms_id = '" . (int) $row['ms_id'] . "' ");
        $saved = false;
    } else {
        sql_query(" insert into {$g5['scrap_table']} set mb_id = '$em', bo_table = '$bo', wr_id = '$id', ms_datetime = '" . G5_TIME_YMDHIS . "' ");
        $saved = true;
    }
    sql_query(" update {$g5['member_table']} set mb_scrap_cnt = (select count(*) from {$g5['scrap_table']} where mb_id = '$em') where mb_id = '$em' ");
    return array('saved' => $saved);
}
/** 카드 여러 장의 좋아요·북마크 여부를 한 번에 */
function bsns_user_flags($mb_id, $cards)
{
    global $g5;
    $liked = $saved = array();
    if (!$mb_id || !$cards) return array($liked, $saved);
    $conds = array();
    foreach ($cards as $c) $conds[] = "(bo_table = '" . bsns_esc($c['bo_table']) . "' and wr_id = '" . (int) $c['wr_id'] . "')";
    $where = implode(' or ', $conds);
    $em = bsns_esc($mb_id);
    $r = sql_query(" select bo_table, wr_id from {$g5['board_good_table']} where mb_id = '$em' and bg_flag = 'good' and ($where) ");
    while ($row = sql_fetch_array($r)) $liked[$row['bo_table'] . ':' . $row['wr_id']] = true;
    $r = sql_query(" select bo_table, wr_id from {$g5['scrap_table']} where mb_id = '$em' and ($where) ");
    while ($row = sql_fetch_array($r)) $saved[$row['bo_table'] . ':' . $row['wr_id']] = true;
    return array($liked, $saved);
}

/* ---------------------------------------------------------------------------
 * 글별 투표
 * ------------------------------------------------------------------------- */
function bsns_poll_get($bo_table, $wr_id, $mb_id = '')
{
    global $g5;
    $p = sql_fetch(" select * from {$g5['bsns_poll_table']} where bo_table = '" . bsns_esc($bo_table) . "' and wr_id = '" . (int) $wr_id . "' ");
    if (empty($p['po_id'])) return null;
    $p['options'] = array();
    $total = 0;
    $r = sql_query(" select op_no, op_label, op_count from {$g5['bsns_poll_option_table']} where po_id = '" . (int) $p['po_id'] . "' order by op_no ");
    while ($row = sql_fetch_array($r)) { $p['options'][] = $row; $total += (int) $row['op_count']; }
    $p['total'] = $total;
    $p['ended'] = $p['po_end'] && $p['po_end'] !== '0000-00-00' && $p['po_end'] < G5_TIME_YMD;
    $p['my_vote'] = null;
    if ($mb_id) {
        $v = sql_fetch(" select op_no from {$g5['bsns_poll_vote_table']} where po_id = '" . (int) $p['po_id'] . "' and mb_id = '" . bsns_esc($mb_id) . "' ");
        if (isset($v['op_no'])) $p['my_vote'] = (int) $v['op_no'];
    }
    return $p;
}
/** 글 저장 때 투표 저장. 표가 이미 있으면 항목은 바꾸지 않는다(결과가 뒤틀리지 않게). */
function bsns_poll_save($bo_table, $wr_id, $question, $options, $end = '')
{
    global $g5;
    $options = array_values(array_filter(array_map(function ($o) { return cut_str(trim($o), 60, ''); }, (array) $options), 'strlen'));
    $question = cut_str(trim($question), 120, '');
    $bo = bsns_esc($bo_table); $id = (int) $wr_id;
    $old = sql_fetch(" select po_id from {$g5['bsns_poll_table']} where bo_table = '$bo' and wr_id = '$id' ");
    if ($question === '' || count($options) < 2) {
        if (!empty($old['po_id'])) {
            $votes = sql_fetch(" select count(*) as cnt from {$g5['bsns_poll_vote_table']} where po_id = '" . (int) $old['po_id'] . "' ");
            if ((int) $votes['cnt'] === 0) bsns_poll_delete($bo_table, $wr_id);
        }
        return;
    }
    $options = array_slice($options, 0, 6);
    $end_sql = preg_match('/^\d{4}-\d{2}-\d{2}$/', $end) ? "'" . bsns_esc($end) . "'" : 'NULL';
    if (!empty($old['po_id'])) {
        $po_id = (int) $old['po_id'];
        sql_query(" update {$g5['bsns_poll_table']} set po_question = '" . bsns_esc($question) . "', po_end = $end_sql where po_id = '$po_id' ");
        $votes = sql_fetch(" select count(*) as cnt from {$g5['bsns_poll_vote_table']} where po_id = '$po_id' ");
        if ((int) $votes['cnt'] > 0) return;
        sql_query(" delete from {$g5['bsns_poll_option_table']} where po_id = '$po_id' ");
    } else {
        sql_query(" insert into {$g5['bsns_poll_table']} set bo_table = '$bo', wr_id = '$id', po_question = '" . bsns_esc($question) . "', po_end = $end_sql, po_datetime = '" . G5_TIME_YMDHIS . "' ");
        $po_id = sql_insert_id();
    }
    foreach ($options as $i => $label) {
        sql_query(" insert into {$g5['bsns_poll_option_table']} set po_id = '$po_id', op_no = '" . ($i + 1) . "', op_label = '" . bsns_esc($label) . "', op_count = 0 ");
    }
}
function bsns_poll_delete($bo_table, $wr_id)
{
    global $g5;
    $p = sql_fetch(" select po_id from {$g5['bsns_poll_table']} where bo_table = '" . bsns_esc($bo_table) . "' and wr_id = '" . (int) $wr_id . "' ");
    if (empty($p['po_id'])) return;
    $po = (int) $p['po_id'];
    sql_query(" delete from {$g5['bsns_poll_vote_table']} where po_id = '$po' ");
    sql_query(" delete from {$g5['bsns_poll_option_table']} where po_id = '$po' ");
    sql_query(" delete from {$g5['bsns_poll_table']} where po_id = '$po' ");
}
/** 투표(한 사람 한 표, 마감 전까지는 바꿀 수 있다) */
function bsns_poll_vote($po_id, $mb_id, $op_no)
{
    global $g5;
    $po_id = (int) $po_id; $op_no = (int) $op_no; $em = bsns_esc($mb_id);
    $p = sql_fetch(" select * from {$g5['bsns_poll_table']} where po_id = '$po_id' ");
    if (empty($p['po_id'])) throw new Exception('투표를 찾을 수 없습니다.');
    if ($p['po_end'] && $p['po_end'] !== '0000-00-00' && $p['po_end'] < G5_TIME_YMD) throw new Exception('마감된 투표입니다.');
    $o = sql_fetch(" select op_no from {$g5['bsns_poll_option_table']} where po_id = '$po_id' and op_no = '$op_no' ");
    if (!isset($o['op_no'])) throw new Exception('항목을 찾을 수 없습니다.');
    sql_query(" insert into {$g5['bsns_poll_vote_table']} set po_id = '$po_id', mb_id = '$em', op_no = '$op_no', pv_datetime = '" . G5_TIME_YMDHIS . "'
                on duplicate key update op_no = values(op_no), pv_datetime = values(pv_datetime) ");
    sql_query(" update {$g5['bsns_poll_option_table']} o set op_count = (select count(*) from {$g5['bsns_poll_vote_table']} v where v.po_id = o.po_id and v.op_no = o.op_no) where o.po_id = '$po_id' ");
    return bsns_poll_get($p['bo_table'], $p['wr_id'], $mb_id);
}

/* ---------------------------------------------------------------------------
 * 질문·답변 채택
 * ------------------------------------------------------------------------- */
function bsns_accept_get($bo_table, $wr_id)
{
    global $g5;
    $a = sql_fetch(" select * from {$g5['bsns_accept_table']} where bo_table = '" . bsns_esc($bo_table) . "' and wr_id = '" . (int) $wr_id . "' ");
    return empty($a['co_id']) ? null : $a;
}
function bsns_accept($mb_id, $bo_table, $wr_id, $co_id)
{
    global $g5;
    if ($bo_table !== bsns_qna_board()) throw new Exception('질문 게시판의 글만 답변을 채택할 수 있습니다.');
    $q = bsns_get_post($bo_table, $wr_id);
    if (!$q || $q['wr_is_comment']) throw new Exception('질문을 찾을 수 없습니다.');
    if ($q['mb_id'] !== $mb_id) throw new Exception('질문을 쓴 회원만 채택할 수 있습니다.');
    if (bsns_accept_get($bo_table, $wr_id)) throw new Exception('이미 채택한 답변이 있습니다.');
    $c = sql_fetch(" select * from " . bsns_write_table($bo_table) . " where wr_id = '" . (int) $co_id . "' and wr_parent = '" . (int) $wr_id . "' and wr_is_comment = 1 ");
    if (empty($c['wr_id'])) throw new Exception('답변을 찾을 수 없습니다.');
    if ($c['wr_comment_reply'] !== '') throw new Exception('답글이 아닌 답변만 채택할 수 있습니다.');
    if ($c['mb_id'] === $mb_id || !$c['mb_id']) throw new Exception('내 답변이나 비회원 답변은 채택할 수 없습니다.');
    sql_query(" insert into {$g5['bsns_accept_table']} set bo_table = '" . bsns_esc($bo_table) . "', wr_id = '" . (int) $wr_id . "', co_id = '" . (int) $co_id . "',
                co_mb_id = '" . bsns_esc($c['mb_id']) . "', ac_datetime = '" . G5_TIME_YMDHIS . "' ");
    $point = (int) bsns_cfg('accept_point', '50');
    if ($point > 0) insert_point($c['mb_id'], $point, '답변 채택 (' . cut_str($q['wr_subject'], 30) . ')', $bo_table, $wr_id . '-' . $co_id, '채택');
    bsns_notify($c['mb_id'], $mb_id, 'accept', $bo_table, $wr_id, $co_id, $q['wr_subject']);
    return array('co_id' => (int) $co_id, 'point' => $point);
}

/* ---------------------------------------------------------------------------
 * 신고 · 블라인드
 * ------------------------------------------------------------------------- */
function bsns_report($mb_id, $bo_table, $wr_id, $reason, $memo = '')
{
    global $g5;
    $reasons = bsns_report_reasons();
    if (!isset($reasons[$reason])) throw new Exception('신고 사유를 골라 주세요.');
    $w = bsns_get_post($bo_table, $wr_id);
    if (!$w) throw new Exception('대상을 찾을 수 없습니다.');
    if ($w['mb_id'] === $mb_id) throw new Exception('내 글은 신고할 수 없습니다.');
    $bo = bsns_esc($bo_table); $id = (int) $wr_id; $em = bsns_esc($mb_id);
    $dup = sql_fetch(" select rp_id from {$g5['bsns_report_table']} where bo_table = '$bo' and wr_id = '$id' and mb_id = '$em' ");
    if (!empty($dup['rp_id'])) throw new Exception('이미 신고한 내용입니다. 운영자가 확인 중이에요.');
    sql_query(" insert into {$g5['bsns_report_table']} set bo_table = '$bo', wr_id = '$id', wr_parent = '" . (int) $w['wr_parent'] . "',
                rp_target = '" . ($w['wr_is_comment'] ? 'comment' : 'post') . "', target_mb_id = '" . bsns_esc($w['mb_id']) . "',
                mb_id = '$em', rp_reason = '" . bsns_esc($reason) . "', rp_memo = '" . bsns_esc(cut_str($memo, 200, '')) . "',
                rp_status = 'open', rp_datetime = '" . G5_TIME_YMDHIS . "' ");
    // 같은 대상에 접수된 신고가 기준(기본 5건) 이상이면 자동 블라인드 — 관리자가 풀 수 있다
    $limit = (int) bsns_cfg('report_blind_count', '5');
    $cnt = sql_fetch(" select count(*) as cnt from {$g5['bsns_report_table']} where bo_table = '$bo' and wr_id = '$id' and rp_status = 'open' ");
    $blinded = false;
    if ($limit > 0 && (int) $cnt['cnt'] >= $limit && !bsns_is_blind($bo_table, $id)) {
        bsns_blind_set($bo_table, $id, true, '신고 누적 자동 블라인드', 'system');
        $blinded = true;
    }
    return array('count' => (int) $cnt['cnt'], 'blinded' => $blinded);
}
function bsns_is_blind($bo_table, $wr_id)
{
    global $g5;
    $r = sql_fetch(" select count(*) as cnt from {$g5['bsns_blind_table']} where bo_table = '" . bsns_esc($bo_table) . "' and wr_id = '" . (int) $wr_id . "' ");
    return (int) $r['cnt'] > 0;
}
function bsns_blind_set($bo_table, $wr_id, $on, $reason = '', $by = '')
{
    global $g5;
    $bo = bsns_esc($bo_table); $id = (int) $wr_id;
    if ($on) {
        sql_query(" insert ignore into {$g5['bsns_blind_table']} set bo_table = '$bo', wr_id = '$id', bl_reason = '" . bsns_esc($reason) . "', bl_by = '" . bsns_esc($by) . "', bl_datetime = '" . G5_TIME_YMDHIS . "' ");
        $w = bsns_get_post($bo_table, $id);
        if ($w && $w['mb_id']) bsns_notify($w['mb_id'], $by === 'system' ? '' : $by, 'blind', $bo_table, $w['wr_parent'], $w['wr_is_comment'] ? $id : 0, $w['wr_subject']);
    } else {
        sql_query(" delete from {$g5['bsns_blind_table']} where bo_table = '$bo' and wr_id = '$id' ");
    }
}
/** 블라인드 목록(보이는 화면에서 거를 때) */
function bsns_blind_keys($bo_table = '')
{
    global $g5;
    static $cache = null;
    if ($cache === null) {
        $cache = array();
        $r = sql_query(" select bo_table, wr_id from {$g5['bsns_blind_table']} ", false);
        if ($r) while ($row = sql_fetch_array($r)) $cache[$row['bo_table'] . ':' . $row['wr_id']] = true;
    }
    return $cache;
}

/* ---------------------------------------------------------------------------
 * 해시태그
 * ------------------------------------------------------------------------- */
function bsns_extract_tags($text)
{
    $text = (string) $text;
    preg_match_all('/(?:^|[\s(\[])#([0-9A-Za-z_\x{AC00}-\x{D7A3}]{1,30})/u', $text, $m);
    $tags = array();
    foreach ($m[1] as $t) {
        if (!in_array($t, $tags, true)) $tags[] = $t;
        if (count($tags) >= 10) break;
    }
    return $tags;
}
function bsns_save_tags($bo_table, $wr_id, $text)
{
    global $g5;
    $bo = bsns_esc($bo_table); $id = (int) $wr_id;
    sql_query(" delete from {$g5['bsns_tag_table']} where bo_table = '$bo' and wr_id = '$id' ");
    foreach (bsns_extract_tags($text) as $t) {
        sql_query(" insert ignore into {$g5['bsns_tag_table']} set bo_table = '$bo', wr_id = '$id', tg_name = '" . bsns_esc($t) . "', tg_datetime = '" . G5_TIME_YMDHIS . "' ");
    }
}
function bsns_post_tags($bo_table, $wr_id)
{
    global $g5;
    $out = array();
    $r = sql_query(" select tg_name from {$g5['bsns_tag_table']} where bo_table = '" . bsns_esc($bo_table) . "' and wr_id = '" . (int) $wr_id . "' ");
    while ($row = sql_fetch_array($r)) $out[] = $row['tg_name'];
    return $out;
}
function bsns_trending_tags($days = 30, $limit = 10)
{
    global $g5;
    $out = array();
    $r = sql_query(" select tg_name, count(*) as cnt from {$g5['bsns_tag_table']} where tg_datetime > date_sub(now(), interval " . (int) $days . " day)
                     group by tg_name order by cnt desc, max(tg_datetime) desc limit " . (int) $limit, false);
    if ($r) while ($row = sql_fetch_array($r)) $out[] = $row;
    return $out;
}
function bsns_tag_url($tag)
{
    return BSNS_URL . '/search.php?q=' . urlencode('#' . $tag);
}
/** 이미 HTML 이스케이프된 본문 안의 #태그를 검색 링크로 */
function bsns_linkify_tags($html)
{
    return preg_replace_callback('/(^|[\s(\[>]|&nbsp;)#([0-9A-Za-z_\x{AC00}-\x{D7A3}]{1,30})/u', function ($m) {
        return $m[1] . '<a class="hashtag" href="' . bsns_h(bsns_tag_url($m[2])) . '">#' . $m[2] . '</a>';
    }, $html);
}

/* ---------------------------------------------------------------------------
 * 이미지
 * ------------------------------------------------------------------------- */
/** 글의 첨부 이미지(썸네일 URL 포함). 썸네일은 그누보드 thumbnail() 로 data/file/<게시판>/ 에 만든다. */
function bsns_post_images($bo_table, $wr_id, $max = 10, $width = 720)
{
    global $g5;
    include_once G5_LIB_PATH . '/thumbnail.lib.php';
    $out = array();
    $r = sql_query(" select bf_no, bf_file, bf_source, bf_width, bf_height, bf_type, bf_content from {$g5['board_file_table']}
                     where bo_table = '" . bsns_esc($bo_table) . "' and wr_id = '" . (int) $wr_id . "' and bf_type in (1,2,3,18) order by bf_no limit " . (int) $max);
    $dir = G5_DATA_PATH . '/file/' . bsns_id($bo_table);
    while ($row = sql_fetch_array($r)) {
        if (!$row['bf_file'] || !is_file($dir . '/' . $row['bf_file'])) continue;
        $w = (int) $row['bf_width']; $h = (int) $row['bf_height'];
        $thumb = '';
        if ($w > $width) {
            $th_h = $w ? (int) round($h * $width / $w) : 0;
            $tname = thumbnail($row['bf_file'], $dir, $dir, $width, $th_h, false, false);
            if ($tname) { $thumb = G5_DATA_URL . '/file/' . bsns_id($bo_table) . '/' . $tname; $h = $th_h; $w = $width; }
        }
        $src = G5_DATA_URL . '/file/' . bsns_id($bo_table) . '/' . $row['bf_file'];
        $out[] = array('src' => $src, 'thumb' => $thumb ? $thumb : $src, 'w' => $w, 'h' => $h, 'alt' => $row['bf_content']);
    }
    return $out;
}

/**
 * 직접 받는 이미지(기록·배너) 저장 — 확장자·MIME(fileinfo)·이미지 해석(getimagesize)을 모두 확인하고
 * GD 로 다시 인코딩해 저장한다(사진 속 숨은 코드·EXIF 위치정보 제거, 회전값 반영).
 * @return array ['file' => data 기준 상대경로, 'url', 'w', 'h']
 */
function bsns_save_upload_image($f, $subdir, $max_bytes = 10485760, $max_side = 1600)
{
    if (!is_array($f) || !isset($f['error']) || $f['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($f['error'] !== UPLOAD_ERR_OK) throw new Exception('사진을 올리지 못했습니다(용량 한도를 확인해 주세요).');
    if (!is_uploaded_file($f['tmp_name'])) throw new Exception('잘못된 업로드입니다.');
    if ($f['size'] > $max_bytes) throw new Exception('사진은 ' . round($max_bytes / 1048576) . 'MB 이하만 올릴 수 있습니다.');
    $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, array('jpg', 'jpeg', 'png', 'webp', 'gif'), true)) throw new Exception('JPG·PNG·WebP·GIF 사진만 올릴 수 있습니다.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $allowed = array('image/jpeg', 'image/png', 'image/webp', 'image/gif');
    if (!in_array($mime, $allowed, true)) throw new Exception('사진 파일이 아닙니다.');
    $info = @getimagesize($f['tmp_name']);
    if (!$info || !in_array($info[2], array(IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_GIF), true)) throw new Exception('사진을 읽을 수 없습니다.');
    if ($info[0] * $info[1] > 40000000) throw new Exception('사진 해상도가 너무 큽니다.');
    switch ($info[2]) {
        case IMAGETYPE_JPEG: $src = @imagecreatefromjpeg($f['tmp_name']); break;
        case IMAGETYPE_PNG:  $src = @imagecreatefrompng($f['tmp_name']); break;
        case IMAGETYPE_WEBP: $src = @imagecreatefromwebp($f['tmp_name']); break;
        default:             $src = @imagecreatefromgif($f['tmp_name']);
    }
    if (!$src) throw new Exception('사진을 읽을 수 없습니다.');
    if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $exif = @exif_read_data($f['tmp_name']);
        $o = isset($exif['Orientation']) ? (int) $exif['Orientation'] : 1;
        if ($o === 3) $src = imagerotate($src, 180, 0);
        elseif ($o === 6) $src = imagerotate($src, -90, 0);
        elseif ($o === 8) $src = imagerotate($src, 90, 0);
    }
    $w = imagesx($src); $h = imagesy($src);
    $scale = min(1, $max_side / max($w, $h));
    $nw = max(1, (int) round($w * $scale)); $nh = max(1, (int) round($h * $scale));
    $dst = imagecreatetruecolor($nw, $nh);
    imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255)); // 투명 배경은 흰색으로
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
    imagedestroy($src);
    $rel = BSNS_DATA_DIR . '/' . bsns_id($subdir) . '/' . date('Ym');
    $dir = G5_DATA_PATH . '/' . $rel;
    if (!is_dir($dir)) { @mkdir($dir, G5_DIR_PERMISSION, true); @chmod($dir, G5_DIR_PERMISSION); }
    $name = bin2hex(random_bytes(12)) . '.jpg';
    if (!imagejpeg($dst, $dir . '/' . $name, 85)) { imagedestroy($dst); throw new Exception('사진을 저장하지 못했습니다.'); }
    imagedestroy($dst);
    @chmod($dir . '/' . $name, G5_FILE_PERMISSION);
    return array('file' => $rel . '/' . $name, 'url' => G5_DATA_URL . '/' . $rel . '/' . $name, 'w' => $nw, 'h' => $nh);
}
function bsns_data_url($rel)
{
    return $rel ? G5_DATA_URL . '/' . str_replace('../', '', $rel) : '';
}
function bsns_delete_data_file($rel)
{
    $rel = str_replace(array('../', '..\\'), '', (string) $rel);
    if ($rel && strpos($rel, BSNS_DATA_DIR . '/') === 0 && is_file(G5_DATA_PATH . '/' . $rel)) @unlink(G5_DATA_PATH . '/' . $rel);
}

/* ---------------------------------------------------------------------------
 * 피드
 * ------------------------------------------------------------------------- */
/**
 * SNS 게시판들을 묶어 한 피드로 조회한다.
 * $o: tab(recommended|popular|latest|following) · ca(분류) · bo(게시판) · author(회원) · q(검색어) · tag
 *     · saved_by / liked_by(회원 — 북마크·좋아요한 글) · offset · limit · viewer
 */
function bsns_feed_query($o)
{
    global $g5;
    $o = array_merge(array('tab' => 'recommended', 'ca' => '', 'bo' => '', 'author' => '', 'q' => '', 'tag' => '',
                            'saved_by' => '', 'liked_by' => '', 'offset' => 0, 'limit' => 8, 'viewer' => '', 'now' => ''), $o);
    // 점수의 「지금」을 첫 화면 시각으로 고정한다 — 무한 스크롤 도중 순서가 바뀌어 같은 글이 두 번 나오지 않게
    $now = preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $o['now']) ? $o['now'] : G5_TIME_YMDHIS;
    $boards = bsns_boards();
    if ($o['bo'] !== '') {
        if (isset($boards[$o['bo']])) $boards = array($o['bo'] => $boards[$o['bo']]);
        else {
            // 피드에 모이지 않는 게시판(공지 등)도 게시판 목록 화면에서는 같은 카드로 보인다
            $b = sql_fetch(" select bo_table from {$g5['board_table']} where bo_table = '" . bsns_esc(bsns_id($o['bo'])) . "' ");
            $boards = empty($b['bo_table']) ? array() : array($b['bo_table'] => $b);
        }
    }
    // 보는 사람이 읽을 수 없는 게시판(관리자가 목록·읽기 레벨을 올린 게시판)은 피드에서 뺀다
    global $member, $is_member;
    $lv = !empty($is_member) && isset($member['mb_level']) ? (int) $member['mb_level'] : 1;
    foreach ($boards as $bo => $b) {
        $need = sql_fetch(" select bo_list_level, bo_read_level from {$g5['board_table']} where bo_table = '" . bsns_esc($bo) . "' ");
        if ($lv < (int) $need['bo_list_level'] || $lv < (int) $need['bo_read_level']) unset($boards[$bo]);
    }
    if (!$boards) return array();
    $parts = array();
    foreach ($boards as $bo => $b) {
        $parts[] = " select '" . bsns_esc($bo) . "' as bo_table, wr_id, wr_subject, wr_content, ca_name, mb_id, wr_name, wr_datetime,
                     wr_good, wr_comment, wr_hit, wr_file, wr_option
                     from " . bsns_write_table($bo) . " where wr_is_comment = 0 and wr_option not like '%secret%' ";
    }
    $where = array(" not exists (select 1 from {$g5['bsns_blind_table']} bl where bl.bo_table = t.bo_table and bl.wr_id = t.wr_id) ");
    if ($o['ca'] !== '') $where[] = " t.ca_name = '" . bsns_esc($o['ca']) . "' ";
    if ($o['author'] !== '') $where[] = " t.mb_id = '" . bsns_esc($o['author']) . "' ";
    if ($o['tag'] !== '') $where[] = " exists (select 1 from {$g5['bsns_tag_table']} tg where tg.bo_table = t.bo_table and tg.wr_id = t.wr_id and tg.tg_name = '" . bsns_esc($o['tag']) . "') ";
    if ($o['saved_by'] !== '') $where[] = " exists (select 1 from {$g5['scrap_table']} s where s.bo_table = t.bo_table and s.wr_id = t.wr_id and s.mb_id = '" . bsns_esc($o['saved_by']) . "') ";
    if ($o['liked_by'] !== '') $where[] = " exists (select 1 from {$g5['board_good_table']} gd where gd.bo_table = t.bo_table and gd.wr_id = t.wr_id and gd.bg_flag = 'good' and gd.mb_id = '" . bsns_esc($o['liked_by']) . "') ";
    if ($o['q'] !== '') {
        $words = preg_split('/\s+/u', $o['q'], -1, PREG_SPLIT_NO_EMPTY);
        foreach (array_slice($words, 0, 5) as $w) {
            $like = bsns_esc(str_replace(array('\\', '%', '_'), array('\\\\', '\\%', '\\_'), $w));
            $where[] = " (t.wr_subject like '%$like%' or t.wr_content like '%$like%' or t.ca_name like '%$like%' or t.wr_name like '%$like%') ";
        }
    }
    $following = $o['viewer'] ? bsns_following_ids($o['viewer']) : array();
    if ($o['tab'] === 'following') {
        if (!$following) return array();
        $where[] = " t.mb_id in ('" . implode("','", array_map('bsns_esc', $following)) . "') ";
    }
    $engagement = " (t.wr_good * 3 + t.wr_comment * 2 + least(t.wr_hit, 500) * 0.05) ";
    $age_h = " greatest(timestampdiff(hour, t.wr_datetime, '" . bsns_esc($now) . "'), 0) ";
    if ($o['tab'] !== 'latest') $where[] = " t.wr_datetime <= '" . bsns_esc($now) . "' "; // 첫 화면 뒤에 올라온 글은 다음 새로고침에
    switch ($o['tab']) {
        case 'popular':
            // 반응(좋아요×3 + 댓글×2 + 조회×0.05)을 2주 단위로 완만하게 줄인 점수
            $order = " ($engagement / pow(1 + $age_h / 336, 0.5)) desc, t.wr_datetime desc, t.wr_id desc ";
            break;
        case 'recommended':
            // 새로움 + 반응 + 팔로우한 사람(×1.6) + 내가 좋아요한 분류(×1.3)
            $boost = '1';
            if ($following) $boost .= " * if(t.mb_id in ('" . implode("','", array_map('bsns_esc', $following)) . "'), 1.6, 1) ";
            if ($o['viewer']) {
                $cats = array();
                $r = sql_query(" select distinct w.ca_name from {$g5['board_good_table']} gd join (" . implode(' union all ', $parts) . ") w
                                 on w.bo_table = gd.bo_table and w.wr_id = gd.wr_id where gd.mb_id = '" . bsns_esc($o['viewer']) . "' and w.ca_name <> '' limit 5 ", false);
                if ($r) while ($row = sql_fetch_array($r)) $cats[] = bsns_esc($row['ca_name']);
                if ($cats) $boost .= " * if(t.ca_name in ('" . implode("','", $cats) . "'), 1.3, 1) ";
            }
            $order = " (($engagement + 4) / pow($age_h + 2, 0.9) * $boost) desc, t.wr_datetime desc, t.wr_id desc ";
            break;
        default:
            $order = ' t.wr_datetime desc, t.wr_id desc ';
    }
    $sql = " select t.* from (" . implode(' union all ', $parts) . ") t where " . implode(' and ', $where) .
           " order by $order limit " . max(0, (int) $o['offset']) . ", " . max(1, min(30, (int) $o['limit']));
    $rows = array();
    $r = sql_query($sql);
    while ($row = sql_fetch_array($r)) $rows[] = $row;
    return $rows;
}

/** 조회한 글들을 카드용 데이터로 채운다 */
function bsns_prepare_cards($rows, $viewer = '', $opt = array())
{
    global $g5, $is_admin;
    $opt = array_merge(array('images' => 10, 'comments' => 2, 'excerpt' => 220), $opt);
    list($liked, $saved) = bsns_user_flags($viewer, $rows);
    $cards = array();
    foreach ($rows as $row) {
        $key = $row['bo_table'] . ':' . $row['wr_id'];
        $author = bsns_member($row['mb_id']);
        $text = strip_tags(str_replace(array('<br>', '<br/>', '<br />', '</p>'), "\n", $row['wr_content']));
        $text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');
        $excerpt = $opt['excerpt'] ? cut_str($text, $opt['excerpt']) : $text;
        $body = bsns_linkify_tags(nl2br(bsns_h($excerpt)));
        $comments = array();
        if ($opt['comments'] && $row['wr_comment'] > 0) {
            $r = sql_query(" select wr_id, mb_id, wr_name, wr_content, wr_comment_reply from " . bsns_write_table($row['bo_table']) . "
                             where wr_parent = '" . (int) $row['wr_id'] . "' and wr_is_comment = 1 and wr_option not like '%secret%' order by wr_id desc limit " . (int) $opt['comments']);
            $blind = bsns_blind_keys();
            while ($c = sql_fetch_array($r)) {
                if (isset($blind[$row['bo_table'] . ':' . $c['wr_id']])) continue;
                $cm = bsns_member($c['mb_id']);
                $comments[] = array('id' => $c['wr_id'], 'nick' => $cm ? $cm['mb_nick'] : $c['wr_name'], 'mb_id' => $c['mb_id'],
                                    'text' => cut_str(strip_tags($c['wr_content']), 90), 'reply' => $c['wr_comment_reply'] !== '');
            }
            $comments = array_reverse($comments);
        }
        $accept = $row['bo_table'] === bsns_qna_board() ? bsns_accept_get($row['bo_table'], $row['wr_id']) : null;
        $cards[] = array(
            'bo_table' => $row['bo_table'], 'wr_id' => (int) $row['wr_id'], 'key' => $key,
            'board' => bsns_board_label($row['bo_table']),
            'subject' => $row['wr_subject'], 'ca_name' => $row['ca_name'], 'body' => $body,
            'more' => bsns_len($text) > $opt['excerpt'] && $opt['excerpt'] > 0,
            'datetime' => $row['wr_datetime'], 'ago' => bsns_ago($row['wr_datetime']),
            'mb_id' => $row['mb_id'], 'nick' => $author ? $author['mb_nick'] : $row['wr_name'],
            'skin_type' => $author ? $author['skin_type'] : '',
            'likes' => (int) $row['wr_good'], 'comment_count' => (int) $row['wr_comment'], 'hits' => (int) $row['wr_hit'],
            'liked' => isset($liked[$key]), 'saved' => isset($saved[$key]),
            'images' => $opt['images'] && $row['wr_file'] ? bsns_post_images($row['bo_table'], $row['wr_id'], $opt['images']) : array(),
            'poll' => in_array($row['bo_table'], bsns_poll_boards(), true) ? bsns_poll_get($row['bo_table'], $row['wr_id'], $viewer) : null,
            'accepted' => (bool) $accept,
            'url' => bsns_url($row['bo_table'], $row['wr_id']),
            'comments' => $comments,
            'is_mine' => $viewer !== '' && $viewer === $row['mb_id'],
            'can_edit' => ($viewer !== '' && $viewer === $row['mb_id']) || $is_admin === 'super',
        );
    }
    return $cards;
}
function bsns_ago($datetime)
{
    $t = strtotime($datetime);
    if (!$t) return '';
    $d = time() - $t;
    if ($d < 60) return '방금';
    if ($d < 3600) return floor($d / 60) . '분 전';
    if ($d < 86400) return floor($d / 3600) . '시간 전';
    if ($d < 86400 * 7) return floor($d / 86400) . '일 전';
    return date('Y.m.d', $t);
}

/* ---------------------------------------------------------------------------
 * 테마 화면 조각
 * ------------------------------------------------------------------------- */
/** 테마의 sns/<이름>.skin.php 를 그린다(없으면 플러그인 기본 화면) */
function bsns_view_path($name)
{
    $name = bsns_id($name);
    $theme = G5_THEME_PATH . '/sns/' . $name . '.skin.php';
    return is_file($theme) ? $theme : BSNS_PATH . '/views/' . $name . '.skin.php';
}
function bsns_render($name, $vars = array())
{
    global $g5, $config, $member, $is_member, $is_admin, $board;
    extract($vars, EXTR_SKIP);
    include bsns_view_path($name);
}
function bsns_render_html($name, $vars = array())
{
    ob_start();
    bsns_render($name, $vars);
    return ob_get_clean();
}
function bsns_cards_html($cards)
{
    $html = '';
    foreach ($cards as $card) $html .= bsns_render_html('card', array('card' => $card));
    return $html;
}

/* ---------------------------------------------------------------------------
 * 회원 통계 · 배너 · 챌린지 · 기록
 * ------------------------------------------------------------------------- */
function bsns_member_post_count($mb_id)
{
    $n = 0;
    foreach (bsns_boards() as $bo => $b) {
        $r = sql_fetch(" select count(*) as cnt from " . bsns_write_table($bo) . " where mb_id = '" . bsns_esc($mb_id) . "' and wr_is_comment = 0 ");
        $n += (int) $r['cnt'];
    }
    return $n;
}
function bsns_banners($position)
{
    global $g5;
    $out = array();
    $now = G5_TIME_YMDHIS;
    $r = sql_query(" select * from {$g5['bsns_banner_table']} where bn_position = '" . bsns_esc($position) . "' and bn_use = 1
                     and (bn_start is null or bn_start <= '$now') and (bn_end is null or bn_end >= '$now') order by bn_order, bn_id desc ", false);
    if ($r) while ($row = sql_fetch_array($r)) { $row['image_url'] = bsns_data_url($row['bn_image']); $out[] = $row; }
    return $out;
}
function bsns_challenges($only_active = true)
{
    global $g5;
    $w = $only_active ? " where ch_use = 1 " : '';
    $out = array();
    $r = sql_query(" select * from {$g5['bsns_challenge_table']} $w order by ch_order, ch_id desc ", false);
    if ($r) while ($row = sql_fetch_array($r)) $out[] = $row;
    return $out;
}
function bsns_challenge($ch_id)
{
    global $g5;
    $c = sql_fetch(" select * from {$g5['bsns_challenge_table']} where ch_id = '" . (int) $ch_id . "' ");
    return empty($c['ch_id']) ? null : $c;
}
/** 챌린지 진행: 참여일부터 기간 안에 그 챌린지로 기록한 날 수 */
function bsns_challenge_progress($ch, $mb_id)
{
    global $g5;
    $res = array('joined' => false, 'done' => 0, 'days' => (int) $ch['ch_days'], 'percent' => 0, 'joined_at' => '', 'participants' => 0);
    $p = sql_fetch(" select count(*) as cnt from {$g5['bsns_challenge_join_table']} where ch_id = '" . (int) $ch['ch_id'] . "' ");
    $res['participants'] = (int) $p['cnt'];
    if (!$mb_id) return $res;
    $j = sql_fetch(" select cj_datetime from {$g5['bsns_challenge_join_table']} where ch_id = '" . (int) $ch['ch_id'] . "' and mb_id = '" . bsns_esc($mb_id) . "' ");
    if (empty($j['cj_datetime'])) return $res;
    $res['joined'] = true;
    $res['joined_at'] = substr($j['cj_datetime'], 0, 10);
    $d = sql_fetch(" select count(distinct jn_date) as cnt from {$g5['bsns_journal_table']} where mb_id = '" . bsns_esc($mb_id) . "' and ch_id = '" . (int) $ch['ch_id'] . "' ");
    $res['done'] = min((int) $d['cnt'], $res['days']);
    $res['percent'] = $res['days'] ? (int) floor($res['done'] * 100 / $res['days']) : 0;
    return $res;
}
function bsns_journal_list($mb_id, $ch_id = 0, $limit = 100)
{
    global $g5;
    $w = $ch_id ? " and ch_id = '" . (int) $ch_id . "' " : '';
    $out = array();
    $r = sql_query(" select * from {$g5['bsns_journal_table']} where mb_id = '" . bsns_esc($mb_id) . "' $w order by jn_date desc, jn_id desc limit " . (int) $limit);
    while ($row = sql_fetch_array($r)) { $row['photo_url'] = bsns_data_url($row['jn_photo']); $out[] = $row; }
    return $out;
}

/* ---------------------------------------------------------------------------
 * 정리(글·댓글 삭제 때)
 * ------------------------------------------------------------------------- */
function bsns_cleanup($bo_table, $wr_id, $is_comment = false)
{
    global $g5;
    $bo = bsns_esc($bo_table); $id = (int) $wr_id;
    sql_query(" delete from {$g5['bsns_blind_table']} where bo_table = '$bo' and wr_id = '$id' ");
    sql_query(" update {$g5['bsns_report_table']} set rp_status = 'done', rp_action = 'deleted', rp_handled_datetime = '" . G5_TIME_YMDHIS . "' where bo_table = '$bo' and wr_id = '$id' and rp_status = 'open' ");
    if ($is_comment) {
        sql_query(" delete from {$g5['bsns_accept_table']} where bo_table = '$bo' and co_id = '$id' ");
        sql_query(" delete from {$g5['bsns_noti_table']} where bo_table = '$bo' and co_id = '$id' ");
        return;
    }
    bsns_poll_delete($bo_table, $id);
    sql_query(" delete from {$g5['bsns_tag_table']} where bo_table = '$bo' and wr_id = '$id' ");
    sql_query(" delete from {$g5['bsns_accept_table']} where bo_table = '$bo' and wr_id = '$id' ");
    sql_query(" delete from {$g5['bsns_noti_table']} where bo_table = '$bo' and wr_id = '$id' ");
    sql_query(" delete from {$g5['board_good_table']} where bo_table = '$bo' and wr_id = '$id' ");
}

/**
 * 관리자 삭제 — 그누보드 bbs/delete_all.php 와 같은 순서로 글(댓글·첨부·썸네일·새글·스크랩·포인트)을 지운다.
 */
function bsns_admin_delete_post($bo_table, $wr_id)
{
    global $g5, $config;
    $board = get_board_db($bo_table, false);
    if (empty($board['bo_table'])) return false;
    $write_table = bsns_write_table($bo_table);
    $write = sql_fetch(" select * from $write_table where wr_id = '" . (int) $wr_id . "' ");
    if (empty($write['wr_id'])) return false;
    if ($write['wr_is_comment']) return bsns_admin_delete_comment($bo_table, $wr_id);
    $count_write = 0; $count_comment = 0;
    $r = sql_query(" select wr_id, mb_id, wr_is_comment, wr_content from $write_table where wr_parent = '" . (int) $write['wr_id'] . "' order by wr_id ");
    while ($row = sql_fetch_array($r)) {
        if (!$row['wr_is_comment']) {
            if (!delete_point($row['mb_id'], $bo_table, $row['wr_id'], '쓰기')) insert_point($row['mb_id'], $board['bo_write_point'] * (-1), "{$board['bo_subject']} {$row['wr_id']} 글 삭제");
            $r2 = sql_query(" select * from {$g5['board_file_table']} where bo_table = '" . bsns_esc($bo_table) . "' and wr_id = '{$row['wr_id']}' ");
            while ($f = sql_fetch_array($r2)) {
                $path = G5_DATA_PATH . '/file/' . $bo_table . '/' . str_replace('../', '', $f['bf_file']);
                if (is_file($path)) @unlink($path);
                if (preg_match("/\.({$config['cf_image_extension']})$/i", $f['bf_file'])) delete_board_thumbnail($bo_table, $f['bf_file']);
            }
            delete_editor_thumbnail($row['wr_content']);
            sql_query(" delete from {$g5['board_file_table']} where bo_table = '" . bsns_esc($bo_table) . "' and wr_id = '{$row['wr_id']}' ");
            $count_write++;
        } else {
            if (!delete_point($row['mb_id'], $bo_table, $row['wr_id'], '댓글')) insert_point($row['mb_id'], $board['bo_comment_point'] * (-1), "{$board['bo_subject']} {$write['wr_id']}-{$row['wr_id']} 댓글삭제");
            bsns_cleanup($bo_table, $row['wr_id'], true);
            $count_comment++;
        }
    }
    sql_query(" delete from $write_table where wr_parent = '" . (int) $write['wr_id'] . "' ");
    sql_query(" delete from {$g5['board_new_table']} where bo_table = '" . bsns_esc($bo_table) . "' and wr_parent = '" . (int) $write['wr_id'] . "' ");
    sql_query(" delete from {$g5['scrap_table']} where bo_table = '" . bsns_esc($bo_table) . "' and wr_id = '" . (int) $write['wr_id'] . "' ");
    $bo_notice = board_notice($board['bo_notice'], $write['wr_id']);
    sql_query(" update {$g5['board_table']} set bo_notice = '" . bsns_esc($bo_notice) . "', bo_count_write = bo_count_write - $count_write, bo_count_comment = bo_count_comment - $count_comment where bo_table = '" . bsns_esc($bo_table) . "' ");
    bsns_cleanup($bo_table, $write['wr_id']);
    delete_cache_latest($bo_table);
    return true;
}
function bsns_admin_delete_comment($bo_table, $comment_id)
{
    global $g5;
    $board = get_board_db($bo_table, false);
    $write_table = bsns_write_table($bo_table);
    $c = sql_fetch(" select * from $write_table where wr_id = '" . (int) $comment_id . "' and wr_is_comment = 1 ");
    if (empty($c['wr_id'])) return false;
    // 답글이 달린 댓글은 내용만 지운 표시로 바꾼다(그누보드는 답글 있는 댓글 삭제를 막는다)
    $len = strlen($c['wr_comment_reply']);
    $reply = sql_fetch(" select count(*) as cnt from $write_table where wr_comment_reply like '" . bsns_esc($c['wr_comment_reply']) . "%' and wr_id <> '{$c['wr_id']}'
                         and wr_parent = '{$c['wr_parent']}' and wr_comment = '{$c['wr_comment']}' and wr_is_comment = 1 ");
    if ((int) $reply['cnt'] > 0) {
        sql_query(" update $write_table set wr_content = '[운영자에 의해 삭제된 댓글입니다]' where wr_id = '{$c['wr_id']}' ");
        bsns_cleanup($bo_table, $c['wr_id'], true);
        return true;
    }
    if (!delete_point($c['mb_id'], $bo_table, $c['wr_id'], '댓글')) insert_point($c['mb_id'], $board['bo_comment_point'] * (-1), "{$board['bo_subject']} {$c['wr_parent']}-{$c['wr_id']} 댓글삭제");
    sql_query(" delete from $write_table where wr_id = '{$c['wr_id']}' ");
    $cnt = sql_fetch(" select count(*) as cnt from $write_table where wr_parent = '{$c['wr_parent']}' and wr_is_comment = 1 ");
    sql_query(" update $write_table set wr_comment = '" . (int) $cnt['cnt'] . "' where wr_id = '{$c['wr_parent']}' ");
    sql_query(" update {$g5['board_table']} set bo_count_comment = bo_count_comment - 1 where bo_table = '" . bsns_esc($bo_table) . "' ");
    sql_query(" delete from {$g5['board_new_table']} where bo_table = '" . bsns_esc($bo_table) . "' and wr_id = '{$c['wr_id']}' ");
    bsns_cleanup($bo_table, $c['wr_id'], true);
    delete_cache_latest($bo_table);
    return true;
}
