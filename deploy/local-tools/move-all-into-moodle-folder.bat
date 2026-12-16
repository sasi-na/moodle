@echo off
REM ==================================================================
REM  Put EVERYTHING for the main Moodle site inside ONE folder:
REM    D:\xampp\htdocs\dashboard\moodle
REM       (code)        - pushed to GitHub
REM       moodledata\   - uploaded files      (was D:\xampp\moodledata)
REM       mariadb-data\ - live database files (was D:\moodle-db)
REM       mariadb-tmp\  - database temp       (was D:\moodle-db-tmp)
REM  Same drive (D:), so every "move" is an instant rename:
REM  nothing is copied, changed or deleted. Data stays exactly as it is.
REM  Before running: STOP Apache and MySQL in the XAMPP Control Panel.
REM ==================================================================
setlocal
set M=D:\xampp\htdocs\dashboard\moodle
set INI=D:\xampp\mysql\bin\my.ini

echo Checking Apache and MySQL are stopped...
tasklist /FI "IMAGENAME eq mysqld.exe" | find /I "mysqld.exe" >nul && (echo MySQL is running. Stop it in XAMPP, then run again. & pause & exit /b 1)
tasklist /FI "IMAGENAME eq mariadbd.exe" | find /I "mariadbd.exe" >nul && (echo MariaDB is running. Stop it, then run again. & pause & exit /b 1)
tasklist /FI "IMAGENAME eq httpd.exe" | find /I "httpd.exe" >nul && (echo Apache is running. Stop it in XAMPP, then run again. & pause & exit /b 1)
if not exist "%M%\config.php" (echo %M%\config.php not found. & pause & exit /b 1)
if not exist "D:\moodle-db" (echo D:\moodle-db not found - already moved? & pause & exit /b 1)
if not exist "D:\xampp\moodledata" (echo D:\xampp\moodledata not found - already moved? & pause & exit /b 1)
if exist "%M%\moodledata" (echo %M%\moodledata already exists - stopping to be safe. & pause & exit /b 1)
if exist "%M%\mariadb-data" (echo %M%\mariadb-data already exists - stopping to be safe. & pause & exit /b 1)

echo [1/4] Backing up config.php and my.ini...
copy /Y "%M%\config.php" "D:\xampp\config.php.bak-before-data-move" >nul || (echo backup failed & pause & exit /b 1)
copy /Y "%INI%" "%INI%.bak-before-data-move" >nul || (echo backup failed & pause & exit /b 1)

echo [2/4] Moving folders (instant rename)...
move "D:\xampp\moodledata" "%M%\moodledata" || (echo MOVE FAILED - nothing changed. & pause & exit /b 1)
move "D:\moodle-db" "%M%\mariadb-data" || (
  echo Database move failed - putting moodledata back...
  move "%M%\moodledata" "D:\xampp\moodledata"
  pause & exit /b 1
)
if exist "D:\moodle-db-tmp" (move "D:\moodle-db-tmp" "%M%\mariadb-tmp" >nul) else (mkdir "%M%\mariadb-tmp")

echo [3/4] Pointing my.ini and config.php to the new places...
powershell -NoProfile -Command ^
 "$f='%INI%'; $t=Get-Content -Raw $f;" ^
 "$t=$t.Replace('D:/moodle-db-tmp','D:/xampp/htdocs/dashboard/moodle/mariadb-tmp').Replace('D:/moodle-db','D:/xampp/htdocs/dashboard/moodle/mariadb-data');" ^
 "Set-Content -NoNewline -Encoding ASCII $f $t;" ^
 "$c='%M%\config.php'; $t=Get-Content -Raw $c;" ^
 "$t=$t.Replace([string]([char]39+'D:\\xampp\\moodledata'+[char]39), '__DIR__ . DIRECTORY_SEPARATOR . ' + [char]39 + 'moodledata' + [char]39);" ^
 "Set-Content -NoNewline -Encoding ASCII $c $t"

echo [4/4] Result:
findstr /I "datadir tmpdir log_error" "%INI%"
findstr /I "dataroot" "%M%\config.php"
echo.
echo Done. Start MySQL, then Apache, and open http://localhost/dashboard/moodle
echo.
echo UNDO: stop Apache+MySQL, then
echo   copy D:\xampp\config.php.bak-before-data-move %M%\config.php
echo   copy %INI%.bak-before-data-move %INI%
echo   move %M%\moodledata D:\xampp\moodledata
echo   move %M%\mariadb-data D:\moodle-db
echo   move %M%\mariadb-tmp D:\moodle-db-tmp
pause
