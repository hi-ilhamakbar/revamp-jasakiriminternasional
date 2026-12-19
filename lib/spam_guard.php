<?php
// Anti-spam helpers for the contact form: session captcha, minimum fill time, per-IP rate limit.

function guard_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'use_strict_mode' => true,
    ]);
}

// Stores a new answer in the session and returns the question to show.
// shortcut: a text math captcha stops generic bots, not targeted ones; switch to Cloudflare Turnstile if spam still gets through.
function captcha_new(): string
{
    $a = random_int(1, 9);
    $b = random_int(1, 9);
    $_SESSION['captcha'] = (string) ($a + $b);
    $_SESSION['form_started'] = time();
    return "$a + $b";
}

// One-time check: the answer is removed from the session whatever the result.
function captcha_check(string $answer, int $minSeconds): bool
{
    $expected = $_SESSION['captcha'] ?? null;
    $started = $_SESSION['form_started'] ?? 0;
    unset($_SESSION['captcha'], $_SESSION['form_started']);
    if ($expected === null || time() - $started < $minSeconds) return false;
    return hash_equals($expected, trim($answer));
}

// REMOTE_ADDR only: X-Forwarded-For is set by the client and can be faked.
function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

// Records one attempt for $ip. Returns true when the IP already made $max attempts in the last $window seconds.
function rate_limited(string $ip, int $max, int $window, string $dir): bool
{
    if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
        throw new RuntimeException("Cannot create rate limit dir $dir");
    }
    // Drop other IPs' files once their window has passed, so nothing is kept longer than $window.
    foreach (glob("$dir/*.json") ?: [] as $old) {
        if (filemtime($old) < time() - $window) @unlink($old);
    }
    $fh = fopen($dir . '/' . hash('sha256', $ip) . '.json', 'c+');
    if (!$fh) throw new RuntimeException('Cannot open rate limit file');
    flock($fh, LOCK_EX);
    $now = time();
    $hits = json_decode(stream_get_contents($fh) ?: '[]', true) ?: [];
    $hits = array_values(array_filter($hits, fn($t) => is_int($t) && $t > $now - $window));
    $limited = count($hits) >= $max;
    if (!$limited) $hits[] = $now;
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, json_encode($hits));
    flock($fh, LOCK_UN);
    fclose($fh);
    return $limited;
}
