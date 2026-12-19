<?php
// Run: php tests/spam_guard_test.php
require __DIR__ . '/../lib/spam_guard.php';
function check(bool $ok, string $what): void { if (!$ok) { fwrite(STDERR, "FAIL: $what\n"); exit(1); } }

$dir = sys_get_temp_dir() . '/rl_test_' . bin2hex(random_bytes(4));
for ($i = 0; $i < 3; $i++) check(!rate_limited('1.2.3.4', 3, 60, $dir), "attempt $i allowed");
check(rate_limited('1.2.3.4', 3, 60, $dir), '4th attempt blocked');
check(!rate_limited('5.6.7.8', 3, 60, $dir), 'other IP not affected');

touch("$dir/stale.json", time() - 120);
rate_limited('9.9.9.9', 3, 60, $dir);
check(!is_file("$dir/stale.json"), 'expired IP file deleted');

$_SESSION = [];
$q = captcha_new();
[$a, $b] = array_map('intval', explode(' + ', $q));
$_SESSION['form_started'] -= 5;
check(captcha_check((string) ($a + $b), 3), 'right answer passes');
check(!captcha_check((string) ($a + $b), 3), 'answer is one-time');
captcha_new();
check(!captcha_check($_SESSION['captcha'], 3), 'too fast fails');

array_map('unlink', glob("$dir/*")); rmdir($dir);
echo "ok\n";
