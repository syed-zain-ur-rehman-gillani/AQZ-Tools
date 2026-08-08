<?php
/**
 * POST-only tool admin actions.
 *
 * Operations:
 *   toggle  → flip status between active and inactive (regenerates .htaccess)
 */
require_once __DIR__ . '/includes/auth.php';
admin_require_login(); // enforce login before any output/mutation (security)

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . url('/admin/tools.php'));
    exit;
}

if (!csrf_check($_POST['_csrf'] ?? '')) {
    $_SESSION['aqz_flash'] = ['type' => 'error', 'message' => 'Session expired. Please try again.'];
    header('Location: ' . url('/admin/tools.php'));
    exit;
}

$id = trim((string) ($_POST['id'] ?? ''));
$op = trim((string) ($_POST['op'] ?? ''));

$tool = $id !== '' ? tool_get($id) : null;
if (!$tool) {
    $_SESSION['aqz_flash'] = ['type' => 'error', 'message' => "Tool '{$id}' not found."];
    header('Location: ' . url('/admin/tools.php'));
    exit;
}

if ($op === 'toggle') {
    $new_status = ($tool['status'] ?? 'active') === 'active' ? 'inactive' : 'active';
    $r = tool_save([
        '_original_id' => $id,
        'id'           => $id,
        'status'       => $new_status,
    ]);
    if ($r === true) {
        $_SESSION['aqz_flash'] = [
            'type'    => 'success',
            'message' => "Tool '{$tool['name']}' is now {$new_status}.",
        ];
    } else {
        $_SESSION['aqz_flash'] = ['type' => 'error', 'message' => is_string($r) ? $r : 'Failed to update.'];
    }
} else {
    $_SESSION['aqz_flash'] = ['type' => 'error', 'message' => "Unknown operation: {$op}"];
}

header('Location: ' . admin_safe_referer(url('/admin/tools.php')));
exit;
