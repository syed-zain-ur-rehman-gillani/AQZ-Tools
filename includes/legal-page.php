<?php
/**
 * Legal page renderer — shared by terms, disclaimer, privacy.
 *
 * Caller sets these BEFORE including this file:
 *   $page_id       string  registry id (e.g. 'privacy') — pulls SEO from registry
 *   $page_title    string  e.g. 'Terms & Conditions' (fallback if no registry entry)
 *   $page_eyebrow  string  e.g. 'Legal'
 *   $page_intro    string  one-paragraph intro shown under the title
 *   $page_updated  string  ISO date the doc was last updated
 *   $sections      array   ['id' => 'overview', 'title' => 'Overview', 'body' => '<p>HTML…</p>']
 *   $page_canon    string  canonical path (e.g. '/terms.php') — used as fallback
 */
require_once __DIR__ . '/functions.php';

// SEO via the pages registry when an id is provided, fall back to inline values.
if (!empty($page_id) && function_exists('page_get') && page_get($page_id)) {
    $SEO = seo_defaults(page_seo_defaults($page_id, [
        'breadcrumbs' => [
            ['name' => 'Home',       'url' => url('/index.php')],
            ['name' => $page_title,  'url' => null],
        ],
    ]));
} else {
    $SEO = seo_defaults([
        'title'       => $page_title . ' — ' . SITE_NAME,
        'description' => $page_intro,
        'canonical'   => absolute_url($page_canon),
        'breadcrumbs' => [
            ['name' => 'Home',       'url' => url('/index.php')],
            ['name' => $page_title,  'url' => null],
        ],
    ]);
}

include __DIR__ . '/header.php';
?>

<main id="main">

    <section class="page-hero legal-hero">
        <div class="mesh-bg" aria-hidden="true">
            <div class="mesh-orb mesh-1"></div>
            <div class="mesh-orb mesh-2"></div>
        </div>
        <div class="container page-hero-inner legal-hero-inner">
            <span class="section-eyebrow"><?= e($page_eyebrow) ?></span>
            <h1><?= e($page_title) ?></h1>
            <p class="hero-sub"><?= e($page_intro) ?></p>
            <div class="legal-meta">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                <span>Last updated: <time datetime="<?= e($page_updated) ?>"><?= e(fmt_date($page_updated, 'F j, Y')) ?></time></span>
            </div>
        </div>
    </section>

    <div class="container breadcrumbs-wrap">
        <?= breadcrumbs_render($SEO['breadcrumbs']) ?>
    </div>

    <section class="section legal-page">
        <div class="container legal-grid">

            <!-- TOC sidebar -->
            <aside class="legal-toc-wrap" aria-label="On this page">
                <div class="legal-toc">
                    <h4>On this page</h4>
                    <nav>
                        <?php foreach ($sections as $i => $s): ?>
                            <a href="#<?= e($s['id']) ?>"><span class="toc-num"><?= str_pad($i + 1, 2, '0', STR_PAD_LEFT) ?></span><span><?= e($s['title']) ?></span></a>
                        <?php endforeach; ?>
                    </nav>
                </div>
            </aside>

            <!-- Content -->
            <article class="legal-content post-content">
                <?php foreach ($sections as $i => $s): ?>
                    <h2 id="<?= e($s['id']) ?>"><?= e($s['title']) ?></h2>
                    <?= $s['body'] /* HTML allowed — written by us, not user input */ ?>
                <?php endforeach; ?>

                <div class="legal-foot">
                    <p>Questions about this document? <a href="<?= e(url('/contact.php')) ?>">Contact us</a> and we'll happily clarify anything.</p>
                </div>
            </article>

        </div>
    </section>

</main>

<?php include __DIR__ . '/footer.php'; ?>
