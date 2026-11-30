# 뷰티 SNS 로컬 서버 내리기 — 포트 기준으로 이 프로젝트의 PHP 서버와 MariaDB 만 내린다.
. "$PSScriptRoot\common.ps1"

# 1) PHP 내장 서버 — 이 저장소의 php.exe 인지 확인하고 내린다
foreach ($procId in (Get-PortPids $WebPort)) {
    $p = Get-Process -Id $procId -ErrorAction SilentlyContinue
    if ($p -and $p.Path -and ($p.Path -ieq $Php)) {
        Stop-Process -Id $procId -Force
        Write-Host "PHP 서버 : 내림 (pid $procId)"
    } elseif ($p) {
        Write-Host "포트 $WebPort 는 다른 프로그램($($p.Path))이 쓰고 있어 건드리지 않았습니다." -ForegroundColor Yellow
    }
}
if (-not (Get-PortPids $WebPort)) { Write-Host "PHP 서버 : 꺼져 있음" }

# 2) MariaDB — 정상 종료(shutdown) 먼저, 안 되면 프로세스 종료
if (Test-Port $DbPort) {
    $admin = Join-Path $MariaBin 'mariadb-admin.exe'
    $pw = Get-Cfg 'BSNS_DB_ROOT_PW'
    & $admin "--host=127.0.0.1" "--port=$DbPort" "--user=root" "--password=$pw" shutdown 2>$null
    for ($i = 0; $i -lt 60 -and (Test-Port $DbPort); $i++) { Start-Sleep -Milliseconds 250 }
    foreach ($procId in (Get-PortPids $DbPort)) {
        $p = Get-Process -Id $procId -ErrorAction SilentlyContinue
        if ($p -and $p.Path -and $p.Path.StartsWith($MariaDir, [System.StringComparison]::OrdinalIgnoreCase)) {
            Stop-Process -Id $procId -Force
            Write-Host "MariaDB  : 강제 종료 (pid $procId)" -ForegroundColor Yellow
        }
    }
}
if (-not (Test-Port $DbPort)) { Write-Host "MariaDB  : 꺼져 있음" }
