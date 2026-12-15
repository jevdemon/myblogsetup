<?php
// Public comment form handler. Saves a comment as PENDING (outside the web root)
// and emails the site owner a moderation link. Nothing is published until approved.
ob_start();
error_reporting(0);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', dirname(__FILE__) . '/anon-comment-debug.log');

require_once dirname(__FILE__) . '/Idno/start.php';

function ac_done($url, $flag)
{
    ob_end_clean();
    header('Location: ' . $url . (strpos($url, '?') === false ? '?' : '&') . 'comment=' . $flag . '#public-comment');
    exit;
}

function ac_fail($code, $msg)
{
    ob_end_clean();
    http_response_code($code);
    header('Content-Type: text/plain; charset=UTF-8');
    echo $msg;
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ac_fail(405, 'POST only.');
}

$site   = \Idno\Core\Idno::site();
$secret = (string) $site->config()->site_secret;
if ($secret === '') {
    ac_fail(500, 'Comments are not configured.');
}

$uuid    = isset($_POST['object']) ? (string) $_POST['object'] : '';
$name    = trim(isset($_POST['name']) ? (string) $_POST['name'] : '');
$email   = trim(isset($_POST['email']) ? (string) $_POST['email'] : '');
$comment = trim(isset($_POST['body']) ? (string) $_POST['body'] : '');
$trap    = isset($_POST['website']) ? (string) $_POST['website'] : '';
$ts      = isset($_POST['ts']) ? (int) $_POST['ts'] : 0;
$sig     = isset($_POST['sig']) ? (string) $_POST['sig'] : '';

$entry = $uuid !== '' ? \Idno\Common\Entity::getByUUID($uuid) : null;
if (empty($entry) || $entry->access !== 'PUBLIC') {
    ac_fail(404, 'Post not found.');
}
$postUrl = $entry->getDisplayURL();

// Hidden spam trap: bots fill it in. Pretend success so they do not retry.
if ($trap !== '') {
    ac_done($postUrl, 'pending');
}

// Form must have been loaded between 4 seconds and 24 hours ago, and not forged.
$expected = hash_hmac('sha256', $uuid . '|' . $ts, $secret);
if (!hash_equals($expected, $sig) || (time() - $ts) < 4 || (time() - $ts) > 86400) {
    ac_done($postUrl, 'retry');
}

// Basic validation.
$nameLen = mb_strlen($name);
$bodyLen = mb_strlen($comment);
if ($nameLen < 1 || $nameLen > 80 || $bodyLen < 2 || $bodyLen > 5000) {
    ac_done($postUrl, 'invalid');
}
if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 200)) {
    ac_done($postUrl, 'invalid');
}
if (preg_match_all('~https?://|www\.~i', $comment) > 2) {
    ac_done($postUrl, 'invalid'); // link spam
}

// Pending store, outside public_html.
$dir = dirname(__FILE__, 2) . '/../pending-comments';
if (!is_dir($dir)) {
    @mkdir($dir, 0700, true);
}
$dir = realpath($dir);
if ($dir === false || !is_writable($dir)) {
    ac_fail(500, 'Comment storage is unavailable.');
}

// Rate limits: 5 pending per visitor per hour, 200 pending in total.
$ipHash = hash_hmac('sha256', (string) $_SERVER['REMOTE_ADDR'], $secret);
$total  = 0;
$mine   = 0;
foreach (glob($dir . '/*.json') as $f) {
    $total++;
    $d = json_decode((string) @file_get_contents($f), true);
    if (is_array($d) && ($d['ip'] ?? '') === $ipHash && (time() - (int) ($d['time'] ?? 0)) < 3600) {
        $mine++;
    }
}
if ($total >= 200 || $mine >= 5) {
    ac_fail(429, 'Too many comments right now. Please try again later.');
}

$id = bin2hex(random_bytes(16));
$record = [
    'id'      => $id,
    'object'  => $uuid,
    'post'    => $postUrl,
    'name'    => $name,
    'email'   => $email,
    'comment' => $comment,
    'time'    => time(),
    'ip'      => $ipHash,
];
if (file_put_contents($dir . '/' . $id . '.json', json_encode($record), LOCK_EX) === false) {
    ac_fail(500, 'Could not save the comment.');
}
@chmod($dir . '/' . $id . '.json', 0600);

// Tell the owner.
try {
    $owner = $entry->getOwner();
    if (!empty($owner) && !empty($owner->email)) {
        $link  = $site->config()->getDisplayURL() . 'anon-comment-moderate.php?id=' . $id;
        $mail  = new \Idno\Core\Email();
        $mail->setSubject('Comment awaiting approval from ' . preg_replace('/[\r\n]+/', ' ', $name));
        $mail->addTo($owner->email);
        $mail->setTextBody(
            "New comment on: " . $postUrl . "\n\n"
            . "From: " . $name . ($email !== '' ? " <" . $email . ">" : "") . "\n\n"
            . $comment . "\n\n"
            . "Approve or delete (you must be signed in): " . $link . "\n"
        );
        $mail->send();
    }
} catch (\Throwable $e) {
    error_log('anon-comment mail failed: ' . $e->getMessage());
}

ac_done($postUrl, 'pending');
