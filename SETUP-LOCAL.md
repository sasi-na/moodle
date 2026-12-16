# Run this Moodle on any PC (XAMPP) and push it to GitHub

Moodle 5.0.3 · PHP 8.2 · MariaDB (port 3305) · table prefix `acu_`

## What goes where

| Part | Location | In GitHub? |
|---|---|---|
| Code (this folder) | `<xampp>\htdocs\dashboard\moodle` | **Yes** |
| `config.php` (has DB password) | this folder | **No** – make it from `config-example.php` |
| Uploaded files | `moodledata\` inside this folder | No |
| Database files | `mariadb-data\` inside this folder (MariaDB datadir, port 3305) | No |

Everything lives in this one folder. GitHub gets only the code; to move the whole site,
copy the **entire folder** (with `moodledata` and `mariadb-data`) while Apache and MySQL are stopped.
The web server is blocked from these data folders by `.htaccess`.

## Same site on another PC – copy the whole folder

1. Stop Apache and MySQL. Copy this whole `moodle` folder to `<xampp>\htdocs\dashboard\moodle` on the new PC.
2. In the new PC's `<xampp>\mysql\bin\my.ini` set `port=3305` and
   `datadir="<xampp>/htdocs/dashboard/moodle/mariadb-data"`, `tmpdir="<xampp>/htdocs/dashboard/moodle/mariadb-tmp"`.
   Use the same (or newer) MariaDB version.
3. Set `php.ini` as in step 4 below, start MySQL then Apache, open `http://localhost/dashboard/moodle`.

## Fresh PC from GitHub + a .sql backup

## New PC – step by step

1. Install XAMPP (PHP 8.2 or newer) in `C:\xampp` or `D:\xampp`.
2. Get the code:
   ```
   cd <xampp>\htdocs
   mkdir dashboard & cd dashboard
   git -c core.longpaths=true clone -b develop https://github.com/sasi-na/moodle.git moodle
   ```
3. Copy the old PC's `moodledata` folder into this folder as `moodledata\`.
4. In `<xampp>\php\php.ini` turn on: `curl fileinfo gd intl mbstring exif mysqli soap sodium zip opcache`,
   and set `max_input_vars = 5000`, `memory_limit = 512M`, `post_max_size` / `upload_max_filesize = 512M`, `max_execution_time = 300`.
5. In `<xampp>\mysql\bin\my.ini` under `[mysqld]` and `[client]` set `port=3305`, plus
   `character-set-server=utf8mb4`, `collation-server=utf8mb4_unicode_ci`, `max_allowed_packet=1G`.
   Start MySQL.
6. Create the database and user, then import the backup:
   ```
   mysql -P3305 -uroot -e "CREATE DATABASE moodledb DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   mysql -P3305 -uroot -e "CREATE USER 'moodleuser'@'localhost' IDENTIFIED BY 'YOUR_PASSWORD'; GRANT ALL ON moodledb.* TO 'moodleuser'@'localhost';"
   mysql -P3305 -uroot moodledb < moodledb-backup.sql
   ```
7. Copy `config-example.php` to `config.php` and replace `CHANGE_ME` with the database password.
   The web address and the `moodledata` path (inside this folder) are worked out automatically.
8. Start Apache, open `http://localhost/dashboard/moodle`.
   If plugins were added, open *Site administration › Notifications* once.
9. (Optional) Moodle cron every minute – Windows Task Scheduler:
   `<xampp>\php\php.exe <xampp>\htdocs\dashboard\moodle\admin\cli\cron.php`

## Push code changes to GitHub

Run `D:\xampp\push-moodle-to-develop.bat`, or:
```
cd <xampp>\htdocs\dashboard\moodle
git add -A
git commit -m "describe the change"
git push origin develop
```
`.gitignore` already keeps out `config.php`, `*.sql`, logs, backups, `adminer.php`, `vendor/`, `node_modules/` and moodledata.
Before pushing, check `git status` shows no passwords or large files (GitHub limit 100 MB).
