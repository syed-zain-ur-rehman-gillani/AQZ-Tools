<?php
require_once __DIR__ . '/includes/auth.php';
admin_require_login(); // enforce login before any output/mutation (security)

$admin_page  = 'comments';
$admin_title = 'Comments';
$admin_crumbs = [
    ['name' => 'Home', 'url' => url('/admin/')],
    ['name' => 'Comments', 'url' => null],
];

// Filters
$status_f = in_array($_GET['status'] ?? '', ['approved','pending','spam','all'], true) ? $_GET['status'] : 'all';
$q        = trim((string) ($_GET['q'] ?? ''));

$all = comments_all_flat($status_f === 'all' ? null : $status_f);

// Search
if ($q !== '') {
    $needle = mb_strtolower($q);
    $all = array_values(array_filter($all, function ($c) use ($needle) {
        $hay = mb_strtolower(($c['author'] ?? '') . ' ' . ($c['text'] ?? '') . ' ' . ($c['post_slug'] ?? ''));
        return mb_strpos($hay, $needle) !== false;
    }));
}

// Counts (for filter pills)
$counts = [
    'all'      => count(comments_all_flat()),
    'approved' => count(comments_all_flat('approved')),
    'pending'  => count(comments_all_flat('pending')),
    'spam'     => count(comments_all_flat('spam')),
];

include __DIR__ . '/includes/admin-header.php';
?>

