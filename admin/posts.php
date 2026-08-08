<?php
require_once __DIR__ . '/includes/auth.php';
admin_require_login(); // enforce login before any output/mutation (security)

$admin_page  = 'posts';
$admin_title = 'Posts';
$admin_crumbs = [
    ['name' => 'Home', 'url' => url('/admin/')],
    ['name' => 'Posts', 'url' => null],
];

// ── Filters ──────────────────────────────────────────
$q       = trim((string) ($_GET['q']     ?? ''));
$cat_f   = (string) ($_GET['cat']   ?? '');
$sort    = in_array($_GET['sort'] ?? '', ['recent','oldest','popular','title'], true) ? $_GET['sort'] : 'recent';
$page    = max(1, (int) ($_GET['page'] ?? 1));
$per     = 20;

// Validate cat filter
if ($cat_f !== '' && !cat_get($cat_f)) $cat_f = '';

$res = post_query([
    'status' => 'any',   // admin list shows drafts + archived too
    'q'      => $q ?: null,
    'cat'    => $cat_f ?: null,
    'sort'   => $sort === 'title' ? 'recent' : $sort,  // we'll re-sort by title below
    'limit'  => $per,
    'offset' => ($page - 1) * $per,
]);
// Custom sort by title (post_query doesn't support it directly)
if ($sort === 'title') {
    $all = post_query(['status' => 'any', 'q' => $q ?: null, 'cat' => $cat_f ?: null])['items'];
    usort($all, fn($a, $b) => strcasecmp($a['title'], $b['title']));
    $res['items'] = array_slice($all, ($page - 1) * $per, $per);
    $res['total'] = count($all);
}

$total_pages = max(1, (int) ceil($res['total'] / $per));

include __DIR__ . '/includes/admin-header.php';
?>

