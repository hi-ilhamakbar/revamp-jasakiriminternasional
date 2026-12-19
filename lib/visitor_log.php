<?php
// Visitor log: one JSON line per page view in storage/visits/YYYY-MM-DD.log, deleted after 90 days.
// Location and provider come from local MaxMind GeoLite2 files, so visitor IPs are never sent to anyone.

const VISIT_DIR = __DIR__ . '/../storage/visits';
const GEO_DIR = __DIR__ . '/../storage/geoip';
const VISIT_KEEP_DAYS = 90;

function geo_lookup(string $ip): array
{
    $out = ['country' => '', 'city' => '', 'region' => '', 'isp' => ''];
    if (!filter_var($ip, FILTER_VALIDATE_IP)) return $out;
    $city = GEO_DIR . '/GeoLite2-City.mmdb';
    $asn = GEO_DIR . '/GeoLite2-ASN.mmdb';
    if (!is_file($city) && !is_file($asn)) return $out;

    spl_autoload_register(function ($class) {
        $f = __DIR__ . '/maxmind/' . str_replace('\\', '/', $class) . '.php';
        if (str_starts_with($class, 'MaxMind\\Db\\') && is_file($f)) require $f;
    });
    if (is_file($city)) {
        $r = new MaxMind\Db\Reader($city);
        $d = $r->get($ip) ?? [];
        $r->close();
        $out['country'] = $d['country']['names']['en'] ?? '';
        $out['region'] = $d['subdivisions'][0]['names']['en'] ?? '';
        $out['city'] = $d['city']['names']['en'] ?? '';
    }
    if (is_file($asn)) {
        $r = new MaxMind\Db\Reader($asn);
        $d = $r->get($ip) ?? [];
        $r->close();
        $out['isp'] = $d['autonomous_system_organization'] ?? '';
    }
    return $out;
}

function visit_purge(string $dir, int $keepDays, int $now): void
{
    $cutoff = date('Y-m-d', $now - $keepDays * 86400);
    foreach (glob("$dir/*.log") ?: [] as $f) {
        if (basename($f, '.log') < $cutoff) unlink($f);
    }
}

// Never breaks the page: any failure is only written to the PHP error log.
function log_visit(?string $dir = null, ?int $now = null): void
{
    try {
        $dir ??= VISIT_DIR;
        $now ??= time();
        if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) return;

        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $file = "$dir/" . date('Y-m-d', $now) . '.log';
        if (!is_file($file)) visit_purge($dir, VISIT_KEEP_DAYS, $now); // first visit of the day cleans up
        if (is_file($file) && filesize($file) > 20_000_000) return; // a bot flood must not fill the disk

        $line = ['time' => date('c', $now), 'ip' => $ip] + geo_lookup($ip) + [
            'page' => mb_substr($_SERVER['REQUEST_URI'] ?? '', 0, 300),
            'referrer' => mb_substr($_SERVER['HTTP_REFERER'] ?? '', 0, 300),
            'user_agent' => mb_substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 300),
        ];
        file_put_contents($file, json_encode($line, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND | LOCK_EX);
    } catch (Throwable $e) {
        error_log('Visitor log failed: ' . $e->getMessage());
    }
}
