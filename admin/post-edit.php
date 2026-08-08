<?php
require_once __DIR__ . '/includes/auth.php';
admin_require_login(); // enforce login before any output/mutation (security)

$is_edit = false;
$slug    = trim((string) ($_GET['slug'] ?? ''));
$post    = null;

// Initial values for a NEW post
$values = [
    'slug'         => '',
    'title'        => '',
    'excerpt'      => '',
    'category'     => array_key_first(cat_all() ?: []) ?? 'islamic',
    'subcategory'  => '',
    'author'       => setting('org.author', 'AQZ Team'),
    'date'         => date('Y-m-d'),
    'updated'      => '',
    'read_time'    => 0,
    'word_count'   => 0,
    'image'        => '',
    'image_alt'    => '',
    'recommended'  => [],
    'featured'     => false,
    'status'       => 'published',
    'tags'         => [],
    'views'        => 0,
    'comments'     => 0,
    'body'         => '',
    'sections'     => [],
    'faq'          => [],
];

// EDIT mode: load existing post
if ($slug !== '') {
    $post = post_get($slug);
    if (!$post) {
        $_SESSION['aqz_flash'] = ['type' => 'error', 'message' => "Post '{$slug}' not found."];
        header('Location: ' . url('/admin/posts.php'));
        exit;
    }
    $is_edit = true;
    $values = array_merge($values, $post);
    if (!isset($values['tags'])     || !is_array($values['tags']))     $values['tags']     = [];
    if (!isset($values['faq'])      || !is_array($values['faq']))      $values['faq']      = [];
    if (!isset($values['sections']) || !is_array($values['sections'])) $values['sections'] = [];
}

$errors = [];

