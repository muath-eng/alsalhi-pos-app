param([switch]$Initialize,[switch]$Ready,[string]$InstallRoot=$PSScriptRoot)
$ErrorActionPreference='Stop'
$root=$InstallRoot
Set-Location $root
$db=[IO.File]::ReadAllText("$root\built.ok")
$app="$root\alsalhi-pos-app-master"
$url='http://127.0.0.1:18765/'
function Test-LocalPort([int]$port){
    $socket=[Net.Sockets.TcpClient]::new()
    try { $socket.Connect('127.0.0.1',$port); return $true } catch {return $false} finally {$socket.Dispose()}
}
function Start-LocalService($exe,$options,$port,$log){
    if(Test-LocalPort $port){
        $listener=Get-NetTCPConnection -State Listen -LocalPort $port | Where-Object LocalAddress -eq '127.0.0.1' | Select-Object -First 1
        if(!$listener -or (Get-Process -Id $listener.OwningProcess).Path -ne $exe){throw "Port $port is busy"}
        return
    }
    $proc=Start-Process -FilePath $exe -ArgumentList $options -WindowStyle Hidden -PassThru -WorkingDirectory $root -RedirectStandardError "$root\$log"
    for($i=0;$i -lt 120;$i++){
        if($proc.HasExited){throw "Startup failed. See $root\$log"}
        if(Test-LocalPort $port){return}
        Start-Sleep -Milliseconds 500
    }
    throw "Startup timeout. See $root\$log"
}
try {
    Start-LocalService "$root\$db\bin\mysqld.exe" "--no-defaults --basedir=""$root\$db"" --datadir=""$root\data"" --port=33971 --bind-address=127.0.0.1 --console" 33971 'db.log'
    if($Initialize){
        $line=Get-Content "$app\.env" | Where-Object {$_ -match '^database\.default\.password='}
        if($line -notmatch "='([0-9a-f]{64})'"){throw 'Unexpected database settings'}
        $secret=$Matches[1]
        $sql="CREATE DATABASE IF NOT EXISTS ospos CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
        foreach($h in '127.0.0.1','localhost'){
            $sql+="CREATE USER IF NOT EXISTS 'posuser'@'$h' IDENTIFIED BY '$secret'; GRANT ALL ON ospos.* TO 'posuser'@'$h';"
        }
        $sql | & "$root\$db\bin\mysql.exe" "--defaults-file=$root\admin.ini" --protocol=tcp --host=127.0.0.1 --port=33971
        if($LASTEXITCODE -ne 0){throw 'Database setup failed'}
    }
    Start-LocalService "$root\php\php.exe" "-S 127.0.0.1:18765 -t ""$app\public""" 18765 'web.log'
    $page=Invoke-WebRequest $url -NoProxy -UseBasicParsing -TimeoutSec 120
    if($page.Content -notmatch 'input-password' -or $page.Content -notmatch 'input-username'){throw 'Login screen unavailable. Check writable\logs in the app directory.'}
    if($Initialize -or $Ready){return}
    # Daily store copy after the database and application are ready
    try {
        $today=[datetime]::Now.ToString('yyyyMMdd',[cultureinfo]::InvariantCulture)
        $marker="$root\daily-$today.ok"
        if(!(Test-Path $marker)){
            $locker=[IO.File]::Open("$root\daily.lock",'OpenOrCreate','ReadWrite','None')
            try{
                if(!(Test-Path $marker)){
                    & "$root\DailyStoreTools.ps1" -Action Backup
                    Set-Content -LiteralPath $marker -Value $today
                }
            }finally{$locker.Dispose()}
        }
    }catch{
        Add-Content "$root\daily-failures.txt" -Value "$today Backup failed"
        Add-Type -AssemblyName System.Windows.Forms
        [void][Windows.Forms.MessageBox]::Show('تعذر إنشاء النسخة اليومية. تحقق من مساحة القرص وشغّل النسخ الاحتياطي اليدوي.','الصالحي')
    }

    $edge=Join-Path (Get-Item 'Env:ProgramFiles(x86)').Value 'Microsoft\Edge\Application\msedge.exe'
    if(Test-Path $edge){Start-Process $edge -ArgumentList "--app=$url"}else{Start-Process $url}
} catch {
    if(!$Initialize -and !$Ready){Write-Host $_.Exception.Message; Read-Host 'Press Enter to close'}
    throw
}
