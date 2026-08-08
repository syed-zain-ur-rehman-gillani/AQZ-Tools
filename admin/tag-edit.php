<?php
/**
 * Admin → Tag editor (new / edit).
 * GET  ?id=N → load existing row, otherwise blank form for a new tag.
 * POST       → tag_db_save(); on success bounce back to /admin/tags.php
 */
require_once __DIR__ . '/includes/auth.php';
admin_require_login(); // enforce login before any output/mutation (security)

$is_edit = isset($_GET['id']) && (int) $_GET['id'] > 0;
$tag     = $is_edit ? tag_db_get((int) $_GET['id']) : null;

if ($is_edit && !$tag) {
    $_SESSION['aqz_flash'] = ['type' => 'error', 'message' => 'Tag not found.'];
    header('Location: ' . url('/admin/tags.php'));
    exit;
}

$admin_page  = 'tags';
$admin_title = $is_edit ? 'Edit Tag' : 'New Tag';
$admin_crumbs = [
    ['name' => 'Home', 'url' => url('/admin/')],
    ['name' => 'Tags', 'url' => url('/admin/tags.php')],
    ['name' => $admin_title, 'url' => null],
];

$error = null;
$values = $tag ?? ['id' => 0, 'name' => '', 'slug' => '', 'language' => 'en', 'sort_order' => 100];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['_csrf'] ?? '')) {
        $error = 'Session expired. Try again.';
    } else {
        $payload = [
            'id'         => $is_edit ? (int) $tag['id'] : 0,
            'name'       => (string) ($_POST['name']       ?? ''),
            'slug'       => (string) ($_POST['slug']       ?? ''),
            'language'   => (string) ($_POST['language']   ?? 'en'),
            'sort_order' => (int)    ($_POST['sort_order'] ?? 100),
        ];
        $result = tag_db_save($payload);
        if ($result === true) {
            $_SESSION['aqz_flash'] = ['type' => 'success', 'message' => 'Tag saved.'];
            header('Location: ' . url('/admin/tags.php'));
            exit;
        }
        $error = $result;
        // Reflect submitted values back into the form
        $values = array_merge($values, $payload);
    }
}

include __DIR__ . '/includes/admin-header.php';
?>

<div class="ad-panel">
    <header class="ad-panel-head">
        <div>
            <h2><?= $is_edit ? 'Edit tag' : 'Add a new tag' ?></h2>
            <p>Tags help readers discover related posts. Rename here to update everywhere it&rsquo;s used.</p>
        </div>
    </header>

    <?php if ($error): ?>
        <div class="ad-flash ad-flash-error" style="margin: 20px 28px;"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="post" class="ad-form" style="padding: 20px 28px 28px;">
        <?php csrf_field(); ?>

        <div class="ad-form-row" style="grid-template-columns: 1fr 1fr;">
            <div>
                <label class="ad-form-label" for="name">Tag name <span style="color:#dc2626;">*</span></label>
                <input class="ad-form-input" type="text" id="name" name="name" required maxlength="100"
                       placeholder="e.g. Ramadan"
                       value="<?= htmlspecialchars($values['name']) ?>">
                <small class="ad-muted">Displayed on the site, used in search filters.</small>
            </div>
            <div>
                <label class="ad-form-label" for="slug">Slug <small>auto from name</small></label>
                <input class="ad-form-input" type="text" id="slug" name="slug" maxlength="100"
                       placeholder="e.g. ramadan"
                       value="<?= htmlspecialchars($values['slug']) ?>">
                <small class="ad-muted">URL-safe identifier. Leave blank to derive from the name.</small>
            </div>
        </div>

        <div class="ad-form-row" style="grid-template-columns: 1fr 1fr;">
            <div>
                <label class="ad-form-label" for="language">Language</label>
                <select class="ad-form-input" id="language" name="language">
                    <?php foreach (['en' => 'English', 'ur' => 'Urdu', 'ar' => 'Arabic'] as $code => $label): ?>
                        <option value="<?= $code ?>" <?= $values['language'] === $code ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="ad-form-label" for="sort_order">Sort order</label>
                <input class="ad-form-input" type="number" id="sort_order" name="sort_order"
                       value="<?= (int) $values['sort_order'] ?>">
                <small class="ad-muted">Lower numbers appear first.</small>
            </div>
        </div>

        <div class="ad-form-actions" style="margin-top: 12px; display: flex; gap: 10px; justify-content: flex-end;">
            <a class="ad-btn ghost" href="<?= htmlspecialchars(url('/admin/tags.php')) ?>">Cancel</a>
            <button type="submit" class="ad-btn primary"><?= $is_edit ? 'Save Changes' : 'Create Tag' ?></button>
        </div>
    </form>
</div>

<script>
// Auto-fill slug from name as the user types, unless they've manually edited it
(() => {
    const name = document.getElementById('name');
    const slug = document.getElementById('slug');
    if (!name || !slug) return;
    const slugify = s => (s || '').toString().toLowerCase()
        .replace(/[^a-z0-9\s-]/g, '').trim().replace(/\s+/g, '-').replace(/-+/g, '-');
    let touched = slug.value !== '';
    slug.addEventListener('input', () => { touched = true; });
    name.addEventListener('input', () => { if (!touched) slug.value = slugify(name.value); });
})();
</script>

<?php include __DIR__ . '/includes/admin-footer.php'; ?>
