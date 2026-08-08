<?php
require_once __DIR__ . '/includes/auth.php';
admin_require_login(); // enforce login before any output/mutation (security)

$is_edit = false;
$slug    = trim((string) ($_GET['slug'] ?? ''));
$cat     = null;

$values = [
    'slug'        => '',
    'parent_slug' => '',
    'name'        => '',
    'short'       => '',
    'language'    => 'en',
    'sort_order'  => 100,
    'status'      => 'active',
];

if ($slug !== '') {
    $cat = cat_get($slug);
    if (!$cat) {
        $_SESSION['aqz_flash'] = ['type' => 'error', 'message' => "Category '{$slug}' not found."];
        header('Location: ' . url('/admin/categories.php'));
        exit;
    }
    $is_edit = true;
    $values  = array_merge($values, $cat, ['slug' => $slug]);
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['_csrf'] ?? '')) {
        $errors[] = 'Session expired. Please try again.';
    } else {
        $name        = trim((string) ($_POST['name']        ?? ''));
        $slug_raw    = trim((string) ($_POST['slug'] ?? ''));
        // If the slug input was blank, derive from the name. (slugify() returns
        // 'untitled' for empty input, so we check the raw string, not the slugified one.)
        $slug_in     = $slug_raw !== '' ? slugify($slug_raw) : slugify($name);
        $parent      = trim((string) ($_POST['parent_slug'] ?? ''));
        // Short label is auto-derived from name (no separate input).
        $short       = $name;
        $language    = trim((string) ($_POST['language']    ?? 'en')) ?: 'en';
        $sort_order  = max(0, (int) ($_POST['sort_order'] ?? 100));
        // Checkbox semantics: present (any non-empty value) = active, absent = inactive.
        // The form sends `status=active` only when the toggle is on.
        $status      = !empty($_POST['status']) ? 'active' : 'inactive';

        if ($name === '')    $errors[] = 'Name is required.';
        if ($slug_in === '') $errors[] = 'Slug could not be generated; please supply one.';

        $original = $is_edit ? $slug : null;

        if (!$errors) {
            $result = cat_save([
                '_original_slug' => $original,
                'slug'           => $slug_in,
                'parent_slug'    => $parent,
                'name'           => $name,
                'short'          => $short,
                'language'       => $language,
                'sort_order'     => $sort_order,
                'status'         => $status,
            ]);
            if ($result === true) {
                $_SESSION['aqz_flash'] = [
                    'type'    => 'success',
                    'message' => $is_edit ? "Category \"{$name}\" updated." : "Category \"{$name}\" created.",
                ];
                // Land on the list with the just-saved row highlighted + scrolled to.
                header('Location: ' . url('/admin/categories.php') . '?just=' . urlencode($slug_in));
                exit;
            }
            $errors[] = is_string($result) ? $result : 'Failed to save category.';
        }

        // Reflect submitted values back on validation failure
        $values = array_merge($values, [
            'slug'        => $slug_in,
            'parent_slug' => $parent,
            'name'        => $name,
            'short'       => $short,
            'language'    => $language,
            'sort_order'  => $sort_order,
            'status'      => $status,
        ]);
    }
}

// Build the parent-category dropdown — top-level cats only (no nesting more
// than 2 deep), and exclude the row we're editing so it can't be its own parent.
$all_cats   = cat_all();
$parent_options = [];
foreach ($all_cats as $s => $c) {
    if ($s === $slug) continue; // can't be own parent
    $parent_options[$s] = $c['name'] ?? $s;
}

$admin_page  = 'categories';
$admin_title = $is_edit ? 'Edit Category' : 'New Category';
$admin_crumbs = [
    ['name' => 'Home',       'url' => url('/admin/')],
    ['name' => 'Categories', 'url' => url('/admin/categories.php')],
    ['name' => $admin_title, 'url' => null],
];

$post_count = $is_edit ? cat_post_count($slug) : 0;

include __DIR__ . '/includes/admin-header.php';
?>