// ── Save handler ────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['_csrf'] ?? '')) {
        $errors[] = 'Session expired. Please try again.';
    } else {
        $title         = trim((string) ($_POST['title']    ?? ''));
        $slug_in       = trim((string) ($_POST['slug']     ?? ''));
        $excerpt       = trim((string) ($_POST['excerpt']  ?? ''));
        $body          = (string) ($_POST['body'] ?? '');
        $category      = trim((string) ($_POST['category'] ?? ''));
        $subcategory   = trim((string) ($_POST['subcategory'] ?? ''));
        $author        = trim((string) ($_POST['author']   ?? '')) ?: setting('org.author', 'AQZ Team');
        $date          = trim((string) ($_POST['date']     ?? '')) ?: date('Y-m-d');
        $image         = trim((string) ($_POST['image']     ?? ''));
        $image_alt     = trim((string) ($_POST['image_alt'] ?? ''));
        $recommended   = array_values(array_filter((array) ($_POST['recommended'] ?? []),
                            fn($s) => is_string($s) && $s !== ''));
        $featured      = !empty($_POST['featured']);
        $status        = in_array(($_POST['status'] ?? 'published'),
                            ['draft','published','archived'], true)
                            ? $_POST['status'] : 'published';
        $views         = max(0, (int) ($_POST['views']    ?? 0));
        $comments      = max(0, (int) ($_POST['comments'] ?? 0));
        $read_time     = max(0, (int) ($_POST['read_time'] ?? 0));

        $tags_raw = trim((string) ($_POST['tags'] ?? ''));
        $tags = array_values(array_filter(array_map('trim', explode(',', $tags_raw)), fn($t) => $t !== ''));

        // Sections / List Items — parallel arrays
        $sec_titles  = (array) ($_POST['sec_title']     ?? []);
        $sec_parents = (array) ($_POST['sec_parent']    ?? []);
        $sec_images  = (array) ($_POST['sec_image']     ?? []);
        $sec_alts    = (array) ($_POST['sec_image_alt'] ?? []);
        $sec_content = (array) ($_POST['sec_content']   ?? []);
        $sec_sort    = (array) ($_POST['sec_sort']      ?? []);

        $sections = [];
        foreach ($sec_titles as $i => $st) {
            $st = trim((string) $st);
            $sc = (string) ($sec_content[$i] ?? '');
            // Skip rows that are completely empty
            if ($st === '' && trim(strip_tags($sc)) === '') continue;
            $sections[] = [
                'sort'      => (int) ($sec_sort[$i]    ?? ($i + 1)),
                'parent_id' => trim((string) ($sec_parents[$i] ?? '')) === '' ? null : (int) $sec_parents[$i],
                'title'     => $st,
                'image'     => trim((string) ($sec_images[$i] ?? '')),
                'image_alt' => trim((string) ($sec_alts[$i]   ?? '')),
                'content'   => $sc,
            ];
        }
        // Sort by user-given sort order, then re-key with sequential ids
        usort($sections, fn($a, $b) => $a['sort'] <=> $b['sort']);
        $sections = array_map(function ($s, $i) {
            $s['id']   = $i + 1;
            $s['sort'] = $i + 1;
            return $s;
        }, $sections, array_keys($sections));

        // FAQ
        $faq_q = (array) ($_POST['faq_q'] ?? []);
        $faq_a = (array) ($_POST['faq_a'] ?? []);
        $faq = [];
        foreach ($faq_q as $i => $q_item) {
            $qt = trim((string) $q_item);
            $at = trim((string) ($faq_a[$i] ?? ''));
            if ($qt !== '' && $at !== '') $faq[] = ['q' => $qt, 'a' => $at];
        }

        // Validation
        if ($title === '')    $errors[] = 'Title is required.';
        if ($slug_in === '')  $slug_in = slugify($title);
        $slug_in = slugify($slug_in);
        if ($slug_in === '')  $errors[] = 'Slug could not be generated; please supply one.';
        if (!cat_get($category)) $errors[] = 'Pick a valid category.';
        if ($subcategory !== '' && !cat_sub_get($category, $subcategory)) $subcategory = '';

        $original = $is_edit ? $post['slug'] : null;
        foreach (posts_load() as $other) {
            if ($other['slug'] === $slug_in && $other['slug'] !== $original) {
                $errors[] = 'Another post already uses that slug. Try a different one.';
                break;
            }
        }

        if (!$errors) {
            $word_count = max(0, str_word_count(strip_tags($body) . ' ' . strip_tags($excerpt)));

            $payload = [
                '_original_slug' => $original,
                'slug'           => $slug_in,
                'title'          => $title,
                'excerpt'        => $excerpt,
                'body'           => $body,
                'category'       => $category,
                'subcategory'    => $subcategory ?: null,
                'author'         => $author,
                'date'           => $date,
                'image'          => $image,
                'image_alt'      => $image_alt,
                'recommended'    => $recommended,
                'featured'       => $featured,
                'status'         => $status,
                'views'          => $views,
                'comments'       => $comments,
                'read_time'      => $read_time ?: max(1, (int) round($word_count / 200)),
                'word_count'     => $word_count,
                'tags'           => $tags,
                'sections'       => $sections,
                'faq'            => $faq,
            ];

            $saved = post_save($payload);
            if ($saved !== false) {
                $_SESSION['aqz_flash'] = [
                    'type'    => 'success',
                    'message' => $is_edit ? 'Post updated.' : 'Post created.',
                ];
                header('Location: ' . url('/admin/post-edit.php') . '?slug=' . urlencode($slug_in));
                exit;
            }
            $errors[] = 'Failed to save the post (file write error).';
        }

        $values = array_merge($values, [
            'title'         => $title,
            'slug'          => $slug_in,
            'excerpt'       => $excerpt,
            'body'          => $body,
            'category'      => $category,
            'subcategory'   => $subcategory,
            'author'        => $author,
            'date'          => $date,
            'image'         => $image,
            'image_alt'     => $image_alt,
            'recommended'   => $recommended,
            'featured'      => $featured,
            'status'        => $status,
            'views'         => $views,
            'comments'      => $comments,
            'read_time'     => $read_time,
            'tags'          => $tags,
            'sections'      => $sections,
            'faq'           => $faq,
        ]);
    }
}

