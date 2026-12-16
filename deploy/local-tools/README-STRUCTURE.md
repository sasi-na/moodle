# D:\xampp - how everything is organised

| Folder | What it holds | In GitHub? |
|---|---|---|
| `htdocs\dashboard\moodle` | Moodle code, theme `theme/baz`, plugins in `local/` | YES (the only thing you push) |
| `moodledata` | uploaded files, caches, `theme_baz_sms.log` | never |
| `database` | backup / restore scripts and `backups\*.sql` | never |
| `portable` | setup notes for a new PC | optional |
| live DB files | `D:\moodle-db` (MariaDB, port 3305) - unchanged | never |
| `php`, `apache`, `mysql` | XAMPP programs and config | never |

Rules: `config.php` holds the database password and is never pushed. Use `config-dist.php` as the template on a new PC. Details: `database\README.md` and `portable\SETUP.md`.
