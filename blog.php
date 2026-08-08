<?php
/**
 * Blog index — classic two-column layout (Latest + Sidebar).
 *
 * Three views:
 *   1. HOME (no cat, no q, page 1) — "Latest Posts" grid + Popular/Recommended/Tags sidebar
 *   2. CATEGORY (?cat=islamic[&sub=zakat]) — same layout, filtered title + grid
 *   3. SEARCH (?q=...) — same layout, "Search results" header
 *
 * The sidebar is identical across all three views so users always have
 * Popular Posts, Recommended Posts and Popular Tags one click away.
 */
require_once __DIR__ . '/includes/functions.php';

// ── Read & validate inputs ────────────────────────────────────────
$cat_slug  = isset($_GET['cat']) && cat_get($_GET['cat']) ? $_GET['cat'] : null;
$sub_slug  = ($cat_slug && isset($_GET['sub']) && cat_sub_get($cat_slug, $_GET['sub'])) ? $_GET['sub'] : null;
$query_str = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
$sort      = in_array($_GET['sort'] ?? '', ['recent','popular','oldest'], true) ? $_GET['sort'] : 'recent';
$page      = max(1, (int) ($_GET['page'] ?? 1));

$cat = $cat_slug ? cat_get($cat_slug) : null;
$sub = $sub_slug ? cat_sub_get($cat_slug, $sub_slug) : null;

// ── Run query for the main grid ──────────────────────────────────
$result = post_query([
    'cat'    => $cat_slug,
    'sub'    => $sub_slug,
    'q'      => $query_str ?: null,
    'sort'   => $sort,
    'limit'  => POSTS_PER_PAGE,
    'offset' => ($page - 1) * POSTS_PER_PAGE,
]);
$total_pages = max(1, (int) ceil($result['total'] / POSTS_PER_PAGE));
$page = min($page, $total_pages);

// ── SEO & breadcrumbs ─────────────────────────────────────────────
if ($query_str) {
    $page_title = 'Search: ' . $query_str . ' — ' . SITE_NAME . ' Blog';
    $page_desc  = 'Search results for "' . $query_str . '" in the ' . SITE_NAME . ' blog.';
} elseif ($sub) {
    $page_title = $sub['name'] . ' — ' . $cat['short'] . ' Articles | ' . SITE_NAME;
    $page_desc  = $sub['description'];
} elseif ($cat) {
    // Real SEO: prefer the admin-set meta_title / meta_desc / meta_keys when
    // they're non-empty (?? only falls back on null — empty strings sneak
    // through, so we use ?: to fall back on any falsy value).
    $page_title = (!empty($cat['meta_title']) ? $cat['meta_title'] : $cat['name']) . ' | ' . SITE_NAME . ' Blog';
    $page_desc  = !empty($cat['meta_desc']) ? $cat['meta_desc']
                : (!empty($cat['description']) ? $cat['description']
                : 'Articles and guides about ' . $cat['name'] . ' on ' . SITE_NAME . '.');
    $page_keys  = $cat['meta_keys'] ?? '';
} else {
    $page_title = SITE_NAME . ' Blog — Guides, Tutorials & Tips';
    $page_desc  = 'Helpful guides, tutorials, and insights from ' . SITE_NAME . '. Learn how to get the most out of our free online tools.';
}
if ($total_pages > 1 && $page > 1) {
    $page_title = 'Page ' . $page . ' — ' . $page_title;
}

$robots = 'index, follow, max-image-preview:large';
if ($query_str)    $robots = 'noindex, follow';
elseif ($page > 1) $robots = 'noindex, follow';

$canonical_path = blog_url($cat_slug, $sub_slug);
$canonical = absolute_url($canonical_path);
$rel_prev = $page > 1            ? absolute_url(blog_url($cat_slug, $sub_slug, $page > 2 ? $page - 1 : null)) : null;
$rel_next = $page < $total_pages ? absolute_url(blog_url($cat_slug, $sub_slug, $page + 1)) : null;

$crumbs = [['name' => 'Home', 'url' => url('/index.php')], ['name' => 'Blog', 'url' => url('/blog.php')]];
if ($cat) $crumbs[] = ['name' => $cat['name'], 'url' => $sub ? blog_url($cat_slug) : null];
if ($sub) $crumbs[] = ['name' => $sub['name'], 'url' => null];

