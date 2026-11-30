<?php
/**
 * 뷰티 SNS 설치·점검(CLI) — 로직은 www/plugin/bsns/install.php 의 bsns_install().
 *   php scripts/bsns-install.php
 * SSH 가 없는 웹호스팅에서는 관리자 › 뷰티 SNS › SNS 설정 › [설치·점검 실행] 으로 같은 일을 한다.
 */
require __DIR__ . '/_bootstrap.php';
include_once G5_PLUGIN_PATH . '/bsns/install.php';
bsns_install('cli_say');
