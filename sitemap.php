<?php
/**
 * Dynamic XML sitemap — matches CLAUDE.md PART 12 spec exactly.
 *
 * Section order + priorities (per guide):
 *   1. Homepage         priority 1.0   weekly
 *   2. Category pages   priority 0.9   weekly
 *   3. Tool pages       priority 0.8   monthly
 *   4. Blog posts       priority 0.7   monthly
 *   5. Static pages     priority 0.5   yearly
 *
 * Generated dynamically — no manual maintenance required. .htaccess maps
 * /sitemap.xml → /sitemap.php so search engines see the canonical URL.
 *
 * Production deploy:
 *   • Submit https://aqztools.com/sitemap.xml to Google Search Console
 *   • And to Bing Webmaster Tools
 *   • Sitemap supports up to 50,000 URLs; if we ever exceed that, split
 *     into a sitemap index. Currently nowhere near.
 */

require_once __DIR__ . '/includes/functions.php';

header('Content-Type: application/xml; charset=UTF-8');
header('Cache-Control: public, max-age=3600');

$site_url = rtrim(SITE_URL, '/');
$today    = date('Y-m-d');

// ── Load registries once ──────────────────────────────────
$tools = tools_load();
$active_tools = array_filter($tools, fn($t) => ($t['status'] ?? 'active') === 'active' && !empty($t['id']));

// Categories that actually have ≥1 active tool — drives the category landing
// section. Uses the live admin-editable URL mapping.
$cats_with_tools = [];
foreach ($active_tools as $t) {
    $c = $t['category'] ?? '';
    if ($c !== '') $cats_with_tools[$c] = true;
}

// Blog posts (only if any exist)
$posts = post_query(['limit' => 999])['items'] ?? [];

// Static pages — file in /pages/, public URL at root via .htaccess rewrite
$static_pages = [
    'about'      => __DIR__ . '/pages/about.php',
    'contact'    => __DIR__ . '/pages/contact.php',
    'privacy'    => __DIR__ . '/pages/privacy.php',
    'terms'      => __DIR__ . '/pages/terms.php',
    'disclaimer' => __DIR__ . '/pages/disclaimer.php',
];

// ── Helper: emit a <url> entry ────────────────────────────
$emit = function (string $loc, string $changefreq, string $priority, string $lastmod) {
    echo "  <url>\n";
    echo "    <loc>" . htmlspecialchars($loc, ENT_XML1) . "</loc>\n";
    echo "    <lastmod>" . htmlspecialchars($lastmod, ENT_XML1) . "</lastmod>\n";
    echo "    <changefreq>{$changefreq}</changefreq>\n";
    echo "    <priority>{$priority}</priority>\n";
    echo "  </url>\n";
};

// ── XML output ────────────────────────────────────────────
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

// 1) Homepage — priority 1.0
$emit($site_url . '/', 'weekly', '1.0', $today);

// 2) Category landing URLs (/islamic-tools/ etc.) are intentionally OMITTED —
// they 301-redirect to the homepage section anchors (#islamic-tools), so they
// are not standalone indexable pages. A sitemap must list only canonical 200
// URLs (CLAUDE.md PART 12); the homepage above already represents them.

// 3) Tool pages — priority 0.8 — sorted alphabetically by URL for stable diffs
$tool_urls = [];
foreach ($active_tools as $t) {
    $url     = tool_canonical_url($t['id']);
    $lastmod = $today;  // Could use file mtime if we wanted per-tool freshness
    if (function_exists('tool_last_updated')) {
        $ts = tool_last_updated($t['id']);
        if ($ts) $lastmod = date('Y-m-d', $ts);
    }
    $tool_urls[$url] = $lastmod;
}
ksort($tool_urls);
foreach ($tool_urls as $url => $lastmod) {
    $emit($url, 'monthly', '0.8', $lastmod);
}

// 4a) Blog index page (only when blog feature is enabled, i.e. /blog.php exists)
if (is_file(__DIR__ . '/blog.php')) {
    $emit($site_url . '/blog', 'weekly', '0.7', $today);
}

// 4b) Individual blog posts — priority 0.7
foreach ($posts as $p) {
    if (empty($p['slug'])) continue;
    $u = $site_url . '/blog/' . rawurlencode($p['slug']) . '/';
    $lastmod = !empty($p['updated']) ? date('Y-m-d', strtotime($p['updated']))
              : (!empty($p['date'])    ? date('Y-m-d', strtotime($p['date']))
              : $today);
    $emit($u, 'monthly', '0.7', $lastmod);
}

// 5) Static pages — priority 0.5 — only if the underlying file exists
foreach ($static_pages as $slug => $path) {
    if (!is_file($path)) continue;
    $lastmod = date('Y-m-d', filemtime($path));
    $emit($site_url . '/' . $slug, 'yearly', '0.5', $lastmod);
}

echo '</urlset>' . "\n";
