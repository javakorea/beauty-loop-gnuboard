# 뷰티 SNS 호스팅 배포 — zip 하나 + 풀기 스크립트 하나만 FTP 로 올리고(로그인 1번), 서버에서 푼다.
#   powershell -ExecutionPolicy Bypass -File scripts\deploy.ps1            (파일만 올리기 — 업데이트)
#   powershell -ExecutionPolicy Bypass -File scripts\deploy.ps1 -Setup     (올린 뒤 뷰티 SNS 설치·점검 실행)
#   powershell -ExecutionPolicy Bypass -File scripts\deploy.ps1 -Setup -Seed (+ 시험 계정·샘플 데이터)
# -Setup 은 그누보드 설치(/install)가 끝난 서버에서만 동작한다(설치 화면은 DB 비밀번호를 사람이 넣는다).
# 필요: config\ftp.netrc (machine <FTP 호스트> login <아이디> password <비밀번호> — git 에 올리지 않는다)
#       config\local.env 의 BSNS_DEPLOY_HOST(FTP 호스트, 필수) · BSNS_DEPLOY_URL(기본 https://<호스트>) · BSNS_DEPLOY_DIR(기본 /)
# 파일 1,500여 개를 낱개로 올리면 FTP 연결이 수백 번 열려 호스팅사가 IP 를 막을 수 있어 이렇게 한다.
param([switch]$NoInstall, [switch]$Setup, [switch]$Seed)
. "$PSScriptRoot\common.ps1"

$netrc = Join-Path $Root 'config\ftp.netrc'
if (-not (Test-Path $netrc)) { Write-Host "config\ftp.netrc 가 없습니다." -ForegroundColor Red; exit 1 }
$ftpHost = Get-Cfg 'BSNS_DEPLOY_HOST' ''
if (-not $ftpHost) { Write-Host "config\local.env 에 BSNS_DEPLOY_HOST=<FTP 호스트> 를 적어 주세요." -ForegroundColor Red; exit 1 }
$ftpDir  = Get-Cfg 'BSNS_DEPLOY_DIR' '/'
$siteUrl = (Get-Cfg 'BSNS_DEPLOY_URL' "https://$ftpHost").TrimEnd('/')

$work = Join-Path $Root 'dist'
if (-not (Test-Path $work)) { New-Item -ItemType Directory -Force $work | Out-Null }
Get-ChildItem $work -File | Remove-Item -Force
$key = New-RandomSecret 32
$tag = (New-RandomSecret 10).ToLower()
$zipName = "bsns-deploy-$tag.zip"
$unzipName = "bsns-unzip-$tag.php"
$zipPath = Join-Path $work $zipName
$unzipPath = Join-Path $work $unzipName
$runName = "bsns-run-$tag.php"
$runPath = Join-Path $work $runName

# 1) 묶음
$zipArgs = @("-c", $PhpIni, "-d", "extension_dir=$(Join-Path $PhpDir 'ext')", (Join-Path $Root 'scripts\make-deploy-zip.php'), $zipPath)
if ($NoInstall) { $zipArgs += '--no-install' }
& $Php @zipArgs
if ($LASTEXITCODE -ne 0) { throw "묶음을 만들지 못했습니다" }
$tpl = [System.IO.File]::ReadAllText((Join-Path $Root 'scripts\deploy-unzip.template.php'), [System.Text.Encoding]::UTF8)
$tpl = $tpl.Replace('__KEY__', $key).Replace('__ZIP__', $zipName)
[System.IO.File]::WriteAllText($unzipPath, $tpl, (New-Object System.Text.UTF8Encoding($false)))
if ($Setup) {
    $run = [System.IO.File]::ReadAllText((Join-Path $Root 'scripts\deploy-run.template.php'), [System.Text.Encoding]::UTF8)
    [System.IO.File]::WriteAllText($runPath, $run.Replace('__KEY__', $key), (New-Object System.Text.UTF8Encoding($false)))
}

# 2) 올리기 — curl 한 번(로그인 1번)에 모든 파일
$files = @($zipPath, $unzipPath)
if ($Setup) { $files += $runPath }
$glob = '{' + (($files | ForEach-Object { $_.Replace('\', '/') }) -join ',') + '}'
& curl.exe -s -S --netrc-file $netrc --ftp-pasv -T $glob "ftp://$ftpHost$ftpDir"
if ($LASTEXITCODE -ne 0) { throw "FTP 업로드 실패(curl $LASTEXITCODE)" }
Write-Host "FTP 업로드: $(($files | ForEach-Object { Split-Path $_ -Leaf }) -join ' · ') (로그인 1번)"

# 3) 서버에서 풀기
$res = & curl.exe -s -S -m 300 "$siteUrl/$unzipName`?k=$key"
Write-Host "---- 서버 응답 ----"
Write-Host $res

# 3-1) 설치·점검(+샘플)
if ($Setup) {
    $q = "k=$key" + $(if ($Seed) { '&seed=1' } else { '' })
    $res2 = & curl.exe -s -S -m 300 "$siteUrl/$runName`?$q"
    Write-Host "---- 설치·점검 ----"
    Write-Host $res2
}
Get-ChildItem $work -File | Remove-Item -Force
