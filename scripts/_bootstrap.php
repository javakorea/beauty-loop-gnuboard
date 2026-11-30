<?php
/**
 * CLI 에서 그누보드 common.php 를 불러오기 위한 준비 — bsns-install.php · seed.php 가 쓴다.
 * 웹 요청이 아니므로 그누보드가 읽는 $_SERVER 값을 채워 준다(주소는 config/local.env 의 포트).
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }

$root = dirname(__DIR__);
$env = array();
if (is_file($root . '/config/local.env')) {
    foreach (file($root . '/config/local.env') as $line) {
        if (preg_match('/^\s*([A-Z0-9_]+)\s*=\s*(.*)$/', $line, $m)) $env[$m[1]] = trim($m[2]);
    }
}
$host = getenv('BSNS_SITE_HOST') ?: ((isset($env['BSNS_WEB_BIND']) ? $env['BSNS_WEB_BIND'] : '127.0.0.1') . ':' . (isset($env['BSNS_WEB_PORT']) ? $env['BSNS_WEB_PORT'] : '8095'));
$_SERVER['HTTP_HOST'] = $host;
$_SERVER['SERVER_NAME'] = explode(':', $host)[0];
$_SERVER['SERVER_PORT'] = strpos($host, ':') ? explode(':', $host)[1] : '80';
$_SERVER['REQUEST_URI'] = '/index.php';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = $root . '/www/index.php';
$_SERVER['DOCUMENT_ROOT'] = $root . '/www';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTP_USER_AGENT'] = 'bsns-cli';
$_SERVER['REQUEST_METHOD'] = 'GET';

if (!empty($env['BSNS_SEED_PASSWORD'])) define('BSNS_SEED_PASSWORD', $env['BSNS_SEED_PASSWORD']);
chdir($root . '/www');
$g5_path = array();
include_once $root . '/www/common.php';
if (!isset($g5['connect_db']) || !$g5['connect_db']) { fwrite(STDERR, "DB 연결 실패 — 서버(start.ps1)가 떠 있는지 보세요.\n"); exit(1); }

function cli_say($msg) { echo $msg, PHP_EOL; }
