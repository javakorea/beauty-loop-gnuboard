# 뷰티 SNS 호스팅 배포 — zip 하나 + 풀기 스크립트 하나만 FTP 로 올리고(로그인 1번), 서버에서 푼다.
#   powershell -ExecutionPolicy Bypass -File scripts\deploy.ps1
# 필요: config\ftp.netrc (machine <FTP 호스트> login <아이디> password <비밀번호> — git 에 올리지 않는다)
#       config\local.env 의 BSNS_DEPLOY_HOST(기본 mocaphp.mycafe24.com) · BSNS_DEPLOY_URL(기본 https://<호스트>)
# 파일 1,500여 개를 낱개로 올리면 FTP 연결이 수백 번 열려 호스팅사가 IP 를 막을 수 있어 이렇게 한다.
param([switch]$NoInstall)
. "$PSScriptRoot\common.ps1"

$netrc = Join-Path $Root 'config\ftp.netrc'
if (-not (Test-Path $netrc)) { Write-Host "config\ftp.netrc 가 없습니다." -ForegroundColor Red; exit 1 }
$ftpHost = Get-Cfg 'BSNS_DEPLOY_HOST' 'mocaphp.mycafe24.com'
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

# 1) 묶음
$zipArgs = @("-c", $PhpIni, "-d", "extension_dir=$(Join-Path $PhpDir 'ext')", (Join-Path $Root 'scripts\make-deploy-zip.php'), $zipPath)
if ($NoInstall) { $zipArgs += '--no-install' }
& $Php @zipArgs
if ($LASTEXITCODE -ne 0) { throw "묶음을 만들지 못했습니다" }
$tpl = [System.IO.File]::ReadAllText((Join-Path $Root 'scripts\deploy-unzip.template.php'), [System.Text.Encoding]::UTF8)
$tpl = $tpl.Replace('__KEY__', $key).Replace('__ZIP__', $zipName)
[System.IO.File]::WriteAllText($unzipPath, $tpl, (New-Object System.Text.UTF8Encoding($false)))

# 2) 올리기 — curl 한 번(로그인 1번)에 두 파일
$z = $zipPath.Replace('\', '/'); $u = $unzipPath.Replace('\', '/')
& curl.exe -s -S --netrc-file $netrc --ftp-pasv -T "{$z,$u}" "ftp://$ftpHost$ftpDir"
if ($LASTEXITCODE -ne 0) { throw "FTP 업로드 실패(curl $LASTEXITCODE)" }
Write-Host "FTP 업로드: $zipName · $unzipName (로그인 1번)"

# 3) 서버에서 풀기
$res = & curl.exe -s -S -m 300 "$siteUrl/$unzipName`?k=$key"
Write-Host "---- 서버 응답 ----"
Write-Host $res
Get-ChildItem $work -File | Remove-Item -Force
