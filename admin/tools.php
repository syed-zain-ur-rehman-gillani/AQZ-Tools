<?php
require_once __DIR__ . '/includes/auth.php';
admin_require_login(); // enforce login before any output/mutation (security)
require_once __DIR__ . '/../includes/analytics.php';

// Per-tool view counts from the local pageview log, keyed by tool id.
$__pages_all = analytics_data()['pages'];
function tool_view_count(array $t): int {
    global $__pages_all;
    $cat_url = function_exists('tool_category_url_slug') ? tool_category_url_slug($t['category'] ?? '') : ($t['category'] ?? '');
    return (int) ($__pages_all['/' . $cat_url . '/' . ($t['slug'] ?? '') . '/'] ?? 0);
}

$admin_page  = 'tools';
$admin_title = 'Tools';
$admin_crumbs = [
    ['name' => 'Home', 'url' => url('/admin/')],
    ['name' => 'Tools', 'url' => null],
];

// Filter by category
$cat_f = trim((string) ($_GET['cat'] ?? ''));
$valid_cats = ['islamic', 'generators', 'health'];
if (!in_array($cat_f, $valid_cats, true)) $cat_f = '';

$tools = tools_load();
$visible = [];
foreach ($tools as $t) {
    if ($cat_f !== '' && ($t['category'] ?? '') !== $cat_f) continue;
    $visible[] = $t;
}
usort($visible, function ($a, $b) {
    if (($a['category'] ?? '') !== ($b['category'] ?? '')) {
        return strcmp($a['category'] ?? '', $b['category'] ?? '');
    }
    return ((int)($a['sort_order'] ?? 0)) <=> ((int)($b['sort_order'] ?? 0));
});

$counts = [];
foreach ($valid_cats as $c) $counts[$c] = tools_count($c);
$counts['all'] = count($tools);

include __DIR__ . '/includes/admin-header.php';
?>

<div class="ad-panel">
    <header class="ad-panel-head ad-panel-head-row">
        <div>
            <h2>Tool Registry <span class="ad-muted-count">(<?= count($tools) ?>)</span></h2>
            <p>Edit each tool's meta title, description, keywords, slug and visibility. Slug changes auto-update the .htaccess routes.</p>
        </div>
    </header>

    <!-- Category filter pills -->
    <div class="ad-comment-toolbar">
        <div class="ad-comment-filters">
            <a class="ad-cm-filter-pill <?= $cat_f === '' ? 'active pill-all' : '' ?>"
               href="<?= htmlspecialchars(url('/admin/tools.php')) ?>">
                All <span><?= $counts['all'] ?></span>
            </a>
            <?php
            $cat_meta = [
                'islamic'    => ['🕌', 'Islamic',    'pill-approved'],
                'generators' => ['🎨', 'Generators', 'pill-pending'],
                'health'     => ['💧', 'Health',     'pill-spam'],
            ];
            foreach ($cat_meta as $k => $m):
            ?>
            <a class="ad-cm-filter-pill <?= $cat_f === $k ? 'active ' . $m[2] : '' ?>"
               href="<?= htmlspecialchars(url('/admin/tools.php')) ?>?cat=<?= $k ?>">
                <?= $m[0] ?> <?= $m[1] ?> <span><?= $counts[$k] ?></span>
            </a>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if (!empty($visible)): ?>
    <div class="ad-tool-list">
        <?php foreach ($visible as $t):
            $public_url = url('/' . ($t['slug'] ?? $t['id']) . '.php');
            $is_active  = ($t['status'] ?? 'active') === 'active';
        ?>
        <article class="ad-tool-card <?= $is_active ? '' : 'inactive' ?>">
            <div class="ad-tool-emoji"><?= htmlspecialchars($t['emoji'] ?? '🛠') ?></div>

            <div class="ad-tool-body">
                <div class="ad-tool-head-row">
                    <h3><?= htmlspecialchars($t['name'] ?? $t['id']) ?></h3>
                    <span class="ad-tool-cat-pill cat-<?= htmlspecialchars($t['category'] ?? '') ?>">
                        <?= htmlspecialchars(ucfirst($t['category'] ?? '')) ?>
                    </span>
                    <?php if (!$is_active): ?>
                        <span class="ad-tool-status-pill">Inactive</span>
                    <?php endif; ?>
                </div>
                <p class="ad-tool-tagline"><?= htmlspecialchars($t['tagline'] ?? '') ?></p>
                <div class="ad-tool-meta-row">
                    <span class="ad-tool-meta-item">
                        <strong>Slug:</strong>
                        <code>/<?= htmlspecialchars($t['slug'] ?? $t['id']) ?>.php</code>
                    </span>
                    <span class="ad-tool-meta-item ad-tool-meta-truncate" title="<?= htmlspecialchars($t['meta_title'] ?? '') ?>">
                        <strong>Title:</strong>
                        <?= htmlspecialchars(mb_strimwidth($t['meta_title'] ?? '—', 0, 60, '…')) ?>
                    </span>
                    <span class="ad-tool-meta-item" title="Local page views (all-time)">
                        <strong>👁 Views:</strong>
                        <?= htmlspecialchars(fmt_views(tool_view_count($t))) ?>
                    </span>
                </div>
            </div>

            <div class="ad-tool-actions">
                <a class="ad-row-btn" href="<?= htmlspecialchars($public_url) ?>" target="_blank" title="Open on site">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="14" height="14"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                </a>
                <a class="ad-row-btn primary" href="<?= htmlspecialchars(url('/admin/tool-edit.php')) ?>?id=<?= htmlspecialchars(urlencode($t['id'])) ?>" title="Edit">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="14" height="14"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                </a>
                <form method="post" action="<?= htmlspecialchars(url('/admin/tool-action.php')) ?>" class="ad-inline-form">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="id" value="<?= htmlspecialchars($t['id']) ?>">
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
        <span class="ad-soon-emoji">🛠</span>
        <h3>No tools<?= $cat_f !== '' ? ' in this category' : '' ?></h3>
        <p>Tool registry is empty. Tools.json should auto-seed on first load.</p>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/admin-footer.php'; ?>
