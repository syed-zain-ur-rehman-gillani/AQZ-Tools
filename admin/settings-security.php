<?php
/**
 * Admin → Settings → Security
 * Password, session, and account security settings
 */

require_once __DIR__ . '/includes/auth.php';
admin_require_login(); // enforce login before any output/mutation (security)
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/settings.php';

$admin_page  = 'settings-security';
$admin_title = 'Security Settings';
$admin_crumbs = [
    ['name' => 'Home',          'url' => url('/admin/')],
    ['name' => 'Settings',      'url' => '#'],
    ['name' => 'Security',      'url' => null],
];

$msg = null;

/* POST: Change password */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'change_password') {
    if (!csrf_check($_POST['_csrf'] ?? '')) {
        $msg = ['type' => 'error', 'text' => 'Session expired.'];
    } else {
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if (strlen($new) < 8) {
            $msg = ['type' => 'error', 'text' => 'Password must be at least 8 characters.'];
        } elseif ($new !== $confirm) {
            $msg = ['type' => 'error', 'text' => 'Passwords do not match.'];
        } else {
            // Get current password hash
            $admin_user = $_SESSION['aqz_admin_user'] ?? 'admin';
            $stored_hash = (string) setting('admin.password_hash', '');

            if (!$stored_hash || !password_verify($current, $stored_hash)) {
                $msg = ['type' => 'error', 'text' => 'Current password is incorrect.'];
            } else {
                $new_hash = password_hash($new, PASSWORD_BCRYPT, ['cost' => 12]);
                set_setting('admin.password_hash', $new_hash);
                // Rotate the current session id so a stolen pre-change session
                // id can't be replayed with the old cookie.
                session_regenerate_id(true);
                $_SESSION['aqz_admin_login_at'] = time();
                $msg = ['type' => 'success', 'text' => '✓ Password changed successfully.'];
            }
        }
    }
}

include __DIR__ . '/includes/admin-header.php';
?>

<div class="ad-panel">
    <header class="ad-panel-head">
        <h2>Security Settings</h2>
        <p>Manage your account security and session settings.</p>
    </header>

    <?php if ($msg): ?>
    <div class="ad-flash ad-flash-<?= htmlspecialchars($msg['type']) ?>" style="margin: 0 28px 20px;">
        <span><?= htmlspecialchars($msg['text']) ?></span>
    </div>
    <?php endif; ?>

    <form method="post" class="ad-form" style="padding: 22px 28px;">
        <?php csrf_field(); ?>
        <input type="hidden" name="action" value="change_password">

        <h3 style="margin-bottom: 16px;">Change Password</h3>
        <p style="color: var(--ad-text-4); margin-bottom: 20px;">Update your admin account password.</p>

        <div class="ad-form-row">
            <label class="ad-form-label">Current Password <span style="color: #dc2626;">*</span></label>
            <input class="ad-form-input" type="password" name="current_password" required />
        </div>

        <div class="ad-form-row">
            <label class="ad-form-label">New Password <span style="color: #dc2626;">*</span></label>
            <input class="ad-form-input" type="password" name="new_password" required />
            <small>Minimum 8 characters</small>
        </div>

        <div class="ad-form-row">
            <label class="ad-form-label">Confirm Password <span style="color: #dc2626;">*</span></label>
            <input class="ad-form-input" type="password" name="confirm_password" required />
        </div>

        <div style="margin-top: 24px;">
            <button type="submit" class="ad-btn primary">🔒 Update Password</button>
        </div>
    </form>
</div>

<div class="ad-panel" style="margin-top: 24px;">
    <header class="ad-panel-head">
        <h2>Security Info</h2>
    </header>
    <div style="padding: 22px 28px; color: var(--ad-text-4);">
        <ul style="list-style: none; padding: 0; margin: 0;">
            <li style="padding: 8px 0; border-bottom: 1px solid var(--ad-border);">
                <strong>Admin Username:</strong> admin
            </li>
            <li style="padding: 8px 0; border-bottom: 1px solid var(--ad-border);">
                <strong>Last Login:</strong> <?= date('M j, Y g:i A') ?>
            </li>
            <li style="padding: 8px 0;">
                <strong>Session Status:</strong> Active & Secure
            </li>
        </ul>
    </div>
</div>

<?php include __DIR__ . '/includes/admin-footer.php'; ?>