$admin_page  = 'posts';
$admin_title = $is_edit ? 'Edit Post' : 'New Post';
$admin_crumbs = [
    ['name' => 'Home',  'url' => url('/admin/')],
    ['name' => 'Posts', 'url' => url('/admin/posts.php')],
    ['name' => $admin_title, 'url' => null],
];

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

            <!-- Title + slug + excerpt + (optional) raw body -->
            <div class="ad-panel">
                <div class="ad-form" style="padding: 24px 28px;">
                    <div class="ad-form-row" style="grid-template-columns: 1fr;">
                        <div>
                            <label class="ad-form-label" for="title">Post Title <span class="req">*</span></label>
                            <input class="ad-form-input ad-input-xl" type="text" id="title" name="title"
                                   required autofocus
                                   data-slug-source
                                   placeholder="How to do something amazing"
                                   value="<?= htmlspecialchars($values['title']) ?>">
                        </div>
                    </div>

                    <div class="ad-form-row" style="grid-template-columns: 120px 1fr;">
                        <label class="ad-form-label" for="slug">Slug <span class="req">*</span></label>
                        <div class="ad-slug-row">
                            <span class="ad-slug-prefix"><?= htmlspecialchars(rtrim(SITE_URL, '/') . '/blog/') ?></span>
                            <input class="ad-form-input" type="text" id="slug" name="slug"
                                   data-slug-target
                                   pattern="[a-z0-9\-]+"
                                   placeholder="my-post-slug"
                                   value="<?= htmlspecialchars($values['slug']) ?>">
                        </div>
                    </div>

                    <div class="ad-form-row" style="grid-template-columns: 120px 1fr;">
                        <label class="ad-form-label" for="excerpt">Excerpt</label>
                        <textarea class="ad-form-input" id="excerpt" name="excerpt" rows="3"
                                  placeholder="Short summary shown on cards and in search results."><?= htmlspecialchars($values['excerpt']) ?></textarea>
                    </div>
                </div>
            </div>

            <!-- ── LIST ITEMS / SECTIONS panel ───────── -->
            <div class="ad-panel">
                <header class="ad-panel-head ad-panel-head-row">
                    <div>
                        <h2>List Items <small style="color:var(--ad-text-4);font-weight:500;">(builds the Table of Contents automatically)</small></h2>
                        <p>Each item becomes a section on the post. Use Parent Link (the # of another item) to nest sub-items.</p>
                    </div>
                </header>
                <div class="ad-sections-wrap" style="padding: 18px 28px 22px;">
                    <div class="ad-sections-list" data-sec-list>
                        <?php
                        $existing = $values['sections'] ?? [];
                        if (empty($existing)) $existing = [];
                        foreach ($existing as $i => $sec):
                            $sec_id   = (int) ($sec['id']   ?? ($i + 1));
                            $sec_sort = (int) ($sec['sort'] ?? ($i + 1));
                        ?>
                        <div class="ad-section" data-sec-row>
                            <header class="ad-section-head">
                                <span class="ad-section-handle" aria-hidden="true">⋮⋮</span>
                                <span class="ad-section-num">#<span data-sec-display-num><?= $sec_sort ?></span></span>
                                <div class="ad-section-head-right">
                                    <input class="ad-form-input ad-section-sort" type="number"
                                           name="sec_sort[]" value="<?= $sec_sort ?>"
                                           min="1" data-sec-sort title="Sort order">
                                    <button type="button" class="ad-section-del" data-sec-del aria-label="Delete this item">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" width="14" height="14"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                    </button>
                                    <button type="button" class="ad-section-toggle" data-sec-toggle aria-label="Collapse">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" width="16" height="16"><polyline points="18 15 12 9 6 15"/></svg>
                                    </button>
                                </div>
                            </header>
                            <div class="ad-section-body">
                                <div class="ad-form-row two">
                                    <div>
                                        <label class="ad-form-label">Title</label>
                                        <input class="ad-form-input" type="text" name="sec_title[]"
                                               placeholder="Title"
                                               value="<?= htmlspecialchars($sec['title'] ?? '') ?>">
                                    </div>
                                    <div>
                                        <label class="ad-form-label">Parent Link <small>(optional — # of a parent item)</small></label>
                                        <input class="ad-form-input" type="number" name="sec_parent[]"
                                               min="1" placeholder="Example: 1"
                                               value="<?= $sec['parent_id'] !== null ? (int) $sec['parent_id'] : '' ?>">
                                    </div>
                                </div>
                                <div class="ad-section-content-row">
                                    <div class="ad-section-image-col">
                                        <label class="ad-form-label">Image</label>
                                        <div class="ad-section-image-box">
                                            <?php $sec_img_url = post_image(['image' => $sec['image'] ?? '']); ?>
                                            <div class="ad-section-image-preview" data-sec-preview>
                                                <?php if ($sec_img_url): ?>
                                                    <img src="<?= htmlspecialchars($sec_img_url) ?>" alt="">
                                                <?php else: ?>
                                                    <span class="ad-section-image-placeholder">
                                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" width="36" height="36"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                                                    </span>
                                                <?php endif; ?>
                                                <button type="button" class="ad-section-image-edit" data-sec-image-edit aria-label="Change image">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" width="12" height="12"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                                </button>
                                            </div>
                                            <input type="file" class="ad-section-image-file" data-sec-image-file accept="image/*" hidden>
                                            <input type="hidden" name="sec_image[]" data-sec-image-input
                                                   value="<?= htmlspecialchars($sec['image'] ?? '') ?>">
                                            <input class="ad-form-input ad-section-image-alt" type="text"
                                                   name="sec_image_alt[]"
                                                   placeholder="Image Description"
                                                   value="<?= htmlspecialchars($sec['image_alt'] ?? '') ?>">
                                        </div>
                                    </div>
                                    <div class="ad-section-content-col">
                                        <label class="ad-form-label">Content</label>
                                        <div class="ad-richtext" data-richtext>
                                            <div class="ad-richtext-toolbar">
                                                <button type="button" data-rt="bold"   title="Bold"><strong>B</strong></button>
                                                <button type="button" data-rt="italic" title="Italic"><em>I</em></button>
                                                <button type="button" data-rt="underline" title="Underline"><u>U</u></button>
                                                <span class="ad-rt-sep" aria-hidden="true"></span>
                                                <button type="button" data-rt="formatBlock=H3" title="Heading">H</button>
                                                <button type="button" data-rt="insertUnorderedList" title="Bullet list">•</button>
                                                <button type="button" data-rt="insertOrderedList" title="Numbered list">1.</button>
                                                <button type="button" data-rt="createLink" title="Link">🔗</button>
                                                <span class="ad-rt-sep" aria-hidden="true"></span>
                                                <button type="button" data-rt="removeFormat" title="Clear formatting">✕</button>
                                                <button type="button" data-rt="source" title="HTML source"><code>&lt;/&gt;</code></button>
                                            </div>
                                            <div class="ad-richtext-area" contenteditable="true" data-rt-area><?= $sec['content'] ?? '' ?></div>
                                            <textarea class="ad-richtext-source" name="sec_content[]" data-rt-source hidden><?= htmlspecialchars($sec['content'] ?? '') ?></textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="ad-sections-actions">
                        <button type="button" class="ad-btn ad-btn-add" data-sec-add>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="14" height="14"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                            Add New Item
                        </button>
                    </div>
                </div>
            </div>

            <!-- ── Optional raw HTML body (advanced fallback) ── -->
            <details class="ad-panel ad-collapsible" <?= !empty($values['body']) && empty($values['sections']) ? 'open' : '' ?>>
                <summary class="ad-panel-head ad-panel-summary">
                    <h2>Raw HTML body <small style="color:var(--ad-text-4);font-weight:500;">(advanced — only used if List Items above is empty)</small></h2>
                    <span class="ad-collapsible-arrow" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" width="16" height="16"><polyline points="6 9 12 15 18 9"/></svg>
                    </span>
                </summary>
                <div class="ad-form" style="padding: 18px 28px 24px; grid-template-columns: 1fr;">
                    <textarea class="ad-form-input ad-body-input" id="body" name="body" rows="14"
                              placeholder="<h2>Section</h2>&#10;<p>Plain HTML. The auto-TOC reads h2/h3 from this content.</p>"><?= htmlspecialchars($values['body']) ?></textarea>
                </div>
            </details>

            <!-- ── FAQ repeater (existing) ───────────── -->
            <div class="ad-panel">
                <header class="ad-panel-head">
                    <h2>FAQ <small style="font-weight:500;color:var(--ad-text-4);">(optional · auto-emits FAQPage JSON-LD for SEO)</small></h2>
                </header>
                <div class="ad-form" style="padding: 16px 28px 24px;">
                    <div class="ad-faq-list" data-faq-list>
                        <?php foreach (($values['faq'] ?? []) as $i => $item): ?>
                        <div class="ad-faq-row" data-faq-row>
                            <div class="ad-faq-fields">
                                <input class="ad-form-input" type="text" name="faq_q[]"
                                       placeholder="Question" value="<?= htmlspecialchars($item['q'] ?? '') ?>">
                                <textarea class="ad-form-input" name="faq_a[]" rows="2"
                                          placeholder="Answer"><?= htmlspecialchars($item['a'] ?? '') ?></textarea>
                            </div>
                            <button type="button" class="ad-faq-remove" data-faq-remove aria-label="Remove FAQ row">×</button>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="ad-btn ghost" data-faq-add>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="14" height="14"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                        Add FAQ
                    </button>
                </div>
            </div>
        </div>

        <!-- ════ SIDE COLUMN ════ -->
        <aside class="ad-post-edit-side">

            <div class="ad-panel">
                <header class="ad-panel-head"><h2>Publish</h2></header>
                <div class="ad-form" style="padding: 16px 22px 22px;">
                    <div class="ad-form-row">
                        <label class="ad-form-toggle" style="margin: 0;">
                            <input type="checkbox" name="featured" <?= !empty($values['featured']) ? 'checked' : '' ?>>
                            <span class="ad-form-toggle-knob" aria-hidden="true"></span>
                            <span class="ad-form-toggle-text">
                                <strong>Featured post</strong>
                                <small>Pinned as the lead story on the blog home.</small>
                            </span>
                        </label>
                    </div>
                    <div class="ad-form-row two">
                        <div>
                            <label class="ad-form-label" for="date">Publish date</label>
                            <input class="ad-form-input" type="date" id="date" name="date" value="<?= htmlspecialchars($values['date']) ?>">
                        </div>
                        <div>
                            <label class="ad-form-label" for="author">Author</label>
                            <input class="ad-form-input" type="text" id="author" name="author" value="<?= htmlspecialchars($values['author']) ?>">
                        </div>
                    </div>
                    <div class="ad-form-row">
                        <div>
                            <label class="ad-form-label" for="status">Status</label>
                            <select class="ad-form-input" id="status" name="status">
                                <?php foreach (['published' => 'Published — visible on the site',
                                                'draft'     => 'Draft — hidden until you publish',
                                                'archived'  => 'Archived — hidden from listings'] as $val => $label): ?>
                                    <option value="<?= $val ?>" <?= ($values['status'] ?? 'published') === $val ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="ad-form-actions">
                        <button type="submit" class="ad-btn primary">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="14" height="14"><polyline points="20 6 9 17 4 12"/></svg>
                            <?= $is_edit ? 'Update Post' : 'Publish Post' ?>
                        </button>
                    </div>
                </div>
            </div>

            <div class="ad-panel">
                <header class="ad-panel-head"><h2>Category</h2></header>
                <div class="ad-form" style="padding: 16px 22px 22px;">
                    <div class="ad-form-row">
                        <div>
                            <label class="ad-form-label" for="category">Main category <span class="req">*</span></label>
                            <select class="ad-form-input" id="category" name="category" required data-cat-select>
                                <?php foreach (cat_all() as $cslug => $c): ?>
                                    <option value="<?= htmlspecialchars($cslug) ?>" <?= $values['category'] === $cslug ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($c['emoji'] . ' ' . $c['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="ad-form-row" style="grid-template-columns: 1fr;">
                        <div>
                            <label class="ad-form-label" for="subcategory">Subcategory</label>
                            <select class="ad-form-input" id="subcategory" name="subcategory" data-sub-select>
                                <option value="">— none —</option>
                                <?php
                                foreach (cat_all() as $cslug => $c):
                                    foreach (cat_subs($cslug) as $sslug => $s):
                                ?>
                                    <option value="<?= htmlspecialchars($sslug) ?>"
                                            data-cat="<?= htmlspecialchars($cslug) ?>"
                                            <?= ($values['category'] === $cslug && $values['subcategory'] === $sslug) ? 'selected' : '' ?>
                                            <?= $values['category'] === $cslug ? '' : 'hidden' ?>>
                                        <?= htmlspecialchars($s['emoji'] . ' ' . $s['name']) ?>
                                    </option>
                                <?php endforeach; endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="ad-form-row" style="grid-template-columns: 1fr;">
                        <div>
                            <label class="ad-form-label" for="tags-typer">Tags</label>
                            <?php
                            // Suggestions come from the canonical `tags` table (admin → Tags).
                            // Names are passed to JS — typing filters this list, clicking a
                            // suggestion adds it to the hidden #tags input that the form submits.
                            $tag_suggestions = array_map(fn($t) => (string) $t['name'], tags_db_load());
                            ?>
                            <div class="ad-tag-picker" data-tag-picker
                                 data-tag-suggestions="<?= htmlspecialchars(json_encode($tag_suggestions, JSON_UNESCAPED_UNICODE), ENT_QUOTES) ?>">
                                <div class="ad-tag-picker-box">
                                    <div class="ad-tag-pills" data-tag-pills></div>
                                    <input class="ad-tag-typer" type="text" id="tags-typer"
                                           placeholder="Type a tag and press Enter…"
                                           autocomplete="off">
                                </div>
                                <div class="ad-tag-suggest" data-tag-suggest hidden></div>
                                <input type="hidden" id="tags" name="tags"
                                       value="<?= htmlspecialchars(implode(', ', (array) $values['tags'])) ?>">
                            </div>
                            <small class="ad-muted" style="display:block;margin-top:6px;font-size:12px;">
                                Pick from existing tags or type a new one. Manage all tags in
                                <a href="<?= htmlspecialchars(url('/admin/tags.php')) ?>">Tags</a>.
                            </small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="ad-panel">
                <header class="ad-panel-head"><h2>Cover</h2></header>
                <div class="ad-form" style="padding: 16px 22px 22px; grid-template-columns: 1fr;">
                    <div class="ad-form-row" style="grid-template-columns: 1fr;">
                        <div class="ad-image-preview" data-cover-preview>
                            <?php if (!empty($values['image'])): ?>
                                <img src="<?= htmlspecialchars(post_image($values) ?? '') ?>" alt="">
                            <?php else: ?>
                                <span class="ad-section-image-placeholder">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" width="40" height="40"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="ad-form-row" style="grid-template-columns: 1fr;">
                        <div>
                            <label class="ad-form-label" for="image">Cover image URL</label>
                            <div class="ad-cover-row">
                                <input class="ad-form-input" type="text" id="image" name="image"
                                       placeholder="/uploads/posts/foo.jpg or https://..."
                                       value="<?= htmlspecialchars($values['image']) ?>"
                                       data-cover-input>
                                <button type="button" class="ad-btn ghost ad-cover-upload-btn" data-cover-upload>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" width="14" height="14"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                                    Upload
                                </button>
                                <input type="file" accept="image/*" hidden data-cover-file>
                            </div>
                        </div>
                    </div>
                    <div class="ad-form-row" style="grid-template-columns: 1fr;">
                        <div>
                            <label class="ad-form-label" for="image_alt">Image alt text</label>
                            <input class="ad-form-input" type="text" id="image_alt" name="image_alt"
                                   placeholder="Describe the cover image for screen readers &amp; SEO"
                                   maxlength="255"
                                   value="<?= htmlspecialchars($values['image_alt']) ?>">
                            <small class="ad-muted" style="display:block;margin-top:6px;font-size:12px;">
                                Used as the &lt;img alt&gt; on the post hero. Keep it under 125 chars and describe what&rsquo;s shown.
                            </small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ── Recommended Posts (admin-curated sidebar block on the post page) ── -->
            <div class="ad-panel">
                <header class="ad-panel-head"><h2>Recommended Posts</h2></header>
                <div class="ad-form" style="padding: 16px 22px 22px;">
                    <?php
                    // Build {slug, title} list of every OTHER post. The picker
                    // searches titles, submits slugs — same UX shape as tags.
                    $all_others = array_values(array_filter(
                        posts_load(),
                        fn($p) => ($p['slug'] ?? '') !== ($values['slug'] ?? '')
                    ));
                    usort($all_others, fn($a, $b) => ((int) ($b['views'] ?? 0)) <=> ((int) ($a['views'] ?? 0)));
                    $post_options = array_map(fn($p) => ['slug' => $p['slug'], 'title' => $p['title']], $all_others);

                    // Resolve currently-recommended slugs → titles for prefilled chips
                    $by_slug = [];
                    foreach ($all_others as $op) $by_slug[$op['slug']] = $op['title'];
                    $selected_slugs = array_values(array_filter((array) $values['recommended'], fn($s) => isset($by_slug[$s])));
                    ?>
                    <label class="ad-form-label" for="recommended-typer">Search to recommend</label>
                    <div class="ad-tag-picker" data-post-picker
                         data-post-options="<?= htmlspecialchars(json_encode($post_options, JSON_UNESCAPED_UNICODE), ENT_QUOTES) ?>">
                        <div class="ad-tag-picker-box">
                            <div class="ad-tag-pills" data-tag-pills>
                                <?php foreach ($selected_slugs as $slug): ?>
                                    <span class="ad-tag-pill" data-slug="<?= htmlspecialchars($slug) ?>">
                                        <?= htmlspecialchars($by_slug[$slug]) ?>
                                        <button type="button" aria-label="Remove" data-remove>&times;</button>
                                        <input type="hidden" name="recommended[]" value="<?= htmlspecialchars($slug) ?>">
                                    </span>
                                <?php endforeach; ?>
                            </div>
                            <input class="ad-tag-typer" type="text" id="recommended-typer"
                                   placeholder="<?= empty($all_others) ? 'No other posts yet…' : 'Type a post title…' ?>"
                                   autocomplete="off" <?= empty($all_others) ? 'disabled' : '' ?>>
                        </div>
                        <div class="ad-tag-suggest" data-tag-suggest hidden></div>
                    </div>
                    <small class="ad-muted" style="display:block;margin-top:6px;font-size:12px;">
                        Leave empty to auto-pick from the same category. Type to search<?= $all_others ? ' ' . count($all_others) . ' other post' . (count($all_others) === 1 ? '' : 's') : '' ?>.
                    </small>
                </div>
            </div>

            <div class="ad-panel">
                <header class="ad-panel-head"><h2>Stats</h2></header>
                <div class="ad-form" style="padding: 16px 22px 22px; grid-template-columns: 1fr;">
                    <div class="ad-form-row two">
                        <div>
                            <label class="ad-form-label" for="views">Views</label>
                            <input class="ad-form-input" type="number" id="views" name="views" min="0" value="<?= (int) $values['views'] ?>">
                        </div>
                        <div>
                            <label class="ad-form-label" for="comments">Comments</label>
                            <input class="ad-form-input" type="number" id="comments" name="comments" min="0" value="<?= (int) $values['comments'] ?>">
                        </div>
                    </div>
                    <div class="ad-form-row" style="grid-template-columns: 1fr;">
                        <div>
                            <label class="ad-form-label" for="read_time">Read time <small>(0 = auto-estimate)</small></label>
                            <input class="ad-form-input" type="number" id="read_time" name="read_time" min="0" value="<?= (int) $values['read_time'] ?>">
                        </div>
                    </div>
                </div>
            </div>

            <?php if ($is_edit): ?>
            <div class="ad-panel ad-danger-zone">
                <header class="ad-panel-head"><h2>Danger zone</h2></header>
                <div class="ad-form" style="padding: 16px 22px 22px; grid-template-columns: 1fr;">
                    <p style="font-size:13px;color:var(--ad-text-3);margin:0 0 12px;">Deleting this post is permanent. The slug can be reused later.</p>
                    <a class="ad-btn ad-btn-danger"
                       href="#"
                       onclick="if (confirm('Delete &quot;<?= htmlspecialchars(addslashes($values['title']), ENT_QUOTES) ?>&quot;? This cannot be undone.')) { document.getElementById('ad-delete-form').submit(); } return false;">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" width="14" height="14"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                        Delete this post
                    </a>
                </div>
            </div>
            <?php endif; ?>
        </aside>
    </div>
</form>

<!-- Section template for the JS repeater (cloned when "Add New Item" clicked) -->
<template id="ad-section-template">
    <div class="ad-section" data-sec-row>
        <header class="ad-section-head">
            <span class="ad-section-handle" aria-hidden="true">⋮⋮</span>
            <span class="ad-section-num">#<span data-sec-display-num>1</span></span>
            <div class="ad-section-head-right">
                <input class="ad-form-input ad-section-sort" type="number"
                       name="sec_sort[]" value="1" min="1" data-sec-sort title="Sort order">
                <button type="button" class="ad-section-del" data-sec-del aria-label="Delete this item">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" width="14" height="14"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                </button>
                <button type="button" class="ad-section-toggle" data-sec-toggle aria-label="Collapse">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" width="16" height="16"><polyline points="18 15 12 9 6 15"/></svg>
                </button>
            </div>
        </header>
        <div class="ad-section-body">
            <div class="ad-form-row two">
                <div>
                    <label class="ad-form-label">Title</label>
                    <input class="ad-form-input" type="text" name="sec_title[]" placeholder="Title">
                </div>
                <div>
                    <label class="ad-form-label">Parent Link <small>(optional — # of a parent item)</small></label>
                    <input class="ad-form-input" type="number" name="sec_parent[]" min="1" placeholder="Example: 1">
                </div>
            </div>
            <div class="ad-section-content-row">
                <div class="ad-section-image-col">
                    <label class="ad-form-label">Image</label>
                    <div class="ad-section-image-box">
                        <div class="ad-section-image-preview" data-sec-preview>
                            <span class="ad-section-image-placeholder">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" width="36" height="36"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                            </span>
                            <button type="button" class="ad-section-image-edit" data-sec-image-edit aria-label="Change image">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" width="12" height="12"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                            </button>
                        </div>
                        <input type="file" class="ad-section-image-file" data-sec-image-file accept="image/*" hidden>
                        <input type="hidden" name="sec_image[]" data-sec-image-input value="">
                        <input class="ad-form-input ad-section-image-alt" type="text" name="sec_image_alt[]" placeholder="Image Description">
                    </div>
                </div>
                <div class="ad-section-content-col">
                    <label class="ad-form-label">Content</label>
                    <div class="ad-richtext" data-richtext>
                        <div class="ad-richtext-toolbar">
                            <button type="button" data-rt="bold"   title="Bold"><strong>B</strong></button>
                            <button type="button" data-rt="italic" title="Italic"><em>I</em></button>
                            <button type="button" data-rt="underline" title="Underline"><u>U</u></button>
                            <span class="ad-rt-sep" aria-hidden="true"></span>
                            <button type="button" data-rt="formatBlock=H3" title="Heading">H</button>
                            <button type="button" data-rt="insertUnorderedList" title="Bullet list">•</button>
                            <button type="button" data-rt="insertOrderedList" title="Numbered list">1.</button>
                            <button type="button" data-rt="createLink" title="Link">🔗</button>
                            <span class="ad-rt-sep" aria-hidden="true"></span>
                            <button type="button" data-rt="removeFormat" title="Clear formatting">✕</button>
                            <button type="button" data-rt="source" title="HTML source"><code>&lt;/&gt;</code></button>
                        </div>
                        <div class="ad-richtext-area" contenteditable="true" data-rt-area></div>
                        <textarea class="ad-richtext-source" name="sec_content[]" data-rt-source hidden></textarea>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<?php if ($is_edit): ?>
<form id="ad-delete-form" method="post" action="<?= htmlspecialchars(url('/admin/post-delete.php')) ?>" style="display:none">
    <?php csrf_field(); ?>
    <input type="hidden" name="slug" value="<?= htmlspecialchars($values['slug']) ?>">
</form>
<?php endif; ?>

<?php include __DIR__ . '/includes/admin-footer.php'; ?>
