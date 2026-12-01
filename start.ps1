$ErrorActionPreference = 'Stop'
$runtime = Join-Path $env:LOCALAPPDATA 'Carewell'
$php = 'C:\xampp\php\php.exe'
$mysql = Join-Path $runtime 'mysql-8.4.8-winx64\bin\mysqld.exe'
function Test-LocalPort([int]$port) {
    $client = [System.Net.Sockets.TcpClient]::new()
    try { $client.Connect('127.0.0.1',$port); return $true } catch {return $false} finally {$client.Dispose()}
}
if (!(Test-LocalPort 3307)) {
    if (!(Test-Path $mysql)) {throw 'See README.md for installation on a new machine.'}
    Start-Process -FilePath $mysql -ArgumentList @('--no-defaults', ('--datadir="{0}\mysql-data"' -f $runtime), '--port=3307','--bind-address=127.0.0.1','--mysqlx=OFF') -WindowStyle Hidden
    for($i=0; $i -lt 30 -and !(Test-LocalPort 3307); $i++){ Start-Sleep -Milliseconds 500 }
}
if (!(Test-LocalPort 3307)) {throw 'MySQL did not start.'}
if (!(Test-LocalPort 8080)) {
    Start-Process -FilePath $php -ArgumentList '-S 127.0.0.1:8080 -t public' -WorkingDirectory $PSScriptRoot -WindowStyle Hidden -RedirectStandardError "$runtime\app.log"
}
if (!(Test-LocalPort 8081)) {
    Start-Process -FilePath $php -ArgumentList '-S 127.0.0.1:8081' -WorkingDirectory "$runtime\phpMyAdmin" -WindowStyle Hidden -RedirectStandardError "$runtime\pma.log"
}
Write-Output 'Carewell http://127.0.0.1:8080  |  phpMyAdmin http://127.0.0.1:8081'
