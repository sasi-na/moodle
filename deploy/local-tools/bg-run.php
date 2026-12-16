<?php
// Localhost-only helper: starts a long Moodle CLI helper (admin/*_local.php) in the background; ?s=NAME&start=1 to start, ?s=NAME to see its log.
if (!in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1', '::1'])) { http_response_code(403); exit; }
header('Content-Type: text/plain');
$m = dirname(__DIR__, 2); $php = 'D:\\xampp\\php\\php.exe';
$s = $_GET['s'] ?? '';
if (!preg_match('/^[a-z0-9_]+_local\.php$/', $s) || !is_file("$m\\admin\\$s")) { exit("unknown script\n"); }
$log = "D:\\xampp\\moodledata\\temp\\bg-" . basename($s, '.php') . '.log';
if (isset($_GET['start'])) {
    $arg = isset($_GET['apply']) ? ' apply' : '';
    pclose(popen("start /B \"\" cmd /c \"cd /d $m && \"$php\" -d memory_limit=1024M admin\\$s$arg > \"$log\" 2>&1\"", 'r'));
    exit("started, log: $log\n");
}
echo is_file($log) ? file_get_contents($log) : "no log yet\n";
