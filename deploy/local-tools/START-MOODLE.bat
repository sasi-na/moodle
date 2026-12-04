@echo off
:: Starts MariaDB (port 3305) and Apache from the XAMPP used during SETUP, then opens Moodle.
cd /d "%~dp0"
set /p X=<xampp-path.txt
tasklist | find /i "mysqld.exe" >nul || start "" /min "%X%\mysql\bin\mysqld.exe" --defaults-file="%X%\mysql\bin\my.ini" --standalone
timeout /t 8 >nul
tasklist | find /i "httpd.exe" >nul || start "" /min /d "%X%\apache\bin" "%X%\apache\bin\httpd.exe"
timeout /t 4 >nul
start http://localhost/dashboard/moodle
