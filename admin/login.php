<?php
require_once __DIR__ . '/includes/auth.php';

// Already logged in? Skip login.
if (admin_is_logged_in()) {
    header('Location: ' . url('/admin/'));
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['_csrf'] ?? '')) {
        $error = 'Session expired. Please try again.';
    } else {
        $u = trim((string) ($_POST['username'] ?? ''));
        $p = (string) ($_POST['password'] ?? '');
        if (admin_login($u, $p)) {
            admin_redirect_after_login();
        } else {
            $error = 'Invalid username or password.';
            // Brief delay to slow down brute force
            usleep(300000);
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Admin Login — <?= htmlspecialchars(SITE_NAME) ?></title>
    <meta name="robots" content="noindex, nofollow">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= htmlspecialchars(asset_url('/admin/assets/admin.css')) ?>">
    <?php admin_theme_style_tag(); ?>
</head>
<body class="ad-body ad-login-body">

<main class="ad-login-wrap">
    <form class="ad-login-card" method="post" action="">
        <div class="ad-login-head">
            <span class="ad-brand-mark big">AQ</span>
            <h1>Welcome back</h1>
            <p>Sign in to manage <?= htmlspecialchars(SITE_NAME) ?></p>
        </div>

        <?php if ($error): ?>
        <div class="ad-login-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <label class="ad-field">
            <span class="ad-field-label">Username</span>
            <input type="text"
                   name="username"
                   autocomplete="username"
                   autofocus
                   required
                   placeholder="admin"
                   value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" />
        </label>

        <label class="ad-field">
            <span class="ad-field-label">Password</span>
            <input type="password"
                   name="password"
                   autocomplete="current-password"
                   required
                   placeholder="••••••••" />
        </label>

        <?php csrf_field(); ?>

        <button type="submit" class="ad-login-submit">
            Sign In
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="14" height="14"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
        </button>

        <p class="ad-login-hint">
            Default: <strong>admin</strong> / <strong>admin123</strong> — change after first login.
        </p>
    </form>
    <p class="ad-login-foot">
        <a href="<?= htmlspecialchars(url('/index.php')) ?>">← Back to site</a>
    </p>
</main>

</body>
</html>
