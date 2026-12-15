<?php
// Owner-only page to approve or delete a pending public comment.
ob_start();
error_reporting(0);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', dirname(__FILE__) . '/anon-comment-debug.log');

require_once dirname(__FILE__) . '/Idno/start.php';

$site = \Idno\Core\Idno::site();

function mod_page($html)
{
    ob_end_clean();
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Moderate comment</title>'
        . '<meta name="viewport" content="width=device-width, initial-scale=1"></head>'
        . '<body style="font-family:sans-serif;max-width:40em;margin:2em auto;padding:0 1em">' . $html . '</body></html>';
    exit;
}

$base = $site->config()->getDisplayURL();
$id   = isset($_REQUEST['id']) ? (string) $_REQUEST['id'] : '';
if (!preg_match('/^[a-f0-9]{32}$/', $id)) {
    mod_page('<p>Not found.</p>');
}

if (!$site->session()->isLoggedIn() || !$site->session()->currentUser()->isAdmin()) {
    mod_page('<p>Sign in as the site owner, then open this link again.</p><p><a href="'
        . htmlspecialchars($base . 'session/login') . '">Sign in</a></p>');
}

$dir  = realpath(dirname(__FILE__, 2) . '/../pending-comments');
$file = $dir !== false ? $dir . '/' . $id . '.json' : '';
$rec  = ($file !== '' && is_file($file)) ? json_decode((string) file_get_contents($file), true) : null;
if (!is_array($rec)) {
    mod_page('<p>This comment was already handled, or does not exist.</p>');
}

$secret = (string) $site->config()->site_secret;
$token  = hash_hmac('sha256', 'moderate|' . $id, $secret);
$e      = function ($s) {
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($token, (string) ($_POST['token'] ?? ''))) {
        mod_page('<p>Invalid request.</p>');
    }
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'approve') {
        $entry = \Idno\Common\Entity::getByUUID($rec['object']);
        if (empty($entry)) {
            mod_page('<p>The post no longer exists.</p>');
        }
        class MinimalModeratePage extends \Idno\Common\Page {}
        $site->setCurrentPage(new MinimalModeratePage());
        if ($entry->addAnnotation('reply', $rec['name'], '', '', $rec['comment'])) {
            @unlink($file);
            mod_page('<p>Approved and published.</p><p><a href="' . $e($rec['post']) . '#comments">View the post</a></p>');
        }
        mod_page('<p>Could not publish the comment. It is still pending.</p>');
    }
    if ($action === 'delete') {
        @unlink($file);
        mod_page('<p>Deleted.</p>');
    }
    mod_page('<p>Unknown action.</p>');
}

mod_page(
    '<h2>Comment awaiting approval</h2>'
    . '<p>On: <a href="' . $e($rec['post']) . '">' . $e($rec['post']) . '</a></p>'
    . '<p><strong>' . $e($rec['name']) . '</strong>' . ($rec['email'] !== '' ? ' &lt;' . $e($rec['email']) . '&gt;' : '') . '</p>'
    . '<blockquote style="border-left:3px solid #ccc;margin:1em 0;padding:0 1em;white-space:pre-wrap">' . $e($rec['comment']) . '</blockquote>'
    . '<form method="post" style="display:inline"><input type="hidden" name="id" value="' . $e($id) . '">'
    . '<input type="hidden" name="token" value="' . $e($token) . '">'
    . '<button name="action" value="approve" style="padding:.5em 1em">Approve</button> '
    . '<button name="action" value="delete" style="padding:.5em 1em">Delete</button></form>'
    . '<p style="color:#666;font-size:.9em">The commenter\'s email is shown only here and is not published.</p>'
);
