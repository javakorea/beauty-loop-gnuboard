<?php
// 2026-11-30 팀모카(teammoca) 수정 — G5_THEME_DEVICE 를 pc(반응형 단일)로, 스킨 기본값 변경. 원본: 그누보드 5.6.57 theme/basic/theme.config.php (LGPL-2.1, LICENSE.txt)
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

/*
 * 뷰티루프 테마 — 반응형 단일 테마(PC 3단 · 모바일 SNS형)
 * 그누보드의 PC/모바일 별도 스킨을 쓰지 않고 하나의 화면을 CSS 로 나눈다.
 * 'pc' 로 고정해야 휴대폰에서도 이 테마의 스킨(반응형)이 그대로 쓰인다(viewport 는 head.sub.php 가 항상 넣는다).
 *
 * 고객 시안이 오면: 이 폴더를 복사해 새 테마로 만들고 css/·head.php·tail.php·sns/*.skin.php·skin/board/sns 만 바꾼다.
 * 기능(plugin/bsns, sns/*.php)은 그대로 둔다 — 관리자 › 환경설정 › 테마설정에서 새 테마를 고르면 바뀐다.
 */
if (!defined('G5_THEME_DEVICE')) define('G5_THEME_DEVICE', 'pc');
if (!defined('G5_COMMUNITY_USE')) define('G5_COMMUNITY_USE', true);

$theme_config = array(
    'set_default_skin'          => false,
    'preview_board_skin'        => 'sns',
    'preview_mobile_board_skin' => 'sns',
    'cf_member_skin'            => 'basic',
    'cf_mobile_member_skin'     => 'basic',
    'cf_new_skin'               => 'basic',
    'cf_mobile_new_skin'        => 'basic',
    'cf_search_skin'            => 'basic',
    'cf_mobile_search_skin'     => 'basic',
    'cf_connect_skin'           => 'basic',
    'cf_mobile_connect_skin'    => 'basic',
    'cf_faq_skin'               => 'basic',
    'cf_mobile_faq_skin'        => 'basic',
    'bo_gallery_cols'           => 3,
    'bo_gallery_width'          => 360,
    'bo_gallery_height'         => 360,
    'bo_mobile_gallery_width'   => 360,
    'bo_mobile_gallery_height'  => 360,
    'bo_image_width'            => 720,
    'qa_skin'                   => 'basic',
    'qa_mobile_skin'            => 'basic',
);
