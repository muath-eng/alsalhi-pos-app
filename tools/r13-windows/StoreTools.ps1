param([ValidateSet('Backup','Restore','Transfer','ImportStore','Check')]$Action='Check')
$ErrorActionPreference='Stop'
$root=Join-Path $env:LOCALAPPDATA 'AlsalhiPOS'
$app=Join-Path $root 'alsalhi-pos-app-master'
$stamp=[DateTime]::UtcNow.ToString('yyyyMMddHHmmss',[cultureinfo]::InvariantCulture)
$dest=Join-Path ([Environment]::GetFolderPath('MyDocuments')) 'Alsalhi-Backups'
function Invoke-Checked($program,[string[]]$params){
    & $program @params
    if($LASTEXITCODE -ne 0){throw "Failed: $program ($LASTEXITCODE)"}
}
function New-StoreKey {
    $bytes=[byte[]]::new(32)
    [Security.Cryptography.RandomNumberGenerator]::Fill($bytes)
    return [Convert]::ToHexString($bytes)
}
function Get-StoreName {
    $settings=[IO.File]::ReadAllText("$app\.env")
    if($settings -notmatch "(?m)^database\.default\.database='(ospos(?:_[0-9]+)?)'"){throw 'Unexpected database configuration.'}
    return $Matches[1]
}
function Save-SyncedCopy($src,$settings){
function Protect-StoreCopy([byte[]]$data,[string]$pass,[bool]$unlock){
    $head=[Text.Encoding]::ASCII.GetBytes('POSSAFE1')
    if($unlock){
        if($data.Length -lt 53 -or [Text.Encoding]::ASCII.GetString($data,0,8) -cne 'POSSAFE1'){throw 'Invalid backup format'}
        $salt=[byte[]]$data[8..23]
        $nonce=[byte[]]$data[24..35]
        $tag=[byte[]]$data[36..51]
        $cipher=[byte[]]::new($data.Length-52)
        [Array]::Copy($data,52,$cipher,0,$cipher.Length)
        $plain=[byte[]]::new($cipher.Length)
    }else{
        $salt=[Security.Cryptography.RandomNumberGenerator]::GetBytes(16)
        $nonce=[Security.Cryptography.RandomNumberGenerator]::GetBytes(12)
        $tag=[byte[]]::new(16)
        $cipher=[byte[]]::new($data.Length)
        $plain=$data
    }
    $key=[Security.Cryptography.Rfc2898DeriveBytes]::Pbkdf2($pass,$salt,600000,[Security.Cryptography.HashAlgorithmName]::SHA256,32)
    $aes=[Security.Cryptography.AesGcm]::new($key,16)
    try{
        if($unlock){
            $aes.Decrypt($nonce,$cipher,$tag,$plain,$head)
            return ,$plain
        }
        $aes.Encrypt($nonce,$plain,$cipher,$tag,$head)
        $stream=[IO.MemoryStream]::new()
        try{foreach($segment in @($head,$salt,$nonce,$tag,$cipher)){$stream.Write($segment,0,$segment.Length)}
        return ,$stream.ToArray()}finally{$stream.Dispose()}
    }finally{$aes.Dispose();[Array]::Clear($key,0,$key.Length)}
}
    $cfg=Get-Content -LiteralPath $settings -Raw|ConvertFrom-Json
    if(!(Test-Path -LiteralPath $cfg.folder -PathType Container)){throw 'Synced folder unavailable'}
    $pass=[Net.NetworkCredential]::new('',(ConvertTo-SecureString $cfg.key)).Password
$expected=@('store.sql','store.sql.sha256','images.tar','images.tar.sha256')
    $stream=[IO.MemoryStream]::new()
    $zip=[IO.Compression.ZipArchive]::new($stream,[IO.Compression.ZipArchiveMode]::Create,$true)
    try{
        foreach($n in $expected){
            $file=Join-Path $src $n
            if(!$n.EndsWith('.sha256') -and (Get-FileHash $file).Hash -ne (Get-Content "$file.sha256" -Raw).Trim()){throw 'خطأ في النسخة'}
            [void][IO.Compression.ZipFileExtensions]::CreateEntryFromFile($zip,$file,$n)
        }
    }finally{$zip.Dispose()}
    $out=Join-Path $cfg.folder ("Alsalhi-"+[guid]::NewGuid().ToString("N")+'-'+(Split-Path $src -Leaf)+'.possafe')
    [IO.File]::WriteAllBytes($out,(Protect-StoreCopy $stream.ToArray() $pass $false))
    $stream.Dispose()
    if((Get-Item -LiteralPath $out).Length -lt 53){throw 'Missing encrypted copy'}
}
function Install-PeriodGuards($mysql,$options,$database){
    if($database -notmatch '^(ospos(_[0-9]+)?|markettest[a-f0-9]+)$'){throw 'Invalid database'}
    $fields=@{sales='sale_time';receivings='receiving_time';expenses='date';account_ledger='transaction_date';market_journal='day_key';ops_journal='posted';inventory='trans_date';ops_events='moment';pro_moves='moment';sales_items='sale';sales_payments='sale';sales_items_taxes='sale';receivings_items='purchase';ops_returns='refund'}
    $script="DELIMITER //"+[Environment]::NewLine
    foreach($table in $fields.Keys){
        $field=$fields[$table]
        foreach($action in 'INSERT','UPDATE','DELETE'){
            $checks=@()
            foreach($side in 'OLD','NEW'){
                if(($action -eq 'INSERT' -and $side -eq 'OLD') -or ($action -eq 'DELETE' -and $side -eq 'NEW')){continue}
                $expr="$side.$field"
                if($field -eq 'sale'){$expr="(SELECT sale_time FROM ospos_sales WHERE sale_id=$side.sale_id)"}
                if($field -eq 'refund'){$expr="(SELECT sale_time FROM ospos_sales WHERE sale_id=$side.refund)"}
                if($field -eq 'purchase'){$expr="(SELECT receiving_time FROM ospos_receivings WHERE receiving_id=$side.receiving_id)"}
                $checks+="DATE($expr)<=cutoff"
            }
            $predicate=$checks -join ' OR '
            $script+="CREATE TRIGGER IF NOT EXISTS pro_guard_$($table)_$action BEFORE $action ON ospos_$table FOR EACH ROW BEGIN DECLARE cutoff DATE; SELECT MAX(until_day) INTO cutoff FROM ospos_pro_locks; IF cutoff IS NOT NULL AND ($predicate) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Closed financial period'; END IF; END//"+[Environment]::NewLine
        }
    }
    $script | & $mysql @options $database
    if($LASTEXITCODE){throw 'Period guards were not installed'}
}
function Save-StoreData {
    $name=Get-StoreName
    $folder="$dest\Store-$stamp"
    New-Item -ItemType Directory -Path $folder | Out-Null
    Invoke-Checked "$bin\mysqldump.exe" ($client+@('--single-transaction','--quick','--hex-blob','--default-character-set=utf8mb4','--skip-triggers',"--result-file=$folder\store.sql",$name))
    if((Get-Item "$folder\store.sql").Length -lt 1000){throw 'Incomplete backup'}
    Invoke-Checked tar.exe @('-cf',"$folder\images.tar",'-C',$app,'public/uploads','writable/uploads','public/images')
    foreach($part in 'store.sql','images.tar'){
        (Get-FileHash "$folder\$part").Hash | Set-Content "$folder\$part.sha256" -Encoding ascii
    }
    Write-Host "تم حفظ النسخة في $folder"
    Add-Content -LiteralPath "$PSScriptRoot\backup-status.txt" -Value "$stamp Backup OK"
    return $folder
}
function Import-StoreDatabase($folder){
    $file="$folder\store.sql"
    foreach($part in 'store.sql','images.tar'){
        if((Get-FileHash "$folder\$part").Hash -ne (Get-Content "$folder\$part.sha256" -Raw).Trim()){throw "فشل التحقق من $part"}
    }
    $db="ospos_$stamp"
    $conf=[IO.File]::ReadAllText("$app\.env")
    if($conf -notmatch "(?m)^database\.default\.password='([0-9a-fA-F]{64})'"){throw 'Unexpected database user settings'}
    $posKey=$Matches[1]
    $sql="CREATE DATABASE $db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
    foreach($hostName in 'localhost','127.0.0.1'){
        $sql+="CREATE USER IF NOT EXISTS 'posuser'@'$hostName' IDENTIFIED BY '$posKey';GRANT ALL ON $db.* TO 'posuser'@'$hostName';"
    }
    Invoke-Checked "$bin\mysql.exe" ($client+@('-e',$sql))
    $info=[Diagnostics.ProcessStartInfo]::new("$bin\mysql.exe")
    $info.UseShellExecute=$false
    $info.RedirectStandardInput=$true
    $info.CreateNoWindow=$true
    foreach($arg in '--no-defaults','--binary-mode','--local-infile=0','--protocol=tcp','--host=127.0.0.1','--port=33971','--user=posuser','--default-character-set=utf8mb4',$db){$info.ArgumentList.Add($arg)}
    $info.Environment['MYSQL_PWD']=$posKey
    $proc=[Diagnostics.Process]::Start($info)
    $stream=[IO.File]::OpenRead($file)
    try{$stream.CopyTo($proc.StandardInput.BaseStream)}finally{$stream.Dispose();$proc.StandardInput.Close()}
    $proc.WaitForExit()
    if($proc.ExitCode -ne 0){throw 'لم يكتمل الاستيراد. لم يتم تحويل التطبيق للقاعدة الجديدة.'}
    if(Test-Path "$app\app\Views\market\expiry.php"){Invoke-Checked "$bin\mysql.exe" ($client+@($db,'-e','CREATE TABLE IF NOT EXISTS ospos_product_dates(item_id INT NOT NULL,expires DATE NOT NULL,lead_days SMALLINT UNSIGNED NOT NULL DEFAULT 30,PRIMARY KEY(item_id,expires),KEY expiry_date(expires)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'))}
    if(Test-Path "$app\app\Libraries\StoreOps.php"){
        $opsSchema=@"
CREATE TABLE IF NOT EXISTS ospos_ops_shifts (id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT, employee INT NOT NULL, active INT NULL UNIQUE, opened DATETIME NOT NULL, closed DATETIME NULL, opening DECIMAL(18,2) NOT NULL, counted DECIMAL(18,2) NULL, expected DECIMAL(18,2) NULL, note VARCHAR(180) NOT NULL DEFAULT '', KEY(employee,opened)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS ospos_ops_events (id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT, actor INT NOT NULL, moment DATETIME NOT NULL, kind VARCHAR(40) NOT NULL, ref_id BIGINT NOT NULL, detail VARCHAR(500) NOT NULL, cash DECIMAL(18,2) NOT NULL DEFAULT 0, shift_id BIGINT NULL, KEY(shift_id), KEY(moment)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS ospos_ops_limits (person_id INT PRIMARY KEY, ceiling DECIMAL(18,2) NOT NULL, days INT NOT NULL DEFAULT 30) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS ospos_ops_rules (rule_name VARCHAR(32) PRIMARY KEY, setting VARCHAR(120) NOT NULL) ENGINE=InnoDB;
INSERT IGNORE INTO ospos_ops_rules VALUES ('shift','0'),('receipt','0'),('margin','0'),('approval','0');
CREATE TABLE IF NOT EXISTS ospos_ops_lots (id BIGINT PRIMARY KEY AUTO_INCREMENT,item INT NOT NULL,loc INT NOT NULL,expiry DATE NOT NULL,qty DECIMAL(15,3) NOT NULL,source_id BIGINT NOT NULL DEFAULT 0,KEY(item,loc,expiry)) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS ospos_ops_returns (refund BIGINT NOT NULL,original BIGINT NOT NULL,item INT NOT NULL,loc INT NOT NULL,qty DECIMAL(15,3) NOT NULL,reason VARCHAR(180) NOT NULL,PRIMARY KEY(refund,item,loc),KEY(original,item,loc)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS ospos_ops_journal (id BIGINT PRIMARY KEY AUTO_INCREMENT, posted DATE NOT NULL, actor INT NOT NULL, origin VARCHAR(32) NOT NULL, ref_id BIGINT NOT NULL, dr VARCHAR(12) NOT NULL, cr VARCHAR(12) NOT NULL, amount DECIMAL(18,2) NOT NULL,memo VARCHAR(240) NOT NULL,KEY(posted),KEY(origin,ref_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS ospos_ops_rates (id BIGINT PRIMARY KEY AUTO_INCREMENT,code VARCHAR(3) NOT NULL, rate DECIMAL(18,6) NOT NULL, moment DATETIME NOT NULL, actor INT NOT NULL) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS ospos_ops_once(nonce CHAR(32) PRIMARY KEY) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS ospos_ops_attendance (id BIGINT PRIMARY KEY AUTO_INCREMENT, employee INT NOT NULL, active INT NULL UNIQUE, started DATETIME NOT NULL, ended DATETIME NULL, KEY(employee,started)) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS ospos_ops_offers (item INT PRIMARY KEY, price DECIMAL(15,3) NOT NULL,minimum DECIMAL(15,3) NOT NULL, starts DATE NOT NULL, ends DATE NOT NULL) ENGINE=InnoDB;
"@
        Invoke-Checked "$bin\mysql.exe" ($client+@($db,'-e',$opsSchema))
        if((Get-Content "$app\app\Libraries\StoreOps.php" -Raw).Contains('public const PERMS')){
            $proSchema=@'
CREATE TABLE IF NOT EXISTS ospos_pro_acl(employee INT NOT NULL, action_name VARCHAR(32) NOT NULL, allowed TINYINT NOT NULL, PRIMARY KEY(employee,action_name)) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS ospos_pro_locks(id BIGINT AUTO_INCREMENT PRIMARY KEY, until_day DATE UNIQUE NOT NULL,actor INT NOT NULL, moment DATETIME NOT NULL,note VARCHAR(160) NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS ospos_pro_moves(id BIGINT AUTO_INCREMENT PRIMARY KEY,item INT NOT NULL,src INT NOT NULL,dest INT NOT NULL,qty DECIMAL(15,3) NOT NULL,actor INT NOT NULL,moment DATETIME NOT NULL,note VARCHAR(160) NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS ospos_pro_branches(code VARCHAR(16) PRIMARY KEY,title VARCHAR(100) NOT NULL,loc INT UNIQUE NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS ospos_pro_fx(sale_id INT NOT NULL,code CHAR(3) NOT NULL,units DECIMAL(16,2) NOT NULL,rate DECIMAL(18,6) NOT NULL,settled DECIMAL(18,6) DEFAULT NULL,base DECIMAL(18,2) NOT NULL,difference DECIMAL(18,2) DEFAULT NULL,PRIMARY KEY(sale_id,code)) ENGINE=InnoDB;
'@
            Invoke-Checked "$bin\mysql.exe" ($client+@($db,'-e',$proSchema))
            if((Get-Content "$app\app\Libraries\StoreOps.php" -Raw).Contains('function purchaseMeta(')){
                $purchaseSchema=@'
CREATE TABLE IF NOT EXISTS ospos_buy_units (receiving_id INT NOT NULL,line_no INT NOT NULL,item_id INT NOT NULL, PRIMARY KEY(receiving_id,line_no,item_id)) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS ospos_buy_fx (receiving_id INT PRIMARY KEY, supplier_id INT NOT NULL, code CHAR(3) NOT NULL, rate DECIMAL(18,6) NOT NULL, units DECIMAL(18,2) NOT NULL, base_total DECIMAL(18,2) NOT NULL, due_base DECIMAL(18,2) NOT NULL, paid_rate DECIMAL(18,6), difference DECIMAL(18,2), paid_on DATE, KEY(supplier_id)) ENGINE=InnoDB;
'@
                Invoke-Checked "$bin\mysql.exe" ($client+@($db,'-e',$purchaseSchema))
            }
            Install-PeriodGuards "$bin\mysql.exe" $client $db
        }
    }
    $query="SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA='$db' AND TABLE_NAME IN ('ospos_items','ospos_employees','ospos_sales','ospos_account_ledger','ospos_receivings','ospos_app_config','ospos_market_journal')"
    $count=& "$bin\mysql.exe" @client -N -B -e $query
    if($LASTEXITCODE -ne 0 -or $count -ne '7'){throw 'عدم تطابق جداول النظام'}
    $entries=& tar.exe -tf "$folder\images.tar"
    if($LASTEXITCODE -ne 0 -or ($entries | Where-Object {$_ -notmatch '^(public/images|public/uploads|writable/uploads)(/|$)' -or $_ -match '\.\.|\\|:'})){throw 'Invalid archive paths'}
    Invoke-Checked tar.exe @('-xf',"$folder\images.tar",'-C',$app)
    $old=Get-StoreName
    $new=$conf.Replace("database.default.database='$old'","database.default.database='$db'")
    [IO.File]::WriteAllText("$app\.env.next",$new,[Text.UTF8Encoding]::new($false))
    New-Item -ItemType Directory -Force "$root\backups" |Out-Null
    [IO.File]::Replace("$app\.env.next","$app\.env","$root\backups\previous-$stamp.env")
    if($Action -eq 'Restore'){
        try{
            $r=Invoke-WebRequest -NoProxy 'http://127.0.0.1:18765/login' -TimeoutSec 25
            if(!$r.Content.Contains('input-username')){throw 'Login failed'}
        }catch{
            Copy-Item -LiteralPath "$root\backups\previous-$stamp.env" -Destination "$app\.env" -Force
            throw
        }
    }
    Write-Host 'تم فحص جداول القاعدة المستعادة. أعد تسجيل الدخول.'
}
if($Action -eq 'Check'){Write-Host 'Tools syntax OK';return}
if($Action -eq 'ImportStore'){
    if(Test-Path $root){throw 'يوجد تثبيت سابق. استخدم الاستعادة من الجهاز الحالي.'}
    if((Read-Host 'Type IMPORT to install on a new PC') -cne 'IMPORT'){return}
    $pkg="$PSScriptRoot\system.tar.gz"
    if((Get-FileHash $pkg).Hash -ne (Get-Content "$pkg.sha256" -Raw).Trim()){throw 'Package mismatch'}
    New-Item -ItemType Directory $root | Out-Null
    Invoke-Checked tar.exe @('-xzf',$pkg,'-C',$root)
    $ini=[IO.File]::ReadAllText("$root\php\php.ini")
    $oldRoot=(Get-Content "$PSScriptRoot\source-root.txt" -Raw).Trim()
    [IO.File]::WriteAllText("$root\php\php.ini",$ini.Replace($oldRoot,$root))
    $newEnv=[IO.File]::ReadAllText("$app\.env") -replace "database.default.password='[a-fA-F0-9]{64}'",("database.default.password='"+(New-StoreKey)+"'")
    [IO.File]::WriteAllText("$app\.env",$newEnv)
    foreach($dir in 'session','cache','logs','debugbar','uploads','backup'){New-Item -ItemType Directory -Force "$app\writable\$dir" |Out-Null}
}
$dbFolder=(Get-Content "$root\built.ok" -Raw).Trim()
if($dbFolder -notmatch '^mariadb-[0-9.]+-winx64$'){throw 'Invalid MariaDB folder'}
$bin="$root\$dbFolder\bin"
$client=@("--defaults-file=$root\admin.ini",'--protocol=tcp','--host=127.0.0.1','--port=33971')
if($Action -eq 'ImportStore'){
    $pw=New-StoreKey
    @('[client]','user=root',"password=$pw") | Set-Content "$root\admin.ini" -Encoding ascii
    Invoke-Checked "$bin\mysql_install_db.exe" @("--datadir=$root\data","--password=$pw",'--port=33971')
    $server=Start-Process "$bin\mysqld.exe" -ArgumentList "--no-defaults --basedir=""$root\$dbFolder"" --datadir=""$root\data"" --port=33971 --bind-address=127.0.0.1" -WindowStyle Hidden -PassThru
    for($i=0;$i -lt 60;$i++){Start-Sleep -Milliseconds 500; if($server.HasExited){throw 'Database startup failed'}; & "$bin\mysql.exe" @client -e 'SELECT 1' 2>$null | Out-Null; if($LASTEXITCODE -eq 0){break}}
    Import-StoreDatabase "$PSScriptRoot\Data"
    $ln=(New-Object -ComObject WScript.Shell).CreateShortcut((Join-Path ([Environment]::GetFolderPath('Desktop')) 'Alsalhi POS.lnk'))
    $ln.TargetPath="$PSHOME\pwsh.exe"
    $ln.Arguments='-NoProfile -File "'+$root+'\Start.ps1"'
    $ln.WorkingDirectory=$root
    $ln.Save()
    if((Get-Content "$root\Start.ps1" -Raw).Contains('DailyStoreTools.ps1')){Copy-Item -LiteralPath $PSCommandPath -Destination "$root\DailyStoreTools.ps1" -Force}
    & "$root\Start.ps1"
    return
}
New-Item -ItemType Directory -Force $dest | Out-Null
if($Action -eq 'Restore'){
    Add-Type -AssemblyName System.Windows.Forms
    $picker=[Windows.Forms.OpenFileDialog]::new()
    $picker.InitialDirectory=$dest
    $picker.Filter='Alsalhi backup|store.sql'
    if($picker.ShowDialog() -ne 'OK'){return}
    $chosen=Split-Path $picker.FileName
    if((Read-Host 'أوقف إدخال الحركات. للاستعادة من نسختك الموثوقة فقط اكتب RESTORE') -cne 'RESTORE'){return}
    $safety=Save-StoreData
    Import-StoreDatabase $chosen
}else{
    $saved=Save-StoreData
    if($Action -eq 'Backup' -and (Test-Path "$root\SyncedBackup.json")){Save-SyncedCopy $saved "$root\SyncedBackup.json"}
    if($Action -eq 'Transfer'){
        $top="$dest\Transfer-$stamp"
        New-Item -ItemType Directory $top|Out-Null
        Copy-Item -LiteralPath $saved -Destination "$top\Data" -Recurse
        $pkg="$top\system.tar.gz"
        $pr='alsalhi-pos-app-master'
        Invoke-Checked tar.exe @('-czf',$pkg,'-C',$root,'php','ca.pem',$dbFolder,'Start.ps1','built.ok',"$pr\app","$pr\vendor","$pr\public","$pr\.env","$pr\LICENSE","$pr\spark","$pr\composer.json","$pr\composer.lock")
        (Get-FileHash $pkg).Hash | Set-Content "$pkg.sha256" -Encoding ascii
        $root | Set-Content "$top\source-root.txt" -Encoding utf8
        Copy-Item -LiteralPath $PSCommandPath -Destination "$top\StoreTools.ps1"
        foreach($n in 'ImportStore','Backup','Restore','Transfer'){Copy-Item -LiteralPath "$PSScriptRoot\$n.cmd" -Destination $top}
        Write-Host "حزمة النقل الخاصة في $top"
    }
    if($MyInvocation.MyCommand.Name -ne 'DailyStoreTools.ps1'){Start-Process explorer.exe -ArgumentList ('"'+$dest+'"')}
}