$jsonld = [];
if (!empty($result['items'])) {
    $jsonld[] = jsonld_itemlist($result['items'], $page_title);
}
if (!$cat && !$query_str && $page === 1) {
    $jsonld[] = [
        '@context'    => 'https://schema.org',
        '@type'       => 'Blog',
        'name'        => SITE_NAME . ' Blog',
        'url'         => absolute_url('/blog.php'),
        'description' => $page_desc,
    ];
}

$SEO = seo_defaults([
    'title'       => $page_title,
    'description' => $page_desc,
    'keywords'    => $page_keys ?? '',
    'canonical'   => $canonical,
    'robots'      => $robots,
    'rel_prev'    => $rel_prev,
    'rel_next'    => $rel_next,
    'breadcrumbs' => $crumbs,
    'jsonld'      => $jsonld,
    'active_nav'  => 'blog',
]);

include __DIR__ . '/includes/header.php';

$pagination = pagination_build($page, $total_pages);

// ── Sidebar data (shared across views) ──────────────────────────
$popular     = post_query(['sort' => 'popular', 'limit' => 5])['items'];
$recommended = post_query([
    'cat'   => $cat_slug,
    'sort'  => 'recent',
    'limit' => 4,
])['items'];
// If category filter yields too few, top up from all posts
if (count($recommended) < 4) {
    $extra = post_query(['sort' => 'recent', 'limit' => 8])['items'];
    foreach ($extra as $ep) {
        if (count($recommended) >= 4) break;
        if (!in_array($ep['slug'], array_column($recommended, 'slug'), true)) {
            $recommended[] = $ep;
        }
    }
}
$tags = tag_cloud(20);
?>

