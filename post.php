<?php
/**
 * Single post page — magazine layout (matches the new blog index .bp-* system).
 *
 * Reading flow (top → bottom in the main column):
 *   1. Compact topbar — back-to-blog + breadcrumbs (sticky)
 *   2. Red category tag
 *   3. Big title
 *   4. Excerpt
 *   5. Author byline (avatar · author · date · updated · views · comments)
 *   6. Big colored share buttons (FB · X · WA · LI · TG · Email · Print · Bookmark)
 *   7. Cover image (full width within the article column)
 *   8. Auto-built Table of Contents card
 *   9. Article body (with the polished post-content typography)
 *  10. Optional FAQ section
 *  11. Tags row
 *  12. Author bio card (rich)
 *  13. Related posts grid
 *
 * Sidebar (right column): Popular Posts, Recommended Posts, Popular Tags, Newsletter.
 */
require_once __DIR__ . '/includes/functions.php';

$slug = isset($_GET['slug']) ? (string) $_GET['slug'] : '';
$post = $slug ? post_get($slug) : null;

// Only published posts are visible to public visitors — drafts/archived 404.
if ($post && ($post['status'] ?? 'published') !== 'published') {
    $post = null;
}

// 404 handling
if (!$post) {
    http_response_code(404);
    $SEO = seo_defaults([
        'title'     => 'Article not found — ' . SITE_NAME,
        'robots'    => 'noindex, follow',
        'canonical' => absolute_url('/blog.php'),
    ]);
    include __DIR__ . '/includes/header.php';
    ?>
    <main id="main">
      <section class="section" style="text-align:center; padding: 100px 0;">
        <div class="container">
          <h1>Article not found</h1>
          <p style="color: var(--text-3); max-width: 480px; margin: 16px auto 32px;">The article you're looking for doesn't exist or may have been moved.</p>
          <a class="btn-primary" href="<?= e(url('/blog.php')) ?>">Browse all articles</a>
        </div>
      </section>
    </main>
    <?php
    include __DIR__ . '/includes/footer.php';
    exit;
}

// Bump the view counter — once per visit. Skips draft/archived posts so
// internal previews don't inflate counts.
if (($post['status'] ?? 'published') === 'published') {
    post_inc_views($post['slug']);
    $post['views'] = ($post['views'] ?? 0) + 1; // reflect locally for sidebar widgets
}

$cat       = cat_get($post['category']);
$sub       = $post['subcategory'] ? cat_sub_get($post['category'], $post['subcategory']) : null;
$img       = post_image($post);
$faq       = post_faq($post);
$sections  = (isset($post['sections']) && is_array($post['sections'])) ? $post['sections'] : [];
$meta      = (isset($post['meta']) && is_array($post['meta'])) ? $post['meta'] : [];
$canonical = absolute_url(post_url($post['slug']));

// SEO fields — prefer post meta when present, fall back to title/excerpt/tags.
$seo_title       = !empty($meta['title'])       ? $meta['title']       : $post['title'];
$seo_description = !empty($meta['description']) ? $meta['description'] : $post['excerpt'];
$seo_keywords    = !empty($meta['keywords'])
    ? $meta['keywords']
    : implode(', ', $post['tags'] ?? []);

$crumbs = [
    ['name' => 'Home', 'url' => url('/index.php')],
    ['name' => 'Blog', 'url' => url('/blog.php')],
    ['name' => $cat['short'], 'url' => blog_url($post['category'])],
];
if ($sub) $crumbs[] = ['name' => $sub['name'], 'url' => blog_url($post['category'], $post['subcategory'])];
$crumbs[] = ['name' => $post['title'], 'url' => null];

