<?php
/**
 * Dynamic category landing page.
 * Routes /islamic-tools/, /generator-tools/, /health-tools/ to this page
 * via .htaccess internal rewrite with ?cat=<slug> query parameter.
 *
 * Displays all tools in a category with proper SEO markup, breadcrumbs, and schema.
 */

require_once __DIR__ . '/../includes/functions.php';

// Get category slug from query parameter (set by .htaccess rewrite)
$cat_slug = trim($_GET['cat'] ?? '');
if (!$cat_slug) {
    http_response_code(404);
    include __DIR__ . '/../404.php';
    exit;
}

// Convert URL slug back to internal category ID
$cat_id = tool_category_from_url_slug($cat_slug);
if (!$cat_id) {
    http_response_code(404);
    include __DIR__ . '/../404.php';
    exit;
}

// Fetch category metadata
$cat = tool_category_get($cat_id);
if (!$cat) {
    http_response_code(404);
    include __DIR__ . '/../404.php';
    exit;
}

// Get all active tools in this category
$tools = tools_in_category($cat_id, 'active');

// Build SEO data
$SEO = seo_defaults([
    'title'         => ($cat['meta_title'] ?? ($cat['name'] . ' — Tools & Guides')) . ' – ' . SITE_NAME,
    'description'   => $cat['meta_desc'] ?? ($cat['description'] ?? 'Browse our collection of ' . $cat['name'] . ' tools.'),
    'canonical'     => category_canonical_url($cat_id),
    'og_image'      => SITE_OG_DEFAULT,
    'og_type'       => 'website',
    'robots'        => 'index, follow',
    'breadcrumbs'   => [
        ['name' => 'Home',      'url' => url('/index.php')],
        ['name' => $cat['name'], 'url' => null],
    ],
    'jsonld'        => [
        schema_organization(),
        schema_category($cat_id, $tools),
    ],
    'active_nav'    => 'home',
]);

include __DIR__ . '/../includes/header.php';
?>

<main id="main">

    <section class="page-hero">
        <div class="mesh-bg" aria-hidden="true">
            <div class="mesh-orb mesh-1"></div>
            <div class="mesh-orb mesh-2"></div>
            <div class="mesh-orb mesh-3"></div>
        </div>
        <div class="container page-hero-inner">
            <span class="section-eyebrow"><?= e($cat['short'] ?? $cat['name']) ?></span>
            <h1><?= e($cat['name']) ?></h1>
            <p class="hero-sub"><?= $cat['description'] ?></p>
        </div>
    </section>

    <div class="container breadcrumbs-wrap">
        <?= breadcrumbs_render($SEO['breadcrumbs']) ?>
    </div>

    <section class="section tools-section">
        <div class="container">

            <?php if (!empty($tools)): ?>

            <div class="tools-block-head">
                <div class="tools-block-head-left">
                    <div class="tools-block-emoji"><?= e($cat['emoji'] ?? '🔧') ?></div>
                    <div>
                        <h2><?= e($cat['name']) ?></h2>
                        <div class="tools-block-sub"><?= (int) count($tools) ?> tool<?= count($tools) === 1 ? '' : 's' ?> available</div>
                    </div>
                </div>
            </div>

            <div class="tools-grid">
                <?php
                $pill_labels = ['hot' => 'Hot', 'pop' => 'Popular', 'new' => 'New', 'soon' => 'Soon'];
                foreach ($tools as $i => $t):
                    $tool_url = tool_url($t['id']);
                    $card_idx = $i + 1;
                    $pill     = $t['pill'] ?? null;
                ?>
                <a class="tool" href="<?= e($tool_url) ?>">
                    <div class="tool-emoji"><?= e($t['emoji']) ?></div>
                    <div class="tool-name"><?= e($t['name']) ?>
                        <?php if ($pill && isset($pill_labels[$pill])): ?>
                            <span class="tool-pill pill-<?= e($pill) ?>"><?= e($pill_labels[$pill]) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="tool-desc"><?= e($t['tagline']) ?></div>
                </a>
                <?php endforeach; ?>
            </div>

            <div class="show-more-wrap">
                <a class="show-more-btn" href="<?= e(url('/index.php')) ?>">
                    <span>Back to all categories</span>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"/></svg>
                </a>
            </div>

            <?php else: ?>

            <div style="text-align: center; padding: 60px 20px;">
                <p style="font-size: 18px; color: #666;">No tools available in this category yet.</p>
                <a href="<?= e(url('/index.php')) ?>" style="margin-top: 20px; display: inline-block; padding: 12px 24px; background: #4f46e5; color: white; border-radius: 6px; text-decoration: none;">Back to all tools</a>
            </div>

            <?php endif; ?>

        </div>
    </section>

</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
