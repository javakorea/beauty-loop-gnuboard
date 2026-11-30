# 뷰티 SNS — 스크립트 공통 경로·설정. 다른 스크립트가 dot-source 로 읽는다.
# 저장소 위치를 자기 자리에서 찾으므로 폴더를 통째로 옮겨도 그대로 동작한다.
$ErrorActionPreference = 'Stop'
$Root      = Split-Path -Parent $PSScriptRoot
$PhpDir    = Join-Path $Root 'runtime\php'
$Php       = Join-Path $PhpDir 'php.exe'
$MariaDir  = Join-Path $Root 'runtime\mariadb'
$MariaBin  = Join-Path $MariaDir 'bin'
$DataDir   = Join-Path $Root 'data\mariadb'
$WebRoot   = Join-Path $Root 'www'
$LogDir    = Join-Path $Root 'logs'
$EnvFile   = Join-Path $Root 'config\local.env'
$PhpIni    = Join-Path $Root 'config\php.ini'
$MyIni     = Join-Path $Root 'config\my.ini'
$Router    = Join-Path $Root 'scripts\router.php'

if (-not (Test-Path $LogDir)) { New-Item -ItemType Directory -Force $LogDir | Out-Null }

# config/local.env (git 밖) — KEY=VALUE 줄
$Cfg = @{}
if (Test-Path $EnvFile) {
    Get-Content $EnvFile -Encoding UTF8 | ForEach-Object {
        if ($_ -match '^\s*([A-Z0-9_]+)\s*=\s*(.*)$') { $Cfg[$Matches[1]] = $Matches[2].Trim() }
    }
}
function Get-Cfg([string]$Key, [string]$Default = '') {
    if ($Cfg.ContainsKey($Key) -and $Cfg[$Key] -ne '') { return $Cfg[$Key] }
    return $Default
}
$WebPort = [int](Get-Cfg 'BSNS_WEB_PORT' '8095')
$DbPort  = [int](Get-Cfg 'BSNS_DB_PORT' '3307')
$WebBind = Get-Cfg 'BSNS_WEB_BIND' '127.0.0.1'

function Test-Port([int]$Port) {
    return [bool](Get-NetTCPConnection -LocalPort $Port -State Listen -ErrorAction SilentlyContinue)
}
function Wait-Port([int]$Port, [int]$Seconds = 30) {
    for ($i = 0; $i -lt ($Seconds * 4); $i++) {
        if (Test-Port $Port) { return $true }
        Start-Sleep -Milliseconds 250
    }
    return $false
}
function Get-PortPids([int]$Port) {
    return @(Get-NetTCPConnection -LocalPort $Port -State Listen -ErrorAction SilentlyContinue |
        Select-Object -ExpandProperty OwningProcess -Unique)
}
# 서버를 완전히 떼어 띄운다(WMI Win32_Process.Create).
# Start-Process 로 띄우면 자식이 이 스크립트의 출력 파이프를 물려받아, 이 스크립트를 부른 쪽이
# 서버가 꺼질 때까지 끝나지 않는다. 또 이 창(터미널·편집기)을 닫을 때 서버가 같이 죽지 않게 한다.
function Start-Detached([string]$CommandLine, [string]$WorkDir) {
    $si = New-CimInstance -ClassName Win32_ProcessStartup -ClientOnly -Property @{ ShowWindow = [uint16]0 }
    $r = Invoke-CimMethod -ClassName Win32_Process -MethodName Create -Arguments @{
        CommandLine = $CommandLine; CurrentDirectory = $WorkDir; ProcessStartupInformation = $si }
    if ($r.ReturnValue -ne 0) { throw "프로세스를 띄우지 못했습니다(코드 $($r.ReturnValue)): $CommandLine" }
    return $r.ProcessId
}
function Invoke-Sql([string]$Sql, [string]$User = 'root', [string]$Pass = (Get-Cfg 'BSNS_DB_ROOT_PW')) {
    $mariadb = Join-Path $MariaBin 'mariadb.exe'
    $args = @("--host=127.0.0.1", "--port=$DbPort", "--user=$User", "--default-character-set=utf8mb4", "-e", $Sql)
    if ($Pass) { $args = @("--password=$Pass") + $args }
    & $mariadb @args
    if ($LASTEXITCODE -ne 0) { throw "SQL 실행 실패: $Sql" }
}
function New-RandomSecret([int]$Length = 20) {
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789'.ToCharArray()
    $bytes = New-Object byte[] $Length
    [System.Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($bytes)
    return -join ($bytes | ForEach-Object { $chars[$_ % $chars.Length] })
}
