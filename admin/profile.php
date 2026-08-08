<?php
require_once __DIR__ . '/includes/auth.php';
admin_require_login(); // enforce login before any output/mutation (security)

$admin_page  = 'profile';
$admin_title = 'Profile & Security';
$admin_crumbs = [
    ['name' => 'Home',    'url' => url('/admin/')],
    ['name' => 'Profile', 'url' => null],
];

$current_user = setting('admin.username', 'admin');
$errors = [];
$which  = '';     // remembers which form ran ('username' | 'password') for inline highlight

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['_csrf'] ?? '')) {
        $errors[] = 'Session expired. Please try again.';
    } else {
        $form = (string) ($_POST['form'] ?? '');

        if ($form === 'username') {
            $which        = 'username';
            $current_pwd  = (string) ($_POST['current_password'] ?? '');
            $new_username = trim((string) ($_POST['new_username'] ?? ''));

            if (!admin_verify_password($current_pwd)) {
                $errors[] = 'Current password is incorrect.';
            } else {
                $r = admin_update_credentials($new_username, null);
                if ($r === true) {
                    $_SESSION['aqz_flash'] = ['type' => 'success', 'message' => 'Username updated to "' . $new_username . '".'];
                    header('Location: ' . url('/admin/profile.php'));
                    exit;
                }
                $errors[] = is_string($r) ? $r : 'Failed to update username.';
            }
        }
        elseif ($form === 'password') {
            $which        = 'password';
            $current_pwd  = (string) ($_POST['current_password'] ?? '');
            $new_pwd      = (string) ($_POST['new_password']     ?? '');
            $confirm_pwd  = (string) ($_POST['confirm_password'] ?? '');

            if (!admin_verify_password($current_pwd)) {
                $errors[] = 'Current password is incorrect.';
            } elseif ($new_pwd !== $confirm_pwd) {
                $errors[] = 'New password and confirmation do not match.';
            } else {
                $r = admin_update_credentials(null, $new_pwd);
                if ($r === true) {
                    $_SESSION['aqz_flash'] = ['type' => 'success', 'message' => 'Password changed. Existing sessions in other browsers were invalidated.'];
                    header('Location: ' . url('/admin/profile.php'));
                    exit;
                }
                $errors[] = is_string($r) ? $r : 'Failed to update password.';
            }
        }
    }
}

include __DIR__ . '/includes/admin-header.php';
?>

