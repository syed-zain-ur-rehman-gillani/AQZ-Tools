<?php
require_once __DIR__ . '/includes/auth.php';
// Require a valid CSRF token so a cross-site <img>/link can't force-logout the
// admin. The logout links in the panel carry ?_token=<csrf>.
if (!csrf_check($_GET['_token'] ?? '')) {
    header('Location: ' . url('/admin/'));
    exit;
}
admin_logout();
header('Location: ' . url('/admin/login.php'));
exit;
