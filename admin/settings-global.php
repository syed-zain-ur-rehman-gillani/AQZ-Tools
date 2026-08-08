<?php
/**
 * Admin → Settings → Global Settings
 * Manage site-wide configuration
 */

require_once __DIR__ . '/includes/auth.php';
admin_require_login(); // enforce login before any output/mutation (security)
require_once __DIR__ . '/../includes/db.php';

$admin_page  = 'settings-global';
$admin_title = 'Global Settings';
$admin_crumbs = [
    ['name' => 'Home',              'url' => url('/admin/')],
    ['name' => 'Settings',          'url' => '#'],
    ['name' => 'Global Settings',   'url' => null],
];

/* POST: Update settings */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['_csrf'] ?? '')) {
        $_SESSION['aqz_flash'] = ['type' => 'error', 'message' => 'Session expired.'];
    } else {
        require_once __DIR__ . '/../includes/settings.php';

        $updates = [
            'general.site_name'        => $_POST['site_name'] ?? '',
            'general.site_title'       => $_POST['site_title'] ?? '',
            'general.site_description' => $_POST['site_description'] ?? '',
        ];

        foreach ($updates as $key => $value) {
            set_setting($key, $value);
        }

        $_SESSION['aqz_flash'] = ['type' => 'success', 'message' => '✓ Global settings saved.'];
    }
    header('Location: ' . url('/admin/settings-global.php'));
    exit;
}

require_once __DIR__ . '/../includes/settings.php';

include __DIR__ . '/includes/admin-header.php';
?>

<div class="ad-panel">
    <header class="ad-panel-head">
        <h2>Site Identity</h2>
        <p>Global configuration for your site.</p>
    </header>

    <form method="post" class="ad-form" style="padding: 22px 28px;">
        <?php csrf_field(); ?>

        <div class="ad-form-row">
            <div class="ad-form-col">
                <label class="ad-form-label">Site Name</label>
                <input class="ad-form-input" type="text" name="site_name"
                       value="<?= e(setting('general.site_name', 'AQZTools')) ?>" required />
                <small>Your brand name (appears in header, footer, tab title)</small>
            </div>
            <div class="ad-form-col">
                <label class="ad-form-label">Site Title</label>
                <input class="ad-form-input" type="text" name="site_title"
                       value="<?= e(setting('general.site_title', 'Free Online Tools')) ?>" />
                <small>Tagline (appears under logo)</small>
            </div>
        </div>

        <div class="ad-form-row">
            <label class="ad-form-label">Site Description</label>
            <textarea class="ad-form-input" name="site_description" rows="2"><?= e(setting('general.site_description', '')) ?></textarea>
            <small>What your site is about (used in SEO meta tags)</small>
        </div>

        <div style="margin-top: 24px; display: flex; gap: 12px;">
            <button type="submit" class="ad-btn primary">💾 Save Settings</button>
            <a href="<?= e(url('/admin/')) ?>" class="ad-btn">Cancel</a>
        </div>
    </form>
</div>

<?php include __DIR__ . '/includes/admin-footer.php'; ?>
