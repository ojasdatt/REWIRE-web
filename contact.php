<?php
/**
 * REWIRE contact form handler for Hostinger.
 * Put this file next to index.html in public_html.
 *
 * ============ SETTINGS: change these two lines ============
 * TO_EMAIL:   where form messages go.
 * FROM_EMAIL: an address on your own domain (create it in hPanel > Emails).
 *             Change this once the domain is chosen.
 *             Hostinger may block or spam-folder mail sent "from" other domains.
 */
const TO_EMAIL   = 'ojasdatt@outlook.com';
const FROM_EMAIL = 'no-reply@yourdomain.com';  // PLACEHOLDER
// ==========================================================

const SUBJECT_PREFIX = 'REWIRE website';
const BACK_TO        = 'index.html';
const OFFERS         = ['Not sure yet', 'Learn', 'Run', 'Play'];

$wantsJson = isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false;

function finish(bool $ok, string $error = ''): void {
    global $wantsJson;
    if ($wantsJson) {
        header('Content-Type: application/json; charset=utf-8');
        if (!$ok) http_response_code(400);
        echo json_encode(['ok' => $ok, 'error' => $error]);
    } else {
        header('Location: ' . BACK_TO . '?sent=' . ($ok ? '1' : '0') . '#contact', true, 303);
    }
    exit;
}

// Only accept form posts
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: ' . BACK_TO, true, 303);
    exit;
}

// Honeypot: real people never fill this hidden field. Pretend it worked.
if (!empty($_POST['website'])) {
    finish(true);
}

// Clean a one-line field: trim, drop tags, control characters and line breaks, cap the length
function clean_line(string $key, int $max): string {
    $v = trim((string)($_POST[$key] ?? ''));
    $v = strip_tags($v);
    $v = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $v);
    return mb_substr($v, 0, $max);
}

$name    = clean_line('name', 100);
$email   = clean_line('email', 200);
$company = clean_line('company', 150);
$offer   = clean_line('offer', 40);
$message = trim(strip_tags((string)($_POST['message'] ?? '')));
$message = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]+/u', '', $message);
$message = mb_substr($message, 0, 5000);

// Check the fields
if ($name === '' || $message === '') {
    finish(false, 'Please add your name and a short message.');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    finish(false, 'That email looks off. Check for a typo.');
}
if (!in_array($offer, OFFERS, true)) {
    $offer = 'Not sure yet';
}

// Build the email
$subject = SUBJECT_PREFIX . ': ' . $offer . ' from ' . $name;
$body  = "New message from the REWIRE website\n\n";
$body .= "Name:     {$name}\n";
$body .= "Email:    {$email}\n";
$body .= "Company:  " . ($company !== '' ? $company : '(not given)') . "\n";
$body .= "Interest: {$offer}\n\n";
$body .= "Message:\n{$message}\n";

$headers  = 'From: REWIRE website <' . FROM_EMAIL . ">\r\n";
$headers .= 'Reply-To: ' . $email . "\r\n";
$headers .= "MIME-Version: 1.0\r\n";
$headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

$encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';

if (@mail(TO_EMAIL, $encodedSubject, $body, $headers)) {
    finish(true);
}
finish(false, 'That didn’t send. Please try again in a minute.');
