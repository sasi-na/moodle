@echo off
:: Cleanly stops Apache and MariaDB (clean DB shutdown avoids crash recovery).
cd /d "%~dp0"
set /p X=<xampp-path.txt
taskkill /im httpd.exe /f >nul 2>&1
"%X%\mysql\bin\mysqladmin.exe" --host=127.0.0.1 --port=3305 --user=root shutdown 2>nul && goto done
"%X%\mysql\bin\mysqladmin.exe" --host=127.0.0.1 --port=3305 --user=root --password=sasi shutdown 2>nul && goto done
taskkill /im mysqld.exe /f >nul 2>&1
:done
echo Stopped.
pause