<div class="ad-panel">
    <header class="ad-panel-head ad-panel-head-row">
        <div>
            <h2>All Comments <span class="ad-muted-count">(<?= count($all) ?>)</span></h2>
            <p>Approve, mark as spam, or delete comments across every post.</p>
        </div>
    </header>

    <!-- Status filter pills + search -->
    <div class="ad-comment-toolbar">
        <div class="ad-comment-filters">
            <?php foreach (['all' => 'All', 'approved' => 'Approved', 'pending' => 'Pending', 'spam' => 'Spam'] as $k => $label): ?>
            <a class="ad-cm-filter-pill<?= $status_f === $k ? ' active' : '' ?> pill-<?= $k ?>"
               href="<?= htmlspecialchars(url('/admin/comments.php')) ?>?status=<?= $k ?><?= $q ? '&q=' . urlencode($q) : '' ?>">
                <?= htmlspecialchars($label) ?>
                <span><?= (int) $counts[$k] ?></span>
            </a>
            <?php endforeach; ?>
        </div>

        <form class="ad-comment-search" method="get" action="<?= htmlspecialchars(url('/admin/comments.php')) ?>">
            <?php if ($status_f !== 'all'): ?><input type="hidden" name="status" value="<?= htmlspecialchars($status_f) ?>"><?php endif; ?>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" width="16" height="16"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="search" name="q" placeholder="Search by author, text, or post…" value="<?= htmlspecialchars($q) ?>">
        </form>
    </div>

    <?php if (!empty($all)): ?>
    <div class="ad-cm-list">
        <?php foreach ($all as $c):
            $post = post_get($c['post_slug']);
            $when = (int) ($c['created_at'] ?? 0);
            $status = $c['status'] ?? 'approved';
        ?>
        <article class="ad-cm-row status-<?= htmlspecialchars($status) ?>" data-comment-id="<?= htmlspecialchars($c['id']) ?>">
            <div class="ad-cm-author">
                <span class="ad-cm-avatar" data-cm-name="<?= htmlspecialchars($c['author']) ?>"><?= htmlspecialchars(strtoupper(substr(trim($c['author']), 0, 1) ?: '?')) ?></span>
                <div class="ad-cm-author-info">
                    <strong><?= htmlspecialchars($c['author']) ?></strong>
                    <small><code><?= htmlspecialchars(substr($c['author_id'] ?? '', 0, 14)) ?>…</code></small>
                </div>
            </div>

            <div class="ad-cm-body">
                <div class="ad-cm-text"><?= nl2br(htmlspecialchars($c['text'] ?? '')) ?></div>
                <div class="ad-cm-meta">
                    <?php if ($post): ?>
                        <a class="ad-cm-post-link" href="<?= htmlspecialchars(post_url($c['post_slug'])) ?>" target="_blank">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="12" height="12"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                            <?= htmlspecialchars($post['title']) ?>
                        </a>
                    <?php else: ?>
                        <span class="ad-cm-post-orphan">⚠ orphan post: <?= htmlspecialchars($c['post_slug']) ?></span>
                    <?php endif; ?>
                    <span class="ad-cm-sep">·</span>
                    <time datetime="<?= htmlspecialchars(date('c', $when)) ?>">
                        <?= htmlspecialchars(time_ago(date('Y-m-d H:i:s', $when))) ?>
                    </time>
                    <span class="ad-cm-sep">·</span>
                    <span class="ad-cm-likes">❤ <?= count($c['liked_by'] ?? []) ?></span>
                    <?php if (!empty($c['ip'])): ?>
                        <span class="ad-cm-sep">·</span>
                        <span class="ad-cm-ip" title="IP">🌐 <?= htmlspecialchars($c['ip']) ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="ad-cm-status-col">
                <span class="ad-cm-status-pill status-<?= htmlspecialchars($status) ?>">
                    <?= htmlspecialchars(ucfirst($status)) ?>
                </span>
            </div>

            <div class="ad-cm-actions">
                <?php if ($status !== 'approved'): ?>
                <form method="post" action="<?= htmlspecialchars(url('/admin/comment-action.php')) ?>" class="ad-inline-form">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="id" value="<?= htmlspecialchars($c['id']) ?>">
                    <input type="hidden" name="post" value="<?= htmlspecialchars($c['post_slug']) ?>">
                    <input type="hidden" name="op" value="approve">
                    <button type="submit" class="ad-row-btn approve" title="Approve">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" width="14" height="14"><polyline points="20 6 9 17 4 12"/></svg>
                    </button>
                </form>
                <?php endif; ?>
                <?php if ($status !== 'spam'): ?>
                <form method="post" action="<?= htmlspecialchars(url('/admin/comment-action.php')) ?>" class="ad-inline-form">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="id" value="<?= htmlspecialchars($c['id']) ?>">
                    <input type="hidden" name="post" value="<?= htmlspecialchars($c['post_slug']) ?>">
                    <input type="hidden" name="op" value="spam">
                    <button type="submit" class="ad-row-btn warn" title="Mark as spam">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" width="14" height="14"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                    </button>
                </form>
                <?php endif; ?>
                <form method="post" action="<?= htmlspecialchars(url('/admin/comment-action.php')) ?>" class="ad-inline-form"
                      onsubmit="return confirm('Delete this comment? This cannot be undone.');">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="id" value="<?= htmlspecialchars($c['id']) ?>">
                    <input type="hidden" name="post" value="<?= htmlspecialchars($c['post_slug']) ?>">
                    <input type="hidden" name="op" value="delete">
                    <button type="submit" class="ad-row-btn danger" title="Delete">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" width="14" height="14"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                    </button>
                </form>
            </div>
        </article>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="ad-soon">
        <span class="ad-soon-emoji">💬</span>
        <h3>No comments <?= $status_f !== 'all' ? '('.$status_f.')' : 'yet' ?></h3>
        <p>
            <?php if ($q): ?>
                No comments match <strong>&ldquo;<?= htmlspecialchars($q) ?>&rdquo;</strong>.
                <a href="<?= htmlspecialchars(url('/admin/comments.php')) ?>">Clear search</a>.
            <?php elseif ($status_f === 'pending'): ?>
                Nothing waiting for approval. New comments are auto-approved by default.
            <?php elseif ($status_f === 'spam'): ?>
                Nothing flagged as spam. 🎉
            <?php else: ?>
                Comments will show up here as visitors leave them.
            <?php endif; ?>
        </p>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/admin-footer.php'; ?>
