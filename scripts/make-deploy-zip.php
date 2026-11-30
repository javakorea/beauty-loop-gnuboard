<?php
/**
 * 호스팅 배포 묶음 만들기 — www/ 를 zip 하나로(www/data 는 넣지 않는다: 업로드·세션·DB 설정은 서버 것을 지킨다).
 *   php scripts/make-deploy-zip.php <zip 경로> [--no-install]
 * Windows 의 Compress-Archive 는 경로를 '\' 로 넣어 리눅스에서 파일 이름이 깨지므로 ZipArchive 로 만든다.
 */
if (PHP_SAPI !== 'cli') exit(1);
$out = $argv[1] ?? '';
if ($out === '') { fwrite(STDERR, "사용법: php make-deploy-zip.php <zip 경로> [--no-install]\n"); exit(1); }
$noInstall = in_array('--no-install', $argv, true);
$root = realpath(__DIR__ . '/../www');
$skipTop = array('data');
if ($noInstall) $skipTop[] = 'install';

$zip = new ZipArchive();
if ($zip->open($out, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) { fwrite(STDERR, "zip 을 만들 수 없습니다: $out\n"); exit(1); }
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
$files = 0; $bytes = 0;
foreach ($it as $f) {
    $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($root) + 1));
    $top = explode('/', $rel)[0];
    if (in_array($top, $skipTop, true)) continue;
    if (preg_match('#(^|/)\.(git|svn|idea|vscode)(/|$)#', $rel)) continue;
    if ($f->isDir()) { $zip->addEmptyDir($rel); continue; }
    $zip->addFile($f->getPathname(), $rel);
    $files++; $bytes += $f->getSize();
}
$zip->close();
printf("배포 묶음: %s (파일 %d개, 원본 %.1fMB, zip %.1fMB)\n", $out, $files, $bytes / 1048576, filesize($out) / 1048576);
