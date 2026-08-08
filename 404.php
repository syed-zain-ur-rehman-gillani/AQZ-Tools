<?php
/**
 * Custom 404 page — branded "not found" with category links.
 * Wired in .htaccess via `ErrorDocument 404 /404.php`.
 *
 * Sets a 404 status header so search engines don't index this content
 * as a real page (Apache's ErrorDocument typically does this, but we
 * set it explicitly for safety).
 */

require_once __DIR__ . '/includes/functions.php';

http_response_code(404);

$SEO = seo_defaults([
    'title'       => 'Page not found (404) — ' . SITE_NAME,
    'description' => "The page you're looking for doesn't exist or has moved. Browse our free online tools below.",
    'robots'      => 'noindex, nofollow',
    // Don't pass jsonld here — 404s shouldn't claim WebPage / Organization
]);
$page_title = '404 — Page not found | ' . SITE_NAME;

include __DIR__ . '/includes/header.php';
?>

<main id="main">
    <section class="page-hero" style="text-align:center;">
        <div class="container page-hero-inner" style="max-width:680px;">
            <div class="hero-badge" style="background:rgba(239,68,68,0.08); border-color:rgba(239,68,68,0.25); color:#dc2626;">
                <span class="hero-badge-pill" style="background:#dc2626;">404</span>
                <span>Page not found</span>
            </div>
            <h1 style="font-size:clamp(40px,7vw,64px);">Looks like that page <span class="gradient-text">wandered off.</span></h1>
            <p class="hero-sub">The URL you tried doesn't match anything on AQZTools — maybe a typo, an old link, or a tool we've renamed. Try one of the popular tools below, or head back home.</p>

            <div class="hero-cta">
                <a class="btn-primary" href="<?= e(url('/index.php')) ?>">
                    Back to home
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14M13 5l7 7-7 7"/></svg>
                </a>
                <a class="btn-secondary" href="<?= e(url('/index.php')) ?>#islamic">Browse all tools</a>
            </div>

            <div class="hero-chips" style="margin-top:32px;">
                <span class="hero-chips-label">Popular:</span>
                <a class="hero-chip" href="<?= e(tool_url('zakat-calculator')) ?>">🕌 Zakat Calculator</a>
                <a class="hero-chip" href="<?= e(tool_url('ramadan-calendar')) ?>">📅 Ramadan Calendar</a>
                <a class="hero-chip" href="<?= e(tool_url('instagram-bio-generator')) ?>">📸 Instagram Bio</a>
                <a class="hero-chip" href="<?= e(tool_url('tiktok-username-generator')) ?>">🎵 TikTok Username</a>
                <a class="hero-chip" href="<?= e(tool_url('gamertag-generator')) ?>">🎮 Gamertag</a>
                <a class="hero-chip" href="<?= e(tool_url('water-fasting-calculator')) ?>">💧 Fasting</a>
            </div>
        </div>
    </section>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
