<?php
/**
 * SEO Head Tags — Phase 1 of CLAUDE.md / PHP-GUIDE.md rollout.
 *
 * Included by header.php inside <head>. Reads from the existing $SEO array
 * (built via seo_defaults() / tool_seo_defaults() / post_seo_defaults() in
 * functions.php) so existing pages get full meta + OG + Twitter + canonical
 * for free, with zero per-page changes required.
 *
 * Pages may override individual fields by passing them to seo_defaults()
 * before including header.php — e.g.
 *
 *   $SEO = seo_defaults([
 *       'title'       => 'Page Title – AQZTools',
 *       'description' => 'One-line description (150–160 chars).',
 *       'og_image'    => '/assets/img/og/zakat.jpg',
 *       'keywords'    => 'zakat calculator, nisab, gold zakat',
 *       'jsonld'      => [ ...JSON-LD graph nodes... ],
 *       'breadcrumbs' => [ ['name' => 'Home', 'url' => '/'], ... ],
 *   ]);
 *
 * The page's <title> stays in header.php (uses $page_title). seo-head.php
 * only emits the SEO-specific meta layer that wasn't there before.
 */

if (!isset($SEO) || !is_array($SEO)) {
    $SEO = seo_defaults();
}

// Helpful local refs (with defaults already applied by seo_defaults())
$_seo_title       = (string) ($SEO['title']       ?? '');
$_seo_description = (string) ($SEO['description'] ?? '');
$_seo_canonical   = (string) ($SEO['canonical']   ?? '');
$_seo_og_image    = (string) ($SEO['og_image']    ?? '');
$_seo_og_type     = (string) ($SEO['og_type']     ?? 'website');
$_seo_robots      = (string) ($SEO['robots']      ?? 'index, follow');
$_seo_keywords    = (string) ($SEO['keywords']    ?? '');
$_seo_author      = (string) ($SEO['author']      ?? '');
$_seo_twitter     = (string) ($SEO['twitter']     ?? '');
$_seo_locale      = defined('SITE_LOCALE') ? SITE_LOCALE : 'en_US';
$_site_name       = defined('SITE_NAME')   ? SITE_NAME   : '';
$_seo_date_pub    = $SEO['date_published'] ?? null;
$_seo_date_mod    = $SEO['date_modified']  ?? null;

// Coerce keywords array → comma string (some pages pass arrays)
if (isset($SEO['keywords']) && is_array($SEO['keywords'])) {
    $_seo_keywords = implode(', ', array_filter(array_map('trim', $SEO['keywords'])));
}
?>
<!-- ─── SEO META ─── -->
<meta name="description" content="<?= e($_seo_description) ?>">
<?php if ($_seo_keywords !== ''): ?>
<meta name="keywords" content="<?= e($_seo_keywords) ?>">
<?php endif; ?>
<meta name="robots" content="<?= e($_seo_robots) ?>">
<?php if ($_seo_author !== ''): ?>
<meta name="author" content="<?= e($_seo_author) ?>">
<?php endif; ?>
<?php if ($_seo_canonical !== ''): ?>
<link rel="canonical" href="<?= e($_seo_canonical) ?>">
<?php endif; ?>

<!-- Open Graph (Facebook, LinkedIn, WhatsApp) -->
<meta property="og:type" content="<?= e($_seo_og_type) ?>">
<meta property="og:site_name" content="<?= e($_site_name) ?>">
<meta property="og:locale" content="<?= e($_seo_locale) ?>">
<meta property="og:title" content="<?= e($_seo_title) ?>">
<meta property="og:description" content="<?= e($_seo_description) ?>">
<?php if ($_seo_canonical !== ''): ?>
<meta property="og:url" content="<?= e($_seo_canonical) ?>">
<?php endif; ?>
<?php if ($_seo_og_image !== ''): ?>
<meta property="og:image" content="<?= e($_seo_og_image) ?>">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="<?= e($_seo_title) ?>">
<?php endif; ?>
<?php if ($_seo_og_type === 'article'): ?>
<?php if ($_seo_date_pub): ?>
<meta property="article:published_time" content="<?= e(date('c', strtotime($_seo_date_pub))) ?>">
<?php endif; ?>
<?php if ($_seo_date_mod): ?>
<meta property="article:modified_time" content="<?= e(date('c', strtotime($_seo_date_mod))) ?>">
<?php endif; ?>
<?php if ($_seo_author !== ''): ?>
<meta property="article:author" content="<?= e($_seo_author) ?>">
<?php endif; ?>
<?php endif; ?>

<!-- Twitter Card -->
<meta name="twitter:card" content="<?= $_seo_og_image !== '' ? 'summary_large_image' : 'summary' ?>">
<?php if ($_seo_twitter !== ''): ?>
<meta name="twitter:site" content="<?= e($_seo_twitter) ?>">
<meta name="twitter:creator" content="<?= e($_seo_twitter) ?>">
<?php endif; ?>
<meta name="twitter:title" content="<?= e($_seo_title) ?>">
<meta name="twitter:description" content="<?= e($_seo_description) ?>">
<?php if ($_seo_og_image !== ''): ?>
<meta name="twitter:image" content="<?= e($_seo_og_image) ?>">
<meta name="twitter:image:alt" content="<?= e($_seo_title) ?>">
<?php endif; ?>

<!-- Pagination hints (rel-prev/rel-next still useful for paginated archives) -->
<?php if (!empty($SEO['rel_prev'])): ?>
<link rel="prev" href="<?= e($SEO['rel_prev']) ?>">
<?php endif; ?>
<?php if (!empty($SEO['rel_next'])): ?>
<link rel="next" href="<?= e($SEO['rel_next']) ?>">
<?php endif; ?>

<!-- JSON-LD structured data (per-page graph nodes built via helpers) -->
<?php
if (!empty($SEO['breadcrumbs'])) {
    // Auto-emit BreadcrumbList alongside any page-specific JSON-LD
    $_bc = breadcrumbs_jsonld($SEO['breadcrumbs']);
    if ($_bc) {
        $existing = $SEO['jsonld'] ?? [];
        // Avoid duplicate breadcrumb if the page already provided one
        $has_bc = false;
        foreach ($existing as $node) {
            if (is_array($node) && (($node['@type'] ?? null) === 'BreadcrumbList')) { $has_bc = true; break; }
        }
        if (!$has_bc) array_unshift($existing, $_bc);
        $SEO['jsonld'] = $existing;
    }
}
if (!empty($SEO['jsonld']) && is_array($SEO['jsonld'])) {
    foreach ($SEO['jsonld'] as $node) {
        if (is_array($node) && !empty($node)) jsonld_render($node);
    }
}
?>
