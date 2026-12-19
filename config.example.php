<?php
// Copy to config.php on the server and fill in. config.php is in .gitignore: never commit it.
return [
    'smtp_host' => 'mail.jasakiriminternasional.id',
    'smtp_user' => 'noreply@jasakiriminternasional.id',
    'smtp_pass' => 'CHANGE_ME',
    'smtp_port' => 465,

    'from_email' => 'noreply@jasakiriminternasional.id',
    'from_name'  => 'PT. SHIRO XPRESS INTERNATIONAL',
    'to'  => ['cs@jasakiriminternasional.id'],
    'cc'  => [],
    'bcc' => [],

    // Spam protection
    'rate_max'    => 20,    // attempts per IP (failed ones count too; an office can share one IP) ...
    'rate_window' => 3600,  // ... in this many seconds
    'min_seconds' => 3,     // a human needs at least this long to fill the form
    'rate_dir'    => __DIR__ . '/storage/ratelimit',
];
