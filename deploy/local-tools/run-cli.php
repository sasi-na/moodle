<?php
// Localhost-only helper: runs a Moodle CLI helper script (admin/*_local.php) and shows its output.
if (!in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1', '::1'])) { http_response_code(403); exit; }
header('Content-Type: text/plain'); set_time_limit(300);
$m = dirname(__DIR__, 2); $php = 'D:\\xampp\\php\\php.exe';
$s = $_GET['s'] ?? '';
if (!preg_match('/^[a-z0-9_]+_local\.php$/', $s) || !is_file("$m\\admin\\$s")) { exit("unknown script\n"); }
$arg = isset($_GET['apply']) ? ' apply' : ''; if (in_array($_GET['m'] ?? '', ['uninstall', 'download', 'revert'], true)) { $arg = ' ' . $_GET['m']; }
echo shell_exec("cd /d $m && \"$php\" -d display_errors=1 -d memory_limit=1024M admin\\$s$arg 2>&1");
echo "\nexit\n";
