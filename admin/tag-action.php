<?php
/**
 * Admin → Tags action handler.
 *
 * Supported actions:
 *   action=delete       id=N              → delete one tag (cascades through posts.tags_json)
 *   action=bulk-delete  ids[]=N&ids[]=M   → delete multiple at once
 *
 * Create and rename happen on /admin/tag-edit.php (form-based).
 */
require_once __DIR__ . '/includes/auth.php';
admin_require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . url('/admin/tags.php'));
    exit;
}
if (!csrf_check($_POST['_csrf'] ?? '')) {
    $_SESSION['aqz_flash'] = ['type' => 'error', 'message' => 'Session expired. Try again.'];
    header('Location: ' . url('/admin/tags.php'));
    exit;
}

$action = (string) ($_POST['action'] ?? '');

if ($action === 'delete') {
    $id = (int) ($_POST['id'] ?? 0);
    if ($id > 0 && tag_db_delete($id)) {
        $_SESSION['aqz_flash'] = ['type' => 'success', 'message' => 'Tag deleted.'];
    } else {
        $_SESSION['aqz_flash'] = ['type' => 'error', 'message' => 'Tag not found or could not be deleted.'];
    }

} elseif ($action === 'bulk-delete') {
    $ids = array_filter(array_map('intval', (array) ($_POST['ids'] ?? [])));
    $n = 0;
    foreach ($ids as $id) {
        if (tag_db_delete($id)) $n++;
    }
    $_SESSION['aqz_flash'] = [
        'type'    => 'success',
        'message' => sprintf('Deleted %d tag%s.', $n, $n === 1 ? '' : 's'),
    ];

} else {
    $_SESSION['aqz_flash'] = ['type' => 'error', 'message' => 'Unknown action.'];
}

header('Location: ' . url('/admin/tags.php'));
exit;
