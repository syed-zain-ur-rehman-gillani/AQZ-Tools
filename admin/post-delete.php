<?php
/**
 * POST-only delete endpoint. Always responds with a redirect back to the
 * posts list so direct GETs and refreshes can't trigger destructive actions.
 */
require_once __DIR__ . '/includes/auth.php';
admin_require_login(); // enforce login before any output/mutation (security)

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . url('/admin/posts.php'));
    exit;
}

if (!csrf_check($_POST['_csrf'] ?? '')) {
    $_SESSION['aqz_flash'] = ['type' => 'error', 'message' => 'Session expired. Please try again.'];
    header('Location: ' . url('/admin/posts.php'));
    exit;
}

$slug = trim((string) ($_POST['slug'] ?? ''));
if ($slug === '') {
    $_SESSION['aqz_flash'] = ['type' => 'error', 'message' => 'No post specified.'];
    header('Location: ' . url('/admin/posts.php'));
    exit;
}

$post = post_get($slug);
if (!$post) {
    $_SESSION['aqz_flash'] = ['type' => 'error', 'message' => "Post '{$slug}' not found (may already be deleted)."];
    header('Location: ' . url('/admin/posts.php'));
    exit;
}

if (post_delete($slug)) {
    $_SESSION['aqz_flash'] = [
        'type'    => 'success',
        'message' => 'Deleted "' . $post['title'] . '".',
    ];
} else {
    $_SESSION['aqz_flash'] = ['type' => 'error', 'message' => 'Failed to delete the post.'];
}

header('Location: ' . url('/admin/posts.php'));
exit;
