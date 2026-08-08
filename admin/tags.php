<?php
/**
 * Admin → Tags.
 * Lists the canonical tags registry from the `tags` table. Each row knows
 * how many posts currently reference it (via posts.tags_json scan).
 *
 * Rename/delete cascade through every post automatically — see
 * tag_cascade_rename() / tag_cascade_delete() in includes/functions.php.
 */
require_once __DIR__ . '/includes/auth.php';
admin_require_login(); // enforce login before any output/mutation (security)

$admin_page  = 'tags';
$admin_title = 'Tags';
$admin_crumbs = [
    ['name' => 'Home', 'url' => url('/admin/')],
    ['name' => 'Tags', 'url' => null],
];

// Pull every tag + its live usage count
$tags = tags_db_load();

// ── Per-page + simple search filter (client-state via querystring) ──
$per_page = (int) ($_GET['per'] ?? 20);
if (!in_array($per_page, [10, 20, 50, 100], true)) $per_page = 20;
$q = trim((string) ($_GET['q'] ?? ''));
if ($q !== '') {
    $needle = mb_strtolower($q);
    $tags = array_values(array_filter($tags, fn($t) => str_contains(mb_strtolower($t['name']), $needle)
                                                       || str_contains(mb_strtolower($t['slug']), $needle)));
}
$total = count($tags);
$tags  = array_slice($tags, 0, $per_page);

include __DIR__ . '/includes/admin-header.php';
?>

<div class="ad-panel">
    <header class="ad-panel-head ad-panel-head-row">
        <form method="get" class="ad-tags-toolbar">
            <label class="ad-tags-perpage">
                <select name="per" class="ad-form-input" onchange="this.form.submit()" style="height:36px; padding:0 28px 0 12px;">
                    <?php foreach ([10, 20, 50, 100] as $n): ?>
                        <option value="<?= $n ?>" <?= $per_page === $n ? 'selected' : '' ?>><?= $n ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <?php if ($q !== ''): ?>
                <input type="hidden" name="q" value="<?= htmlspecialchars($q) ?>">
            <?php endif; ?>
        </form>

        <div class="ad-tags-actions">
            <button type="button" class="ad-btn ghost" id="adTagsFilterBtn" aria-expanded="false">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="14" height="14"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
                Filter
            </button>
            <a class="ad-btn primary" href="<?= htmlspecialchars(url('/admin/tag-edit.php')) ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="14" height="14"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                Add Tag
            </a>
        </div>
    </header>

    <form method="get" class="ad-tags-filter" id="adTagsFilter" hidden>
        <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" class="ad-form-input" placeholder="Search by tag name or slug…" style="height:36px;">
        <input type="hidden" name="per" value="<?= $per_page ?>">
        <button type="submit" class="ad-btn primary">Search</button>
        <?php if ($q !== ''): ?>
            <a class="ad-btn ghost" href="<?= htmlspecialchars(url('/admin/tags.php')) ?>">Clear</a>
        <?php endif; ?>
    </form>

    <?php if (empty($tags)): ?>
    <div class="ad-soon">
        <h3><?= $q !== '' ? 'No tags match your search' : 'No tags yet' ?></h3>
        <p><?= $q !== '' ? 'Try a different keyword or clear the filter.' : 'Click Add Tag to create your first one.' ?></p>
        <a class="ad-btn primary" href="<?= htmlspecialchars(url('/admin/tag-edit.php')) ?>" style="margin-top:12px;">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="14" height="14"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Add Tag
        </a>
    </div>
    <?php else: ?>
    <div class="ad-table-wrap">
        <table class="ad-table ad-tags-table">
            <thead>
                <tr>
                    <th style="width:40px;"><input type="checkbox" id="adTagsSelectAll" aria-label="Select all"></th>
                    <th style="width:60px;">ID</th>
                    <th>Tag</th>
                    <th style="width:140px;">Language</th>
                    <th style="width:160px;">Number of Posts</th>
                    <th style="width:130px; text-align:right;">Options</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($tags as $t):
                    $id     = (int) $t['id'];
                    $count  = (int) $t['post_count'];
                    $edit_u = url('/admin/tag-edit.php') . '?id=' . $id;
                ?>
                <tr>
                    <td><input type="checkbox" class="ad-tag-check" name="ids[]" value="<?= $id ?>" aria-label="Select tag"></td>
                    <td><span class="ad-muted"><?= $id ?></span></td>
                    <td>
                        <a class="ad-tag-name" href="<?= htmlspecialchars($edit_u) ?>"><?= htmlspecialchars($t['name']) ?></a>
                        <div class="ad-tag-slug">#<?= htmlspecialchars($t['slug']) ?></div>
                    </td>
                    <td><span class="ad-cat-lang"><?= htmlspecialchars(strtoupper($t['language'])) ?></span></td>
                    <td>
                        <?php if ($count > 0): ?>
                            <a class="ad-tag-count" href="<?= htmlspecialchars(blog_url() . '?q=' . urlencode($t['name'])) ?>" target="_blank">
                                <?= $count ?> <?= $count === 1 ? 'post' : 'posts' ?>
                            </a>
                        <?php else: ?>
                            <span class="ad-muted">0 posts</span>
                        <?php endif; ?>
                    </td>
                    <td style="text-align:right;">
                        <details class="ad-rowmenu">
                            <summary class="ad-rowmenu-btn">
                                Select
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" width="12" height="12"><polyline points="6 9 12 15 18 9"/></svg>
                            </summary>
                            <div class="ad-rowmenu-popup" role="menu">
                                <a class="ad-rowmenu-item" href="<?= htmlspecialchars($edit_u) ?>" role="menuitem">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="14" height="14"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                    Edit
                                </a>
                                <form method="post" action="<?= htmlspecialchars(url('/admin/tag-action.php')) ?>"
                                      onsubmit="return confirm('Delete tag &quot;<?= htmlspecialchars(addslashes($t['name']), ENT_QUOTES) ?>&quot;? It will be removed from <?= $count ?> post<?= $count === 1 ? '' : 's' ?>.');">
                                    <?php csrf_field(); ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $id ?>">
                                    <button type="submit" class="ad-rowmenu-item danger" role="menuitem">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="14" height="14"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </details>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($total > $per_page): ?>
        <p class="ad-muted" style="margin-top:14px; font-size:13px;">
            Showing first <?= count($tags) ?> of <?= $total ?> tags. Increase the page size to see more.
        </p>
    <?php endif; ?>
    <?php endif; ?>
