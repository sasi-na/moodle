PORTABLE MOODLE PACKAGE
=======================
Contents
  moodle\                  Moodle code + all plugins/themes (config.php made portable)
  moodledata\              Moodle data files (caches/sessions/temp excluded; Moodle recreates them)
  database\tables\*.sql.gz Full dump of database "moodledb", one file per table (000_schema first)
  xampp-config-reference\  Copies of the source machine's php.ini, my.ini, vhosts, helper php scripts
  SETUP.bat / setup.ps1    One-click restore on a new device (run once)
  START-MOODLE.bat         Daily start: MariaDB + Apache + opens the site
  STOP-MOODLE.bat          Clean stop (use before shutting down / copying)

On the NEW device
  1. Install XAMPP (same PHP 8.2 line; MariaDB included). Don't start Apache/MySQL.
  2. Unzip this whole folder anywhere (keep moodle\, moodledata\, database\ side by side).
  3. Right-click SETUP.bat > Run as administrator.
     It: enables the PHP extensions Moodle needs + same limits, sets MariaDB port 3305 and utf8mb4,
         links this moodle folder to htdocs\dashboard\moodle, creates DB/user, imports the dump
         (several hours for ~26 GB), registers a MoodleCron task (runs cron every minute), starts Apache and opens the site.
     Needs PHP 8.2-8.4 (Moodle 5.0.3). Port 80 must be free (stop IIS/Skype/other web servers).
  4. Site: http://localhost/dashboard/moodle   (same wwwroot as the original; DB port 3305)

Notes
  - config.php has emails disabled (noemailever = true) - this is a production copy, no mail goes out.
  - Existing php.ini / my.ini on the new device are backed up as *.bak-<timestamp> before editing.
  - If the database already exists with tables, import is skipped.
  - DB credentials are in moodle\config.php (moodleuser). Treat this package as confidential:
    it contains student data and passwords.
  - Need ~35+ GB free disk for the imported database.
