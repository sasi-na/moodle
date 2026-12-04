# Moodle portable setup - run via SETUP.bat (as Administrator).
# Restores this exact Moodle (code + moodledata + database) onto a machine that has XAMPP installed.
param([string]$Xampp = "")
$ErrorActionPreference = 'Stop'
$pkg = $PSScriptRoot
$DbName = 'moodledb'; $DbUser = 'moodleuser'; $DbPass = $env:MOODLE_DB_PASS; if (-not $DbPass) { $DbPass = Read-Host 'Choose the Moodle database password (same value goes into config.php)' }; $Port = 3305

function Say($m) { Write-Host "`n=== $m" -ForegroundColor Cyan }

# ---- 1. Locate XAMPP ----
if (-not $Xampp) { foreach ($p in 'C:\xampp','D:\xampp','E:\xampp') { if (Test-Path "$p\xampp-control.exe") { $Xampp = $p; break } } }
if (-not $Xampp -or -not (Test-Path "$Xampp\php\php.exe")) { throw "XAMPP not found. Install XAMPP (PHP 8.2+) first, or run: setup.ps1 -Xampp D:\path\to\xampp" }
Say "Using XAMPP at $Xampp"
$phpVer = (& "$Xampp\php\php.exe" -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')
if ([version]$phpVer -lt [version]'8.2' -or [version]$phpVer -ge [version]'8.5') { throw "PHP $phpVer found; Moodle 5.0 needs PHP 8.2 - 8.4. Install a matching XAMPP." }
Write-Host "PHP $phpVer OK"
Set-Content "$pkg\xampp-path.txt" $Xampp -Encoding ascii
$fx = $Xampp.Replace('\','/')
$stamp = Get-Date -Format yyyyMMdd-HHmmss

# ---- 2. Stop running Apache/MariaDB from this XAMPP ----
Say "Stopping Apache / MariaDB if running"
Get-Process httpd,mysqld,mariadbd -ErrorAction SilentlyContinue | Stop-Process -Force
Start-Sleep 3

# ---- 3. php.ini: enable what Moodle needs ----
Say "Configuring php.ini"
$ini = "$Xampp\php\php.ini"; Copy-Item $ini "$ini.bak-$stamp"
$t = Get-Content $ini -Raw
foreach ($e in 'bz2','curl','fileinfo','gd','gettext','intl','mbstring','exif','mysqli','pdo_mysql','soap','sodium','zip','openssl') {
    $t = [regex]::Replace($t, "(?m)^\s*;\s*extension\s*=\s*$e\s*$", "extension=$e")
}
if ($t -notmatch '(?m)^\s*zend_extension\s*=\s*opcache') { $t = [regex]::Replace($t, '(?m)^\s*;\s*zend_extension\s*=\s*opcache', 'zend_extension=opcache') }
function SetIni($name, $val) {
    $script:t = if ($script:t -match "(?m)^\s*;?\s*$([regex]::Escape($name))\s*=") { [regex]::Replace($script:t, "(?m)^\s*;?\s*$([regex]::Escape($name))\s*=.*$", "$name=$val") } else { $script:t + "`r`n$name=$val" }
}
SetIni 'memory_limit' '512M'; SetIni 'max_execution_time' '300'; SetIni 'max_input_vars' '5000'
SetIni 'post_max_size' '512M'; SetIni 'upload_max_filesize' '512M'
SetIni 'opcache.enable' '1'; SetIni 'opcache.memory_consumption' '256'; SetIni 'opcache.interned_strings_buffer' '32'
SetIni 'opcache.max_accelerated_files' '65000'; SetIni 'opcache.revalidate_freq' '60'
[IO.File]::WriteAllText($ini, $t, (New-Object Text.UTF8Encoding $false))

# ---- 4. my.ini: port, charset, packet size, buffer ----
Say "Configuring MariaDB (my.ini)"
$my = "$Xampp\mysql\bin\my.ini"; Copy-Item $my "$my.bak-$stamp"
$ramGB = [math]::Round((Get-CimInstance Win32_ComputerSystem).TotalPhysicalMemory / 1GB)
$bufMB = [math]::Max(512, [math]::Min(3072, [int]($ramGB * 1024 / 4)))
$m = Get-Content $my -Raw
$m = [regex]::Replace($m, '(?m)^port\s*=\s*\d+', "port=$Port")
function SetMy($name, $val) { $script:m = if ($script:m -match "(?m)^\s*$name\s*=") { [regex]::Replace($script:m, "(?m)^\s*$name\s*=.*$", "$name=$val") } else { [regex]::Replace($script:m, '(?m)^\[mysqld\]\s*$', "[mysqld]`r`n$name=$val", 1) } }
SetMy 'character-set-server' 'utf8mb4'; SetMy 'collation-server' 'utf8mb4_unicode_ci'
SetMy 'max_allowed_packet' '1G'; SetMy 'innodb_buffer_pool_size' "${bufMB}M"
SetMy 'innodb_log_file_size' '512M'; SetMy 'innodb_flush_log_at_trx_commit' '2'
if ($m -notmatch '(?m)^default-character-set') { $m = [regex]::Replace($m, '(?m)^\[client\]\s*$', "[client]`r`ndefault-character-set=utf8mb4", 1) }
[IO.File]::WriteAllText($my, $m, (New-Object Text.UTF8Encoding $false))

# ---- 5. Link Moodle into htdocs ----
Say "Linking Moodle into htdocs\dashboard\moodle"
New-Item -ItemType Directory "$Xampp\htdocs\dashboard" -Force | Out-Null
$link = "$Xampp\htdocs\dashboard\moodle"
if (Test-Path $link) {
    $item = Get-Item $link -Force
    if ($item.LinkType -eq 'Junction') { cmd /c rmdir "`"$link`"" } else { Rename-Item $link "moodle.old-$stamp" }
}
cmd /c mklink /J "`"$link`"" "`"$pkg\moodle`"" | Out-Null
if (-not (Test-Path "$link\config.php")) { throw "Junction failed" }
foreach ($d in 'cache','localcache','sessions','temp','trashdir','muc','lang') { New-Item -ItemType Directory "$pkg\moodledata\$d" -Force | Out-Null }
foreach ($f in 'index.php','run-cli.php','bg-run.php') { if ((Test-Path "$pkg\xampp-config-reference\$f") -and -not (Test-Path "$Xampp\htdocs\$f")) { } }

# ---- 6. Start MariaDB ----
Say "Starting MariaDB on port $Port"
Start-Process "$Xampp\mysql\bin\mysqld.exe" -ArgumentList "--defaults-file=`"$my`" --standalone" -WindowStyle Hidden
$up = $false
for ($i = 0; $i -lt 60; $i++) { Start-Sleep 2; if ((Test-NetConnection 127.0.0.1 -Port $Port -WarningAction SilentlyContinue).TcpTestSucceeded) { $up = $true; break } }
if (-not $up) { throw "MariaDB did not start. Check $Xampp\mysql\data\*.err" }
$mysql = "$Xampp\mysql\bin\mysql.exe"
$auth = $null
foreach ($pw in '', 'sasi') {
    $a = @("--host=127.0.0.1","--port=$Port","--user=root"); if ($pw) { $a += "--password=$pw" }
    & $mysql @a -e "select 1" *> $null; if ($LASTEXITCODE -eq 0) { $auth = $a; break }
}
if (-not $auth) { throw "Cannot log in to MariaDB as root (tried empty and 'sasi' password). Edit setup.ps1 or reset the root password." }

# ---- 7. Create DB + user ----
Say "Creating database and user"
$sql = "CREATE DATABASE IF NOT EXISTS $DbName DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
foreach ($h in 'localhost','127.0.0.1','%') { $sql += "CREATE USER IF NOT EXISTS '$DbUser'@'$h' IDENTIFIED BY '$DbPass'; GRANT ALL PRIVILEGES ON $DbName.* TO '$DbUser'@'$h';" }
$sql += "FLUSH PRIVILEGES;"
& $mysql @auth -e $sql

# ---- 8. Import database ----
$dump = "$pkg\database\moodledb.sql.gz"
$tables = & $mysql @auth -N -e "select count(*) from information_schema.tables where table_schema='$DbName'"
if ([int]$tables -gt 0) {
    Write-Host "Database $DbName already has $tables tables - skipping import (drop it first to re-import)." -ForegroundColor Yellow
} else {
    $files = @(Get-ChildItem "$pkg\database\tables\*.sql.gz" | Sort-Object { if ($_.Name -like '000_schema*') { '' } else { $_.Name } })
    if ($files.Count -eq 0) { throw "No dump files found in $pkg\database\tables" }
    Say "Importing database: $($files.Count) files (can take SEVERAL HOURS for ~26 GB - do not close this window)"
    $i = 0
    foreach ($f in $files) {
        $i++
        Write-Host ("[{0}/{1}] {2}  {3:N0} MB compressed  {4}" -f $i, $files.Count, $f.Name, ($f.Length/1MB), (Get-Date -Format T))
        $psi = New-Object Diagnostics.ProcessStartInfo $mysql
        $psi.Arguments = ($auth + @("--max-allowed-packet=1G","--default-character-set=utf8mb4","--database=$DbName")) -join ' '
        $psi.RedirectStandardInput = $true; $psi.UseShellExecute = $false
        $proc = [Diagnostics.Process]::Start($psi)
        $fs = [IO.File]::OpenRead($f.FullName); $gz = New-Object IO.Compression.GZipStream($fs, [IO.Compression.CompressionMode]::Decompress)
        $buf = New-Object byte[] 4MB
        while (($n = $gz.Read($buf, 0, $buf.Length)) -gt 0) { $proc.StandardInput.BaseStream.Write($buf, 0, $n) }
        $gz.Dispose(); $fs.Dispose(); $proc.StandardInput.Close(); $proc.WaitForExit()
        if ($proc.ExitCode -ne 0) { throw "Import failed on $($f.Name) (mysql exit $($proc.ExitCode)). Drop database $DbName and re-run SETUP." }
    }
    Say "Database import finished"
}

# ---- 9. Start Apache ----
Say "Starting Apache"
Start-Process "$Xampp\apache\bin\httpd.exe" -WorkingDirectory "$Xampp\apache\bin" -WindowStyle Hidden
Start-Sleep 4
Say "Registering Moodle cron (every minute)"
try {
    $act = New-ScheduledTaskAction -Execute "$Xampp\php\php.exe" -Argument "-d memory_limit=1024M `"$pkg\moodle\admin\cli\cron.php`"" -WorkingDirectory "$pkg\moodle"
    $trg = New-ScheduledTaskTrigger -Once -At (Get-Date).AddMinutes(1) -RepetitionInterval (New-TimeSpan -Minutes 1)
    $set = New-ScheduledTaskSettingsSet -MultipleInstances IgnoreNew -StartWhenAvailable -ExecutionTimeLimit (New-TimeSpan -Minutes 30)
    Register-ScheduledTask -TaskName 'MoodleCron' -Action $act -Trigger $trg -Settings $set -Force | Out-Null
} catch { Write-Host "Could not register cron task: $_ (run it manually or via Task Scheduler)" -ForegroundColor Yellow }

Say "DONE - open http://localhost/dashboard/moodle   (next time use START-MOODLE.bat)"
Start-Process "http://localhost/dashboard/moodle"
