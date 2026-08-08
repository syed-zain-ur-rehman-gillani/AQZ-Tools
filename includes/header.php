<?php
/**
 * Shared header — every page includes this.
 *
 * SEO is now plumbed through the $SEO array (built via seo_defaults() and
 * its tool/post variants in functions.php). Pages may set:
 *
 *   $SEO         = seo_defaults([...]);   // title, description, canonical,
 *                                         // og_image, jsonld, breadcrumbs, …
 *   $page_title  = 'Override <title>';    // optional, falls back to $SEO['title']
 *   $body_class  = '';                    // optional <body class>
 *   $active_nav  = 'home' | 'blog' | '';
 *
 * Meta + OG + Twitter + canonical + JSON-LD are emitted by seo-head.php.
 */
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/analytics.php';

// Log this pageview (DB-backed if available, JSON fallback otherwise).
analytics_track();

// Optional Google Analytics tag — kept because it's a single ID-driven snippet,
// independent of the SEO meta layer.
$AQZ_GA_ID  = trim((string) setting('analytics.ga_id', ''));
$AQZ_GSC    = trim((string) setting('analytics.gsc_verification', ''));

// Ensure $SEO is populated (smart defaults if page didn't define it)
if (!isset($SEO) || !is_array($SEO)) {
    $SEO = seo_defaults();
}

// Page-level overrides
$page_title = $page_title ?? ($SEO['title'] ?? (defined('SITE_NAME') ? SITE_NAME : 'Site'));
$body_class = $body_class ?? ($SEO['body_class'] ?? '');
$active_nav = $active_nav ?? ($SEO['active_nav'] ?? ''); // 'home' | 'blog' | ''
?>
<!DOCTYPE html>
<html lang="<?= e(SITE_LANG) ?>">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />

    <title><?= e($page_title) ?></title>
    <meta name="theme-color" content="<?= e(SITE_THEME_COLOR) ?>" />

    <?php /* SEO meta + Open Graph + Twitter + canonical + JSON-LD */ ?>
    <?php include __DIR__ . '/seo-head.php'; ?>

    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Crect width='100' height='100' rx='20' fill='%234f46e5'/%3E%3Ctext x='50' y='65' font-family='Arial' font-size='40' font-weight='bold' text-anchor='middle' fill='white'%3EAQZ%3C/text%3E%3C/svg%3E" />

    <!-- Performance: preconnect for fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet" />

    <link rel="stylesheet" href="<?= e(asset_url('/assets/css/style.css')) ?>" />

    <?php if ($AQZ_GSC !== ''): ?>
    <meta name="google-site-verification" content="<?= e($AQZ_GSC) ?>">
    <?php endif; ?>

    <?php if ($AQZ_GA_ID !== ''): ?>
    <!-- Google Analytics (gtag.js) — auto-injected when admin sets analytics.ga_id -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=<?= e($AQZ_GA_ID) ?>"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', <?= json_encode($AQZ_GA_ID) ?>, { anonymize_ip: true });
    </script>
    <?php endif; ?>
</head>

<body<?= $body_class ? ' class="' . e($body_class) . '"' : '' ?> data-base-path="<?= e(BASE_PATH) ?>">

    <!-- Skip link for keyboard users (a11y) -->
    <a class="skip-link" href="#main">Skip to content</a>

    <!-- TOP BAR -->
    <div class="topbar">
        <div class="topbar-inner">
            <div class="topbar-links">
                <a class="topbar-link" href="<?= e(url('/about.php')) ?>">About</a>
                <a class="topbar-link" href="<?= e(url('/contact.php')) ?>">Contact</a>
            </div>
            <?php $__socials = social_links_active(); if (!empty($__socials)): ?>
            <div class="topbar-social">
                <span class="social-label">Follow us:</span>
                <?php foreach ($__socials as $sl): ?>
                    <a class="social-link <?= e($sl['class']) ?>" href="<?= e($sl['url']) ?>" target="_blank" rel="noopener" aria-label="<?= e($sl['label']) ?>">
                        <?= $sl['svg'] /* trusted inline SVG */ ?>
                    </a>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- NAV -->
    <nav class="nav" aria-label="Primary">
        <div class="nav-inner">
            <a class="logo" href="<?= e(url('/index.php')) ?>" aria-label="<?= e(SITE_NAME) ?> home">
                <div class="logo-mark">AQZ</div>
                <span class="logo-text">aqz<span class="em">tools</span></span>
            </a>
            <div class="nav-menu" id="navMenu">
                <a class="nav-link <?= $active_nav === 'home' ? 'active' : '' ?>" href="<?= e(url('/index.php')) ?>">Home</a>
                <div class="nav-item" id="toolsItem">
                    <button class="nav-link" id="toolsToggle" aria-haspopup="true" aria-expanded="false">Tools <span class="caret">▼</span></button>
                    <div class="dropdown" role="menu">
                        <a href="<?= e(url('/index.php')) ?>#islamic-tools" role="menuitem">
                            <div class="dropdown-icon">🕌</div>
                            <div class="dropdown-text"><strong>Islamic Tools</strong><small>Zakat, Prayer, Ramadan</small></div>
                        </a>
                        <a href="<?= e(url('/index.php')) ?>#generator-tools" role="menuitem">
                            <div class="dropdown-icon" style="background: linear-gradient(135deg, #ec4899 0%, #8b5cf6 100%);">🎨</div>
                            <div class="dropdown-text"><strong>Generator Tools</strong><small>Bio, Username, Gamertag</small></div>
                        </a>
                        <a href="<?= e(url('/index.php')) ?>#health-tools" role="menuitem">
                            <div class="dropdown-icon" style="background: linear-gradient(135deg, #14b8a6 0%, #0d9488 100%);">💧</div>
                            <div class="dropdown-text"><strong>Health Tools</strong><small>Fasting, BMI, Wellness</small></div>
                        </a>
                    </div>
                </div>
                <a class="nav-link <?= $active_nav === 'blog' ? 'active' : '' ?>" href="<?= e(url('/blog.php')) ?>">Blog</a>
            </div>
            <div class="nav-actions">
                <button class="menu-toggle" id="menuToggle" aria-label="Open menu" aria-controls="navMenu" aria-expanded="false">
                    <svg class="menu-toggle-icon menu-toggle-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><line x1="4" y1="7" x2="20" y2="7"/><line x1="4" y1="12" x2="20" y2="12"/><line x1="4" y1="17" x2="20" y2="17"/></svg>
                    <svg class="menu-toggle-icon menu-toggle-close" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><line x1="6" y1="6" x2="18" y2="18"/><line x1="6" y1="18" x2="18" y2="6"/></svg>
                </button>
            </div>
        </div>
        <div class="nav-backdrop" id="navBackdrop" hidden></div>
    </nav>
