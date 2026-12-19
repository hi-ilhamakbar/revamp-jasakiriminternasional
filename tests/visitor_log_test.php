<?php
// Run: php tests/visitor_log_test.php
require __DIR__ . '/../lib/visitor_log.php';
function check(bool $ok, string $what): void { if (!$ok) { fwrite(STDERR, "FAIL: $what\n"); exit(1); } }

$dir = sys_get_temp_dir() . '/visits_test_' . bin2hex(random_bytes(4));
mkdir($dir);
$now = strtotime('2026-12-19 10:00:00');
touch("$dir/2026-09-19.log"); // 91 days old: deleted
touch("$dir/2026-09-21.log"); // 89 days old: kept

$_SERVER = ['REMOTE_ADDR' => '203.0.113.7', 'REQUEST_URI' => '/contact', 'HTTP_USER_AGENT' => "UA\nwith newline"];
log_visit($dir, $now);
log_visit($dir, $now);

check(!is_file("$dir/2026-09-19.log"), 'old log purged');
check(is_file("$dir/2026-09-21.log"), 'recent log kept');
$lines = file("$dir/2026-12-19.log", FILE_IGNORE_NEW_LINES);
check(count($lines) === 2, 'one line per visit');
$row = json_decode($lines[0], true);
check($row['ip'] === '203.0.113.7' && $row['page'] === '/contact', 'ip and page logged');
check($row['user_agent'] === "UA\nwith newline", 'newline kept inside JSON, not splitting the line');

array_map('unlink', glob("$dir/*")); rmdir($dir);
echo "ok\n";