</div>

<style>
.ad-tags-toolbar { display: flex; align-items: center; gap: 10px; }
.ad-tags-actions { display: flex; align-items: center; gap: 10px; margin-left: auto; }
.ad-tags-filter { display: flex; gap: 10px; padding: 16px 28px; border-bottom: 1px solid var(--ad-border); align-items: center; }
.ad-tags-table .ad-tag-name { font-weight: 700; color: var(--ad-text-1, #0f172a); }
.ad-tags-table .ad-tag-name:hover { color: var(--ad-primary); }
.ad-tag-slug { font-size: 11.5px; color: var(--ad-text-4); font-weight: 500; margin-top: 2px; }
.ad-tag-count { color: var(--ad-primary); font-weight: 600; }
.ad-tag-count:hover { text-decoration: underline; }
.ad-cat-lang { display: inline-block; padding: 2px 8px; border-radius: 6px; background: var(--ad-bg); font-size: 11px; font-weight: 700; color: var(--ad-text-3); }

/* Row "Select" menu (CSS-only via <details>) */
.ad-rowmenu { position: relative; display: inline-block; }
.ad-rowmenu summary {
    list-style: none; cursor: pointer; user-select: none;
    display: inline-flex; align-items: center; gap: 6px;
    padding: 6px 12px; border-radius: 8px;
    background: rgba(var(--ad-primary-rgb), 0.08);
    color: var(--ad-primary); font-weight: 600; font-size: 13px;
    border: 1px solid rgba(var(--ad-primary-rgb), 0.12);
    transition: background 0.15s;
}
.ad-rowmenu summary::-webkit-details-marker { display: none; }
.ad-rowmenu summary:hover { background: rgba(var(--ad-primary-rgb), 0.14); }
.ad-rowmenu-popup {
    position: absolute; right: 0; top: calc(100% + 6px); z-index: 20;
    min-width: 160px; padding: 6px;
    background: white; border: 1px solid var(--ad-border);
    border-radius: 10px; box-shadow: 0 10px 30px -8px rgba(0,0,0,0.15);
}
.ad-rowmenu-item {
    display: flex; align-items: center; gap: 8px; width: 100%;
    padding: 8px 12px; border-radius: 6px; font-size: 13.5px;
    background: none; border: none; color: var(--ad-text-2, #334155);
    cursor: pointer; text-align: left;
}
.ad-rowmenu-item:hover { background: var(--ad-bg); }
.ad-rowmenu-item.danger { color: #dc2626; }
.ad-rowmenu-item.danger:hover { background: #fef2f2; }
.ad-rowmenu form { margin: 0; }
</style>

<script>
// Filter button toggles the search row
(() => {
    const btn = document.getElementById('adTagsFilterBtn');
    const row = document.getElementById('adTagsFilter');
    if (!btn || !row) return;
    btn.addEventListener('click', () => {
        const open = !row.hasAttribute('hidden') ? false : true;
        if (open) row.removeAttribute('hidden'); else row.setAttribute('hidden', '');
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (open) row.querySelector('input[name="q"]').focus();
    });
    <?php if ($q !== ''): ?>btn.click();<?php endif; ?>
})();

// "Select all" header checkbox
(() => {
    const all = document.getElementById('adTagsSelectAll');
    if (!all) return;
    all.addEventListener('change', () => {
        document.querySelectorAll('.ad-tag-check').forEach(cb => { cb.checked = all.checked; });
    });
})();

// Close any open row menu when clicking elsewhere
document.addEventListener('click', (e) => {
    document.querySelectorAll('details.ad-rowmenu[open]').forEach(d => {
        if (!d.contains(e.target)) d.open = false;
    });
});
</script>

<?php include __DIR__ . '/includes/admin-footer.php'; ?>
