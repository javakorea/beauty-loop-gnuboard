<?php
/**
 * 뷰티 SNS 설치·점검(+샘플 데이터) 일회용 실행기 — scripts/deploy.ps1 -Setup 이 열쇠를 채워 올리고, 한 번 부른 뒤 스스로 지운다.
 * 그누보드 설치(/install)가 끝난 서버에서만 동작한다.
 */
$key = '__KEY__';
if (!isset($_GET['k']) || !is_string($_GET['k']) || !hash_equals($key, $_GET['k'])) { http_response_code(404); exit; }
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');
if (!is_file(__DIR__ . '/data/dbconfig.php')) { echo "그누보드가 아직 설치되지 않았습니다 — /install/ 을 먼저 하세요.\n"; @unlink(__FILE__); exit; }
include_once __DIR__ . '/common.php';
include_once G5_PLUGIN_PATH . '/bsns/install.php';
include_once G5_PLUGIN_PATH . '/bsns/seed.php';
$say = function ($m) { echo $m, "\n"; };
bsns_install($say);
if (isset($_GET['seed']) && $_GET['seed'] === '1') bsns_seed($say);
// 설치가 끝났으니 install/ 을 남겨 두지 않는다
if (is_dir(__DIR__ . '/install')) {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__ . '/install', FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($it as $f) $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
    @rmdir(__DIR__ . '/install');
    echo "install/ 삭제: ", is_dir(__DIR__ . '/install') ? '실패' : 'OK', "\n";
}
@unlink(__FILE__);
echo "실행기 삭제: ", is_file(__FILE__) ? '실패' : 'OK', "\n";
