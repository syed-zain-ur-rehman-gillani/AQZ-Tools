<?php
require_once __DIR__ . '/includes/auth.php';
admin_require_login(); // enforce login before any output/mutation (security)

$admin_page  = 'categories';
$admin_title = 'Categories';
$admin_crumbs = [
    ['name' => 'Home', 'url' => url('/admin/')],
    ['name' => 'Categories', 'url' => null],
];

$cats = cat_all();

// "Just saved" highlight — set by category-edit.php on success.
$just = trim((string) ($_GET['just'] ?? ''));

include __DIR__ . '/includes/admin-header.php';
?>

<div class="ad-panel">
    <header class="ad-panel-head ad-panel-head-row">
        <div>
            <h2>Categories <span class="ad-muted-count">(<?= count($cats) ?>)</span></h2>
            <p>Top-level taxonomy. Each category can hold multiple subcategories.</p>
        </div>
        <a class="ad-btn primary" href="<?= htmlspecialchars(url('/admin/category-edit.php')) ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="14" height="14"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            New Category
        </a>
    </header>

    <?php if (!empty($cats)): ?>
    <div class="ad-cat-list">
        <?php foreach ($cats as $cslug => $c):
            $count   = cat_post_count($cslug);
            $subs    = $c['subcategories'] ?? [];
            $initial = mb_strtoupper(mb_substr($c['name'] ?? $cslug, 0, 1));
            $is_just = ($cslug === $just);
        ?>
        <article id="cat-<?= htmlspecialchars($cslug) ?>"
                 class="ad-cat-card cat-color-primary <?= $is_just ? 'just-saved' : '' ?>">
            <header class="ad-cat-card-head">
                <span class="ad-cat-avatar" aria-hidden="true"><?= htmlspecialchars($initial) ?></span>
                <div class="ad-cat-card-title">
                    <h3>
                        <?= htmlspecialchars($c['name'] ?? $cslug) ?>
                        <?php if (!empty($c['short']) && $c['short'] !== ($c['name'] ?? $cslug)): ?>
                            <span class="ad-cat-short"><?= htmlspecialchars($c['short']) ?></span>
                        <?php endif; ?>
                        <?php if ($is_just): ?>
                            <span class="ad-cat-just-badge">Just saved</span>
                        <?php endif; ?>
                    </h3>
                    <div class="ad-cat-meta">
                        <code><?= htmlspecialchars($cslug) ?></code>
                        <span><?= $count ?> <?= $count === 1 ? 'post' : 'posts' ?></span>
                        <?php if (!empty($subs)): ?>
                            <span><?= count($subs) ?> <?= count($subs) === 1 ? 'subcategory' : 'subcategories' ?></span>
                        <?php endif; ?>
                        <?php if (($c['status'] ?? 'active') === 'inactive'): ?>
                            <span class="ad-cm-status-pill status-pending">Inactive</span>
                        <?php else: ?>
                            <span class="ad-cm-status-pill status-approved">Active</span>
                        <?php endif; ?>
                        <span class="ad-cat-lang" title="Language"><?= htmlspecialchars($c['language'] ?? 'en') ?></span>
                    </div>
                </div>
                <div class="ad-cat-card-actions">
                    <a class="ad-row-btn" href="<?= htmlspecialchars(blog_url($cslug)) ?>" target="_blank" title="View on site">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="14" height="14"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    </a>
                    <a class="ad-row-btn primary" href="<?= htmlspecialchars(url('/admin/category-edit.php')) ?>?slug=<?= htmlspecialchars(urlencode($cslug)) ?>" title="Edit">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="14" height="14"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                    </a>
                    <form method="post" action="<?= htmlspecialchars(url('/admin/category-delete.php')) ?>" class="ad-inline-form"
                          onsubmit="return confirm('Delete category &quot;<?= htmlspecialchars(addslashes($c['name'] ?? $cslug), ENT_QUOTES) ?>&quot;?<?= $count > 0 ? ' (Will be blocked because '.$count.' posts use it.)' : '' ?>');">
                        <?php csrf_field(); ?>
                        <input type="hidden" name="slug" value="<?= htmlspecialchars($cslug) ?>">
                        <button type="submit" class="ad-row-btn danger" title="Delete" <?= $count > 0 ? 'disabled' : '' ?>>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="14" height="14"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                        </button>
                    </form>
                </div>
            </header>

            <?php if (!empty($c['description'])): ?>
            <p class="ad-cat-desc"><?= htmlspecialchars($c['description']) ?></p>
            <?php endif; ?>

            <?php if (!empty($subs)): ?>
            <div class="ad-cat-subs">
                <?php foreach ($subs as $sslug => $s):
                    $sub_count = cat_sub_post_count($cslug, $sslug);
                ?>
                <a class="ad-cat-sub" href="<?= htmlspecialchars(url('/admin/category-edit.php')) ?>?slug=<?= htmlspecialchars(urlencode($sslug)) ?>" title="Edit subcategory">
                    <strong><?= htmlspecialchars($s['name'] ?? $sslug) ?></strong>
                    <span class="ad-cat-sub-count"><?= $sub_count ?></span>
                </a>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </article>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="ad-soon">
        <h3>No categories yet</h3>
        <p>Categories define your site's content taxonomy.</p>
        <a class="ad-btn primary" href="<?= htmlspecialchars(url('/admin/category-edit.php')) ?>" style="margin-top:12px;">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="14" height="14"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Create your first category
        </a>
    </div>
    <?php endif; ?>
</div>

<?php if ($just !== ''): ?>
<script>
// Smooth-scroll the just-saved row into view, then drop the highlight class
// after a beat so the page settles back to its quiet state.
(() => {
    const row = document.getElementById('cat-<?= htmlspecialchars(addslashes($just), ENT_QUOTES) ?>');
    if (!row) return;
    requestAnimationFrame(() => row.scrollIntoView({ behavior: 'smooth', block: 'center' }));
    setTimeout(() => row.classList.remove('just-saved'), 4000);
})();
</script>
<?php endif; ?>

<?php include __DIR__ . '/includes/admin-footer.php'; ?>
