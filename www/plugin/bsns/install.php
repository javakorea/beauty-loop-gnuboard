<?php
/**
 * 뷰티 SNS 설치·점검 — 그누보드5 설치가 끝난 DB 위에 SNS 테이블·게시판·환경설정을 얹는다.
 * 몇 번 돌려도 같은 결과(이미 있는 것은 건너뛰거나 기본값으로 맞춘다).
 * 부르는 곳: scripts/bsns-install.php(CLI) · 관리자 › 뷰티 SNS › SNS 설정 · 배포 일회용 실행기
 */
if (!defined('_GNUBOARD_')) exit;

function bsns_install($say = null)
{
    global $g5;
    if (!is_callable($say)) $say = function ($m) {};
    $p = G5_TABLE_PREFIX;
// 그누보드 테이블과 같은 charset·collation(utf8mb4 → utf8mb4_unicode_ci). 다르면 조인 때 「Illegal mix of collations」가 난다
$charset = 'DEFAULT CHARACTER SET ' . get_db_charset(G5_DB_CHARSET);
$engine = 'ENGINE=InnoDB';

/* 1) 테이블 */
$tables = array(
"CREATE TABLE IF NOT EXISTS `{$p}bsns_config` (
  `cf_key` varchar(50) NOT NULL, `cf_value` text NOT NULL, PRIMARY KEY (`cf_key`)
) $engine $charset",
"CREATE TABLE IF NOT EXISTS `{$p}bsns_follow` (
  `fo_id` int unsigned NOT NULL AUTO_INCREMENT, `mb_id` varchar(20) NOT NULL, `target_id` varchar(20) NOT NULL, `fo_datetime` datetime NOT NULL,
  PRIMARY KEY (`fo_id`), UNIQUE KEY `uk_pair` (`mb_id`,`target_id`), KEY `ix_target` (`target_id`)
) $engine $charset",
"CREATE TABLE IF NOT EXISTS `{$p}bsns_noti` (
  `no_id` int unsigned NOT NULL AUTO_INCREMENT, `mb_id` varchar(20) NOT NULL, `actor_id` varchar(20) NOT NULL DEFAULT '', `no_type` varchar(20) NOT NULL,
  `bo_table` varchar(20) NOT NULL DEFAULT '', `wr_id` int NOT NULL DEFAULT 0, `co_id` int NOT NULL DEFAULT 0, `no_text` varchar(255) NOT NULL DEFAULT '',
  `no_read` tinyint NOT NULL DEFAULT 0, `no_datetime` datetime NOT NULL,
  PRIMARY KEY (`no_id`), KEY `ix_mb` (`mb_id`,`no_read`,`no_id`)
) $engine $charset",
"CREATE TABLE IF NOT EXISTS `{$p}bsns_poll` (
  `po_id` int unsigned NOT NULL AUTO_INCREMENT, `bo_table` varchar(20) NOT NULL, `wr_id` int NOT NULL, `po_question` varchar(200) NOT NULL,
  `po_end` date NULL DEFAULT NULL, `po_datetime` datetime NOT NULL,
  PRIMARY KEY (`po_id`), UNIQUE KEY `uk_post` (`bo_table`,`wr_id`)
) $engine $charset",
"CREATE TABLE IF NOT EXISTS `{$p}bsns_poll_option` (
  `po_id` int unsigned NOT NULL, `op_no` tinyint NOT NULL, `op_label` varchar(100) NOT NULL, `op_count` int NOT NULL DEFAULT 0,
  PRIMARY KEY (`po_id`,`op_no`)
) $engine $charset",
"CREATE TABLE IF NOT EXISTS `{$p}bsns_poll_vote` (
  `po_id` int unsigned NOT NULL, `mb_id` varchar(20) NOT NULL, `op_no` tinyint NOT NULL, `pv_datetime` datetime NOT NULL,
  PRIMARY KEY (`po_id`,`mb_id`)
) $engine $charset",
"CREATE TABLE IF NOT EXISTS `{$p}bsns_accept` (
  `bo_table` varchar(20) NOT NULL, `wr_id` int NOT NULL, `co_id` int NOT NULL, `co_mb_id` varchar(20) NOT NULL, `ac_datetime` datetime NOT NULL,
  PRIMARY KEY (`bo_table`,`wr_id`), KEY `ix_answerer` (`co_mb_id`)
) $engine $charset",
"CREATE TABLE IF NOT EXISTS `{$p}bsns_report` (
  `rp_id` int unsigned NOT NULL AUTO_INCREMENT, `bo_table` varchar(20) NOT NULL, `wr_id` int NOT NULL, `wr_parent` int NOT NULL DEFAULT 0,
  `rp_target` varchar(10) NOT NULL DEFAULT 'post', `target_mb_id` varchar(20) NOT NULL DEFAULT '', `mb_id` varchar(20) NOT NULL,
  `rp_reason` varchar(20) NOT NULL, `rp_memo` varchar(255) NOT NULL DEFAULT '', `rp_status` varchar(10) NOT NULL DEFAULT 'open',
  `rp_action` varchar(20) NOT NULL DEFAULT '', `rp_admin_memo` varchar(255) NOT NULL DEFAULT '', `rp_datetime` datetime NOT NULL,
  `rp_handled_datetime` datetime NULL DEFAULT NULL, `rp_handled_by` varchar(20) NOT NULL DEFAULT '',
  PRIMARY KEY (`rp_id`), UNIQUE KEY `uk_once` (`bo_table`,`wr_id`,`mb_id`), KEY `ix_status` (`rp_status`,`rp_id`)
) $engine $charset",
"CREATE TABLE IF NOT EXISTS `{$p}bsns_blind` (
  `bo_table` varchar(20) NOT NULL, `wr_id` int NOT NULL, `bl_reason` varchar(100) NOT NULL DEFAULT '', `bl_by` varchar(20) NOT NULL DEFAULT '',
  `bl_datetime` datetime NOT NULL, PRIMARY KEY (`bo_table`,`wr_id`)
) $engine $charset",
"CREATE TABLE IF NOT EXISTS `{$p}bsns_tag` (
  `bo_table` varchar(20) NOT NULL, `wr_id` int NOT NULL, `tg_name` varchar(50) NOT NULL, `tg_datetime` datetime NOT NULL,
  PRIMARY KEY (`bo_table`,`wr_id`,`tg_name`), KEY `ix_name` (`tg_name`), KEY `ix_time` (`tg_datetime`)
) $engine $charset",
"CREATE TABLE IF NOT EXISTS `{$p}bsns_journal` (
  `jn_id` int unsigned NOT NULL AUTO_INCREMENT, `mb_id` varchar(20) NOT NULL, `jn_date` date NOT NULL, `ch_id` int NOT NULL DEFAULT 0,
  `jn_memo` text NOT NULL, `jn_photo` varchar(255) NOT NULL DEFAULT '', `jn_photo_w` int NOT NULL DEFAULT 0, `jn_photo_h` int NOT NULL DEFAULT 0,
  `jn_public` tinyint NOT NULL DEFAULT 0, `jn_datetime` datetime NOT NULL,
  PRIMARY KEY (`jn_id`), KEY `ix_mb_date` (`mb_id`,`jn_date`), KEY `ix_ch` (`ch_id`,`mb_id`)
) $engine $charset",
"CREATE TABLE IF NOT EXISTS `{$p}bsns_challenge` (
  `ch_id` int unsigned NOT NULL AUTO_INCREMENT, `ch_title` varchar(100) NOT NULL, `ch_desc` text NOT NULL, `ch_days` int NOT NULL DEFAULT 7,
  `ch_color` varchar(20) NOT NULL DEFAULT '', `ch_use` tinyint NOT NULL DEFAULT 1, `ch_order` int NOT NULL DEFAULT 0, `ch_datetime` datetime NOT NULL,
  PRIMARY KEY (`ch_id`)
) $engine $charset",
"CREATE TABLE IF NOT EXISTS `{$p}bsns_challenge_join` (
  `ch_id` int unsigned NOT NULL, `mb_id` varchar(20) NOT NULL, `cj_datetime` datetime NOT NULL, PRIMARY KEY (`ch_id`,`mb_id`), KEY `ix_mb` (`mb_id`)
) $engine $charset",
"CREATE TABLE IF NOT EXISTS `{$p}bsns_banner` (
  `bn_id` int unsigned NOT NULL AUTO_INCREMENT, `bn_position` varchar(20) NOT NULL DEFAULT 'rail', `bn_title` varchar(100) NOT NULL,
  `bn_desc` varchar(255) NOT NULL DEFAULT '', `bn_image` varchar(255) NOT NULL DEFAULT '', `bn_link` varchar(255) NOT NULL DEFAULT '',
  `bn_new_win` tinyint NOT NULL DEFAULT 0, `bn_bg` varchar(20) NOT NULL DEFAULT '', `bn_order` int NOT NULL DEFAULT 0, `bn_use` tinyint NOT NULL DEFAULT 1,
  `bn_start` datetime NULL DEFAULT NULL, `bn_end` datetime NULL DEFAULT NULL, `bn_datetime` datetime NOT NULL,
  PRIMARY KEY (`bn_id`), KEY `ix_pos` (`bn_position`,`bn_use`,`bn_order`)
) $engine $charset",
);
foreach ($tables as $sql) sql_query($sql, true);
// 이미 만들어진 테이블의 collation 이 그누보드 회원 테이블과 다르면 맞춘다(호스팅 DB 기본값이 달라도 안전하게)
$base = sql_fetch(" select table_collation as c from information_schema.tables where table_schema = database() and table_name = '{$g5['member_table']}' ");
if (!empty($base['c'])) {
    $cs = explode('_', $base['c'])[0];
    $r = sql_query(" select table_name as t, table_collation as c from information_schema.tables where table_schema = database() and table_name like '" . str_replace('_', '\_', $p) . "bsns\_%' ");
    while ($row = sql_fetch_array($r)) {
        if ($row['c'] !== $base['c']) {
            sql_query(" alter table `{$row['t']}` convert to character set $cs collate {$base['c']} ", true);
            $say("collation 맞춤: {$row['t']} {$row['c']} → {$base['c']}");
        }
    }
}
$say('테이블 ' . count($tables) . '개 준비');

