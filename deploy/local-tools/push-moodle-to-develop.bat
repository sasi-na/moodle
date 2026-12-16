@echo off
setlocal
cd /d D:\xampp\htdocs\dashboard\moodle || (echo Moodle folder not found & pause & exit /b 1)
where git >nul 2>&1 || (echo Git for Windows is not installed. Get it from https://git-scm.com & pause & exit /b 1)
git config core.longpaths true
git config user.email >nul 2>&1 || git config user.email "sasi@seito.co.in"
git config user.name  >nul 2>&1 || git config user.name "sasi-na"

echo [1/5] Switching to branch "develop" (your files are not changed)...
git checkout -B develop || goto fail

echo [2/5] Adding all files (backups, config.php and secrets are excluded)...
git add -A || goto fail

echo [3/5] Checking for files over GitHub's 100 MB limit...
set BIG=0
for /f "delims=" %%F in ('git diff --cached --name-only --diff-filter=AM') do (
  for %%S in ("%%F") do if %%~zS GTR 95000000 (echo    TOO BIG: %%F & set BIG=1)
)
if "%BIG%"=="1" (echo Remove or exclude the files above, then run again. & git reset -q & pause & exit /b 1)

echo [4/5] Committing...
git commit -m "Sync local Moodle code (plugins and customisations) into develop" || echo    (nothing new to commit)

echo [5/5] Pushing to GitHub (sign in if a window asks)...
git push -u origin develop || goto fail
echo.
echo DONE - see https://github.com/sasi-na/moodle/tree/develop
pause
exit /b 0
:fail
echo.
echo FAILED - copy the messages above and send them to Claude.
pause
exit /b 1
