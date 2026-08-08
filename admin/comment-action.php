<?php
/**
 * POST-only comment moderation endpoint.
 *
 * Operations (op):
 *   approve  → set status to "approved"
 *   spam     → set status to "spam" (hidden from public, kept for review)
 *   delete   → permanently remove
 */
require_once __DIR__ . '/includes/auth.php';
admin_require_login(); // enforce login before any output/mutation (security)

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . url('/admin/comments.php'));
    exit;
}

if (!csrf_check($_POST['_csrf'] ?? '')) {
    $_SESSION['aqz_flash'] = ['type' => 'error', 'message' => 'Session expired. Please try again.'];
    header('Location: ' . url('/admin/comments.php'));
    exit;
}

$id   = trim((string) ($_POST['id']   ?? ''));
$post = trim((string) ($_POST['post'] ?? ''));
$op   = trim((string) ($_POST['op']   ?? ''));

if ($id === '' || $post === '' || $op === '') {
    $_SESSION['aqz_flash'] = ['type' => 'error', 'message' => 'Missing parameters.'];
    header('Location: ' . url('/admin/comments.php'));
    exit;
}

$result = false;
$msg    = '';
switch ($op) {
    case 'approve':
        $result = comment_set_status($post, $id, 'approved');
        $msg    = $result ? 'Comment approved.' : 'Could not approve comment.';
        break;
    case 'spam':
        $result = comment_set_status($post, $id, 'spam');
        $msg    = $result ? 'Comment marked as spam.' : 'Could not flag as spam.';
        break;
    case 'delete':
        $result = comment_delete($post, $id);
        $msg    = $result ? 'Comment deleted.' : 'Could not delete comment.';
        break;
    default:
        $msg = 'Unknown operation: ' . $op;
}

$_SESSION['aqz_flash'] = ['type' => $result ? 'success' : 'error', 'message' => $msg];

// Bounce back to wherever they came from (preserves filters), but only if the
// referer is a same-origin admin URL — otherwise fall back to the comments list.
header('Location: ' . admin_safe_referer(url('/admin/comments.php')));
exit;
