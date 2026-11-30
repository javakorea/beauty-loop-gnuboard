# 뷰티 SNS 로컬 서버 띄우기 — MariaDB(기본 3307) + PHP 내장 서버(기본 8095)
# 이미 떠 있는 것은 그대로 둔다. 처음이면 setup.ps1 을 먼저 돌린다.
. "$PSScriptRoot\common.ps1"

if (-not (Test-Path (Join-Path $DataDir 'mysql'))) {
    Write-Host "DB 데이터 폴더가 없습니다 — 먼저 scripts\setup.ps1 을 실행하세요." -ForegroundColor Yellow
    exit 2
}

# 1) MariaDB
if (Test-Port $DbPort) {
    Write-Host "MariaDB  : 이미 떠 있음 (127.0.0.1:$DbPort)"
} else {
    $mariadbd = Join-Path $MariaBin 'mariadbd.exe'
    $cmd = "`"$mariadbd`" --defaults-file=`"$MyIni`" --basedir=`"$MariaDir`" --datadir=`"$DataDir`" --port=$DbPort --log-error=`"$(Join-Path $LogDir 'mariadb.err')`""
    Start-Detached $cmd $Root | Out-Null
    if (Wait-Port $DbPort 40) { Write-Host "MariaDB  : 띄움 (127.0.0.1:$DbPort)" }
    else { Write-Host "MariaDB 가 $DbPort 에서 뜨지 않았습니다 — logs\mariadb.err 를 보세요." -ForegroundColor Red; exit 1 }
}

# 2) PHP 내장 서버 — 접속 기록은 logs\php-server.log
if (Test-Port $WebPort) {
    Write-Host "PHP 서버 : 이미 떠 있음 (http://${WebBind}:$WebPort/)"
} else {
    $log = Join-Path $LogDir 'php-server.log'
    $php = "`"$Php`" -c `"$PhpIni`" -d extension_dir=`"$(Join-Path $PhpDir 'ext')`" -d error_log=`"$(Join-Path $LogDir 'php-error.log')`" -S ${WebBind}:$WebPort -t `"$WebRoot`" `"$Router`""
    Start-Detached "cmd.exe /d /c `"$php 1>>`"$log`" 2>&1`"" $WebRoot | Out-Null
    if (Wait-Port $WebPort 20) { Write-Host "PHP 서버 : 띄움 (http://${WebBind}:$WebPort/)" }
    else { Write-Host "PHP 서버가 $WebPort 에서 뜨지 않았습니다 — logs\php-server.log 를 보세요." -ForegroundColor Red; exit 1 }
}
Write-Host ""
Write-Host "사이트   : http://${WebBind}:$WebPort/"
Write-Host "관리자   : http://${WebBind}:$WebPort/adm/"
exit 0