<div class="ad-profile-grid">

    <!-- ════ PROFILE — change username ════ -->
    <section class="ad-panel">
        <header class="ad-panel-head">
            <h2>Profile</h2>
            <p>Change your admin display name. You'll log in with the new name immediately.</p>
        </header>

        <?php if ($errors && $which === 'username'): ?>
        <div class="ad-flash ad-flash-error" style="margin: 0 28px 0 28px;">
            <span><?= htmlspecialchars(implode(' · ', $errors)) ?></span>
        </div>
        <?php endif; ?>

        <form method="post" action="" class="ad-form" style="padding: 22px 28px 28px;">
            <?php csrf_field(); ?>
            <input type="hidden" name="form" value="username">

            <div class="ad-form-row" style="grid-template-columns: 180px 1fr;">
                <label class="ad-form-label">Current username</label>
                <input class="ad-form-input" type="text" value="<?= htmlspecialchars($current_user) ?>" disabled>
            </div>

            <div class="ad-form-row" style="grid-template-columns: 180px 1fr;">
                <label class="ad-form-label" for="username_new">New username <span class="req">*</span></label>
                <input class="ad-form-input" type="text" id="username_new" name="new_username"
                       required minlength="3" maxlength="32"
                       pattern="[A-Za-z0-9._\-]+"
                       autocomplete="username"
                       value="<?= htmlspecialchars($_POST['new_username'] ?? $current_user) ?>">
            </div>

            <div class="ad-form-row" style="grid-template-columns: 180px 1fr;">
                <label class="ad-form-label" for="username_pwd">Current password <span class="req">*</span></label>
                <input class="ad-form-input" type="password" id="username_pwd" name="current_password"
                       required autocomplete="current-password" placeholder="••••••••">
            </div>

            <div class="ad-form-actions" style="padding-top: 8px;">
                <button type="submit" class="ad-btn primary">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="14" height="14"><polyline points="20 6 9 17 4 12"/></svg>
                    Update Username
                </button>
            </div>
        </form>
    </section>

    <!-- ════ SECURITY — change password ════ -->
    <section class="ad-panel">
        <header class="ad-panel-head">
            <h2>Security</h2>
            <p>Change your password. We require the current password and confirmation to prevent accidental changes.</p>
        </header>

        <?php if ($errors && $which === 'password'): ?>
        <div class="ad-flash ad-flash-error" style="margin: 0 28px 0 28px;">
            <span><?= htmlspecialchars(implode(' · ', $errors)) ?></span>
        </div>
        <?php endif; ?>

        <form method="post" action="" class="ad-form" style="padding: 22px 28px 28px;">
            <?php csrf_field(); ?>
            <input type="hidden" name="form" value="password">

            <div class="ad-form-row" style="grid-template-columns: 180px 1fr;">
                <label class="ad-form-label" for="pwd_current">Current password <span class="req">*</span></label>
                <input class="ad-form-input" type="password" id="pwd_current" name="current_password"
                       required autocomplete="current-password" placeholder="••••••••">
            </div>

            <div class="ad-form-row" style="grid-template-columns: 180px 1fr;">
                <label class="ad-form-label" for="pwd_new">
                    New password <span class="req">*</span>
                    <small>Min 8 characters.</small>
                </label>
                <input class="ad-form-input" type="password" id="pwd_new" name="new_password"
                       required minlength="8" autocomplete="new-password" placeholder="••••••••"
                       data-pwd-source>
            </div>

            <div class="ad-form-row" style="grid-template-columns: 180px 1fr;">
                <label class="ad-form-label" for="pwd_confirm">Confirm new password <span class="req">*</span></label>
                <input class="ad-form-input" type="password" id="pwd_confirm" name="confirm_password"
                       required minlength="8" autocomplete="new-password" placeholder="••••••••"
                       data-pwd-confirm>
                <span class="ad-form-row-empty"></span>
                <small class="ad-help" data-pwd-feedback></small>
            </div>

            <div class="ad-form-actions" style="padding-top: 8px;">
                <button type="submit" class="ad-btn primary" data-pwd-submit>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="14" height="14"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                    Change Password
                </button>
            </div>
        </form>
    </section>

    <!-- ════ SESSION — last login info ════ -->
    <section class="ad-panel">
        <header class="ad-panel-head">
            <h2>Session</h2>
            <p>Active session info and quick actions.</p>
        </header>
        <div class="ad-form" style="padding: 22px 28px 24px; grid-template-columns: 1fr;">
            <div class="ad-info-card">
                <strong>Logged in as:</strong> <code><?= htmlspecialchars($current_user) ?></code><br>
                <strong>Login at:</strong>
                <?= htmlspecialchars(date('M j, Y · H:i:s', $_SESSION['aqz_admin_login_at'] ?? time())) ?>
                <em>(<?= htmlspecialchars(time_ago(date('Y-m-d H:i:s', $_SESSION['aqz_admin_login_at'] ?? time()))) ?>)</em><br>
                <strong>Session ID:</strong> <code><?= htmlspecialchars(substr(session_id(), 0, 12)) ?>…</code>
            </div>
            <div class="ad-form-actions" style="padding-top: 4px;">
                <a class="ad-btn ad-btn-danger" href="<?= htmlspecialchars(url('/admin/logout.php') . '?_token=' . urlencode(csrf_token())) ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" width="14" height="14"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                    Sign out
                </a>
            </div>
        </div>
    </section>

</div>

<script>
// Live "passwords match" feedback
(() => {
    const a  = document.querySelector('[data-pwd-source]');
    const b  = document.querySelector('[data-pwd-confirm]');
    const fb = document.querySelector('[data-pwd-feedback]');
    const sb = document.querySelector('[data-pwd-submit]');
    if (!a || !b || !fb || !sb) return;
    const sync = () => {
        if (!a.value && !b.value) { fb.textContent = ''; fb.className = 'ad-help'; return; }
        if (a.value.length < 8)   { fb.textContent = 'Password must be at least 8 characters.'; fb.className = 'ad-help warn'; return; }
        if (a.value !== b.value)  { fb.textContent = "Passwords don't match yet."; fb.className = 'ad-help warn'; return; }
        fb.textContent = '✓ Passwords match.'; fb.className = 'ad-help ok';
    };
    a.addEventListener('input', sync);
    b.addEventListener('input', sync);
})();
</script>

<?php include __DIR__ . '/includes/admin-footer.php'; ?>
