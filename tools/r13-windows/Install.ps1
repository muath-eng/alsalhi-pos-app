param([switch]$Verify)
$ErrorActionPreference='Stop'
$root=Join-Path $env:LOCALAPPDATA 'AlsalhiPOS'
$app="$root\alsalhi-pos-app-master"
$dir=$PSScriptRoot
$db='mariadb-11.4.8-winx64'
$env:POWERSHELL_TELEMETRY_OPTOUT='1'
$env:DOTNET_CLI_TELEMETRY_OPTOUT='1'
$env:POWERSHELL_UPDATECHECK='Off'
$manifest=Get-Content "$dir\Units\manifest.json" -Raw|ConvertFrom-Json
function Say($line){Write-Host $line}
function Check-Exit($msg){if($LASTEXITCODE -ne 0){throw "$msg ($LASTEXITCODE)"}}
function Key {return [Convert]::ToHexString([Security.Cryptography.RandomNumberGenerator]::GetBytes(32)).ToLowerInvariant()}
function TextFile($path,$txt){[IO.File]::WriteAllText($path,$txt,[Text.UTF8Encoding]::new($false))}
function Ask($text){[Windows.Forms.MessageBox]::Show($text,'Alsalhi POS','OKCancel','Information') -eq 'OK'}
function Put-Shortcut($name,$script){
 $link=(New-Object -ComObject WScript.Shell).CreateShortcut((Join-Path ([Environment]::GetFolderPath('Desktop')) "$name.lnk"))
 $link.TargetPath="$root\shell\pwsh.exe"
 $link.Arguments='-NoProfile -File "'+$root+'\'+$script+'"'
 $link.WorkingDirectory=$root
 $link.Save()
}
function Setup-Helpers {
 foreach($action in 'Backup','Restore'){
   TextFile "$root\Units$action.ps1" ('& "$PSScriptRoot\UnitsTools\Start.ps1" -Ready -InstallRoot $PSScriptRoot'+[Environment]::NewLine+'& "$PSScriptRoot\UnitsTools\StoreTools.ps1" -Action '+$action)
   Put-Shortcut "Alsalhi $action" "Units$action.ps1"
 }
}
function Sync-Units($existing){
 $backup="$root\backups\Units-$([guid]::NewGuid().ToString('N'))"
 $pending=@()
 foreach($m in $manifest){
    $target="$app\app\$($m.file)"
    if(!$m.old -and !(Test-Path -LiteralPath $target)){$pending+=$m.file;continue}
    $hash=(Get-FileHash -LiteralPath $target).Hash
    if($hash -eq $m.new){continue}
    if($hash -ne $m.old -and $hash -ne $m.r2 -and $hash -ne $m.r4 -and $hash -ne $m.r5 -and $hash -ne $m.r51 -and $hash -ne $m.r6 -and $hash -ne $m.r7 -and $hash -ne $m.r8 -and $hash -ne $m.r9 -and $hash -ne $m.r10 -and $hash -ne $m.r13){throw "Different local version: $($m.file). No overwrite."}
    $pending+=$m.file
 }
 if(!$pending.Count){return}
 if($existing){
    if(!(Ask 'توجد نسخة مثبتة. احفظ الفواتير وسجّل الخروج أولاً. اضغط موافق لتحديث الكاشير والحسابات والسجلات والتنقل والمرتجعات والنسخ الاحتياطي والاستعادة والفواتير والوحدات مع الاحتفاظ بقاعدة البيانات.')){throw 'Cancelled'}
    & "$dir\Start.ps1" -Ready -InstallRoot $root
    & "$dir\StoreTools.ps1" -Action Backup
 }
 foreach($f in $pending){
    if(!(Test-Path -LiteralPath "$app\app\$f")){continue}
    New-Item -Type Directory -Force (Split-Path "$backup\$f")|Out-Null
    Copy-Item -LiteralPath "$app\app\$f" -Destination "$backup\$f"
 }
 try{
    foreach($f in $pending){Copy-Item -LiteralPath "$dir\Units\$f" -Destination "$app\app\$f" -Force}
    foreach($m in $manifest){if((Get-FileHash "$app\app\$($m.file)").Hash -ne $m.new){throw 'Update verification failed'}}
 }catch{
    foreach($f in $pending){
        if(Test-Path -LiteralPath "$backup\$f"){
            Copy-Item -LiteralPath "$backup\$f" -Destination "$app\app\$f" -Force
        }elseif($f -in @('Libraries/StoreVault.exe','Libraries/ReturnDesk.php','Views/partial/return_desk.php','Libraries/ShopJournal.php','Views/partial/shop_journal.php','Libraries/RegisterChoice.php','Libraries/RegisterGuard.php','Views/partial/register_choice.php','Views/partial/transfer_note.php','Libraries/ExpensePosting.php','Libraries/AuditBook.php','Libraries/StoreBrand.php') -and (Test-Path -LiteralPath "$app\app\$f")){
            $expected=($manifest | Where-Object file -eq $f).new
            if((Get-FileHash -LiteralPath "$app\app\$f").Hash -eq $expected){Remove-Item -LiteralPath "$app\app\$f"}
        }
    }
    throw
 }
}
foreach($m in $manifest){
 $file="$dir\Units\$($m.file)"
 if((Get-FileHash -LiteralPath $file).Hash -ne $m.new){throw 'Patch damaged'}
 if($m.file -eq 'Libraries/StoreVault.exe'){continue}
 & "$dir\php\php.exe" -n -l $file|Out-Null
 Check-Exit 'PHP check'
}
if($Verify){Say 'Package verified';return}
Add-Type -AssemblyName System.Windows.Forms
$existing=Test-Path "$app\.env"
if((Test-Path "$root\install-pending.units") -and (Test-Path "$root\data\mysql")){
 if(!(Ask 'توقف تثبيت جديد سابق. هل تود متابعة التثبيت؟ لن تحذف الأداة قاعدة البيانات.')){return}
}
if($existing -and !(Test-Path "$root\install-pending.units")){
 if(!(Test-Path "$root\built.ok") -or !(Test-Path "$root\data\mysql")){throw 'Incomplete previous installation. Preserve existing data.'}
 Sync-Units $true
 if(!(Test-Path "$root\shell\pwsh.exe")){Copy-Item "$dir\shell" "$root\shell" -Recurse}
 if(!(Test-Path "$root\UnitsTools")){New-Item -Type Directory "$root\UnitsTools"|Out-Null}
 Copy-Item "$dir\StoreTools.ps1" "$root\UnitsTools\StoreTools.ps1" -Force
 Copy-Item "$dir\Start.ps1" "$root\UnitsTools\Start.ps1" -Force
 Put-Shortcut 'Alsalhi POS' 'Start.ps1'
 & "$root\Start.ps1"
 TextFile "$root\source-20261229-r13.ok" 'OK'
 return
}
if((Test-Path $root) -and !(Test-Path "$root\install-pending.units")){throw 'Existing folder detected. No files replaced.'}
if(!(Ask 'تثبيت الصالحي على هذا الجهاز بقاعدة جديدة دون إنترنت. لن تُنقل بيانات محل آخر تلقائيًا.')){return}
New-Item -Type Directory -Force $root|Out-Null
TextFile "$root\install-pending.units" 'pending'
Say '1/4 Installing offline runtime'
foreach($name in 'shell','php',"db\$db"){
 $target=Join-Path $root (Split-Path $name -Leaf)
 New-Item -Type Directory -Force $target|Out-Null
 if($name -eq 'shell' -or !(Test-Path "$root\data\mysql")){Copy-Item "$dir\$name\*" $target -Recurse -Force}
}
foreach($file in 'ca.pem','StoreTools.ps1','Start.ps1','Backup.cmd','Restore.cmd'){Copy-Item "$dir\$file" $root -Force}
Copy-Item "$dir\StoreTools.ps1" "$root\DailyStoreTools.ps1" -Force
TextFile "$root\built.ok" $db
TextFile "$root\php\php.ini" ((Get-Content "$root\php\php.ini-production" -Raw)+[environment]::NewLine+(Get-Content "$dir\php.tail" -Raw).Replace('%INSTALL%',$root))
New-Item -Type Directory -Force $app|Out-Null
& "$env:SystemRoot\System32\tar.exe" -xf "$dir\app.tar" -C $app
Check-Exit 'Application extraction'
foreach($f in 'writable\cache','writable\logs','writable\session','writable\uploads','writable\debugbar','writable\backup','public\uploads'){New-Item -Type Directory -Force "$app\$f"|Out-Null}
New-Item -ItemType Directory -Force -Path "$app\public\uploads\item_pics" | Out-Null
$customerTemplate = "$app\writable\uploads\importCustomers.csv"
if(!(Test-Path -LiteralPath $customerTemplate)){TextFile $customerTemplate ('First Name,Last Name,Gender,Consent,Email,Phone Number,Address 1,Address2,City,State,Zip,Country,Comments,Company,Account Number,Discount,Discount_Type,Taxable'+[Environment]::NewLine)}
Sync-Units $false
$bin="$root\$db\bin"
if(!(Test-Path "$root\admin.ini")){
 if(Test-Path "$root\data"){throw 'Existing data detected'}
 TextFile "$root\admin.ini" ("[client]"+[Environment]::NewLine+"user=root"+[Environment]::NewLine+"password="+(Key))
}
if(!(Test-Path "$app\.env")){
 $conf=[IO.File]::ReadAllText("$app\.env.example").Replace("app.allowedHostnames=''","app.allowedHostnames='127.0.0.1:18765,127.0.0.1,localhost'").Replace("database.default.hostname='localhost'","database.default.hostname='127.0.0.1'").Replace("database.default.username='admin'","database.default.username='posuser'").Replace("encryption.key=''","encryption.key='$(Key)'").Replace("throttle.key=''","throttle.key='$(Key)'")
 $conf=[regex]::Replace($conf,'(?m)^database\.default\.password=[^\r\n]*',"database.default.password='$(Key)'")
 TextFile "$app\.env" ($conf+[Environment]::NewLine+'database.default.port=33971'+[Environment]::NewLine)
}
Say '2/4 Creating local database'
if(!(Test-Path "$root\data\mysql")){
 $pw=([IO.File]::ReadAllText("$root\admin.ini") -split 'password=')[-1].Trim()
 & "$bin\mysql_install_db.exe" "--datadir=$root\data" "--password=$pw" '--port=33971'
 Check-Exit 'Database initialization'
}
& "$root\Start.ps1" -Initialize
$flags=@("--defaults-file=$root\admin.ini",'--protocol=tcp','--host=127.0.0.1','--port=33971','--default-character-set=utf8mb4')
function Query($sql){
 $result=& "$bin\mysql.exe" @flags -N -B ospos -e $sql
 Check-Exit 'SQL'
 return $result
}
Say '3/4 Preparing Arabic store'
Query ([IO.File]::ReadAllText("$dir\extra.sql"))
$url='http://127.0.0.1:18765/login'
$session=[Microsoft.PowerShell.Commands.WebRequestSession]::new()
$page=Invoke-WebRequest $url -NoProxy -WebSession $session
if($page.Content -match 'isNewInstall:\s*true' -or (Query "SELECT COUNT(*) FROM information_schema.TABLES WHERE table_schema='ospos' AND table_name='ospos_employees'") -eq '0'){
 $body=@{username='admin';password=(Key);honeypot=''}
 if($page.Content -match 'name="csrf_ospos_v4"\s+value="([^"]+)"'){$body['csrf_ospos_v4']=$Matches[1]}
 $null=Invoke-WebRequest $url -Method Post -Body $body -WebSession $session -TimeoutSec 240 -NoProxy
}
if((Query "SELECT COUNT(*) FROM ospos_employees WHERE username='admin'") -ne '1'){throw 'Missing admin'}
if((Query 'SELECT COUNT(*) FROM ospos_sales') -ne '0'){throw 'Nonempty store. No credentials changed.'}
Query "INSERT INTO ospos_app_config (``key``,``value``) VALUES ('timezone','Asia/Aden'),('currency_code','YER'),('currency_symbol',0xD8B12ED98A),('quantity_decimals','3'),('language','arabic'),('language_code','ar-LB') ON DUPLICATE KEY UPDATE ``value``=VALUES(``value``)"
. "$dir\Guards.ps1"
Install-PeriodGuards "$bin\mysql.exe" $flags 'ospos'
Say '4/4 Checking local login'
$page=Invoke-WebRequest $url -NoProxy
if(!$page.Content.Contains('input-username')){throw 'Login check failed'}
$pwdText=(Key).Substring(0,16)
$hash=$pwdText| & "$root\php\php.exe" -n -r 'echo password_hash(trim(stream_get_contents(STDIN)), PASSWORD_DEFAULT);'
if($LASTEXITCODE -or $hash.Length -lt 55){throw 'Password setup failed'}
Query "UPDATE ospos_employees SET password='$hash',hash_version=2 WHERE username='admin'"
$loginCheck=[Microsoft.PowerShell.Commands.WebRequestSession]::new()
$first=Invoke-WebRequest $url -NoProxy -WebSession $loginCheck
$verifyForm=@{username='admin';password=$pwdText;honeypot=''}
if($first.Content -match 'name="csrf_ospos_v4"\s+value="([^"]+)"'){$verifyForm['csrf_ospos_v4']=$Matches[1]}
$verified=Invoke-WebRequest $url -NoProxy -Method Post -Body $verifyForm -WebSession $loginCheck
if($verified.Content.Contains('input-username') -or $verified.StatusCode -ne 200){throw 'New store login verification failed'}
Put-Shortcut 'Alsalhi POS' 'Start.ps1'
New-Item -Type Directory -Force "$root\UnitsTools"|Out-Null
Copy-Item "$root\Start.ps1","$root\StoreTools.ps1" "$root\UnitsTools" -Force
[Windows.Forms.MessageBox]::Show("احفظ بيانات الدخول الآن ثم غيّر كلمة المرور بعد الدخول.`r`nadmin`r`n$pwdText",'Alsalhi POS')|Out-Null
TextFile "$root\source-20261229-r13.ok" 'OK'
Remove-Item -LiteralPath "$root\install-pending.units"
& "$root\Start.ps1"