<form class="ad-post-form" method="post" action="">
    <?php csrf_field(); ?>

    <?php if ($errors): ?>
    <div class="ad-flash ad-flash-error" style="margin:0 0 18px;">
        <span><?= htmlspecialchars(implode(' · ', $errors)) ?></span>
    </div>
    <?php endif; ?>

    <div class="ad-post-edit-grid">

        <!-- ════ MAIN COLUMN ════ -->
        <div class="ad-post-edit-main">

            <!-- General -->
            <div class="ad-panel">
                <header class="ad-panel-head">
                    <h2>General</h2>
                    <p>Display name is shown to visitors. Slug appears in the URL — keep it short, lowercase, and unique.</p>
                </header>
                <div class="ad-form" style="padding: 24px 28px; grid-template-columns: 1fr;">

                    <div class="ad-form-row" style="grid-template-columns: 1fr;">
                        <div>
                            <label class="ad-form-label" for="name">
                                Category Name <span class="req">*</span>
                                <small>Human-friendly title. Spaces, capitals, punctuation all OK.</small>
                            </label>
                            <input class="ad-form-input ad-input-xl" type="text" id="name" name="name"
                                   required autofocus
                                   data-slug-source
                                   placeholder="e.g. Islamic Guides"
                                   value="<?= htmlspecialchars($values['name']) ?>">
                        </div>
                    </div>

                    <div class="ad-form-row" style="grid-template-columns: 1fr;">
                        <div>
                            <label class="ad-form-label" for="slug">
                                Slug <span class="ad-slug-badge" data-slug-badge>Auto</span>
                                <small>URL-safe identifier. Lowercase letters, numbers, dashes only.</small>
                            </label>
                            <div class="ad-slug-row">
                                <span class="ad-slug-prefix"><?= htmlspecialchars(rtrim(SITE_URL, '/') . '/blog.php?cat=') ?></span>
                                <input class="ad-form-input" type="text" id="slug" name="slug"
                                       data-slug-target
                                       pattern="[a-z0-9\-]+"
                                       placeholder="islamic-guides"
                                       value="<?= htmlspecialchars($values['slug']) ?>">
                            </div>
                            <small class="ad-help" data-slug-help>Auto-generated from the name. Click to edit, or leave it — we'll handle it on save.</small>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <!-- ════ SIDE COLUMN ════ -->
        <aside class="ad-post-edit-side">

            <!-- Save + URL preview -->
            <div class="ad-panel">
                <header class="ad-panel-head"><h2>Save</h2></header>
                <div class="ad-form" style="padding: 16px 22px 22px; grid-template-columns: 1fr;">

                    <!-- Live URL preview — updates as you type the name/slug -->
                    <div class="ad-cat-preview" data-url-preview>
                        <span class="ad-cat-preview-label">Category URL</span>
                        <span class="ad-cat-preview-url">
                            <span class="ad-cat-preview-host"><?= htmlspecialchars(rtrim(SITE_URL, '/') . '/blog.php?cat=') ?></span><span data-url-slug class="ad-cat-preview-slug"><?= htmlspecialchars($values['slug'] !== '' ? $values['slug'] : 'your-slug') ?></span>
                        </span>
                    </div>

                    <?php if ($is_edit && $post_count > 0): ?>
                    <div class="ad-info-card">
                        <strong><?= $post_count ?> <?= $post_count === 1 ? 'post' : 'posts' ?></strong> currently in this category.
                        Renaming the slug will <em>migrate them automatically</em>.
                    </div>
                    <?php endif; ?>

                    <div class="ad-form-actions" style="padding-top: 4px;">
                        <button type="submit" class="ad-btn primary" style="width:100%; justify-content:center;">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="14" height="14"><polyline points="20 6 9 17 4 12"/></svg>
                            <?= $is_edit ? 'Update Category' : 'Create Category' ?>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Options -->
            <div class="ad-panel">
                <header class="ad-panel-head"><h2>Options</h2></header>
                <div class="ad-form" style="padding: 16px 22px 22px; grid-template-columns: 1fr;">

                    <div class="ad-form-row" style="grid-template-columns: 1fr;">
                        <div>
                            <label class="ad-form-label" for="language">Language <span class="req">*</span></label>
                            <select class="ad-form-input" id="language" name="language">
                                <?php
                                $langs = [
                                    'en' => 'English',
                                    'ur' => 'Urdu',
                                    'ar' => 'Arabic',
                                    'hi' => 'Hindi',
                                    'es' => 'Spanish',
                                    'fr' => 'French',
                                ];
                                foreach ($langs as $code => $label):
                                ?>
                                <option value="<?= htmlspecialchars($code) ?>" <?= $values['language'] === $code ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($label) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="ad-form-row" style="grid-template-columns: 1fr;">
                        <div>
                            <label class="ad-form-label" for="parent_slug">Parent Category</label>
                            <select class="ad-form-input" id="parent_slug" name="parent_slug">
                                <option value="">— None (top level) —</option>
                                <?php foreach ($parent_options as $opt_slug => $opt_name): ?>
                                <option value="<?= htmlspecialchars($opt_slug) ?>" <?= $values['parent_slug'] === $opt_slug ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($opt_name) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="ad-help">Pick a parent to make this a sub-category. Used for the topic pills on the blog.</small>
                        </div>
                    </div>

                    <div class="ad-form-row" style="grid-template-columns: 1fr;">
                        <div>
                            <label class="ad-form-label" for="sort_order">Sort Order <span class="req">*</span></label>
                            <input class="ad-form-input" type="number" id="sort_order" name="sort_order"
                                   min="0" max="9999" required
                                   value="<?= (int) $values['sort_order'] ?>">
                            <small class="ad-help">Lower = first.</small>
                        </div>
                    </div>

                    <div class="ad-form-row" style="grid-template-columns: 1fr;">
                        <label class="ad-form-toggle" style="margin: 0;">
                            <input type="checkbox" name="status" value="active" <?= $values['status'] === 'active' ? 'checked' : '' ?>>
                            <span class="ad-form-toggle-knob" aria-hidden="true"></span>
                            <span class="ad-form-toggle-text">
                                <strong>Status</strong>
                                <small>Inactive categories are hidden from the public site.</small>
                            </span>
                        </label>
                    </div>
                </div>
            </div>

            <?php if ($is_edit): ?>
            <!-- Danger zone -->
            <div class="ad-panel ad-danger-zone">
                <header class="ad-panel-head"><h2>Danger zone</h2></header>
                <div class="ad-form" style="padding: 16px 22px 22px; grid-template-columns: 1fr;">
                    <?php if ($post_count > 0): ?>
                    <p style="font-size:13px;color:var(--ad-text-3);margin:0 0 12px;">
                        Cannot delete: <strong><?= $post_count ?></strong> <?= $post_count === 1 ? 'post is' : 'posts are' ?> using this category.
                        Reassign or delete those posts first.
                    </p>
                    <button type="button" class="ad-btn ad-btn-danger" disabled style="opacity:.5;cursor:not-allowed;">
                        Delete blocked
                    </button>
                    <?php else: ?>
                    <p style="font-size:13px;color:var(--ad-text-3);margin:0 0 12px;">No posts use this category. Safe to delete.</p>
                    <a class="ad-btn ad-btn-danger" href="#"
                       onclick="if (confirm('Delete category &quot;<?= htmlspecialchars(addslashes($values['name']), ENT_QUOTES) ?>&quot;? This cannot be undone.')) { document.getElementById('ad-cat-delete-form').submit(); } return false;">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" width="14" height="14"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                        Delete this category
                    </a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </aside>
    </div>
