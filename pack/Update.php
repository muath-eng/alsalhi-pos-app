<?php
if (PHP_SAPI !== 'cli') exit;
function digest(string $file): string {
    $body=file_get_contents($file);
    if ($body===false) throw new Exception("Cannot read $file");
    return hash('sha256',rtrim(str_replace("\r\n","\n",$body)));
}
function folder(string $dir): void {
    if (!is_dir($dir) && !mkdir($dir,0700,true)) throw new Exception("Cannot create $dir");
}
$home=getenv('LOCALAPPDATA').'/AlsalhiPOS';
$root=$home.'/alsalhi-pos-app-master';
$old=[]; $done=[]; $tmp=[];
try {
    if (!is_dir($root.'/app') || !is_dir($root.'/writable')) throw new Exception('Installed R13 not found for this Windows user.');
    $lock=fopen($home.'/transport-update.lock','c');
    if (!$lock || !flock($lock,LOCK_EX|LOCK_NB)) throw new Exception('Another update is active.');
    $files=json_decode(file_get_contents(__DIR__.'/files.json'),true,32,JSON_THROW_ON_ERROR);
    if (count($files)!==10) throw new Exception('Incomplete update.');
    foreach ($files as $name=>[$before,$after]) {
        if (!preg_match('~^app/(?:Controllers|Libraries|Models|Views)/(?:[a-z]+/)?[A-Za-z_]+\.php$~D',$name)) throw new Exception("Invalid file name");
        $src=__DIR__.'/files/'.$name;
        $dst=$root.'/'.$name;
        if (!is_file($src)||digest($src)!==$after) throw new Exception("Damaged update: $name");
        if (is_link($dst)||!is_dir(dirname($dst))) throw new Exception("Unexpected layout: $name");
        $hash=is_file($dst)?digest($dst):null;
        if ($hash===$after) continue;
        if ($hash!==$before) throw new Exception("Local changes or incompatible release: $name");
        $old[$name]=$hash;
    }
    if (!$old) { echo "Update already installed.\n"; exit; }
    echo "Close Alsalhi POS on all registers. Press ENTER to update R13, or close this window to cancel.\n";
    if (trim(fgets(STDIN)?:'')!=='' || feof(STDIN)) exit(1);
    $backup=$home.'/UpdateBackups/Transport-'.date('Ymd-His').'-'.bin2hex(random_bytes(3));
    folder($backup);
    echo "Backup: $backup\n";
    foreach ($old as $name=>$hash) {
        $dst=$root.'/'.$name;
        if ($hash!==null) {
            folder(dirname($backup.'/'.$name));
            if (!copy($dst,$backup.'/'.$name)||digest($backup.'/'.$name)!==$hash) throw new Exception("Backup failed: $name");
        }
        $tmp[$name]=tempnam(dirname($dst),'tr-');
        if (!$tmp[$name]||!copy(__DIR__.'/files/'.$name,$tmp[$name])||digest($tmp[$name])!==$files[$name][1]) throw new Exception("Cannot stage $name");
    }
    if(!file_put_contents($backup.'/manifest.json',json_encode($old))) throw new Exception('Backup manifest failed.');
    foreach ($old as $name=>$hash) {
        $dst=$root.'/'.$name;
        if ((is_file($dst)?digest($dst):null)!==$hash || !rename($tmp[$name],$dst)) throw new Exception("Close POS and check $name");
        $done[$name]=$hash;
        if (digest($dst)!==$files[$name][1]) throw new Exception("Verification failed: $name");
    }
    echo "R13 transport update installed. Reopen POS.\n";
} catch (Throwable $e) {
    echo $e->getMessage()."\n";
    foreach (array_reverse($done) as $name=>$hash) {
        $dst=$root.'/'.$name;
        if ($hash===null ? !unlink($dst) : !copy($backup.'/'.$name,$dst)) echo "Manual recovery required: $name\n";
    }
    $failed=true;
} finally {
    foreach ($tmp as $f) if ($f && is_file($f)) unlink($f);
}
exit(isset($failed)?1:0);
