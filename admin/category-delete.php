<?php
/**
 * POST-only category delete endpoint.
 * Refuses deletion when posts still belong to the category — shows count
 * and asks the user to reassign first.
 */
require_once __DIR__ . '/includes/auth.php';
admin_require_login(); // enforce login before any output/mutation (security)

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . url('/admin/categories.php'));
    exit;
}

if (!csrf_check($_POST['_csrf'] ?? '')) {
    $_SESSION['aqz_flash'] = ['type' => 'error', 'message' => 'Session expired. Please try again.'];
    header('Location: ' . url('/admin/categories.php'));
    exit;
}

$slug = trim((string) ($_POST['slug'] ?? ''));
if ($slug === '') {
    $_SESSION['aqz_flash'] = ['type' => 'error', 'message' => 'No category specified.'];
    header('Location: ' . url('/admin/categories.php'));
    exit;
}

$cat = cat_get($slug);
if (!$cat) {
    $_SESSION['aqz_flash'] = ['type' => 'error', 'message' => "Category '{$slug}' not found."];
    header('Location: ' . url('/admin/categories.php'));
    exit;
}

$result = cat_delete($slug);

if ($result === true) {
    $_SESSION['aqz_flash'] = [
        'type'    => 'success',
        'message' => 'Deleted category "' . ($cat['name'] ?? $slug) . '".',
    ];
    header('Location: ' . url('/admin/categories.php'));
    exit;
}

if (is_int($result) && $result > 0) {
    $_SESSION['aqz_flash'] = [
        'type'    => 'error',
        'message' => "Cannot delete: {$result} " . ($result === 1 ? 'post is' : 'posts are') . " still using this category. Reassign them first.",
    ];
} else {
    $_SESSION['aqz_flash'] = ['type' => 'error', 'message' => 'Failed to delete the category.'];
}
header('Location: ' . url('/admin/category-edit.php') . '?slug=' . urlencode($slug));
exit;