/* 2) SNS 설정 기본값(이미 있으면 그대로) */
$defaults = array(
    'feed_boards' => 'feed,talk,qna,pick',
    'poll_boards' => 'talk,pick',
    'qna_board' => 'qna',
    'accept_point' => '50',
    'report_blind_count' => '5',
    'feed_page_rows' => '8',
    'site_slogan' => '루틴과 취향을 나누는 뷰티 커뮤니티',
);
foreach ($defaults as $k => $v) {
    sql_query(" insert ignore into `{$p}bsns_config` set cf_key = '" . sql_real_escape_string($k) . "', cf_value = '" . sql_real_escape_string($v) . "' ");
}

/* 3) 게시판 — feed·talk·qna·pick 생성, notice 는 스킨만 바꾼다 */
$boards = array(
    'feed' => array('뷰티 피드', '스킨케어|메이크업|헤어|바디|네일|향수|이너뷰티', 1),
    'talk' => array('자유 소통', '오늘의 토론|피부 고민|제품 이야기|일상 수다', 2),
    'qna'  => array('질문·답변', '스킨케어|메이크업|헤어|바디|기타', 3),
    'pick' => array('추천 콘텐츠', '제품 추천|관리법|루틴 공유', 4),
);
$gr_id = 'community';
sql_query(" update `{$p}group` set gr_subject = '뷰티 커뮤니티' where gr_id = '$gr_id' ");
$write_sql = implode("\n", get_db_create_replace(file(G5_ADMIN_PATH . '/sql_write.sql')));
foreach ($boards as $bo => $b) {
    $common = " gr_id = '$gr_id', bo_subject = '{$b[0]}', bo_device = 'both',
        bo_list_level = 1, bo_read_level = 1, bo_write_level = 2, bo_reply_level = 10, bo_comment_level = 2,
        bo_html_level = 10, bo_link_level = 2, bo_upload_level = 2, bo_download_level = 1, bo_count_modify = 1, bo_count_delete = 1,
        bo_use_category = 1, bo_category_list = '{$b[1]}', bo_use_good = 1, bo_use_nogood = 0, bo_use_sideview = 0,
        bo_use_dhtml_editor = 0, bo_use_secret = 0, bo_use_file_content = 0, bo_use_search = 1, bo_use_list_view = 0,
        bo_upload_count = 10, bo_upload_size = 10485760, bo_page_rows = 12, bo_mobile_page_rows = 12, bo_image_width = 720,
        bo_skin = 'theme/sns', bo_mobile_skin = 'theme/sns', bo_order = {$b[2]}, bo_subject_len = 80, bo_mobile_subject_len = 40,
        bo_new = 24, bo_hot = 100, bo_reply_order = 1, bo_write_point = 10, bo_comment_point = 2, bo_read_point = 0, bo_download_point = 0,
        bo_include_head = '_head.php', bo_include_tail = '_tail.php' ";
    $exists = sql_fetch(" select bo_table from `{$p}board` where bo_table = '$bo' ");
    if (empty($exists['bo_table'])) {
        sql_query(" insert into `{$p}board` set bo_table = '$bo', $common, bo_admin = '', bo_content_head = '', bo_content_tail = '',
                    bo_mobile_content_head = '', bo_mobile_content_tail = '', bo_insert_content = '', bo_gallery_cols = 3,
                    bo_gallery_width = 360, bo_gallery_height = 360, bo_mobile_gallery_width = 360, bo_mobile_gallery_height = 360, bo_table_width = 100 ");
        sql_query(str_replace(array('__TABLE_NAME__', ';'), array($p . 'write_' . $bo, ''), $write_sql), true);
        $say("게시판 생성: $bo ({$b[0]})");
    } else {
        // 분류(카테고리)는 관리자가 바꿨을 수 있으니 건드리지 않는다
        sql_query(" update `{$p}board` set " . preg_replace("/bo_category_list = '[^']*',/", '', $common) . " where bo_table = '$bo' ");
    }
    $dir = G5_DATA_PATH . '/file/' . $bo;
    if (!is_dir($dir)) { @mkdir($dir, G5_DIR_PERMISSION, true); @chmod($dir, G5_DIR_PERMISSION); }
}
sql_query(" update `{$p}board` set bo_subject = '공지사항', bo_skin = 'theme/sns', bo_mobile_skin = 'theme/sns', bo_write_level = 10, bo_comment_level = 2,
            bo_reply_level = 10, bo_use_category = 0, bo_use_good = 1, bo_upload_count = 10, bo_upload_size = 10485760, bo_image_width = 720,
            bo_use_dhtml_editor = 0, bo_order = 9 where bo_table = 'notice' ");

// 설치기가 만든 기본 게시판(질문답변·자유게시판·갤러리)은 글이 없을 때만 지운다
foreach (array('qa', 'free', 'gallery') as $bo) {
    $b = sql_fetch(" select bo_table from `{$p}board` where bo_table = '$bo' ");
    if (empty($b['bo_table'])) continue;
    $cnt = sql_fetch(" select count(*) as cnt from `{$p}write_$bo` ", false);
    if ((int) $cnt['cnt'] === 0) {
        sql_query(" drop table if exists `{$p}write_$bo` ");
        sql_query(" delete from `{$p}board` where bo_table = '$bo' ");
        $dir = G5_DATA_PATH . '/file/' . $bo;
        if (is_dir($dir)) { foreach (glob($dir . '/*') as $f) @unlink($f); @rmdir($dir); }
        $say("기본 게시판 정리: $bo");
    }
}

/* 4) 그누보드 환경설정 */
$stip = "제1조(목적) 이 약관은 뷰티루프(이하 \"서비스\")가 제공하는 커뮤니티 서비스의 이용 조건과 절차를 정합니다.\n제2조(게시물) 회원이 올린 글·사진의 권리는 회원에게 있으며, 서비스는 운영·홍보 목적 안에서만 이를 노출합니다.\n제3조(금지 행위) 타인 비방, 허위 광고, 개인정보 노출, 저작권 침해 게시물은 사전 통보 없이 블라인드·삭제될 수 있습니다.\n※ 이 내용은 초안입니다. 운영 전에 실제 약관으로 바꿔 주세요(관리자 › 환경설정 › 기본환경설정).";
$privacy = "수집 항목: 아이디, 비밀번호, 닉네임, 이메일, (선택) 피부 타입·프로필 사진\n이용 목적: 회원 식별, 커뮤니티 서비스 제공, 알림\n보관 기간: 회원 탈퇴 시까지(관계 법령이 정한 경우 그 기간)\n※ 이 내용은 초안입니다. 운영 전에 실제 개인정보처리방침으로 바꿔 주세요.";
sql_query(" update `{$p}config` set
    cf_title = '뷰티루프', cf_theme = 'beautyloop',
    cf_member_skin = 'theme/basic', cf_mobile_member_skin = 'theme/basic', cf_new_skin = 'theme/basic', cf_mobile_new_skin = 'theme/basic',
    cf_search_skin = 'theme/basic', cf_mobile_search_skin = 'theme/basic', cf_connect_skin = 'theme/basic', cf_mobile_connect_skin = 'theme/basic',
    cf_faq_skin = 'theme/basic', cf_mobile_faq_skin = 'theme/basic',
    cf_use_point = 1, cf_login_point = 0, cf_register_point = 100, cf_delay_sec = 5,
    cf_member_img_size = 3145728, cf_member_img_width = 240, cf_member_img_height = 240, cf_use_member_icon = 0,
    cf_icon_level = 2, cf_register_level = 2, cf_use_profile = 1, cf_use_recommend = 0, cf_use_email_certify = 0,
    cf_nick_modify = 30, cf_new_rows = 20, cf_page_rows = 15, cf_mobile_page_rows = 15,
    cf_image_extension = 'gif|jpg|jpeg|png|webp',
    cf_stipulation = '" . sql_real_escape_string($stip) . "', cf_privacy = '" . sql_real_escape_string($privacy) . "' ");
// 메일: 로컬(127.0.0.1·localhost)에서는 끄고, 호스팅에서는 관리자가 켠다
if (preg_match('/^(127\.0\.0\.1|localhost)(:\d+)?$/', $_SERVER['HTTP_HOST'])) {
    sql_query(" update `{$p}config` set cf_email_use = 0 ");
}
sql_query(" update `{$p}content` set co_subject = '서비스 소개', co_content = '<p>뷰티루프는 루틴과 취향을 나누는 뷰티·자기관리 커뮤니티입니다.</p>' where co_id = 'company' ");

/* 5) 데이터 폴더 */
foreach (array('bsns', 'bsns/journal', 'bsns/banner') as $d) {
    $dir = G5_DATA_PATH . '/' . $d;
    if (!is_dir($dir)) { @mkdir($dir, G5_DIR_PERMISSION, true); @chmod($dir, G5_DIR_PERMISSION); }
}

/* 6) 기본 챌린지(없을 때만) */
$c = sql_fetch(" select count(*) as cnt from `{$p}bsns_challenge` ");
if ((int) $c['cnt'] === 0) {
    $now = G5_TIME_YMDHIS;
    sql_query(" insert into `{$p}bsns_challenge` (ch_title, ch_desc, ch_days, ch_color, ch_use, ch_order, ch_datetime) values
        ('일주일 보습 루틴', '하루 한 번, 세안 뒤 보습 루틴을 기록해요. 7일을 채우면 완주!', 7, '#391e40', 1, 1, '$now'),
        ('2주 선크림 습관', '외출 전 선크림 바르기를 14일 동안 기록해요.', 14, '#6e203e', 1, 2, '$now'),
        ('30일 홈케어 기록', '한 달 동안 피부 상태를 사진으로 남기고 비교해 봐요.', 30, '#a32e5a', 1, 3, '$now') ");
    $say('기본 챌린지 3개 추가');
}

$say('뷰티 SNS 설치·점검 끝 (bsns ' . BSNS_VERSION . ')');
}
