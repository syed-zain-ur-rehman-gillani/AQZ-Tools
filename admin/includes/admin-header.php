<?php
/**
 * Admin shell — top of every admin page.
 * Expects $admin_page = 'dashboard' | 'settings' | 'posts' | 'comments' | 'tools'
 * Optionally: $admin_title, $admin_crumbs (array of ['name', 'url'])
 */
require_once __DIR__ . '/auth.php';
admin_require_login();

$admin_page   = $admin_page   ?? 'dashboard';
$admin_title  = $admin_title  ?? 'Dashboard';
$admin_crumbs = $admin_crumbs ?? [['name' => 'Home', 'url' => url('/admin/')]];

// Add the current page as the last (non-link) crumb if not already present
if (count($admin_crumbs) === 1 || end($admin_crumbs)['name'] !== $admin_title) {
    $admin_crumbs[] = ['name' => $admin_title, 'url' => null];
}

// Show a flash message (set via $_SESSION before redirecting)
$flash = $_SESSION['aqz_flash'] ?? null;
unset($_SESSION['aqz_flash']);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= htmlspecialchars($admin_title) ?> — Admin · <?= htmlspecialchars(SITE_NAME) ?></title>
    <meta name="robots" content="noindex, nofollow">

    <!-- Poppins for the admin UI -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="<?= htmlspecialchars(asset_url('/admin/assets/admin.css')) ?>">
    <?php admin_theme_style_tag(); ?>
</head>
<body class="ad-body">

<!-- Mobile drawer toggle -->
<button type="button" class="ad-burger" data-ad-burger aria-label="Open menu">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="20" height="20"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
</button>

<!-- ════ SIDEBAR ════ -->
<aside class="ad-sidebar" data-ad-sidebar>
    <a class="ad-brand" href="<?= htmlspecialchars(url('/admin/')) ?>">
        <span class="ad-brand-mark">AQ</span>
        <span class="ad-brand-text">
            <strong><?= htmlspecialchars(SITE_NAME) ?></strong>
            <small>Admin Panel</small>
        </span>
    </a>

    <?php
    /**
     * Admin sidebar — data-driven.
     *
     * To add a new menu entry, drop a row into the section below.
     * Each row: 'key' (matches $admin_page for active state), 'label',
     * 'url', 'icon' (raw inline SVG), and optional 'target' / 'badge'.
     *
     * To add a NEW SECTION, just add a new key under $ad_nav.
     */
    $__pending = function_exists('comments_all_flat') ? count(comments_all_flat('pending')) : 0;
    $__new_messages = 0;
    if (db_available()) {
        try {
            $__new_messages = (int) db()->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'new'")->fetchColumn();
        } catch (Throwable) {
            // Table doesn't exist yet — no problem
        }
    }
    $ad_nav = [
        'Main' => [
            ['key' => 'dashboard', 'label' => 'Dashboard', 'url' => url('/admin/'),
             'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="18" height="18"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>'],
        ],
        'Content' => [
            ['key' => 'posts',      'label' => 'Posts',      'url' => url('/admin/posts.php'),
             'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="18" height="18"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>'],
            ['key' => 'categories', 'label' => 'Categories', 'url' => url('/admin/categories.php'),
             'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="18" height="18"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/></svg>'],
            ['key' => 'tags',       'label' => 'Tags',       'url' => url('/admin/tags.php'),
             'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="18" height="18"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>'],
            ['key' => 'tools',      'label' => 'Tools',      'url' => url('/admin/tools.php'),
             'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="18" height="18"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>'],
            ['key' => 'pages',      'label' => 'Pages',      'url' => url('/admin/pages.php'),
             'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="18" height="18"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>'],
        ],
        'Community' => [
            ['key' => 'contact-messages', 'label' => 'Contact Messages', 'url' => url('/admin/contact-messages.php'),
             'badge' => $__new_messages > 0 ? $__new_messages : null,
             'badge_class' => 'attn',
             'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="18" height="18"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="M6 6l6 5 6-5"/></svg>'],
            ['key' => 'comments',   'label' => 'Comments',   'url' => url('/admin/comments.php'),
             'badge' => $__pending > 0 ? $__pending : null,
             'badge_class' => 'attn',
             'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="18" height="18"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>'],
            ['key' => 'newsletter',  'label' => 'Newsletter', 'url' => url('/admin/newsletter.php'),
             'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="18" height="18"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22 6 12 13 2 6"/></svg>'],
        ],
        'Settings' => [
            ['key' => 'settings-localized',  'label' => 'Localized Settings', 'url' => url('/admin/settings.php'),
             'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="18" height="18"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>'],
            ['key' => 'settings-security',   'label' => 'Security',           'url' => url('/admin/settings-security.php'),
             'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="18" height="18"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><circle cx="12" cy="12" r="3"/></svg>'],
        ],
        'System Tools' => [
            ['key' => 'integrations', 'label' => 'Integrations', 'url' => url('/admin/integrations.php'),
             'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="18" height="18"><rect x="2" y="2" width="9" height="9" rx="2"/><rect x="13" y="2" width="9" height="9" rx="2"/><rect x="2" y="13" width="9" height="9" rx="2"/><path d="M17.5 13v9M13 17.5h9"/></svg>'],
            ['key' => 'seo-tools',    'label' => 'SEO Tools',    'url' => url('/admin/seo-tools.php'),
             'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="18" height="18"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.65" y2="16.65"/><line x1="11" y1="8" x2="11" y2="14"/><line x1="8" y1="11" x2="14" y2="11"/></svg>'],
            ['key' => 'cache-system', 'label' => 'Cache System', 'url' => url('/admin/cache-system.php'),
             'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="18" height="18"><path d="M21 12a9 9 0 1 1-3-6.7"/><polyline points="21 4 21 12 13 12"/></svg>'],
        ],
        'System' => [
            ['key' => 'database', 'label' => 'Database', 'url' => url('/admin/database.php'),
             'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="18" height="18"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5v6c0 1.66 4.03 3 9 3s9-1.34 9-3V5"/><path d="M3 11v6c0 1.66 4.03 3 9 3s9-1.34 9-3v-6"/></svg>'],
            ['key' => null,       'label' => 'View Site', 'url' => url('/index.php'), 'target' => '_blank',
             'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="18" height="18"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>'],
            ['key' => null,       'label' => 'Logout', 'url' => url('/admin/logout.php') . '?_token=' . urlencode(csrf_token()),
             'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="18" height="18"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>'],
        ],
    ];
    ?>
    <nav class="ad-nav" aria-label="Admin navigation">
        <?php foreach ($ad_nav as $section => $items): ?>
            <div class="ad-nav-section"><?= htmlspecialchars($section) ?></div>
            <?php foreach ($items as $item):
                $is_active = $item['key'] !== null && $admin_page === $item['key'];
                $cls       = 'ad-nav-link' . ($is_active ? ' active' : '');
                $target    = !empty($item['target']) ? ' target="' . htmlspecialchars($item['target']) . '"' : '';
            ?>
                <a class="<?= $cls ?>" href="<?= htmlspecialchars($item['url']) ?>"<?= $target ?>>
                    <?= $item['icon'] /* trusted inline SVG */ ?>
                    <?= $item['label'] /* may contain entities */ ?>
                    <?php if (!empty($item['badge'])): ?>
                        <span class="ad-nav-badge ad-nav-badge-<?= htmlspecialchars($item['badge_class'] ?? 'attn') ?>"><?= (int) $item['badge'] ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </nav>
