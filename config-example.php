<?php  // Moodle config TEMPLATE for any PC (safe to push to GitHub - no passwords).
//
// On a new PC: copy this file to config.php (config.php is never pushed),
// then set dbpass below (or set the MOODLE_DBPASS environment variable).
// See SETUP-LOCAL.md for the full steps.

if (basename(__FILE__) !== 'config.php') {
    http_response_code(404);
    exit('Copy config-example.php to config.php first.');
}

unset($CFG);
global $CFG;
$CFG = new stdClass();

$env = function (string $name, string $default): string {
    $value = getenv($name);
    return ($value === false || $value === '') ? $default : $value;
};

// --- Database (same settings as the live XAMPP PC) ---
$CFG->dbtype    = 'mariadb';
$CFG->dblibrary = 'native';
$CFG->dbhost    = $env('MOODLE_DBHOST', '127.0.0.1');
$CFG->dbname    = $env('MOODLE_DBNAME', 'moodledb');
$CFG->dbuser    = $env('MOODLE_DBUSER', 'moodleuser');
$CFG->dbpass    = $env('MOODLE_DBPASS', 'CHANGE_ME');
$CFG->prefix    = 'acu_';   // the database tables use the acu_ prefix - do not change

$CFG->dboptions = array (
    'dbpersist' => 0,
    'dbport' => (int)$env('MOODLE_DBPORT', '3305'),
    'dbsocket' => '',
    'dbcollation' => 'utf8mb4_unicode_ci',
);

// --- Web address: worked out automatically, so the same file works on any PC,
//     any XAMPP folder (C:\xampp or D:\xampp) and from other devices on the network.
$CFG->wwwroot = $env('MOODLE_WWWROOT', 'http://localhost/dashboard/moodle');
if (PHP_SAPI !== 'cli' && !empty($_SERVER['HTTP_HOST']) && !empty($_SERVER['DOCUMENT_ROOT'])
        && getenv('MOODLE_WWWROOT') === false) {
    $docroot = rtrim(str_replace('\\', '/', (string)realpath($_SERVER['DOCUMENT_ROOT'])), '/');
    $here    = str_replace('\\', '/', (string)realpath(__DIR__));
    if ($docroot !== '' && stripos($here, $docroot) === 0) {
        $https  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        $CFG->wwwroot = ($https ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . substr($here, strlen($docroot));
    }
}

// --- Files folder: kept inside this moodle folder (blocked from the web by .htaccess, never pushed) ---
$CFG->dataroot = $env('MOODLE_DATAROOT', __DIR__ . DIRECTORY_SEPARATOR . 'moodledata');
$CFG->admin    = 'admin';

$CFG->directorypermissions = 0777;

// --- Local copy safety: this database is a copy of production ---
$CFG->noemailever = true;          // never send email to real users from this copy
$CFG->divertallemailsto = '';
$CFG->sslproxy = false;
$CFG->debug = 0; $CFG->debugdisplay = 0;
// While debugging: $CFG->debug = E_ALL; $CFG->debugdisplay = 1;

require_once(__DIR__ . '/lib/setup.php');
// There is no php closing tag in Moodle files, it is intentional because it prevents trailing whitespace.
