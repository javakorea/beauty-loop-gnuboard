<?php
/**
 * 뷰티 SNS 배포 풀기(한 번 쓰고 스스로 지운다) — scripts/deploy.ps1 이 열쇠를 채워 올린다.
 * 하는 일: 서버 PHP 환경 보고 → zip 풀기(경로 검사) → data/ 준비 → (설치가 끝난 서버면) install/ 삭제 → zip·자기 자신 삭제
 */
$key = '__KEY__';
if (!isset($_GET['k']) || !is_string($_GET['k']) || !hash_equals($key, $_GET['k'])) { http_response_code(404); exit; }
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');
@set_time_limit(300);
$dir = __DIR__;
$zipf = $dir . '/__ZIP__';

echo "PHP ", PHP_VERSION, " (", PHP_SAPI, ")\n";
foreach (array('gd', 'mbstring', 'mysqli', 'openssl', 'fileinfo', 'exif', 'curl', 'zip') as $e) echo $e, ':', extension_loaded($e) ? 'OK' : 'NO', ' ';
echo "\nupload_max_filesize=", ini_get('upload_max_filesize'), " post_max_size=", ini_get('post_max_size'),
     " memory_limit=", ini_get('memory_limit'), " max_execution_time=", ini_get('max_execution_time'), "\n";
echo "mail()=", function_exists('mail') ? '사용 가능' : '없음', "  https=", (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'on' : 'off', "\n";
if (function_exists('gd_info')) { $g = gd_info(); echo "GD webp=", !empty($g['WebP Support']) ? 'Y' : 'N', " jpeg=", !empty($g['JPEG Support']) ? 'Y' : 'N', "\n"; }

if (!is_file($zipf)) { echo "zip 이 없습니다\n"; @unlink(__FILE__); exit; }
$names = array();
if (class_exists('ZipArchive')) {
    $z = new ZipArchive();
    if ($z->open($zipf) !== true) { echo "zip 열기 실패\n"; exit; }
    for ($i = 0; $i < $z->numFiles; $i++) $names[] = $z->getNameIndex($i);
    foreach ($names as $n) if (strpos($n, '..') !== false || $n === '' || $n[0] === '/' || strpos($n, '\\') !== false) { echo "잘못된 경로: $n\n"; exit; }
    $ok = $z->extractTo($dir);
    $z->close();
} else {
    $p = new PharData($zipf);
    $ok = $p->extractTo($dir, null, true);
    $names = array('(PharData)');
}
echo "풀기: ", $ok ? 'OK' : '실패', " (항목 ", count($names), "개)\n";

$data = $dir . '/data';
if (!is_dir($data)) @mkdir($data, 0707);
@chmod($data, 0707);
echo "data 폴더: ", is_writable($data) ? '쓰기 가능' : '쓰기 불가 — FTP 로 data 폴더 권한을 707 로 바꿔 주세요', "\n";
echo "그누보드 설치: ", is_file($data . '/dbconfig.php') ? '되어 있음' : '아직 — /install/ 에서 설치', "\n";

// 설치가 끝난 서버라면 install/ 을 남겨 두지 않는다
if (is_file($data . '/dbconfig.php') && is_dir($dir . '/install')) {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir . '/install', FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($it as $f) $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
    @rmdir($dir . '/install');
    echo "install/ 삭제: ", is_dir($dir . '/install') ? '실패' : 'OK', "\n";
}
@unlink($zipf);
@unlink(__FILE__);
echo "정리: zip ", is_file($zipf) ? '남음' : '삭제', " · 풀기 스크립트 ", is_file(__FILE__) ? '남음' : '삭제', "\n";