</aside>

<!-- ════ MAIN AREA ════ -->
<div class="ad-main">

    <header class="ad-topbar">
        <div class="ad-topbar-left">
            <h1 class="ad-page-title"><?= htmlspecialchars($admin_title) ?></h1>
            <nav class="ad-crumbs" aria-label="Breadcrumbs">
                <?php foreach ($admin_crumbs as $i => $c):
                    $is_last = $i === array_key_last($admin_crumbs);
                ?>
                    <?php if ($i > 0): ?><span class="ad-crumb-sep" aria-hidden="true">›</span><?php endif; ?>
                    <?php if ($is_last || empty($c['url'])): ?>
                        <span class="ad-crumb<?= $is_last ? ' active' : '' ?>"><?= htmlspecialchars($c['name']) ?></span>
                    <?php else: ?>
                        <a class="ad-crumb" href="<?= htmlspecialchars($c['url']) ?>"><?= htmlspecialchars($c['name']) ?></a>
                    <?php endif; ?>
                <?php endforeach; ?>
            </nav>
        </div>
        <div class="ad-topbar-right">
            <a class="ad-user-pill" href="<?= htmlspecialchars(url('/admin/profile.php')) ?>" title="Profile &amp; Security">
                <span class="ad-user-avatar">AQ</span>
                <span class="ad-user-name"><?= htmlspecialchars($_SESSION['aqz_admin_user'] ?? 'admin') ?></span>
            </a>
        </div>
    </header>

    <?php if ($flash): ?>
    <div class="ad-flash ad-flash-<?= htmlspecialchars($flash['type'] ?? 'info') ?>">
        <span><?= htmlspecialchars($flash['message'] ?? '') ?></span>
        <button type="button" class="ad-flash-close" data-ad-close-flash aria-label="Close">×</button>
    </div>
    <?php endif; ?>

    <main class="ad-content">