<main id="main" class="bp-page">

    <!-- ════════════════════════════════════
         PAGE HEADER
         ════════════════════════════════════ -->
    <header class="bp-header">
        <div class="container bp-header-inner">
            <div class="bp-header-left">
                <span class="bp-eyebrow">
                    <?php if ($cat):     ?><?= e($cat['short']) ?>
                    <?php elseif ($query_str): ?>Search
                    <?php else:          ?>The Blog<?php endif; ?>
                </span>
                <h1 class="bp-h1">
                    <?php if ($sub):       ?><?= e($sub['name']) ?> <span class="bp-h1-light">in <?= e($cat['short']) ?></span>
                    <?php elseif ($cat):   ?><?= e($cat['name']) ?>
                    <?php elseif ($query_str): ?>Results for &ldquo;<?= e($query_str) ?>&rdquo;
                    <?php else:            ?>Stories, guides &amp; <span class="bp-h1-grad">how-tos.</span><?php endif; ?>
                </h1>
                <p class="bp-sub">
                    <?php if ($sub):           echo e($sub['description']);
                    elseif ($cat):             echo e($cat['description']);
                    elseif ($query_str):       echo (int) $result['total'] . ' ' . ((int) $result['total'] === 1 ? 'article matches' : 'articles match') . ' your search.';
                    else:                      echo 'Plain-English explainers and step-by-step guides from the ' . e(SITE_NAME) . ' team.';
                    endif; ?>
                </p>
            </div>

            <form class="bp-search" method="get" action="<?= e(url('/blog.php')) ?>" role="search">
                <svg class="bp-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                    <circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                </svg>
                <label for="q" class="visually-hidden">Search articles</label>
                <input id="q" name="q" type="search" placeholder="Search…" value="<?= e($query_str) ?>" />
                <button type="submit" aria-label="Search">→</button>
            </form>
        </div>
    </header>

    <!-- ════════════════════════════════════
         CATEGORY NAV (sticky, single row)
         ════════════════════════════════════ -->
    <nav class="bp-nav" aria-label="Filter by category">
        <div class="container bp-nav-inner">
            <a href="<?= e(blog_url()) ?>"
               class="bp-pill <?= !$cat_slug && !$query_str ? 'active' : '' ?>">
                All <span><?= (int) post_query()['total'] ?></span>
            </a>
            <?php foreach (cat_all() as $slug => $c):
                // Hide inactive categories from the public site. Show all active
                // ones — even those with no posts yet — so newly-created categories
                // appear immediately.
                if (($c['status'] ?? 'active') !== 'active') continue;
                $cnt = post_count_in_cat($slug);
            ?>
                <a href="<?= e(blog_url($slug)) ?>"
                   class="bp-pill <?= $cat_slug === $slug ? 'active' : '' ?>">
                    <?= e($c['short']) ?> <span><?= $cnt ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </nav>

    <?php if ($cat && cat_subs($cat_slug)): ?>
    <!-- Subcategory pills (only on category pages) -->
    <div class="bp-subnav">
        <div class="container">
            <a href="<?= e(blog_url($cat_slug)) ?>"
               class="bp-sub-pill <?= !$sub_slug ? 'active' : '' ?>">All <?= e($cat['short']) ?> <span><?= post_count_in_cat($cat_slug) ?></span></a>
            <?php foreach (cat_subs($cat_slug) as $sslug => $s):
                if (($s['status'] ?? 'active') !== 'active') continue;
                $sc = post_count_in_cat($cat_slug, $sslug);
            ?>
                <a href="<?= e(blog_url($cat_slug, $sslug)) ?>"
                   class="bp-sub-pill <?= $sub_slug === $sslug ? 'active' : '' ?>"
                   <?= $sc === 0 ? 'data-empty="true"' : '' ?>>
                    <?= e($s['name']) ?> <span><?= $sc ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- ════════════════════════════════════
         TWO-COLUMN: GRID + SIDEBAR
         ════════════════════════════════════ -->
    <section class="bp-main container">
        <div class="bp-layout">

            <!-- ── LEFT: Latest / Filtered posts ───────── -->
            <div class="bp-col-main">
                <header class="bp-section-head">
                    <h2 class="bp-section-h2">
                        <?php if ($sub):       ?><?= e($sub['name']) ?> Posts
                        <?php elseif ($cat):   ?>Latest in <?= e($cat['short']) ?>
                        <?php elseif ($query_str): ?>Matching Articles
                        <?php else:            ?>Latest Posts<?php endif; ?>
                    </h2>
                    <?php if (!$cat_slug && !$query_str): ?>
                        <a class="bp-view-all" href="<?= e(blog_url()) ?>?sort=recent">View All Posts →</a>
                    <?php elseif ($result['total'] > 0): ?>
                        <form class="bp-sort" method="get" action="<?= e(url('/blog.php')) ?>">
                            <?php if ($cat_slug): ?><input type="hidden" name="cat" value="<?= e($cat_slug) ?>"><?php endif; ?>
                            <?php if ($sub_slug): ?><input type="hidden" name="sub" value="<?= e($sub_slug) ?>"><?php endif; ?>
                            <?php if ($query_str): ?><input type="hidden" name="q" value="<?= e($query_str) ?>"><?php endif; ?>
                            <select id="sortBy" name="sort" onchange="this.form.submit()" aria-label="Sort by">
                                <option value="recent"  <?= $sort === 'recent'  ? 'selected' : '' ?>>Most recent</option>
                                <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>Most popular</option>
                                <option value="oldest"  <?= $sort === 'oldest'  ? 'selected' : '' ?>>Oldest first</option>
                            </select>
                        </form>
                    <?php endif; ?>
                </header>

                <?php if (!empty($result['items'])): ?>
                    <div class="bp-grid">
                        <?php foreach ($result['items'] as $i => $p): render_blog_card($p, ($i % 3) + 1); endforeach; ?>
                    </div>

                    <?php if ($total_pages > 1): ?>
                    <nav class="blog-pagination" aria-label="Blog pagination">
                        <?php foreach ($pagination['items'] as $item): ?>
                            <?php if ($item['type'] === 'prev'): ?>
                                <?php if (!empty($item['disabled'])): ?>
                                    <button class="page-btn page-prev" disabled aria-label="Previous page">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"/></svg>
                                        <span>Prev</span>
                                    </button>
                                <?php else: ?>
                                    <a class="page-btn page-prev" href="<?= e(blog_url($cat_slug, $sub_slug, $item['page'] > 1 ? $item['page'] : null)) ?>" aria-label="Previous page">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"/></svg>
                                        <span>Prev</span>
                                    </a>
                                <?php endif; ?>
                            <?php elseif ($item['type'] === 'next'): ?>
                                <?php if (!empty($item['disabled'])): ?>
                                    <button class="page-btn page-next" disabled aria-label="Next page">
                                        <span>Next</span>
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"/></svg>
                                    </button>
                                <?php else: ?>
                                    <a class="page-btn page-next" href="<?= e(blog_url($cat_slug, $sub_slug, $item['page'])) ?>" aria-label="Next page">
                                        <span>Next</span>
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"/></svg>
                                    </a>
                                <?php endif; ?>
                            <?php elseif ($item['type'] === 'dots'): ?>
                                <span class="page-dots" aria-hidden="true">…</span>
                            <?php else: ?>
                                <?php if (!empty($item['active'])): ?>
                                    <span class="page-btn page-num active" aria-current="page"><?= (int) $item['page'] ?></span>
                                <?php else: ?>
                                    <a class="page-btn page-num" href="<?= e(blog_url($cat_slug, $sub_slug, $item['page'] > 1 ? $item['page'] : null)) ?>"><?= (int) $item['page'] ?></a>
                                <?php endif; ?>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </nav>
                    <?php endif; ?>

                <?php else: ?>
                    <div class="bp-empty">
                        <h3>No articles found</h3>
                        <p>
                            <?php if ($query_str): ?>
                                We couldn't find anything matching <strong>&ldquo;<?= e($query_str) ?>&rdquo;</strong>. Try a different keyword.
                            <?php else: ?>
                                No articles in this category yet. New content lands regularly.
                            <?php endif; ?>
                        </p>
                        <a class="btn-primary" href="<?= e(blog_url()) ?>">
                            Browse all articles
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14M13 5l7 7-7 7"/></svg>
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- ── RIGHT: Sidebar ───────────────────────── -->
            <aside class="bp-col-side" aria-label="More to explore">

                <!-- Popular posts -->
                <?php if (!empty($popular)): ?>
                <div class="bp-side-card">
                    <h3 class="bp-side-title">Popular Posts</h3>
                    <ol class="bp-side-list">
                        <?php foreach ($popular as $i => $sp):
                            $img = post_image($sp);
                        ?>
                        <li class="bp-side-item">
                            <a href="<?= e(post_url($sp['slug'])) ?>" class="bp-side-link">
                                <div class="bp-side-thumb">
                                    <?php if ($img): ?>
                                        <img src="<?= e($img) ?>" alt="<?= e($sp['title']) ?>" loading="lazy" />
                                    <?php else: ?>
                                        <span class="bp-side-initials" aria-hidden="true"><?= e(strtoupper(mb_substr($sp['title'] ?? '?', 0, 1))) ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="bp-side-body">
                                    <h4 class="bp-side-h4"><?= e($sp['title']) ?></h4>
                                    <div class="bp-side-meta">
                                        <span><?= e($sp['author'] ?? 'AQZ Team') ?></span>
                                        <span class="bp-side-sep" aria-hidden="true">·</span>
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

                <!-- Recommended posts -->
                <?php if (!empty($recommended)): ?>
                <div class="bp-side-card">
                    <h3 class="bp-side-title">Recommended Posts</h3>
                    <ol class="bp-side-list">
                        <?php foreach (array_slice($recommended, 0, 4) as $rp):
                            $img = post_image($rp);
                        ?>
                        <li class="bp-side-item">
                            <a href="<?= e(post_url($rp['slug'])) ?>" class="bp-side-link">
                                <div class="bp-side-thumb">
                                    <?php if ($img): ?>
                                        <img src="<?= e($img) ?>" alt="<?= e($rp['title']) ?>" loading="lazy" />
                                    <?php else: ?>
                                        <span class="bp-side-initials" aria-hidden="true"><?= e(strtoupper(mb_substr($rp['title'] ?? '?', 0, 1))) ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="bp-side-body">
                                    <h4 class="bp-side-h4"><?= e($rp['title']) ?></h4>
                                    <div class="bp-side-meta">
                                        <span><?= e($rp['author'] ?? 'AQZ Team') ?></span>
                                        <span class="bp-side-sep" aria-hidden="true">·</span>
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

                <!-- Popular tags -->
                <?php if (!empty($tags)): ?>
                <div class="bp-side-card">
                    <h3 class="bp-side-title">Popular Tags</h3>
                    <div class="bp-tag-cloud">
                        <?php foreach ($tags as $t): ?>
                            <a class="bp-tag" href="<?= e(blog_url() . '?q=' . urlencode($t['tag'])) ?>">
                                #<?= e($t['tag']) ?>
                                <span><?= (int) $t['count'] ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Newsletter -->
                <div class="bp-side-card bp-side-newsletter">
                    <h3 class="bp-side-title">Stay updated</h3>
                    <p>One email a month. Pure signal, no spam.</p>
                    <form onsubmit="handleNewsletter(event)">
                        <label for="bp-side-email" class="visually-hidden">Email</label>
                        <input id="bp-side-email" type="email" placeholder="you@example.com" required />
                        <button type="submit">Subscribe →</button>
                    </form>
                </div>

            </aside>

        </div>
    </section>

</main>

<script src="<?= e(asset_url('/assets/js/blog.js')) ?>" defer></script>
<?php include __DIR__ . '/includes/footer.php'; ?>
