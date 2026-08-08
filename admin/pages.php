<?php
require_once __DIR__ . '/includes/auth.php';
admin_require_login(); // enforce login before any output/mutation (security)

$admin_page  = 'pages';
$admin_title = 'Pages';
$admin_crumbs = [
    ['name' => 'Home', 'url' => url('/admin/')],
    ['name' => 'Pages', 'url' => null],
];

$pages = pages_all();   // sorted by sort_order

include __DIR__ . '/includes/admin-header.php';
?>

<div class="ad-panel">
    <header class="ad-panel-head ad-panel-head-row">
        <div>
            <h2>Static Pages <span class="ad-muted-count">(<?= count($pages) ?>)</span></h2>
            <p>Edit each page's meta title, description, keywords, slug and visibility. Slug changes auto-update the .htaccess routes.</p>
        </div>
    </header>

    <?php if (!empty($pages)): ?>
    <div class="ad-tool-list">
        <?php foreach ($pages as $p):
            $public_url = url('/' . ($p['slug'] ?? $p['id']) . '.php');
            $is_active  = ($p['status'] ?? 'active') === 'active';
        ?>
        <article class="ad-tool-card <?= $is_active ? '' : 'inactive' ?>">
            <div class="ad-tool-emoji"><?= htmlspecialchars($p['emoji'] ?? '📄') ?></div>

            <div class="ad-tool-body">
                <div class="ad-tool-head-row">
                    <h3><?= htmlspecialchars($p['title'] ?? $p['id']) ?></h3>
                    <?php if (!empty($p['show_in_footer'])): ?>
                        <span class="ad-tool-cat-pill cat-page-footer">In Footer</span>
                    <?php endif; ?>
                    <?php if (!$is_active): ?>
                        <span class="ad-tool-status-pill">Inactive</span>
                    <?php endif; ?>
                </div>
                <div class="ad-tool-meta-row">
                    <span class="ad-tool-meta-item">
                        <strong>Slug:</strong>
                        <code>/<?= htmlspecialchars($p['slug'] ?? $p['id']) ?>.php</code>
                    </span>
                    <span class="ad-tool-meta-item ad-tool-meta-truncate" title="<?= htmlspecialchars($p['meta_title'] ?? '') ?>">
                        <strong>Title:</strong>
                        <?= htmlspecialchars(mb_strimwidth($p['meta_title'] ?? '—', 0, 60, '…')) ?>
                    </span>
                    <span class="ad-tool-meta-item">
                        <strong>File:</strong>
                        <code>pages/<?= htmlspecialchars($p['file'] ?? '?') ?></code>
                    </span>
                </div>
            </div>

            <div class="ad-tool-actions">
                <a class="ad-row-btn" href="<?= htmlspecialchars($public_url) ?>" target="_blank" title="Open on site">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="14" height="14"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                </a>
                <a class="ad-row-btn primary" href="<?= htmlspecialchars(url('/admin/page-edit.php')) ?>?id=<?= htmlspecialchars(urlencode($p['id'])) ?>" title="Edit">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="14" height="14"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                </a>
                <form method="post" action="<?= htmlspecialchars(url('/admin/page-action.php')) ?>" class="ad-inline-form">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="id" value="<?= htmlspecialchars($p['id']) ?>">
                    <input type="hidden" name="op" value="toggle">
                    <button type="submit" class="ad-row-btn <?= $is_active ? 'warn' : 'approve' ?>" title="<?= $is_active ? 'Deactivate' : 'Activate' ?>">
                        <?php if ($is_active): ?>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" width="14" height="14"><circle cx="12" cy="12" r="10"/><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/></svg>
                        <?php else: ?>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" width="14" height="14"><polyline points="20 6 9 17 4 12"/></svg>
                        <?php endif; ?>
                    </button>
                </form>
            </div>
        </article>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="ad-soon">
        <span class="ad-soon-emoji">📄</span>
        <h3>No pages yet</h3>
        <p>The pages registry seed should have populated automatically — check <code>includes/data.php</code>.</p>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/admin-footer.php'; ?>