$SEO = seo_defaults([
    'title'        => $seo_title . ' — ' . SITE_NAME,
    'description'  => $seo_description,
    'keywords'     => $seo_keywords,
    'canonical'    => $canonical,
    'og_type'      => 'article',
    'og_image'     => $img ?: null,
    'og_published' => fmt_date_iso($post['date']),
    'og_modified'  => fmt_date_iso($post['updated'] ?? $post['date']),
    'og_section'   => $cat['name'] ?? '',
    'og_tags'      => $post['tags'] ?? [],
    'breadcrumbs'  => $crumbs,
    'jsonld'       => [jsonld_blogposting($post)],
    'active_nav'   => 'blog',
]);

include __DIR__ . '/includes/header.php';

$related     = post_related($post, 6);
$popular     = post_query(['sort' => 'popular', 'limit' => 5, 'exclude_slug' => $post['slug']])['items'];
// Admin-curated recommendations win. Fall back to the auto algorithm (same
// category, most recent) only when the editor didn't pick any.
$recommended = [];
$picked_slugs = (array) ($post['recommended'] ?? []);
if (!empty($picked_slugs)) {
    foreach ($picked_slugs as $rslug) {
        $rp = post_get((string) $rslug);
        if ($rp && ($rp['status'] ?? 'published') === 'published') $recommended[] = $rp;
    }
}
if (count($recommended) < 4) {
    $auto = post_query([
        'cat'          => $post['category'],
        'sort'         => 'recent',
        'limit'        => 4,
        'exclude_slug' => $post['slug'],
    ])['items'];
    foreach ($auto as $ep) {
        if (count($recommended) >= 4) break;
        if (!in_array($ep['slug'], array_column($recommended, 'slug'), true)) {
            $recommended[] = $ep;
        }
    }
}
if (count($recommended) < 4) {
    $extra = post_query(['sort' => 'recent', 'limit' => 8, 'exclude_slug' => $post['slug']])['items'];
    foreach ($extra as $ep) {
        if (count($recommended) >= 4) break;
        if (!in_array($ep['slug'], array_column($recommended, 'slug'), true)) {
            $recommended[] = $ep;
        }
    }
}
$tags_cloud = tag_cloud(20);
?>

    <!-- Reading progress bar (sticky at top) -->
    <div class="post-progress-bar" data-post-progress aria-hidden="true">
        <div class="post-progress-fill" data-post-progress-fill></div>
    </div>

    <main id="main" class="bp-page">

    <!-- ════════════════════════════════════
         COMPACT TOPBAR (back link + crumbs)
         ════════════════════════════════════ -->
    <div class="bp-post-topbar">
        <div class="container bp-post-topbar-inner">
            <a href="<?= e(blog_url()) ?>" class="bp-back-link">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="14" height="14"><polyline points="15 18 9 12 15 6"/></svg>
                Back to Blog
            </a>
            <div class="bp-post-crumbs">
                <?= breadcrumbs_render($crumbs) ?>
            </div>
        </div>
    </div>

    <!-- ════════════════════════════════════
         TWO-COLUMN POST BODY
         ════════════════════════════════════ -->
    <div class="container bp-post-body">
        <div class="bp-layout">

            <!-- ── LEFT: Article ───────────────────── -->
            <div class="bp-col-main">
                <article class="bp-post-article" itemscope itemtype="https://schema.org/BlogPosting">

                    <!-- Category tag -->
                    <div class="bp-post-cat-row">
                        <a class="bp-post-cat-tag" href="<?= e(blog_url($post['category'])) ?>">
                            <?= e($cat['short']) ?>
                        </a>
                        <?php if ($sub): ?>
                            <a class="bp-post-sub-tag" href="<?= e(blog_url($post['category'], $post['subcategory'])) ?>">
                                <?= e($sub['name']) ?>
                            </a>
                        <?php endif; ?>
                    </div>

                    <!-- Title -->
                    <h1 class="bp-post-title" itemprop="headline"><?= e($post['title']) ?></h1>

                    <!-- Excerpt -->
                    <p class="bp-post-excerpt" itemprop="description"><?= e($post['excerpt']) ?></p>

                    <!-- Byline + meta row -->
                    <div class="bp-post-byline">
                        <span class="bp-post-avatar" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="currentColor" width="18" height="18"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>
                        </span>
                        <div class="bp-post-byline-text">
                            <span class="bp-post-author" itemprop="author"><?= e($post['author']) ?></span>
                            <span class="bp-post-meta-row">
                                <span class="bp-post-meta-icon">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="13" height="13"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                                    <time itemprop="datePublished" datetime="<?= e(fmt_date_iso($post['date'])) ?>"><?= e(fmt_date($post['date'])) ?></time>
                                </span>
                                <?php if (!empty($post['updated']) && $post['updated'] !== $post['date']): ?>
                                    <span class="bp-post-meta-sep">·</span>
                                    <span class="bp-post-meta-updated">
                                        Updated <time itemprop="dateModified" datetime="<?= e(fmt_date_iso($post['updated'])) ?>"><?= e(time_ago($post['updated'])) ?></time>
                                    </span>
                                <?php endif; ?>
                            </span>
                        </div>
                        <div class="bp-post-byline-stats">
                            <span class="bp-post-meta-icon" title="Comments">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="14" height="14"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
                                <?= post_comments($post) ?>
                            </span>
                            <span class="bp-post-meta-icon" title="Views">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="14" height="14"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                <?= e(fmt_views($post['views'] ?? 0)) ?>
                            </span>
                        </div>
                    </div>

                    <!-- Big colored share buttons row -->
                    <div class="bp-share-row">
                        <div class="bp-share-row-main">
                            <a href="https://www.facebook.com/sharer/sharer.php?u=<?= urlencode($canonical) ?>" target="_blank" rel="noopener" aria-label="Share on Facebook" class="bp-share-big fb">
                                <svg viewBox="0 0 24 24" fill="currentColor"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                                <span>Facebook</span>
                            </a>
                            <a href="https://twitter.com/intent/tweet?url=<?= urlencode($canonical) ?>&text=<?= urlencode($post['title']) ?>" target="_blank" rel="noopener" aria-label="Share on X (Twitter)" class="bp-share-big tw">
                                <svg viewBox="0 0 24 24" fill="currentColor"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                            </a>
                            <a href="https://wa.me/?text=<?= urlencode($post['title'] . ' ' . $canonical) ?>" target="_blank" rel="noopener" aria-label="Share on WhatsApp" class="bp-share-big wa">
                                <svg viewBox="0 0 24 24" fill="currentColor"><path d="M.057 24l1.687-6.163a11.867 11.867 0 01-1.587-5.946C.16 5.335 5.495 0 12.05 0a11.817 11.817 0 018.413 3.488 11.824 11.824 0 013.48 8.414c-.003 6.557-5.338 11.892-11.893 11.892a11.9 11.9 0 01-5.688-1.448L.057 24z"/></svg>
                            </a>
                            <a href="https://www.linkedin.com/sharing/share-offsite/?url=<?= urlencode($canonical) ?>" target="_blank" rel="noopener" aria-label="Share on LinkedIn" class="bp-share-big li">
                                <svg viewBox="0 0 24 24" fill="currentColor"><path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433a2.062 2.062 0 01-2.063-2.065 2.063 2.063 0 112.063 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z"/></svg>
                            </a>
                            <a href="https://t.me/share/url?url=<?= urlencode($canonical) ?>&text=<?= urlencode($post['title']) ?>" target="_blank" rel="noopener" aria-label="Share on Telegram" class="bp-share-big tg">
                                <svg viewBox="0 0 24 24" fill="currentColor"><path d="M11.944 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0a12 12 0 0 0-.056 0zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 0 1 .171.325c.016.093.036.306.02.472-.18 1.898-.962 6.502-1.36 8.627-.168.9-.499 1.201-.82 1.23-.696.065-1.225-.46-1.9-.902-1.056-.693-1.653-1.124-2.678-1.8-1.185-.78-.417-1.21.258-1.91.177-.184 3.247-2.977 3.307-3.23.007-.032.014-.15-.056-.212s-.174-.041-.249-.024c-.106.024-1.793 1.14-5.061 3.345-.48.33-.913.49-1.302.48-.428-.008-1.252-.241-1.865-.44-.752-.245-1.349-.374-1.297-.789.027-.216.325-.437.893-.663 3.498-1.524 5.83-2.529 6.998-3.014 3.332-1.386 4.025-1.627 4.476-1.635z"/></svg>
                            </a>
                            <a href="mailto:?subject=<?= urlencode($post['title']) ?>&body=<?= urlencode($canonical) ?>" aria-label="Share via Email" class="bp-share-big email">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="2" y="4" width="20" height="16" rx="2"/><polyline points="22 6 12 13 2 6"/></svg>
                            </a>
                        </div>
                        <div class="bp-share-row-meta">
                            <button type="button" class="bp-share-big print" onclick="window.print()" aria-label="Print this article">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                            </button>
                            <button type="button" class="bp-share-big bookmark" data-bookmark="<?= e($post['slug']) ?>" aria-label="Bookmark this article">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/></svg>
                            </button>
                        </div>
                    </div>

                    <!-- Cover image (inside the article column) -->
                    <?php if ($img): ?>
                    <figure class="bp-post-cover">
                        <img src="<?= e($img) ?>" alt="<?= e(!empty($post['image_alt']) ? $post['image_alt'] : $post['title']) ?>" />
                    </figure>
                    <?php endif; ?>

                    <!-- Auto-built Table of Contents (numbered, in-content) -->
                    <div class="bp-toc-card" data-toc-card hidden>
                        <h3 class="bp-toc-title">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="18" height="18"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
                            Table of Contents
                        </h3>
                        <ol class="bp-toc-list" data-toc-nav></ol>
                    </div>

                    <!-- Article body -->
                    <div class="post-content" itemprop="articleBody">
                        <?php
                        // Body resolution priority:
                        //   1. Structured sections (admin-built repeater) — best
                        //   2. Inline `body` HTML stored on the post
                        //   3. Empty-state message
                        if (!empty($sections)):
                            // Sort by sort order, group children by parent_id
                            usort($sections, fn($a, $b) => ((int)($a['sort'] ?? 0)) <=> ((int)($b['sort'] ?? 0)));
                            // Build a parent → children map (1-level nesting)
                            $children = [];
                            foreach ($sections as $s) {
                                $pid = isset($s['parent_id']) ? (int) $s['parent_id'] : 0;
                                if ($pid > 0) $children[$pid][] = $s;
                            }
                            // Render top-level sections in order; each may contain its children
                            foreach ($sections as $s):
                                $sid    = (int) ($s['id'] ?? $s['sort'] ?? 0);
                                $pid    = isset($s['parent_id']) ? (int) $s['parent_id'] : 0;
                                if ($pid > 0) continue; // children rendered under their parent
                                $title  = $s['title']   ?? '';
                                $body   = $s['content'] ?? '';
                                $simg   = !empty($s['image']) ? post_image(['image' => $s['image']]) : null;
                                $salt   = $s['image_alt'] ?? '';
                                $anchor = 'sec-' . $sid;
                            ?>
                                <section class="post-section" id="<?= e($anchor) ?>">
                                    <?php if ($title !== ''): ?>
                                        <h2><?= e($title) ?></h2>
                                    <?php endif; ?>
                                    <?php if ($simg): ?>
                                        <figure class="post-section-figure">
                                            <img src="<?= e($simg) ?>" alt="<?= e($salt) ?>" loading="lazy">
                                            <?php if ($salt !== ''): ?><figcaption><?= e($salt) ?></figcaption><?php endif; ?>
                                        </figure>
                                    <?php endif; ?>
                                    <?php if ($body !== ''): ?>
                                        <div class="post-section-body"><?= $body ?></div>
                                    <?php endif; ?>

                                    <?php if (!empty($children[$sid])):
                                        foreach ($children[$sid] as $c):
                                            $cid    = (int) ($c['id'] ?? $c['sort'] ?? 0);
                                            $ctitle = $c['title']   ?? '';
                                            $cbody  = $c['content'] ?? '';
                                            $cimg   = !empty($c['image']) ? post_image(['image' => $c['image']]) : null;
                                            $calt   = $c['image_alt'] ?? '';
                                            $canchor = 'sec-' . $cid;
                                    ?>
                                        <section class="post-section post-subsection" id="<?= e($canchor) ?>">
                                            <?php if ($ctitle !== ''): ?>
                                                <h3><?= e($ctitle) ?></h3>
                                            <?php endif; ?>
                                            <?php if ($cimg): ?>
                                                <figure class="post-section-figure">
                                                    <img src="<?= e($cimg) ?>" alt="<?= e($calt) ?>" loading="lazy">
                                                    <?php if ($calt !== ''): ?><figcaption><?= e($calt) ?></figcaption><?php endif; ?>
                                                </figure>
                                            <?php endif; ?>
                                            <?php if ($cbody !== ''): ?>
                                                <div class="post-section-body"><?= $cbody ?></div>
                                            <?php endif; ?>
                                        </section>
                                    <?php endforeach; endif; ?>
                                </section>
                            <?php endforeach;
                        elseif (!empty($post['body'])):
                            // Trust admin-authored HTML (htmlspecialchars would defeat the point)
                            echo $post['body'];
                        else: ?>
                            <p style="color:var(--text-3); padding:32px 0;">
                                This article is being prepared. Check back soon.
                            </p>
                        <?php endif; ?>
                    </div>

                    <!-- Optional FAQ section -->
                    <?php if ($faq): ?>
                    <section class="bp-faq" aria-labelledby="faq-heading">
                        <h2 class="bp-faq-h2" id="faq-heading">Frequently Asked Questions</h2>
                        <div class="bp-faq-list">
                            <?php foreach ($faq as $i => $item): ?>
                                <details class="bp-faq-item" <?= $i === 0 ? 'open' : '' ?>>
                                    <summary class="bp-faq-q">
                                        <span><?= e($item['q']) ?></span>
                                        <span class="bp-faq-toggle" aria-hidden="true">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="14" height="14"><polyline points="6 9 12 15 18 9"/></svg>
                                        </span>
                                    </summary>
                                    <div class="bp-faq-a"><?= e($item['a']) ?></div>
                                </details>
                            <?php endforeach; ?>
                        </div>
                    </section>
                    <?php
                    // Inject FAQ JSON-LD for SEO
                    jsonld_render([
                        '@context'   => 'https://schema.org',
                        '@type'      => 'FAQPage',
                        'mainEntity' => array_map(fn($f) => [
                            '@type' => 'Question',
                            'name'  => $f['q'],
                            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
                        ], $faq),
                    ]);
                    ?>
                    <?php endif; ?>

                    <!-- Tags row -->
                    <?php if (!empty($post['tags'])): ?>
                    <div class="bp-post-tags">
                        <span class="bp-post-tags-label">Tags:</span>
                        <?php foreach ($post['tags'] as $tag): ?>
                            <a class="bp-tag" href="<?= e(blog_url() . '?q=' . urlencode($tag)) ?>"><?= e($tag) ?></a>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>

                </article>

                <!-- ── Author bio card (rich) ───────────── -->
                <div class="bp-author-card">
                    <div class="bp-author-avatar-wrap">
                        <span class="bp-author-avatar">
                            <svg viewBox="0 0 24 24" fill="currentColor" width="36" height="36"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>
                        </span>
                    </div>
                    <div class="bp-author-body">
                        <div class="bp-author-name-row">
                            <h4 class="bp-author-name"><?= e($post['author']) ?></h4>
                            <span class="bp-author-tag">Editorial</span>
                        </div>
                        <p class="bp-author-bio">
                            The team behind <?= e(SITE_NAME) ?> — a small group of builders, writers and researchers focused on making free, well-designed online tools and the practical guides that go alongside them. We write about Islamic guides, generators, and tips for getting more out of everyday tools — clearly, honestly, and without unnecessary jargon.
                        </p>
                        <div class="bp-author-actions">
                            <a class="bp-author-action" href="<?= e(absolute_url('/blog.php')) ?>" aria-label="View all articles by author">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="14" height="14"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                                More articles
                            </a>
                            <a class="bp-author-action" href="#" aria-label="RSS feed">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="14" height="14"><path d="M4 11a9 9 0 0 1 9 9"/><path d="M4 4a16 16 0 0 1 16 16"/><circle cx="5" cy="19" r="1"/></svg>
                                RSS
                            </a>
                        </div>
                    </div>
                </div>

                <!-- ── Comments section (server-backed, /api/comments.php) ──── -->
                <section class="bp-comments"
                         data-comments
                         data-comments-api="<?= e(url('/api/comments.php')) ?>"
                         data-post-slug-api="<?= e($post['slug']) ?>"
                         aria-labelledby="comments-heading">
                    <header class="bp-comments-head">
                        <h2 class="bp-comments-h2" id="comments-heading">
                            Comments <span class="bp-comments-count" data-comments-count>(0)</span>
                        </h2>
                    </header>

                    <!-- Composer -->
                    <div class="bp-composer" data-composer>
                        <span class="bp-composer-avatar" data-composer-avatar></span>
                        <div class="bp-composer-main">
                            <textarea class="bp-composer-input"
                                      data-composer-input
                                      rows="3"
                                      maxlength="2000"
                                      placeholder="Write a comment..."
                                      aria-label="Write a comment"></textarea>
                            <!-- Honeypot (bots fill this; humans never see it) -->
                            <input type="text" name="website" tabindex="-1" autocomplete="off"
                                   class="bp-composer-honeypot" data-composer-honeypot aria-hidden="true">
                            <div class="bp-composer-actions">
                                <input type="text"
                                       class="bp-composer-name"
                                       data-composer-name
                                       maxlength="64"
                                       placeholder="Your name"
                                       aria-label="Your display name" />
                                <span class="bp-composer-counter" data-composer-counter>0 / 2000</span>
                                <span class="bp-composer-status" data-composer-status></span>
                                <button type="button" class="bp-composer-submit" data-composer-submit>
                                    Post Comment
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" width="14" height="14"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Comment list (rendered by JS after fetch) -->
                    <ol class="bp-comment-list" data-comment-list aria-live="polite"></ol>

                    <!-- Empty state (rendered by JS when no comments) -->
                    <div class="bp-comments-empty" data-comments-empty hidden>
                        <p>Be the first to comment on this article.</p>
                    </div>

                    <!-- Loading state -->
                    <div class="bp-comments-loading" data-comments-loading>
                        <span class="bp-comments-spinner" aria-hidden="true"></span>
                        Loading comments…
                    </div>

                    <!-- Hidden post slug for the JS module -->
                    <input type="hidden" data-post-slug value="<?= e($post['slug']) ?>" />
                </section>

                <!-- ── Related posts (3-up image grid) ──── -->
                <?php if (!empty($related)): ?>
                <section class="bp-related-section" aria-labelledby="related-heading">
                    <header class="bp-section-head">
                        <h2 class="bp-section-h2" id="related-heading">Related Posts</h2>
                        <a class="bp-view-all" href="<?= e(blog_url($post['category'])) ?>">More in <?= e($cat['short']) ?> →</a>
                    </header>
                    <div class="bp-grid bp-grid-3">
                        <?php foreach (array_slice($related, 0, 3) as $i => $rp): render_blog_card($rp, ($i % 3) + 1); endforeach; ?>
                    </div>
                </section>
                <?php endif; ?>

            </div>

            <!-- ── RIGHT: Sidebar ───────────────────── -->
            <aside class="bp-col-side" aria-label="Article sidebar">

                <!-- Popular Posts -->
                <?php if (!empty($popular)): ?>
                <div class="bp-side-card">
                    <h3 class="bp-side-title">Popular Posts</h3>
                    <ol class="bp-side-list">
                        <?php foreach (array_slice($popular, 0, 5) as $sp):
                            $simg = post_image($sp);
                        ?>
                        <li class="bp-side-item">
                            <a href="<?= e(post_url($sp['slug'])) ?>" class="bp-side-link">
                                <div class="bp-side-thumb">
                                    <?php if ($simg): ?>
                                        <img src="<?= e($simg) ?>" alt="<?= e($sp['title']) ?>" loading="lazy" />
                                    <?php else: ?>
                                        <span class="bp-side-initials" aria-hidden="true"><?= e(strtoupper(mb_substr($sp['title'] ?? '?', 0, 1))) ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="bp-side-body">
                                    <h4 class="bp-side-h4"><?= e($sp['title']) ?></h4>
                                    <div class="bp-side-meta">
                                        <span><?= e($sp['author'] ?? 'AQZ Team') ?></span>
                                        <span class="bp-side-sep">·</span>
                                        <span><?= e(fmt_date($sp['date'], 'M j, Y')) ?></span>
                                        <span class="bp-meta-icon">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="11" height="11"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
                                            <?= post_comments($sp) ?>
                                        </span>
                                        <span class="bp-meta-icon">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="12" height="12"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                            <?= e(fmt_views($sp['views'] ?? 0)) ?>
                                        </span>
                                    </div>
                                </div>
                            </a>
                        </li>
                        <?php endforeach; ?>
                    </ol>
                </div>
                <?php endif; ?>

                <!-- Recommended Posts -->
                <?php if (!empty($recommended)): ?>
                <div class="bp-side-card">
                    <h3 class="bp-side-title">Recommended Posts</h3>
                    <ol class="bp-side-list">
                        <?php foreach (array_slice($recommended, 0, 4) as $rp):
                            $rimg = post_image($rp);
                        ?>
                        <li class="bp-side-item">
                            <a href="<?= e(post_url($rp['slug'])) ?>" class="bp-side-link">
                                <div class="bp-side-thumb">
                                    <?php if ($rimg): ?>
                                        <img src="<?= e($rimg) ?>" alt="<?= e($rp['title']) ?>" loading="lazy" />
                                    <?php else: ?>
                                        <span class="bp-side-initials" aria-hidden="true"><?= e(strtoupper(mb_substr($rp['title'] ?? '?', 0, 1))) ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="bp-side-body">
                                    <h4 class="bp-side-h4"><?= e($rp['title']) ?></h4>
                                    <div class="bp-side-meta">
                                        <span><?= e($rp['author'] ?? 'AQZ Team') ?></span>
                                        <span class="bp-side-sep">·</span>
                                        <span><?= e(fmt_date($rp['date'], 'M j, Y')) ?></span>
                                        <span class="bp-meta-icon">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="11" height="11"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
                                            <?= post_comments($rp) ?>
                                        </span>
                                        <span class="bp-meta-icon">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="12" height="12"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                            <?= e(fmt_views($rp['views'] ?? 0)) ?>
                                        </span>
                                    </div>
                                </div>
                            </a>
                        </li>
                        <?php endforeach; ?>
                    </ol>
                </div>
                <?php endif; ?>

                <!-- Tag cloud -->
                <?php if (!empty($tags_cloud)): ?>
                <div class="bp-side-card">
                    <h3 class="bp-side-title">Popular Tags</h3>
                    <div class="bp-tag-cloud">
                        <?php foreach (array_slice($tags_cloud, 0, 16) as $t): ?>
                            <a class="bp-tag" href="<?= e(blog_url() . '?q=' . urlencode($t['tag'])) ?>">
                                #<?= e($t['tag']) ?>
                                <span><?= (int) $t['count'] ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

            </aside>

        </div>
    </div>

    </main>

<script src="<?= e(asset_url('/assets/js/blog.js')) ?>" defer></script>
<?php include __DIR__ . '/includes/footer.php'; ?>