<div class="ad-panel">
    <header class="ad-panel-head ad-panel-head-row">
        <div>
            <h2>All Posts <span class="ad-muted-count">(<?= (int) $res['total'] ?>)</span></h2>
            <p>List, search, edit and delete blog posts.</p>
        </div>
        <a class="ad-btn primary" href="<?= htmlspecialchars(url('/admin/post-edit.php')) ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="14" height="14"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            New Post
        </a>
    </header>

    <!-- Filter / search bar -->
    <form class="ad-filter-bar" method="get" action="<?= htmlspecialchars(url('/admin/posts.php')) ?>">
        <div class="ad-filter-search">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" width="16" height="16"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="search" name="q" placeholder="Search by title, excerpt, tag…" value="<?= htmlspecialchars($q) ?>">
        </div>
        <select name="cat" class="ad-filter-select">
            <option value="">All categories</option>
            <?php foreach (cat_all() as $cslug => $c): ?>
                <option value="<?= htmlspecialchars($cslug) ?>" <?= $cat_f === $cslug ? 'selected' : '' ?>>
                    <?= htmlspecialchars($c['emoji'] . ' ' . $c['short']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <select name="sort" class="ad-filter-select">
            <option value="recent"  <?= $sort === 'recent'  ? 'selected' : '' ?>>Most recent</option>
            <option value="oldest"  <?= $sort === 'oldest'  ? 'selected' : '' ?>>Oldest first</option>
            <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>Most viewed</option>
            <option value="title"   <?= $sort === 'title'   ? 'selected' : '' ?>>Title A→Z</option>
        </select>
        <button type="submit" class="ad-btn ghost">Filter</button>
        <?php if ($q || $cat_f): ?>
            <a href="<?= htmlspecialchars(url('/admin/posts.php')) ?>" class="ad-filter-clear">× Clear</a>
        <?php endif; ?>
    </form>

    <!-- Posts table -->
    <?php if (!empty($res['items'])): ?>
    <table class="ad-table ad-posts-table">
        <thead>
            <tr>
                <th class="ad-col-thumb"></th>
                <th>Title</th>
                <th>Category</th>
                <th>Author</th>
                <th>Date</th>
                <th>Stats</th>
                <th class="ad-col-actions">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($res['items'] as $p):
                $rcat = cat_get($p['category']) ?? [];   // may be null if the post's category was deleted
                $img  = post_image($p);
                $sub  = !empty($p['subcategory']) ? cat_sub_get($p['category'], $p['subcategory']) : null;
            ?>
            <tr>
                <td class="ad-col-thumb">
                    <a class="ad-row-thumb" href="<?= htmlspecialchars(url('/admin/post-edit.php')) ?>?slug=<?= htmlspecialchars(urlencode($p['slug'])) ?>" aria-label="Edit <?= htmlspecialchars($p['title']) ?>">
                        <?php if ($img): ?>
                            <img src="<?= htmlspecialchars($img) ?>" alt="" loading="lazy">
                        <?php else: ?>
                            <span class="ad-row-emoji"><?= htmlspecialchars($p['emoji'] ?? '📰') ?></span>
                        <?php endif; ?>
                    </a>
                </td>
                <td>
                    <div class="ad-row-title">
                        <?php if (!empty($p['featured'])): ?><span class="ad-row-star" title="Featured">⭐</span><?php endif; ?>
                        <strong><?= htmlspecialchars($p['title']) ?></strong>
                    </div>
                    <div class="ad-row-meta">
                        <code><?= htmlspecialchars($p['slug']) ?></code>
                        <?php if (!empty($p['tags'])): ?>
                            <?php foreach (array_slice($p['tags'], 0, 3) as $t): ?>
                                <span class="ad-row-tag">#<?= htmlspecialchars($t) ?></span>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </td>
                <td>
                    <span class="ad-tag-pill"><?= htmlspecialchars($rcat['short'] ?? '—') ?></span>
                    <?php if ($sub): ?>
                        <div class="ad-row-sub"><?= htmlspecialchars($sub['emoji'] . ' ' . $sub['name']) ?></div>
                    <?php endif; ?>
                </td>
                <td><?= htmlspecialchars($p['author'] ?? 'AQZ Team') ?></td>
                <td>
                    <time datetime="<?= htmlspecialchars(fmt_date_iso($p['date'])) ?>"><?= htmlspecialchars(fmt_date($p['date'])) ?></time>
                    <?php if (!empty($p['updated']) && $p['updated'] !== $p['date']): ?>
                        <div class="ad-row-sub">Updated <?= htmlspecialchars(time_ago($p['updated'])) ?></div>
                    <?php endif; ?>
                </td>
                <td>
                    <div class="ad-row-stats">
                        <span title="Views">👁 <?= htmlspecialchars(fmt_views($p['views'] ?? 0)) ?></span>
                        <span title="Comments">💬 <?= (int) ($p['comments'] ?? 0) ?></span>
                        <span title="Read time">⏱ <?= (int) ($p['read_time'] ?? 0) ?>m</span>
                    </div>
                </td>
                <td class="ad-col-actions">
                    <div class="ad-row-actions">
                        <a class="ad-row-btn" href="<?= htmlspecialchars(post_url($p['slug'])) ?>" target="_blank" title="View on site">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="14" height="14"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </a>
                        <a class="ad-row-btn primary" href="<?= htmlspecialchars(url('/admin/post-edit.php')) ?>?slug=<?= htmlspecialchars(urlencode($p['slug'])) ?>" title="Edit">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="14" height="14"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                        </a>
                        <form method="post" action="<?= htmlspecialchars(url('/admin/post-delete.php')) ?>" class="ad-inline-form" onsubmit="return confirm('Delete &quot;<?= htmlspecialchars(addslashes($p['title']), ENT_QUOTES) ?>&quot;? This cannot be undone.');">
                            <?php csrf_field(); ?>
                            <input type="hidden" name="slug" value="<?= htmlspecialchars($p['slug']) ?>">
                            <button type="submit" class="ad-row-btn danger" title="Delete">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="14" height="14"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                            </button>
                        </form>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <?php if ($total_pages > 1): ?>
    <nav class="ad-pagination" aria-label="Pagination">
        <?php for ($i = 1; $i <= $total_pages; $i++):
            $url = url('/admin/posts.php') . '?' . http_build_query(array_filter([
                'q' => $q, 'cat' => $cat_f, 'sort' => $sort,
                'page' => $i > 1 ? $i : null,
            ]));
        ?>
            <?php if ($i === $page): ?>
                <span class="ad-page-btn active"><?= $i ?></span>
            <?php else: ?>
                <a class="ad-page-btn" href="<?= htmlspecialchars($url) ?>"><?= $i ?></a>
            <?php endif; ?>
        <?php endfor; ?>
    </nav>
    <?php endif; ?>

    <?php else: ?>
    <div class="ad-soon">
        <span class="ad-soon-emoji">🔍</span>
        <h3>No posts found</h3>
        <p>
            <?php if ($q || $cat_f): ?>
                Nothing matches your filter. <a href="<?= htmlspecialchars(url('/admin/posts.php')) ?>">Clear filter</a>.
            <?php else: ?>
                You haven't published any posts yet.
            <?php endif; ?>
        </p>
        <a class="ad-btn primary" href="<?= htmlspecialchars(url('/admin/post-edit.php')) ?>" style="margin-top:12px;">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="14" height="14"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Create your first post
        </a>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/admin-footer.php'; ?>
