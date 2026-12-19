<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/librarysmtp/autoload.php';
require __DIR__ . '/lib/spam_guard.php';
$cfg = require __DIR__ . '/config.php';

guard_session();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: contact');
    exit;
}

$limits = ['name' => 100, 'email' => 150, 'tel' => 30, 'subject' => 150, 'message' => 5000];
$f = [];
foreach ($limits as $k => $max) {
    $v = $_POST[$k] ?? '';
    $f[$k] = is_string($v) ? mb_substr(trim($v), 0, $max) : '';
}

// Status codes only in the URL, never customer data. Typed values go back through the session.
function back(string $status, array $old = []): never
{
    if ($old) $_SESSION['old'] = $old;
    header("Location: contact?status=$status#form", true, 303);
    exit;
}

// Honeypot: humans never see this field. Pretend success so bots don't adapt.
// Its name means nothing to autofill, so browsers and password managers leave it empty.
if (($_POST['hp_x7'] ?? '') !== '') {
    error_log('Contact form honeypot hit from ' . client_ip());
    back('sent');
}

// A broken storage folder must not stop real messages: the captcha still protects the form.
try {
    if (rate_limited(client_ip(), $cfg['rate_max'], $cfg['rate_window'], $cfg['rate_dir'])) back('limit', $f);
} catch (RuntimeException $ex) {
    error_log('Contact form rate limit skipped: ' . $ex->getMessage());
}

$answer = $_POST['captcha'] ?? '';
if (!captcha_check(is_string($answer) ? $answer : '', $cfg['min_seconds'])) back('captcha', $f);

if ($f['name'] === '' || $f['subject'] === '' || mb_strlen($f['message']) < 10
    || !filter_var($f['email'], FILTER_VALIDATE_EMAIL)
    || ($f['tel'] !== '' && !preg_match('/^[0-9 +()\-]{6,30}$/', $f['tel']))) {
    back('invalid', $f);
}

$e = array_map(fn($v) => htmlspecialchars($v, ENT_QUOTES, 'UTF-8'), $f);
date_default_timezone_set('Asia/Jakarta');

$mail = new PHPMailer(true);
try {
    $mail->isSMTP();
    $mail->Host       = $cfg['smtp_host'];
    $mail->SMTPAuth   = true;
    $mail->Username   = $cfg['smtp_user'];
    $mail->Password   = $cfg['smtp_pass'];
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
    $mail->Port       = $cfg['smtp_port'];
    $mail->CharSet    = 'UTF-8';

    $mail->setFrom($cfg['from_email'], $cfg['from_name']);
    foreach ($cfg['to'] as $a)  $mail->addAddress($a);
    foreach ($cfg['cc'] as $a)  $mail->addCC($a);
    foreach ($cfg['bcc'] as $a) $mail->addBCC($a);
    $mail->addReplyTo($f['email'], $f['name']); // "Reply" in the inbox answers the customer

    $mail->isHTML(true);
    $mail->Subject = '[Website] ' . preg_replace('/[\r\n]+/', ' ', $f['subject']);
    $mail->Body = '<p>New message from the website contact form on <b>' . date('l, d F Y \a\t H:i') . ' WIB</b></p>'
        . "<p><b>Name:</b> {$e['name']}<br><b>Email:</b> {$e['email']}<br><b>Phone:</b> {$e['tel']}<br><b>Subject:</b> {$e['subject']}</p>"
        . '<p><b>Message:</b><br>' . nl2br($e['message']) . '</p>';
    $mail->AltBody = "Name: {$f['name']}\nEmail: {$f['email']}\nPhone: {$f['tel']}\nSubject: {$f['subject']}\n\n{$f['message']}";

    $mail->send();
} catch (Exception $ex) {
    error_log('Contact form mail failed: ' . $mail->ErrorInfo);
    back('error', $f);
}

back('sent');
