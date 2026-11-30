# 뷰티 SNS 첫 설치 — 한 번만 돌린다(다시 돌려도 이미 된 단계는 건너뛴다).
#   1) config\local.env 생성(DB·관리자 비밀번호를 무작위로 만든다, git 밖)
#   2) MariaDB 데이터 폴더 초기화 → 서버 띄우기 → DB·계정 생성(utf8mb4)
#   3) 그누보드5 설치(install_db.php 에 설치 폼 값을 보낸다)
#   4) 뷰티 SNS 테이블·게시판·테마 설치(scripts\bsns-install.php)
#   5) 시험 계정·샘플 데이터(scripts\seed.php)  — -NoSeed 로 건너뜀
param([switch]$NoSeed)
. "$PSScriptRoot\common.ps1"

# 1) local.env
if (-not (Test-Path $EnvFile)) {
    $lines = @(
        "# 뷰티 SNS 로컬 설정 — git 에 올리지 않는다(.gitignore). 다른 PC 로 옮길 때는 새로 만들어진다.",
        "BSNS_WEB_PORT=8095",
        "BSNS_DB_PORT=3307",
        "BSNS_WEB_BIND=127.0.0.1",
        "BSNS_DB_ROOT_PW=$(New-RandomSecret 24)",
        "BSNS_DB_NAME=beautysns",
        "BSNS_DB_USER=beautysns",
        "BSNS_DB_PASS=$(New-RandomSecret 24)",
        "BSNS_ADMIN_ID=admin",
        "BSNS_ADMIN_PASS=$(New-RandomSecret 14)",
        "BSNS_ADMIN_EMAIL=admin@beautysns.test",
        "BSNS_SEED_PASSWORD=$(New-RandomSecret 10)"
    )
    [System.IO.File]::WriteAllLines($EnvFile, $lines, (New-Object System.Text.UTF8Encoding($false)))
    Write-Host "config\local.env 생성"
    . "$PSScriptRoot\common.ps1"   # 다시 읽는다
}

# 2) MariaDB 초기화
if (-not (Test-Path (Join-Path $DataDir 'mysql'))) {
    New-Item -ItemType Directory -Force (Split-Path $DataDir) | Out-Null
    & (Join-Path $MariaBin 'mariadb-install-db.exe') "--datadir=$DataDir" "--password=$(Get-Cfg 'BSNS_DB_ROOT_PW')" "--port=$DbPort"
    if ($LASTEXITCODE -ne 0) { throw "mariadb-install-db 실패" }
    Write-Host "MariaDB 데이터 폴더 초기화: $DataDir"
}
& "$PSScriptRoot\start.ps1"
if ($LASTEXITCODE -ne 0 -and $LASTEXITCODE -ne $null) { throw "서버를 띄우지 못했습니다" }

$db = Get-Cfg 'BSNS_DB_NAME'; $u = Get-Cfg 'BSNS_DB_USER'; $pw = Get-Cfg 'BSNS_DB_PASS'
Invoke-Sql "CREATE DATABASE IF NOT EXISTS ``$db`` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE USER IF NOT EXISTS '$u'@'127.0.0.1' IDENTIFIED BY '$pw'; CREATE USER IF NOT EXISTS '$u'@'localhost' IDENTIFIED BY '$pw'; GRANT ALL PRIVILEGES ON ``$db``.* TO '$u'@'127.0.0.1'; GRANT ALL PRIVILEGES ON ``$db``.* TO '$u'@'localhost'; FLUSH PRIVILEGES;"
Write-Host "DB 준비: $db (utf8mb4) · 계정 $u"

# 3) 그누보드5 설치
$dataPath = Join-Path $WebRoot 'data'
if (-not (Test-Path $dataPath)) { New-Item -ItemType Directory -Force $dataPath | Out-Null }
if (-not (Test-Path (Join-Path $dataPath 'dbconfig.php'))) {
    $out = Join-Path $LogDir 'g5-install.html'
    & curl.exe -s -S -m 120 -o $out "http://127.0.0.1:$WebPort/install/install_db.php" `
        --data-urlencode "mysql_host=127.0.0.1:$DbPort" `
        --data-urlencode "mysql_user=$u" `
        --data-urlencode "mysql_pass=$pw" `
        --data-urlencode "mysql_db=$db" `
        --data-urlencode "table_prefix=g5_" `
        --data-urlencode "g5_shop_prefix=g5_shop_" `
        --data-urlencode "g5_shop_install=0" `
        --data-urlencode "admin_id=$(Get-Cfg 'BSNS_ADMIN_ID')" `
        --data-urlencode "admin_pass=$(Get-Cfg 'BSNS_ADMIN_PASS')" `
        --data-urlencode "admin_name=운영자" `
        --data-urlencode "admin_email=$(Get-Cfg 'BSNS_ADMIN_EMAIL')"
    if (-not (Test-Path (Join-Path $dataPath 'dbconfig.php'))) {
        throw "그누보드 설치 실패 — logs\g5-install.html 을 보세요."
    }
    Write-Host "그누보드5 설치 완료"
}

# 4) 뷰티 SNS 설치(테이블·게시판·테마·환경설정) — 몇 번 돌려도 같은 결과
& $Php -c $PhpIni -d "extension_dir=$(Join-Path $PhpDir 'ext')" (Join-Path $Root 'scripts\bsns-install.php')
if ($LASTEXITCODE -ne 0) { throw "bsns-install.php 실패" }

# 5) 시드
if (-not $NoSeed) {
    & $Php -c $PhpIni -d "extension_dir=$(Join-Path $PhpDir 'ext')" (Join-Path $Root 'scripts\seed.php')
    if ($LASTEXITCODE -ne 0) { throw "seed.php 실패" }
}
Write-Host ""
Write-Host "설치 끝 — http://${WebBind}:$WebPort/  (관리자: config\local.env 의 BSNS_ADMIN_ID / BSNS_ADMIN_PASS, 시험 회원 비밀번호: BSNS_SEED_PASSWORD)"
