<?php
/** 나의 기록 — 날짜별 기록(사진·메모) · 이달의 달력 · 사진 비교(전·후) · 챌린지 진행 */
include_once('./_common.php');
if (!$is_member) goto_url(G5_BBS_URL . '/login.php?url=' . urlencode(BSNS_URL . '/journal.php'));
$me = $member['mb_id'];
$ch_filter = bsns_int('ch', 'get', 0);
$records = bsns_journal_list($me, $ch_filter, 200);
$photos = array_values(array_filter($records, function ($r) { return $r['jn_photo'] !== ''; }));
// 사진 비교: ?a=&b= 로 고르고, 없으면 가장 오래된 사진(전) ↔ 가장 최근 사진(후)
$by_id = array();
foreach ($photos as $p) $by_id[(int) $p['jn_id']] = $p;
$cmp_a = isset($by_id[bsns_int('a', 'get')]) ? $by_id[bsns_int('a', 'get')] : (count($photos) > 1 ? end($photos) : null);
$cmp_b = isset($by_id[bsns_int('b', 'get')]) ? $by_id[bsns_int('b', 'get')] : (count($photos) > 1 ? $photos[0] : null);
// 달력(이번 달 또는 ?ym=YYYY-MM)
$ym = preg_match('/^\d{4}-\d{2}$/', bsns_in('ym', 'get')) ? bsns_in('ym', 'get') : date('Y-m');
$days = array();
$r = sql_query(" select distinct jn_date from {$g5['bsns_journal_table']} where mb_id = '" . bsns_esc($me) . "' and jn_date like '" . bsns_esc($ym) . "-%' ");
while ($row = sql_fetch_array($r)) $days[(int) substr($row['jn_date'], 8, 2)] = true;
// 내 챌린지
$challenges = array();
foreach (bsns_challenges(true) as $c) { $c['progress'] = bsns_challenge_progress($c, $me); $challenges[] = $c; }
$joined = array_filter($challenges, function ($c) { return $c['progress']['joined']; });
$g5['title'] = '나의 기록';
$bl_page = 'journal';
include_once(G5_THEME_PATH . '/head.php');
bsns_render('journal', compact('records', 'photos', 'cmp_a', 'cmp_b', 'ym', 'days', 'challenges', 'joined', 'ch_filter'));
include_once(G5_THEME_PATH . '/tail.php');
