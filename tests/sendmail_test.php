<?php
// Run: php tests/sendmail_test.php
// Posts to sendmail.php on a throwaway copy of the site and checks the status each case redirects to.
function check(bool $ok, string $what): void { if (!$ok) { fwrite(STDERR, "FAIL: $what\n"); exit(1); } }

$root = dirname(__DIR__);
$tmp = sys_get_temp_dir() . '/sendmail_test_' . bin2hex(random_bytes(4));
exec('cp -r ' . escapeshellarg($root) . ' ' . escapeshellarg($tmp));
// SMTP on port 1 always fails, so no real mail is sent; a low rate_max lets the limit be tested.
file_put_contents("$tmp/config.php", "<?php return " . var_export([
    'smtp_host' => '127.0.0.1', 'smtp_user' => 'x', 'smtp_pass' => 'x', 'smtp_port' => 1,
    'from_email' => 'noreply@example.com', 'from_name' => 'Test', 'to' => ['to@example.com'], 'cc' => [], 'bcc' => [],
    'rate_max' => 5, 'rate_window' => 3600, 'min_seconds' => 0, 'rate_dir' => "$tmp/storage/ratelimit",
], true) . ';');

$port = random_int(20000, 40000);
$server = proc_open(['php', '-S', "127.0.0.1:$port", '-t', $tmp], [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes);
usleep(500000);

$cookie = '';
function req(string $path, ?array $post = null): array {
    global $port, $cookie;
    $ctx = stream_context_create(['http' => [
        'method' => $post === null ? 'GET' : 'POST', 'follow_location' => 0, 'ignore_errors' => true,
        'header' => "Cookie: $cookie\r\nContent-Type: application/x-www-form-urlencoded\r\n",
        'content' => $post === null ? '' : http_build_query($post),
    ]]);
    $body = file_get_contents("http://127.0.0.1:$port$path", false, $ctx);
    $location = '';
    foreach ($http_response_header as $h) {
        if (preg_match('/^Set-Cookie: ([^;]+)/i', $h, $m)) $cookie = $m[1];
        if (preg_match('/^Location: (.*)$/i', $h, $m)) $location = trim($m[1]);
    }
    return [$body, $location];
}
function answer(): string {
    [$body] = req('/contact.php');
    preg_match('/what is (\d) \+ (\d)\?/', $body, $m);
    return (string) ($m[1] + $m[2]);
}
function status(string $location): string { return preg_match('/status=(\w+)/', $location, $m) ? $m[1] : "none ($location)"; }

$good = ['name' => 'Budi', 'email' => 'budi@example.com', 'tel' => '+62 812', 'subject' => 'Quote', 'message' => 'Ship 50 kg to Tokyo please'];

try {
    check(status(req('/sendmail.php', $good + ['hp_x7' => 'bot', 'captcha' => answer()])[1]) === 'sent', 'honeypot pretends success');
    check(status(req('/sendmail.php', $good + ['captcha' => '99'])[1]) === 'captcha', 'wrong answer rejected');
    check(status(req('/sendmail.php', ['email' => 'not-an-email'] + $good + ['captcha' => answer()])[1]) === 'invalid', 'bad email rejected');
    check(status(req('/sendmail.php', ['message' => 'short'] + $good + ['captcha' => answer()])[1]) === 'invalid', 'short message rejected');
    [$body] = req('/contact.php');
    check(str_contains($body, 'value="Budi"'), 'typed values come back after an error');
    check(status(req('/sendmail.php', $good + ['captcha' => answer()])[1]) === 'error', 'mail failure is reported, not "sent"');
    check(status(req('/sendmail.php', $good + ['captcha' => answer()])[1]) === 'error', '5th counted attempt still allowed (honeypot hits do not count)');
    check(status(req('/sendmail.php', $good + ['captcha' => answer()])[1]) === 'limit', '6th counted attempt from one IP blocked');

    // A storage folder that cannot be written must not stop the form.
    array_map('unlink', glob("$tmp/storage/ratelimit/*"));
    rmdir("$tmp/storage/ratelimit");
    file_put_contents("$tmp/storage/ratelimit", 'not a folder');
    check(status(req('/sendmail.php', $good + ['captcha' => answer()])[1]) === 'error', 'broken storage skips the limit and still tries to send');
} finally {
    proc_terminate($server);
    exec('rm -rf ' . escapeshellarg($tmp));
}
echo "ok\n";