</form>

<?php if ($is_edit): ?>
<form id="ad-cat-delete-form" method="post" action="<?= htmlspecialchars(url('/admin/category-delete.php')) ?>" style="display:none">
    <?php csrf_field(); ?>
    <input type="hidden" name="slug" value="<?= htmlspecialchars($slug) ?>">
</form>
<?php endif; ?>

<script>
// Live URL preview + Auto/Custom badge for the slug field.
(() => {
    const nameInput   = document.querySelector('[data-slug-source]');
    const slugInput   = document.querySelector('[data-slug-target]');
    const badge       = document.querySelector('[data-slug-badge]');
    const urlSlugSpan = document.querySelector('[data-url-slug]');
    const helpText    = document.querySelector('[data-slug-help]');
    if (!nameInput || !slugInput) return;

    const slugify = (s) => String(s)
        .toLowerCase()
        .normalize('NFD').replace(/[̀-ͯ]/g, '')
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');

    const setBadge = (isCustom) => {
        if (!badge) return;
        badge.textContent  = isCustom ? 'Custom' : 'Auto';
        badge.dataset.mode = isCustom ? 'custom' : 'auto';
        if (helpText) {
            helpText.textContent = isCustom
                ? 'Custom slug — won\'t change when you edit the name.'
                : 'Auto-generated from the name. Click to edit, or leave it — we\'ll handle it on save.';
        }
    };

    const refreshPreview = () => {
        if (!urlSlugSpan) return;
        urlSlugSpan.textContent = slugInput.value || slugify(nameInput.value) || 'your-slug';
    };

    // Track manual edits — once the user customises the slug, stop overwriting it.
    let userTouchedSlug = slugInput.value !== '' && slugInput.value !== slugify(nameInput.value);
    setBadge(userTouchedSlug);

    nameInput.addEventListener('input', () => {
        if (!userTouchedSlug) {
            slugInput.value = slugify(nameInput.value);
        }
        refreshPreview();
    });
    slugInput.addEventListener('input', () => {
        userTouchedSlug = slugInput.value !== slugify(nameInput.value);
        setBadge(userTouchedSlug);
        refreshPreview();
    });

    refreshPreview();
})();
</script>

<?php include __DIR__ . '/includes/admin-footer.php'; ?>
