<?php
/**
 * Helper library — data access, URL building, SEO output.
 *
 * Every function is namespaced by prefix (cat_, post_, seo_, etc.) and
 * documented for the next maintainer.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/data.php';


/* ════════════════════════════════════════
   URL BUILDING
   ════════════════════════════════════════ */

/**
 * Prefix any internal path with BASE_PATH so links work whether the site
 * is served at the domain root or in a subdirectory like /aqz-tools.
 *
 *   url('/blog.php')           → '/aqz-tools/blog.php'  (dev)
 *                              → '/blog.php'            (prod root)
 *   url('/assets/css/x.css')   → '/aqz-tools/assets/css/x.css'
 *
 * External URLs (http://, https://, //, mailto:, #) pass through unchanged.
 */
function url($path) {
    if ($path === '' || $path === null) return BASE_PATH . '/';
    // Pass through absolute / external links untouched (scheme://, //, #anchor, mailto:, tel:)
    if (preg_match('~^(?:[a-z][a-z0-9+.\-]*:|//|\#)~i', $path)) return $path;

    // Pretty URLs: strip the trailing `.php` from internal links so the public
    // site emits `/blog`, `/about`, `/admin/categories` etc. The .htaccess
    // rewrites these back to the actual files. We deliberately keep `.php` on:
    //   - /api/*.php   (stable endpoint surface for fetch/XHR)
    //   - index.php    (only ever hit via DirectoryIndex; the helper rarely emits it)
    $clean = ltrim($path, '/');
    if (preg_match('~^([^?#]+)\.php($|[?#])~', $clean, $m)
        && !str_starts_with($clean, 'api/')
        && $m[1] !== 'index'
        && !str_ends_with($m[1], '/index')
    ) {
        // Replace the matched ".php" with empty, leaving any ?query / #frag intact.
        $clean = $m[1] . substr($clean, strlen($m[1]) + 4);
    }
    return BASE_PATH . '/' . $clean;
}

/**
 * Build a blog URL.
 * Centralised so we can swap to pretty URLs (/blog/islamic/zakat/) in one place
 * once .htaccess rewrites are in.
 */
function blog_url($cat = null, $sub = null, $page = null) {
    $u = url('/blog.php');
    $params = [];
    if ($cat)  $params['cat']  = $cat;
    if ($sub)  $params['sub']  = $sub;
    if ($page) $params['page'] = $page;
    if ($params) $u .= '?' . http_build_query($params);
    return $u;
}

/**
 * Public URL for a single post: /blog/<slug>/.
 * The .htaccess rule `^blog/(slug)/?$ → post.php?slug=$1` makes this work
 * without needing to touch post.php's query-string handler.
 */
function post_url($slug) {
    return url('/blog/') . rawurlencode($slug) . '/';
}

/**
 * Absolute URL for canonicals / JSON-LD / sitemap.
 * Always uses SITE_URL (production domain) regardless of where the site is
 * being served from — search engines should always see the canonical prod URL.
 */
function absolute_url($path) {
    // Defensive: strip dev BASE_PATH if a caller accidentally passed a
    // browser-side URL (e.g. absolute_url(url('/blog.php'))). Production
    // canonicals/JSON-LD/sitemap MUST never leak the dev folder prefix.
    if (defined('BASE_PATH') && BASE_PATH !== '' && stripos($path, BASE_PATH . '/') === 0) {
        $path = substr($path, strlen(BASE_PATH));
    }
    return rtrim(SITE_URL, '/') . '/' . ltrim($path, '/');
}

/**
 * Asset URL with automatic cache-busting.
 *
 * - In development (localhost): uses time() — every page load gets a unique URL,
 *   so stale browser caches can never hide newly-edited CSS/JS.
 * - In production: uses filemtime() — stable URL until the file actually changes,
 *   keeping aggressive HTTP caching warm for real users.
 *
 *   asset_url('/assets/css/style.css') → '/aqz-tools/assets/css/style.css?v=1714478123'
 */
function asset_url($path) {
    $u = url($path);
    $abs = __DIR__ . '/../' . ltrim($path, '/');

    // Dev mode: localhost or 127.* — bust cache on every load
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $isDev = $host === 'localhost'
          || str_starts_with($host, 'localhost:')
          || str_starts_with($host, '127.')
          || str_starts_with($host, '192.168.');

    if ($isDev) {
        return $u . '?v=' . time();
    }

    $mtime = @filemtime($abs);
    return $mtime ? $u . '?v=' . $mtime : $u;
}

function current_url() {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    return $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? parse_url(SITE_URL, PHP_URL_HOST)) . ($_SERVER['REQUEST_URI'] ?? '/');
}


/* ════════════════════════════════════════
   CATEGORY / SUBCATEGORY ACCESS
   ════════════════════════════════════════ */

/**
 * Categories — MySQL-backed, with a JSON fallback if the database isn't
 * reachable. The legacy `categories.json` file is auto-imported on first DB
 * connect (one-time, idempotent) so existing installs migrate seamlessly.
 *
 * Shape returned to call sites stays compatible with the JSON era:
 *   [ 'islamic' => ['name' => '...', 'short' => '...', 'emoji' => '🕌', ...,
 *                   'subcategories' => ['hadith' => ['name' => '...', ...]]],
 *     ... ]
 *
 * Internally, subcategories are now rows in the same `categories` table with
 * `parent_slug` pointing at their parent — which makes parent/child swapping,
 * sorting, and SEO uniform. The nested-map view is reconstructed at read
 * time so callers don't have to change.
 */
define('AQZ_CATS_FILE', __DIR__ . '/../database/categories.json');

require_once __DIR__ . '/db.php';

/**
 * Import legacy categories.json into the `categories` table on first DB hit.
 */
function cats_seed_from_json(): int {
    return db_seed_from_json('categories', AQZ_CATS_FILE, function (PDO $pdo, array $cats): int {
        $rows = 0;
        $ins = $pdo->prepare(
            'INSERT INTO categories
                (slug, parent_slug, name, language, sort_order, status)
             VALUES
                (:slug, :parent_slug, :name, :language, :sort_order, :status)'
        );

        // First pass: insert top-level categories.
        $sort = 100;
        foreach ($cats as $slug => $c) {
            if (!is_array($c)) continue;
            $ins->execute([
                ':slug'        => (string) $slug,
                ':parent_slug' => null,
                ':name'        => (string) ($c['name']     ?? $slug),
                ':language'    => (string) ($c['language'] ?? 'en'),
                ':sort_order'  => (int)    ($c['sort_order']  ?? $sort),
                ':status'      => 'active',
            ]);
            $rows++;
            $sort += 10;

            // Flatten subcategories into the same table with parent_slug set.
            $subs = $c['subcategories'] ?? [];
            if (is_array($subs)) {
                $sub_sort = 100;
                foreach ($subs as $sub_slug => $sub) {
                    if (!is_array($sub)) continue;
                    try {
                        $ins->execute([
                            ':slug'        => (string) $sub_slug,
                            ':parent_slug' => (string) $slug,
                            ':name'        => (string) ($sub['name'] ?? $sub_slug),
                            ':language'    => (string) ($c['language'] ?? 'en'),
                            ':sort_order'  => $sub_sort,
                            ':status'      => 'active',
                        ]);
                        $rows++;
                        $sub_sort += 10;
                    } catch (PDOException) {
                        // Subcategory slug clashes with a top-level category — skip.
                    }
                }
            }
        }
        return $rows;
    });
}

/**
 * Safety-net seed: if the `categories` table is still empty after the JSON
 * importer ran (i.e. no categories.json file exists on this install), seed
 * from the static $CATEGORIES array baked into includes/data.php. This
 * keeps the post editor's Main-category dropdown populated on fresh installs
 * and after accidental wipes.
 *
 * Returns the number of rows inserted.
 */
function cats_seed_from_static(): int {
    if (!db_available()) return 0;
    $pdo = db();
    $count = (int) $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
    if ($count > 0) return 0;

    global $CATEGORIES;
    if (!is_array($CATEGORIES) || empty($CATEGORIES)) return 0;

    $rows = 0;
    $ins = $pdo->prepare(
        'INSERT INTO categories
            (slug, parent_slug, name, language, sort_order, status)
         VALUES
            (:slug, :parent_slug, :name, :language, :sort_order, :status)'
    );

    $sort = 100;
    foreach ($CATEGORIES as $slug => $c) {
        if (!is_array($c)) continue;
        try {
            $ins->execute([
                ':slug'        => (string) $slug,
                ':parent_slug' => null,
                ':name'        => (string) ($c['name']     ?? $slug),
                ':language'    => (string) ($c['language'] ?? 'en'),
                ':sort_order'  => (int)    ($c['sort_order']  ?? $sort),
                ':status'      => 'active',
            ]);
            $rows++;
            $sort += 10;
        } catch (PDOException) {
            continue;
        }

        $subs = $c['subcategories'] ?? [];
        if (!is_array($subs)) continue;
        $sub_sort = 100;
        foreach ($subs as $sub_slug => $sub) {
            if (!is_array($sub)) continue;
            try {
                $ins->execute([
                    ':slug'        => (string) $sub_slug,
                    ':parent_slug' => (string) $slug,
                    ':name'        => (string) ($sub['name'] ?? $sub_slug),
                    ':language'    => (string) ($c['language'] ?? 'en'),
                    ':sort_order'  => $sub_sort,
                    ':status'      => 'active',
                ]);
                $rows++;
                $sub_sort += 10;
            } catch (PDOException) {
                // Sub slug clashes with a top-level category — skip.
            }
        }
    }
    return $rows;
}

/**
 * Internal: load the flat `categories` table as an associative array keyed by
 * slug. Each row also gets a `subcategories` map containing its children, so
 * legacy callers like `cat_subs($slug)` keep working.
 */
function cats_load() {
    if (isset($GLOBALS['__aqz_cats_cache'])) return $GLOBALS['__aqz_cats_cache'];

    // DB unavailable — fall back to the legacy JSON file (dev without MySQL).
    if (!db_available()) {
        $items = [];
        if (is_file(AQZ_CATS_FILE)) {
            $raw = file_get_contents(AQZ_CATS_FILE);
            $decoded = json_decode((string) $raw, true);
            if (is_array($decoded)) $items = $decoded;
        }
        if (!$items) {
            global $CATEGORIES;
            $items = is_array($CATEGORIES) ? $CATEGORIES : [];
        }
        $GLOBALS['__aqz_cats_cache'] = $items;
        return $items;
    }

    cats_seed_from_json();   // one-time import on a fresh DB (legacy JSON file)
    cats_seed_from_static(); // safety net when no JSON exists either

    $pdo = db();
    $rows = $pdo->query(
        'SELECT slug, parent_slug, name, language, sort_order, status
           FROM categories
          ORDER BY sort_order ASC, name ASC'
    )->fetchAll();

    // Build the legacy nested shape: top-level keyed by slug, each with a
    // `subcategories` map of children. `short` is aliased to `name` for
    // backwards compatibility with templates that still reference the legacy
    // `short` key (e.g. blog.php category pills).
    //
    // Static $CATEGORIES holds extra metadata (emoji, description, color,
    // meta_title…) that the DB schema doesn't track. Merge those in by slug
    // so admin templates that reference $c['emoji'] don't break.
    global $CATEGORIES;
    $static = is_array($CATEGORIES ?? null) ? $CATEGORIES : [];

    $by_slug = [];
    foreach ($rows as $r) {
        $extras   = $static[$r['slug']] ?? [];
        $sub_meta = is_array($extras['subcategories'] ?? null) ? $extras['subcategories'] : [];
        unset($extras['subcategories']); // we rebuild this map below from real DB rows

        $by_slug[$r['slug']] = array_merge([
            'emoji'         => '',
            'color'         => '',
            'description'   => '',
        ], $extras, [
            'name'          => $r['name'],
            'short'         => $extras['short'] ?? $r['name'],
            'language'      => $r['language']   ?? 'en',
            'sort_order'    => (int) $r['sort_order'],
            'status'        => $r['status']     ?? 'active',
            'parent_slug'   => $r['parent_slug'],
            'subcategories' => [],
            '__sub_meta'    => $sub_meta,
        ]);
    }

    $top = [];
    foreach ($by_slug as $slug => $cat) {
        if ($cat['parent_slug'] && isset($by_slug[$cat['parent_slug']])) {
            $parent_extras = $by_slug[$cat['parent_slug']]['__sub_meta'][$slug] ?? [];
            $by_slug[$cat['parent_slug']]['subcategories'][$slug] = array_merge([
                'emoji'       => '',
                'description' => '',
            ], is_array($parent_extras) ? $parent_extras : [], [
                'name'   => $cat['name'],
                'status' => $cat['status'],
            ]);
        } else {
            $top[$slug] = $cat;
        }
    }
    // Re-attach the populated subcategories maps onto top-level rows, then
    // strip the temp __sub_meta key so it doesn't leak into templates.
    foreach ($top as $slug => $_) {
        $top[$slug]['subcategories'] = $by_slug[$slug]['subcategories'];
        unset($top[$slug]['__sub_meta']);
    }

    $GLOBALS['__aqz_cats_cache'] = $top;
    return $top;
}

/**
 * Upsert a category. Accepts both top-level and child rows — if `parent_slug`
 * is set, this becomes a child of that category. When the slug is renamed,
 * any posts referencing the old slug are migrated automatically.
 *
 * @return bool|string  true on success, or an error string for the UI
 */
function cat_save(array $data) {
    $slug = slugify(trim((string) ($data['slug'] ?? '')));
    if ($slug === '') return 'Slug is required.';

    $original = trim((string) ($data['_original_slug'] ?? ''));
    unset($data['_original_slug']);

    if (!db_available()) return 'Database is not reachable. Start MySQL/MariaDB and try again.';

    $pdo = db();
    cats_seed_from_json();

    // Reject duplicates (only if creating a *new* slug that already exists).
    if ($slug !== $original) {
        $exists = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE slug = ?');
        $exists->execute([$slug]);
        if ((int) $exists->fetchColumn() > 0) return 'Another category already uses that slug.';
    }

    $parent = trim((string) ($data['parent_slug'] ?? '')) ?: null;
    if ($parent === $slug) $parent = null; // can't be your own parent

    $row = [
        ':slug'        => $slug,
        ':parent_slug' => $parent,
        ':name'        => trim((string) ($data['name']     ?? '')),
        ':language'    => trim((string) ($data['language'] ?? 'en')) ?: 'en',
        ':sort_order'  => (int) ($data['sort_order'] ?? 100),
        ':status'      => in_array(($data['status'] ?? 'active'), ['active','inactive'], true)
                             ? $data['status'] : 'active',
    ];

    try {
        if ($original !== '' && $original !== $slug) {
            // Slug rename. NOTE: InnoDB does NOT honour ON UPDATE CASCADE for a
            // self-referencing FK, so renaming a slug that has child rows throws
            // error 1451. We therefore disable FK checks for the parent rename
            // and repoint children explicitly, all inside one transaction.
            $pdo->beginTransaction();
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
            try {
                $upd = $pdo->prepare(
                    'UPDATE categories SET
                        slug = :slug, parent_slug = :parent_slug, name = :name,
                        language = :language, sort_order = :sort_order, status = :status
                     WHERE slug = :original'
                );
                $row[':original'] = $original;
                $upd->execute($row);

                // Repoint any subcategories that referenced the old slug.
                $pdo->prepare('UPDATE categories SET parent_slug = :new WHERE parent_slug = :old')
                    ->execute([':new' => $slug, ':old' => $original]);
            } finally {
                // Always restore FK enforcement, even if the UPDATE threw.
                $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
            }

            // Cascade: retag posts to the new category slug.
            $posts = posts_load();
            $changed = false;
            foreach ($posts as &$p) {
                if (($p['category'] ?? null) === $original) { $p['category'] = $slug; $changed = true; }
            }
            unset($p);
            if ($changed) posts_save_all($posts);

            $pdo->commit();
        } elseif ($original !== '') {
            // Plain update.
            $upd = $pdo->prepare(
                'UPDATE categories SET
                    parent_slug = :parent_slug, name = :name,
                    language = :language, sort_order = :sort_order, status = :status
                 WHERE slug = :slug'
            );
            $upd->execute($row);
        } else {
            // Insert.
            $ins = $pdo->prepare(
                'INSERT INTO categories
                    (slug, parent_slug, name, language, sort_order, status)
                 VALUES
                    (:slug, :parent_slug, :name, :language, :sort_order, :status)'
            );
            $ins->execute($row);
        }
    } catch (PDOException $e) {
        if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
        return 'Database error: ' . $e->getMessage();
    }

    unset($GLOBALS['__aqz_cats_cache']);
    return true;
}

/**
 * Delete a category. Returns true on success, false if not found, or the
 * number of posts blocking deletion. Children get their parent_slug set to
 * NULL via the FK constraint (they don't get auto-deleted).
 */
function cat_delete($slug) {
    if (!db_available()) return false;

    $in_use = 0;
    foreach (posts_load() as $p) {
        if (($p['category'] ?? null) === $slug) $in_use++;
    }
    if ($in_use > 0) return $in_use;

    $pdo = db();
    $stmt = $pdo->prepare('DELETE FROM categories WHERE slug = ?');
    $stmt->execute([$slug]);
    if ($stmt->rowCount() === 0) return false;

    unset($GLOBALS['__aqz_cats_cache']);
    return true;
}

/**
 * How many posts use this category? DB-backed: COUNT(*) hits the composite
 * index (idx_cat_pub) so it returns in sub-millisecond time even with 100k+
 * rows. Results are memoized per-request to avoid hammering the DB when the
 * categories admin list calls this 20+ times.
 */
function cat_post_count($slug) {
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        if (db_available()) {
            // One round-trip: fetch counts for every category at once.
            $rows = db()->query(
                'SELECT category_slug, COUNT(*) AS n FROM posts GROUP BY category_slug'
            )->fetchAll();
            foreach ($rows as $r) $cache[$r['category_slug']] = (int) $r['n'];
        }
    }
    return $cache[$slug] ?? 0;
}

/** Same for a subcategory — also memoized in a single GROUP BY round-trip. */
function cat_sub_post_count($cat_slug, $sub_slug) {
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        if (db_available()) {
            $rows = db()->query(
                'SELECT category_slug, subcategory_slug, COUNT(*) AS n
                   FROM posts
                  WHERE subcategory_slug IS NOT NULL
                  GROUP BY category_slug, subcategory_slug'
            )->fetchAll();
            foreach ($rows as $r) {
                $cache[$r['category_slug'] . '|' . $r['subcategory_slug']] = (int) $r['n'];
            }
        }
    }
    return $cache[$cat_slug . '|' . $sub_slug] ?? 0;
}

/**
 * AQZ_COMMENTS_FILE — JSON store for comments.
 * Shape: { "<post-slug>": [ {comment}, ... ], ... }
 *
 * A nested map (rather than a flat list) makes per-post lookups O(1) on the
 * public side, while admin moderation can still walk the whole tree.
 *
 * Each comment record looks like:
 *   {
 *     "id":         "c-abc123",
 *     "post_slug":  "how-to-…",
 *     "parent_id":  null,         // for nested replies (future)
 *     "author":     "Jane",
 *     "author_id":  "u-xyz789",   // anonymous client-generated id
 *     "text":       "...",
 *     "created_at": 1714900000,   // unix ts
 *     "status":     "approved",   // approved | pending | spam
 *     "liked_by":   ["u-..."],
 *     "ip":         "127.0.0.1"
 *   }
 */
define('AQZ_COMMENTS_FILE', __DIR__ . '/../database/comments.json');

/** Convert one comments-table row into the legacy array shape. */
function _comment_row_to_legacy(array $r): array {
    $liked_by = [];
    if (!empty($r['liked_by_json']) && is_string($r['liked_by_json'])) {
        $decoded = json_decode($r['liked_by_json'], true);
        if (is_array($decoded)) $liked_by = $decoded;
    }
    return [
        'id'         => $r['id'],
        'post_slug'  => $r['post_slug'],
        'parent_id'  => $r['parent_id'] ?? null,
        'author'     => $r['name'],
        'author_id'  => $r['author_id'] ?? '',
        'text'       => $r['body'],
        'created_at' => (int) $r['created_at'],
        'status'     => $r['status'],
        'liked_by'   => $liked_by,
        'ip'         => $r['ip_hash'] ?? '',
    ];
}

/** Import comments.json into the comments table, once. */
function comments_seed_from_json(): int {
    return db_seed_from_json('comments', AQZ_COMMENTS_FILE, function (PDO $pdo, array $by_post): int {
        $rows = 0;
        $ins = $pdo->prepare(
            'INSERT INTO comments
                (id, post_slug, parent_id, author_id, name, body, likes,
                 liked_by_json, status, ip_hash, created_at)
             VALUES
                (:id, :post_slug, :parent_id, :author_id, :name, :body, :likes,
                 :liked_by_json, :status, :ip_hash, :created_at)'
        );
        foreach ($by_post as $post_slug => $list) {
            if (!is_array($list)) continue;
            foreach ($list as $c) {
                if (!is_array($c) || empty($c['id'])) continue;
                try {
                    $ins->execute([
                        ':id'            => (string) $c['id'],
                        ':post_slug'     => (string) $post_slug,
                        ':parent_id'     => $c['parent_id'] ?? null,
                        ':author_id'     => (string) ($c['author_id'] ?? ''),
                        ':name'          => (string) ($c['author']    ?? 'Anon'),
                        ':body'          => (string) ($c['text']      ?? ''),
                        ':likes'         => count($c['liked_by'] ?? []),
                        ':liked_by_json' => json_encode($c['liked_by'] ?? [], JSON_UNESCAPED_UNICODE),
                        ':status'        => (string) ($c['status'] ?? 'approved'),
                        ':ip_hash'       => (string) ($c['ip'] ?? ''),
                        ':created_at'    => (int) ($c['created_at'] ?? time()),
                    ]);
                    $rows++;
                } catch (PDOException) { /* skip dupes */ }
            }
        }
        return $rows;
    });
}

/**
 * Load all comments — keyed by post_slug, mimicking the legacy nested map
 * shape. Used by `comments_all_flat()` for admin moderation. Per-post lookups
 * should use `comments_for_post()` which queries the DB directly.
 */
function comments_load() {
    if (isset($GLOBALS['__aqz_comments_cache'])) return $GLOBALS['__aqz_comments_cache'];

    if (!db_available()) {
        $items = [];
        if (is_file(AQZ_COMMENTS_FILE)) {
            $raw = file_get_contents(AQZ_COMMENTS_FILE);
            $decoded = json_decode((string) $raw, true);
            if (is_array($decoded)) $items = $decoded;
        }
        $GLOBALS['__aqz_comments_cache'] = $items;
        return $items;
    }

    comments_seed_from_json();
    $rows = db()->query('SELECT * FROM comments ORDER BY created_at DESC')->fetchAll();
    $store = [];
    foreach ($rows as $r) {
        $slug = $r['post_slug'];
        if (!isset($store[$slug])) $store[$slug] = [];
        $store[$slug][] = _comment_row_to_legacy($r);
    }
    $GLOBALS['__aqz_comments_cache'] = $store;
    return $store;
}

/** Comments for a single post — DB query (faster than scanning the whole map). */
function comments_for_post($post_slug, $status = 'approved') {
    if (!db_available()) {
        // Legacy path
        $store = isset($GLOBALS['__aqz_comments_cache']) ? $GLOBALS['__aqz_comments_cache'] : [];
        if (empty($store)) {
            if (is_file(AQZ_COMMENTS_FILE)) {
                $raw = file_get_contents(AQZ_COMMENTS_FILE);
                $decoded = json_decode((string) $raw, true);
                if (is_array($decoded)) $store = $decoded;
            }
        }
        $items = $store[$post_slug] ?? [];
        if ($status !== null) {
            $items = array_values(array_filter($items, fn($c) => ($c['status'] ?? 'approved') === $status));
        }
        usort($items, fn($a, $b) => ($b['created_at'] ?? 0) <=> ($a['created_at'] ?? 0));
        return $items;
    }

    $sql = 'SELECT * FROM comments WHERE post_slug = :slug';
    $params = [':slug' => $post_slug];
    if ($status !== null) {
        $sql .= ' AND status = :status';
        $params[':status'] = $status;
    }
    $sql .= ' ORDER BY created_at DESC';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return array_map('_comment_row_to_legacy', $stmt->fetchAll());
}

/** Total approved comment count for a post. */
function comments_count($post_slug) {
    if (!db_available()) return count(comments_for_post($post_slug, 'approved'));
    $stmt = db()->prepare('SELECT COUNT(*) FROM comments WHERE post_slug = ? AND status = "approved"');
    $stmt->execute([$post_slug]);
    return (int) $stmt->fetchColumn();
}

/** Append a new comment. */
function comment_create(array $input) {
    $post_slug = trim((string) ($input['post_slug'] ?? ''));
    $text      = trim((string) ($input['text']      ?? ''));
    $author    = trim((string) ($input['author']    ?? ''));
    $author_id = trim((string) ($input['author_id'] ?? ''));
    if ($post_slug === '' || $text === '' || $author === '' || $author_id === '') return false;
    if (mb_strlen($text) > 2000) return false;
    if (mb_strlen($author) > 64) return false;
    if (!post_get($post_slug))   return false;
    if (!db_available())          return false;

    $record = [
        'id'         => 'c-' . bin2hex(random_bytes(5)),
        'post_slug'  => $post_slug,
        'parent_id'  => isset($input['parent_id']) && $input['parent_id'] !== '' ? (string) $input['parent_id'] : null,
        'author'     => $author,
        'author_id'  => $author_id,
        'text'       => $text,
        'created_at' => time(),
        'status'     => 'approved',
        'liked_by'   => [],
        'ip'         => $_SERVER['REMOTE_ADDR'] ?? '',
    ];

    try {
        $stmt = db()->prepare(
            'INSERT INTO comments
                (id, post_slug, parent_id, author_id, name, body, likes,
                 liked_by_json, status, ip_hash, created_at)
             VALUES
                (:id, :post_slug, :parent_id, :author_id, :name, :body, 0,
                 :liked_by_json, :status, :ip_hash, :created_at)'
        );
        $stmt->execute([
            ':id'            => $record['id'],
            ':post_slug'     => $record['post_slug'],
            ':parent_id'     => $record['parent_id'],
            ':author_id'     => $record['author_id'],
            ':name'          => $record['author'],
            ':body'          => $record['text'],
            ':liked_by_json' => '[]',
            ':status'        => $record['status'],
            ':ip_hash'       => $record['ip'],
            ':created_at'    => $record['created_at'],
        ]);
    } catch (PDOException) {
        return false;
    }
    unset($GLOBALS['__aqz_comments_cache']);
    return $record;
}

/** Toggle like for a comment by author_id. Returns the updated record or null. */
function comment_toggle_like($post_slug, $comment_id, $user_id) {
    if ($user_id === '' || !db_available()) return null;
    $pdo = db();
    $stmt = $pdo->prepare('SELECT * FROM comments WHERE id = :id AND post_slug = :slug');
    $stmt->execute([':id' => $comment_id, ':slug' => $post_slug]);
    $row = $stmt->fetch();
    if (!$row) return null;

    $liked = json_decode((string) ($row['liked_by_json'] ?? '[]'), true);
    if (!is_array($liked)) $liked = [];
    $i = array_search($user_id, $liked, true);
    if ($i === false) $liked[] = $user_id;
    else              array_splice($liked, $i, 1);

    $upd = $pdo->prepare(
        'UPDATE comments SET liked_by_json = :json, likes = :n WHERE id = :id AND post_slug = :slug'
    );
    $upd->execute([
        ':json' => json_encode(array_values($liked), JSON_UNESCAPED_UNICODE),
        ':n'    => count($liked),
        ':id'   => $comment_id,
        ':slug' => $post_slug,
    ]);
    unset($GLOBALS['__aqz_comments_cache']);

    $row['liked_by_json'] = json_encode(array_values($liked));
    return _comment_row_to_legacy($row);
}

/** Set status (approved/pending/spam) — used by admin moderation. */
function comment_set_status($post_slug, $comment_id, $status) {
    if (!in_array($status, ['approved', 'pending', 'spam'], true)) return false;
    if (!db_available()) return false;
    $stmt = db()->prepare('UPDATE comments SET status = :status WHERE id = :id AND post_slug = :slug');
    $stmt->execute([':status' => $status, ':id' => $comment_id, ':slug' => $post_slug]);
    unset($GLOBALS['__aqz_comments_cache']);
    return $stmt->rowCount() > 0;
}

/** Delete a comment. */
function comment_delete($post_slug, $comment_id) {
    if (!db_available()) return false;
    $stmt = db()->prepare('DELETE FROM comments WHERE id = :id AND post_slug = :slug');
    $stmt->execute([':id' => $comment_id, ':slug' => $post_slug]);
    unset($GLOBALS['__aqz_comments_cache']);
    return $stmt->rowCount() > 0;
}

/** Find a single comment by id (across all posts). */
function comment_find($comment_id) {
    if (!db_available()) return null;
    $stmt = db()->prepare('SELECT * FROM comments WHERE id = ?');
    $stmt->execute([$comment_id]);
    $r = $stmt->fetch();
    if (!$r) return null;
    return ['post_slug' => $r['post_slug'], 'comment' => _comment_row_to_legacy($r)];
}

/**
 * Flat list of all comments across all posts, with each item enriched with
 * a `post_slug` field. Used by admin moderation.
 */
function comments_all_flat($status_filter = null) {
    $out = [];
    foreach (comments_load() as $slug => $list) {
        foreach ($list as $c) {
            if ($status_filter !== null && ($c['status'] ?? 'approved') !== $status_filter) continue;
            $c['post_slug'] = $slug;
            $out[] = $c;
        }
    }
    usort($out, fn($a, $b) => ($b['created_at'] ?? 0) <=> ($a['created_at'] ?? 0));
    return $out;
}

/* ════════════════════════════════════════
   TOOLS REGISTRY
   ════════════════════════════════════════ */

define('AQZ_TOOLS_FILE', __DIR__ . '/../database/tools.json');
define('AQZ_HTACCESS_FILE', __DIR__ . '/../.htaccess');

/** Convert a tools-table row into the legacy keyed-by-id shape. */
function _tool_row_to_legacy(array $r): array {
    return [
        'id'         => $r['id'],
        'slug'       => $r['slug'],
        'name'       => $r['name'],
        'category'   => $r['category'],
        'emoji'      => $r['icon'] ?? '',
        'tagline'    => $r['tagline'] ?? '',
        'file'       => $r['file'],
        'status'     => $r['status'],
        'sort_order' => (int) $r['sort_order'],
        'pill'       => ($r['pill'] ?? '') !== '' ? $r['pill'] : null,
        'body_class' => $r['body_class'] ?? '',
        'meta_title' => $r['meta_title'] ?? '',
        'meta_desc'  => $r['meta_desc']  ?? '',
        'meta_keys'  => $r['meta_keys']  ?? '',
    ];
}

/**
 * Ensure the tools table has the optional display + SEO columns that shipped
 * after the original schema (pill, body_class, meta_title, meta_desc,
 * meta_keys). Existing installs need an idempotent migration; each column is
 * checked independently so adding a later column doesn't skip earlier ones.
 * Newly-added columns are backfilled from the static $TOOLS registry in
 * data.php (via COALESCE so already-set values are never clobbered), so
 * tool-card badges and per-tool SEO meta keep rendering after the upgrade.
 * Memoized per request; the column check is a single cheap SHOW COLUMNS.
 */
function tools_ensure_extra_columns(): void {
    static $done = false;
    if ($done) return;
    $done = true;
    if (!db_available()) return;
    $pdo = db();
    try {
        $have = array_flip($pdo->query('SHOW COLUMNS FROM tools')->fetchAll(PDO::FETCH_COLUMN));
        $adds = [];
        if (!isset($have['pill']))       $adds[] = 'ADD COLUMN pill VARCHAR(16) NULL AFTER tagline';
        if (!isset($have['body_class'])) $adds[] = 'ADD COLUMN body_class VARCHAR(64) NULL AFTER pill';
        if (!isset($have['meta_title'])) $adds[] = 'ADD COLUMN meta_title VARCHAR(255) NULL AFTER body_class';
        if (!isset($have['meta_desc']))  $adds[] = 'ADD COLUMN meta_desc VARCHAR(320) NULL AFTER meta_title';
        if (!isset($have['meta_keys']))  $adds[] = 'ADD COLUMN meta_keys VARCHAR(255) NULL AFTER meta_desc';
        if (!$adds) return;

        $pdo->exec('ALTER TABLE tools ' . implode(', ', $adds));

        // Backfill the just-added columns from the static registry. COALESCE +
        // NULLIF keeps any value a row already had and only fills blanks.
        global $TOOLS;
        if (is_array($TOOLS ?? null)) {
            $upd = $pdo->prepare(
                'UPDATE tools SET
                    pill       = COALESCE(NULLIF(pill, ""),       :pill),
                    body_class = COALESCE(NULLIF(body_class, ""), :bc),
                    meta_title = COALESCE(NULLIF(meta_title, ""), :mt),
                    meta_desc  = COALESCE(NULLIF(meta_desc, ""),  :md),
                    meta_keys  = COALESCE(NULLIF(meta_keys, ""),  :mk)
                 WHERE id = :id'
            );
            foreach ($TOOLS as $id => $t) {
                if (!is_array($t)) continue;
                $upd->execute([
                    ':pill' => ($t['pill'] ?? null) ?: null,
                    ':bc'   => (string) ($t['body_class'] ?? ''),
                    ':mt'   => (string) ($t['meta_title'] ?? ''),
                    ':md'   => (string) ($t['meta_desc']  ?? ''),
                    ':mk'   => (string) ($t['meta_keys']  ?? ''),
                    ':id'   => (string) $id,
                ]);
            }
        }
    } catch (PDOException) {
        // Leave the table as-is; callers fall back to static / computed values.
    }
}

/** One-time JSON → DB importer for tools. */
function tools_seed_from_json(): int {
    return db_seed_from_json('tools', AQZ_TOOLS_FILE, function (PDO $pdo, array $tools): int {
        $rows = 0;
        $ins = $pdo->prepare(
            'INSERT INTO tools
                (id, slug, name, category, icon, tagline, pill, body_class, meta_title, meta_desc, meta_keys, file, status, sort_order)
             VALUES
                (:id, :slug, :name, :category, :icon, :tagline, :pill, :body_class, :meta_title, :meta_desc, :meta_keys, :file, :status, :sort_order)'
        );
        foreach ($tools as $id => $t) {
            if (!is_array($t) || empty($id)) continue;
            try {
                $ins->execute([
                    ':id'         => (string) $id,
                    ':slug'       => (string) ($t['slug'] ?? $id),
                    ':name'       => (string) ($t['name'] ?? $id),
                    ':category'   => (string) ($t['category'] ?? 'islamic'),
                    ':icon'       => (string) ($t['emoji']     ?? ''),
                    ':tagline'    => (string) ($t['tagline']   ?? ''),
                    ':pill'       => ($t['pill'] ?? null) ?: null,
                    ':body_class' => (string) ($t['body_class'] ?? ''),
                    ':meta_title' => (string) ($t['meta_title'] ?? ''),
                    ':meta_desc'  => (string) ($t['meta_desc']  ?? ''),
                    ':meta_keys'  => (string) ($t['meta_keys']  ?? ''),
                    ':file'       => (string) ($t['file'] ?? ($id . '.php')),
                    ':status'     => (string) ($t['status'] ?? 'active'),
                    ':sort_order' => (int)    ($t['sort_order'] ?? 100),
                ]);
                $rows++;
            } catch (PDOException) { /* skip dupes */ }
        }
        return $rows;
    });
}

/** Load tool registry — DB-backed, JSON fallback. Returns map keyed by tool id. */
function tools_load() {
    if (isset($GLOBALS['__aqz_tools_cache'])) return $GLOBALS['__aqz_tools_cache'];

    if (!db_available()) {
        // JSON fallback for dev without MySQL.
        $items = [];
        if (is_file(AQZ_TOOLS_FILE)) {
            $raw = file_get_contents(AQZ_TOOLS_FILE);
            $decoded = json_decode((string) $raw, true);
            if (is_array($decoded)) $items = $decoded;
        }
        if (!$items) {
            global $TOOLS;
            $items = is_array($TOOLS) ? $TOOLS : [];
        }
        $GLOBALS['__aqz_tools_cache'] = $items;
        return $items;
    }

    tools_ensure_extra_columns();
    tools_seed_from_json();
    $rows = db()->query('SELECT * FROM tools ORDER BY sort_order ASC, name ASC')->fetchAll();
    $items = [];
    foreach ($rows as $r) $items[$r['id']] = _tool_row_to_legacy($r);
    $GLOBALS['__aqz_tools_cache'] = $items;
    return $items;
}

/**
 * Bulk-replace the entire tools registry. Triggers an .htaccess regen so
 * slug changes take effect without a manual reload.   
 */
function tools_save_all(array $tools) {
    if (!db_available()) return false;
    tools_ensure_extra_columns();
    $pdo = db();
    try {
        $pdo->beginTransaction();
        $pdo->exec('DELETE FROM tools');
        $ins = $pdo->prepare(
            'INSERT INTO tools
                (id, slug, name, category, icon, tagline, pill, body_class, meta_title, meta_desc, meta_keys, file, status, sort_order)
             VALUES
                (:id, :slug, :name, :category, :icon, :tagline, :pill, :body_class, :meta_title, :meta_desc, :meta_keys, :file, :status, :sort_order)'
        );
        foreach ($tools as $id => $t) {
            $ins->execute([
                ':id'         => (string) ($t['id'] ?? $id),
                ':slug'       => (string) ($t['slug'] ?? $id),
                ':name'       => (string) ($t['name'] ?? $id),
                ':category'   => (string) ($t['category'] ?? 'islamic'),
                ':icon'       => (string) ($t['emoji']     ?? ''),
                ':tagline'    => (string) ($t['tagline']   ?? ''),
                ':pill'       => ($t['pill'] ?? null) ?: null,
                ':body_class' => (string) ($t['body_class'] ?? ''),
                ':meta_title' => (string) ($t['meta_title'] ?? ''),
                ':meta_desc'  => (string) ($t['meta_desc']  ?? ''),
                ':meta_keys'  => (string) ($t['meta_keys']  ?? ''),
                ':file'       => (string) ($t['file'] ?? ($id . '.php')),
                ':status'     => (string) ($t['status'] ?? 'active'),
                ':sort_order' => (int)    ($t['sort_order'] ?? 100),
            ]);
        }
        $pdo->commit();
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        return false;
    }
    unset($GLOBALS['__aqz_tools_cache']);
    htaccess_update_tool_rules();
    return true;
}

function tool_get($id) {
    $tools = tools_load();
    return $tools[$id] ?? null;
}

/** Tools in a category, sorted by sort_order, optionally filtered by status. */
function tools_in_category($cat, $status = 'active') {
    $out = [];
    foreach (tools_load() as $t) {
        if (($t['category'] ?? null) !== $cat) continue;
        if ($status !== null && ($t['status'] ?? 'active') !== $status) continue;
        $out[] = $t;
    }
    usort($out, fn($a, $b) => ((int)($a['sort_order'] ?? 0)) <=> ((int)($b['sort_order'] ?? 0)));
    return $out;
}

/** Total active tool count by category. Used on home/index. */
function tools_count($cat = null, $status = 'active') {
    $n = 0;
    foreach (tools_load() as $t) {
        if ($cat !== null && ($t['category'] ?? null) !== $cat) continue;
        if ($status !== null && ($t['status'] ?? 'active') !== $status) continue;
        $n++;
    }
    return $n;
}

/**
 * Upsert a tool. When `_original_id` is supplied and either id or slug
 * has changed, we move the keyed entry. .htaccess is regenerated on save.
 *
 * @return bool|string  true on success, error string on failure
 */
function tool_save(array $data) {
    $tools = tools_load();
    $id = trim((string) ($data['id'] ?? ''));
    if ($id === '') return 'Tool id is required.';

    $original = trim((string) ($data['_original_id'] ?? ''));
    unset($data['_original_id']);

    // Preserve existing fields not present in $data (so partial saves work)
    $existing = $original !== '' ? ($tools[$original] ?? []) : ($tools[$id] ?? []);
    $record = array_merge([
        'id'         => $id,
        'name'       => '',
        'tagline'    => '',
        'emoji'      => '🛠',
        'category'   => 'islamic',
        'file'       => '',
        'slug'       => $id,
        'body_class' => '',
        'pill'       => null,
        'meta_title' => '',
        'meta_desc'  => '',
        'meta_keys'  => '',
        'status'     => 'active',
        'sort_order' => 100,
    ], $existing, $data);

    // Slug must be URL-safe and unique among other tools
    $record['slug'] = slugify($record['slug'] ?: $id);
    foreach ($tools as $other_id => $other) {
        if ($other_id === $original || $other_id === $id) continue;
        if (($other['slug'] ?? null) === $record['slug']) {
            return "Slug '{$record['slug']}' is already used by '{$other['name']}'.";
        }
    }

    // If id changed, drop the old key
    if ($original !== '' && $original !== $id) {
        unset($tools[$original]);
    }
    $tools[$id] = $record;

    return tools_save_all($tools) ? true : 'Failed to write tools.json';
}

/**
 * Delete a tool. Doesn't remove the underlying PHP file — admin can
 * re-add it later by toggling its status. Pure registry deletion.
 */
function tool_delete($id) {
    $tools = tools_load();
    if (!isset($tools[$id])) return false;
    unset($tools[$id]);
    return tools_save_all($tools);
}

/**
 * Tool-page SEO overrides. Pulls rich meta (title, description, keywords)
 * from the legacy $TOOLS registry in data.php (which carries fields the
 * MariaDB schema doesn't), and computes a production-clean canonical by
 * stripping BASE_PATH from the dev request URI.
 *
 * Pages still call seo_defaults() on top, so anything the page passes via
 * $extra (breadcrumbs, jsonld nodes, custom og_image) wins.
 */
function tool_seo_defaults($id, array $extra = []) {
    global $TOOLS;
    $rich = is_array($TOOLS ?? null) ? ($TOOLS[$id] ?? []) : [];
    $db   = tool_get($id) ?? [];
    // Drop empty/null DB fields so a blank meta_title/meta_desc in the DB row
    // falls back to the rich static value rather than overwriting it with ''.
    // Admin-edited (non-empty) DB values still win.
    $db   = array_filter($db, fn($v) => $v !== '' && $v !== null);
    $t    = array_merge($rich, $db);

    $name = $t['name'] ?? $id;

    // Canonical is ALWAYS the new SEO URL pattern: /<cat-url-slug>/<tool-slug>/
    // — regardless of which legacy URL the request actually arrived on. This
    // is what makes the 301 redirects + canonical tag agree on a single
    // source-of-truth URL for each tool.
    $canonical = tool_canonical_url($id);

    $base = [
        'title'       => $t['meta_title'] ?? ($name . ' | ' . SITE_NAME),
        'description' => $t['meta_desc']  ?? ($t['tagline'] ?? ''),
        'keywords'    => $t['meta_keys']  ?? '',
        'canonical'   => $canonical,
        'body_class'  => $t['body_class'] ?? '',
        'og_type'     => 'website',
    ];

    // Per-tool OG image — only emit when actually set (otherwise seo_defaults
    // applies the site-wide default). Adding `og_image => null` to the array
    // would overwrite the default with null in array_merge.
    if (!empty($t['og_image'])) {
        $og = $t['og_image'];
        if (stripos($og, 'http') !== 0) $og = absolute_url($og);
        $base['og_image'] = $og;
    }

    return array_merge($base, $extra);
}

/**
 * Regenerate the auto-managed tools block in .htaccess from the registry.
 * The block is bracketed by markers so manual rules elsewhere are preserved.
 *
 *   # AQZ_TOOLS_AUTO_START
 *     RewriteRule ^slug\.php$  tools/category/file.php  [L]
 *     ...
 *   # AQZ_TOOLS_AUTO_END
 */
function htaccess_update_tool_rules() {
    return htaccess_update_routes();
}

/**
 * Regenerate the auto-managed routes block in .htaccess.
 *
 * Covers BOTH tools (`/slug.php` → `tools/category/file.php`) and pages
 * (`/slug.php` → `pages/file.php`) in a single managed block bracketed
 * by `# AQZ_TOOLS_AUTO_START` ... `# AQZ_TOOLS_AUTO_END`.
 *
 * Inactive items have their route removed, so the URL 404s.
 * Legacy hand-written rules for tools/ and pages/ are auto-stripped on first
 * regen — the managed block becomes the single source of truth.
 */
function htaccess_update_routes() {
    if (!is_file(AQZ_HTACCESS_FILE)) return false;
    $current = file_get_contents(AQZ_HTACCESS_FILE);
    if ($current === false) return false;

    $rules = [];

    // Bake the URL prefix into 301 redirect targets so they work whether
    // the site lives at the document root (production: "") or in a
    // subfolder (dev: "/aqz-tools"). BASE_PATH is computed at runtime
    // from SCRIPT_NAME, so this regenerates correctly per environment.
    $base = (defined('BASE_PATH') && BASE_PATH !== '') ? rtrim(BASE_PATH, '/') : '';

    // ─── Tool routes — canonical URLs are /<category-url-slug>/<tool-slug>/ ───
    // Two rule classes per tool:
    //   1) Internal rewrite — canonical URL serves the actual PHP file
    //   2) 301 redirects — every legacy URL form points at the canonical
    //      so Google never sees duplicate content for the same tool.
    foreach (tools_load() as $t) {
        $slug = $t['slug'] ?? '';
        $file = $t['file'] ?? '';
        $cat  = $t['category'] ?? '';
        if ($slug === '' || $file === '' || $cat === '') continue;
        if (($t['status'] ?? 'active') !== 'active') continue;

        $cat_url = tool_category_url_slug($cat);
        $slug_e  = preg_quote($slug, '~');

        // 1) Canonical → actual file (with or without trailing slash) — internal
        $rules[] = sprintf(
            '    RewriteRule ^%s/%s/?$  tools/%s  [L]',
            preg_quote($cat_url, '~'),
            $slug_e,
            ltrim($file, '/')
        );

        // 2) 301 from old short URL: /<slug>(/|.php)?  →  <base>/<cat-url>/<slug>/
        // RewriteCond on REDIRECT_STATUS prevents the 301 from firing on
        // internal subrequests (e.g. when rule 1 rewrote /islamic-tools/zakat/
        // to tools/islamic/zakat.php, we don't want rule 3 to then 301 it).
        $rules[] = sprintf(
            "    RewriteCond %%{ENV:REDIRECT_STATUS} ^$\n"
          . '    RewriteRule ^%s(?:\\.php|/)?$  %s/%s/%s/  [R=301,L]',
            $slug_e,
            $base,
            $cat_url,
            $slug
        );

        // 3) 301 from legacy nested file path: /tools/<cat>/<slug>(.php|/)?  →  <base>/<cat-url>/<slug>/
        $rules[] = sprintf(
            "    RewriteCond %%{ENV:REDIRECT_STATUS} ^$\n"
          . '    RewriteRule ^tools/%s/%s(?:\\.php|/)?$  %s/%s/%s/  [R=301,L]',
            preg_quote($cat, '~'),
            $slug_e,
            $base,
            $cat_url,
            $slug
        );
    }

    // Category landing pages — redirect /<cat-url>/ to the homepage anchor.
    // Enumerate categories that ACTUALLY have at least one active tool —
    // covers the live admin-editable list, not just the hardcoded 3.
    $cats_with_tools = [];
    foreach (tools_load() as $t) {
        if (($t['status'] ?? 'active') !== 'active') continue;
        $c = $t['category'] ?? '';
        if ($c !== '') $cats_with_tools[$c] = true;
    }
    foreach (array_keys($cats_with_tools) as $db_cat) {
        $url_cat = tool_category_url_slug($db_cat);
        $anchor  = $url_cat;  // homepage section ids use the URL-slug form
        // NE (noescape) is REQUIRED — without it Apache URL-encodes the '#'
        // in the target to '%23', producing a broken /index.php%23anchor 404.
        // 301 (permanent) is the correct signal for a stable landing redirect.
        $rules[] = sprintf(
            '    RewriteRule ^%s/?$  %s/index.php#%s  [R=301,NE,L]',
            preg_quote($url_cat, '~'),
            $base,
            $anchor
        );
    }

    // Page routes — file is relative to /pages/ in the registry
    if (function_exists('pages_load')) {
        foreach (pages_load() as $p) {
            $slug = $p['slug'] ?? '';
            $file = $p['file'] ?? '';
            if ($slug === '' || $file === '') continue;
            if (($p['status'] ?? 'active') !== 'active') continue;
            $rules[] = sprintf(
                '    RewriteRule ^%s\\.php$  pages/%s  [L]',
                preg_quote($slug, '~'),
                ltrim($file, '/')
            );
        }
    }

    $block = "    # AQZ_TOOLS_AUTO_START — managed by admin (do not edit by hand)\n"
           . implode("\n", $rules) . "\n"
           . "    # AQZ_TOOLS_AUTO_END";

    $next = $current;

    // 1) Strip legacy hand-written rewrites for tools/* and pages/*
    $next = preg_replace(
        '~^\s*RewriteRule\s+\^[a-z0-9\\\\\-]+\\\\\.php\$\s+(?:tools|pages)/[^\r\n]+\[L\]\s*$~mi',
        '',
        $next
    );
    // Strip the section-comment headers that introduced those rules
    $next = preg_replace(
        '~^\s*#\s*(?:Tools\s*→|Health tools|Generator tools|Static pages\s*→|\(More tool rewrites added here[^\n]*)\s*[─-]*\s*$~mi',
        '',
        $next
    );
    $next = preg_replace("~\n[ \t]*\n[ \t]*\n+~", "\n\n", $next);

    // 2) Insert or replace the managed block.
    //
    // The block MUST sit BEFORE the generic ".php-append" rule so that tool
    // canonical/301 rules see the original browser URL (not the .php-appended
    // version produced by the generic catch-all). Otherwise a request to
    // /zakat-calculator gets transformed to /zakat-calculator.php internally
    // before our 301 ever runs, defeating the redirect.
    if (preg_match('~# AQZ_TOOLS_AUTO_START.*?# AQZ_TOOLS_AUTO_END~s', $next)) {
        $next = preg_replace('~# AQZ_TOOLS_AUTO_START.*?# AQZ_TOOLS_AUTO_END~s', ltrim($block), $next);
    } else {
        // Prefer to anchor right before the ".php-append" RewriteCond block.
        $anchor = '~^\s*RewriteCond\s+%\{REQUEST_URI\}\s+!\\\\\\.\[a-z0-9\]\+\$~mi';
        if (preg_match($anchor, $next, $m, PREG_OFFSET_CAPTURE)) {
            $pos = $m[0][1];
            $next = substr($next, 0, $pos) . ltrim($block) . "\n\n    " . substr($next, $pos);
        } elseif (preg_match('~(\n\s*)</IfModule>~', $next, $m, PREG_OFFSET_CAPTURE)) {
            $pos = $m[0][1];
            $next = substr($next, 0, $pos) . "\n\n" . $block . "\n" . substr($next, $pos);
        } else {
            $next .= "\n\n<IfModule mod_rewrite.c>\n    RewriteEngine On\n\n" . $block . "\n</IfModule>\n";
        }
    }

    return file_put_contents(AQZ_HTACCESS_FILE, $next, LOCK_EX) !== false;
}


/* ════════════════════════════════════════
   PAGES REGISTRY (admin-editable static pages)
   ════════════════════════════════════════ */

define('AQZ_PAGES_FILE', __DIR__ . '/../database/pages.json');

function _page_row_to_legacy(array $r): array {
    return [
        'id'             => $r['id'],
        'slug'           => $r['slug'],
        'title'          => $r['title'],
        'file'           => $r['file'],
        'status'         => $r['status'],
        'show_in_footer' => (bool) $r['show_in_footer'],
        'sort_order'     => (int)  $r['sort_order'],
        'meta_title'     => $r['meta_title'] ?? '',
        'meta_desc'      => $r['meta_desc']  ?? '',
        'meta_keys'      => $r['meta_keys']  ?? '',
    ];
}

/**
 * Built-in SEO copy for the canonical static pages. Kept as a standalone
 * function (not a local static) so both page_seo_defaults() and the DB
 * migration backfill can share the exact same source of truth. Returns the
 * meta_title/meta_desc/meta_keys map for one page id, or an empty array.
 */
function _page_seo_builtin(string $id): array {
    static $PAGE_SEO = [
        'about' => [
            'meta_title' => 'About AQZTools — Free Online Tools, Beautifully Simple',
            'meta_desc'  => 'Learn about AQZTools — a growing library of free, fast, beautifully designed online tools. No signup, no fees, no fluff. Built by a small team for everyone.',
            'meta_keys'  => 'about aqztools, free online tools, who built aqztools',
        ],
        'contact' => [
            'meta_title' => 'Contact AQZTools — Get in Touch',
            'meta_desc'  => 'Get in touch with the AQZTools team. Send feedback, request a new tool, or report a bug. We read every message.',
            'meta_keys'  => 'contact aqztools, request tool, feedback',
        ],
        'privacy' => [
            'meta_title' => 'Privacy Policy — AQZTools',
            'meta_desc'  => 'Our privacy policy. AQZTools processes data locally in your browser whenever possible. We never sell your data. Read what we collect, why, and your rights.',
            'meta_keys'  => 'privacy policy, data policy, aqztools privacy',
        ],
        'terms' => [
            'meta_title' => 'Terms of Service — AQZTools',
            'meta_desc'  => 'The terms of using AQZTools. Free for personal use. Use at your own discretion. Tools are provided as-is for general information.',
            'meta_keys'  => 'terms of service, aqztools terms, user agreement',
        ],
        'disclaimer' => [
            'meta_title' => 'Disclaimer — AQZTools',
            'meta_desc'  => 'AQZTools provides general information and calculation tools — not professional, financial, medical, or religious advice. Always consult a qualified expert for important decisions.',
            'meta_keys'  => 'disclaimer, aqztools disclaimer, tools disclaimer',
        ],
    ];
    return $PAGE_SEO[$id] ?? [];
}

/**
 * Ensure the pages table has the optional SEO columns (meta_title, meta_desc,
 * meta_keys) that shipped after the original schema. Idempotent per-column
 * migration; newly-added columns are backfilled from the built-in canonical
 * SEO copy so the admin list and page-head meta keep rendering after upgrade.
 * Memoized per request; column check is a single cheap SHOW COLUMNS.
 */
function pages_ensure_extra_columns(): void {
    static $done = false;
    if ($done) return;
    $done = true;
    if (!db_available()) return;
    $pdo = db();
    try {
        $have = array_flip($pdo->query('SHOW COLUMNS FROM pages')->fetchAll(PDO::FETCH_COLUMN));
        $adds = [];
        if (!isset($have['meta_title'])) $adds[] = 'ADD COLUMN meta_title VARCHAR(255) NULL AFTER title';
        if (!isset($have['meta_desc']))  $adds[] = 'ADD COLUMN meta_desc VARCHAR(320) NULL AFTER meta_title';
        if (!isset($have['meta_keys']))  $adds[] = 'ADD COLUMN meta_keys VARCHAR(255) NULL AFTER meta_desc';
        if (!$adds) return;

        $pdo->exec('ALTER TABLE pages ' . implode(', ', $adds));

        // Backfill just-added columns from the built-in canonical SEO copy.
        // COALESCE + NULLIF keeps any value a row already had.
        $upd = $pdo->prepare(
            'UPDATE pages SET
                meta_title = COALESCE(NULLIF(meta_title, ""), :mt),
                meta_desc  = COALESCE(NULLIF(meta_desc, ""),  :md),
                meta_keys  = COALESCE(NULLIF(meta_keys, ""),  :mk)
             WHERE id = :id'
        );
        foreach ($pdo->query('SELECT id FROM pages')->fetchAll(PDO::FETCH_COLUMN) as $pid) {
            $seo = _page_seo_builtin((string) $pid);
            if (!$seo) continue;
            $upd->execute([
                ':mt' => (string) ($seo['meta_title'] ?? ''),
                ':md' => (string) ($seo['meta_desc']  ?? ''),
                ':mk' => (string) ($seo['meta_keys']  ?? ''),
                ':id' => (string) $pid,
            ]);
        }
    } catch (PDOException) {
        // Leave the table as-is; callers fall back to built-in / computed values.
    }
}

function pages_seed_from_json(): int {
    return db_seed_from_json('pages', AQZ_PAGES_FILE, function (PDO $pdo, array $pages): int {
        $rows = 0;
        $ins = $pdo->prepare(
            'INSERT INTO pages
                (id, slug, title, meta_title, meta_desc, meta_keys, file, status, show_in_footer, sort_order)
             VALUES
                (:id, :slug, :title, :meta_title, :meta_desc, :meta_keys, :file, :status, :show_in_footer, :sort_order)'
        );
        foreach ($pages as $id => $p) {
            if (!is_array($p) || empty($id)) continue;
            $seo = _page_seo_builtin((string) $id);
            try {
                $ins->execute([
                    ':id'             => (string) $id,
                    ':slug'           => (string) ($p['slug']  ?? $id),
                    ':title'          => (string) ($p['title'] ?? $id),
                    ':meta_title'     => (string) ($p['meta_title'] ?? ($seo['meta_title'] ?? '')),
                    ':meta_desc'      => (string) ($p['meta_desc']  ?? ($seo['meta_desc']  ?? '')),
                    ':meta_keys'      => (string) ($p['meta_keys']  ?? ($seo['meta_keys']  ?? '')),
                    ':file'           => (string) ($p['file']  ?? ($id . '.php')),
                    ':status'         => (string) ($p['status'] ?? 'active'),
                    ':show_in_footer' => !empty($p['show_in_footer']) ? 1 : 0,
                    ':sort_order'     => (int)    ($p['sort_order'] ?? 100),
                ]);
                $rows++;
            } catch (PDOException) { /* skip dupes */ }
        }
        return $rows;
    });
}

function pages_load() {
    if (isset($GLOBALS['__aqz_pages_cache'])) return $GLOBALS['__aqz_pages_cache'];

    if (!db_available()) {
        $items = [];
        if (is_file(AQZ_PAGES_FILE)) {
            $raw = file_get_contents(AQZ_PAGES_FILE);
            $decoded = json_decode((string) $raw, true);
            if (is_array($decoded)) $items = $decoded;
        }
        if (!$items) {
            global $PAGES;
            $items = is_array($PAGES) ? $PAGES : [];
        }
        $GLOBALS['__aqz_pages_cache'] = $items;
        return $items;
    }

    pages_ensure_extra_columns();
    pages_seed_from_json();
    $rows = db()->query('SELECT * FROM pages ORDER BY sort_order ASC, title ASC')->fetchAll();
    $items = [];
    foreach ($rows as $r) $items[$r['id']] = _page_row_to_legacy($r);
    $GLOBALS['__aqz_pages_cache'] = $items;
    return $items;
}

function pages_save_all(array $pages) {
    if (!db_available()) return false;
    $pdo = db();
    try {
        $pdo->beginTransaction();
        $pdo->exec('DELETE FROM pages');
        $ins = $pdo->prepare(
            'INSERT INTO pages
                (id, slug, title, meta_title, meta_desc, meta_keys, file, status, show_in_footer, sort_order)
             VALUES
                (:id, :slug, :title, :meta_title, :meta_desc, :meta_keys, :file, :status, :show_in_footer, :sort_order)'
        );
        foreach ($pages as $id => $p) {
            $ins->execute([
                ':id'             => (string) ($p['id'] ?? $id),
                ':slug'           => (string) ($p['slug']  ?? $id),
                ':title'          => (string) ($p['title'] ?? $id),
                ':meta_title'     => (string) ($p['meta_title'] ?? ''),
                ':meta_desc'      => (string) ($p['meta_desc']  ?? ''),
                ':meta_keys'      => (string) ($p['meta_keys']  ?? ''),
                ':file'           => (string) ($p['file']  ?? ($id . '.php')),
                ':status'         => (string) ($p['status'] ?? 'active'),
                ':show_in_footer' => !empty($p['show_in_footer']) ? 1 : 0,
                ':sort_order'     => (int)    ($p['sort_order'] ?? 100),
            ]);
        }
        $pdo->commit();
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        return false;
    }
    unset($GLOBALS['__aqz_pages_cache']);
    htaccess_update_routes();
    return true;
}

function page_get($id) {
    $pages = pages_load();
    return $pages[$id] ?? null;
}

/** Pages, sorted by sort_order, optionally filtered by status. */
function pages_all($status = null) {
    $out = [];
    foreach (pages_load() as $p) {
        if ($status !== null && ($p['status'] ?? 'active') !== $status) continue;
        $out[] = $p;
    }
    usort($out, fn($a, $b) => ((int)($a['sort_order'] ?? 0)) <=> ((int)($b['sort_order'] ?? 0)));
    return $out;
}

function page_save(array $data) {
    $pages = pages_load();
    $id = trim((string) ($data['id'] ?? ''));
    if ($id === '') return 'Page id is required.';

    $original = trim((string) ($data['_original_id'] ?? ''));
    unset($data['_original_id']);

    $existing = $original !== '' ? ($pages[$original] ?? []) : ($pages[$id] ?? []);
    $record = array_merge([
        'id'             => $id,
        'title'          => '',
        'file'           => '',
        'slug'           => $id,
        'status'         => 'active',
        'sort_order'     => 100,
        'show_in_footer' => true,
        'meta_title'     => '',
        'meta_desc'      => '',
        'meta_keys'      => '',
    ], $existing, $data);

    $record['slug'] = slugify($record['slug'] ?: $id);

    // Slug conflict check — also against tools (they share the URL space)
    foreach ($pages as $other_id => $other) {
        if ($other_id === $original || $other_id === $id) continue;
        if (($other['slug'] ?? null) === $record['slug']) {
            return "Slug '{$record['slug']}' is already used by page '{$other['title']}'.";
        }
    }
    foreach (tools_load() as $tool) {
        if (($tool['slug'] ?? null) === $record['slug']) {
            return "Slug '{$record['slug']}' is already used by tool '{$tool['name']}'.";
        }
    }

    if ($original !== '' && $original !== $id) unset($pages[$original]);
    $pages[$id] = $record;

    return pages_save_all($pages) ? true : 'Failed to write pages.json';
}

function page_delete($id) {
    $pages = pages_load();
    if (!isset($pages[$id])) return false;
    unset($pages[$id]);
    return pages_save_all($pages);
}

/**
 * Resolve SEO defaults for a page. Each page's PHP calls this:
 *
 *   $SEO = seo_defaults(page_seo_defaults('about', [
 *       'breadcrumbs' => [...],
 *       'jsonld'      => [...],
 *   ]));
 */
/**
 * Static-page SEO overrides. Like tool_seo_defaults() but for the
 * about/contact/privacy/terms/disclaimer pages. Carries a small built-in
 * description map for the canonical static pages — keeps Google happy
 * without per-file SEO copy duplication.
 */
function page_seo_defaults($id, array $extra = []) {
    $p = page_get($id);
    $name = $p['title'] ?? ucfirst($id);

    // Built-in canonical copy is the base; admin-saved DB values (non-empty)
    // win over it, exactly like tool_seo_defaults() layers DB over static.
    $seo = _page_seo_builtin((string) $id);
    if (is_array($p)) {
        $db = [
            'meta_title' => $p['meta_title'] ?? '',
            'meta_desc'  => $p['meta_desc']  ?? '',
            'meta_keys'  => $p['meta_keys']  ?? '',
        ];
        $db = array_filter($db, fn($v) => $v !== '' && $v !== null);
        $seo = array_merge($seo, $db);
    }

    // Production-clean canonical (strip dev BASE_PATH)
    $req = $_SERVER['REQUEST_URI'] ?? '/';
    if (defined('BASE_PATH') && BASE_PATH !== '' && stripos($req, BASE_PATH) === 0) {
        $req = substr($req, strlen(BASE_PATH));
        if ($req === '') $req = '/';
    }
    if (($q = strpos($req, '?')) !== false) $req = substr($req, 0, $q);
    $canonical = rtrim(SITE_URL, '/') . $req;

    return array_merge([
        'title'       => $seo['meta_title'] ?? ($name . ' — ' . SITE_NAME),
        'description' => $seo['meta_desc']  ?? '',
        'keywords'    => $seo['meta_keys']  ?? '',
        'canonical'   => $canonical,
    ], $extra);
}

function cat_all() {
    return cats_load();
}

/**
 * Look up a single category by slug — returns the row regardless of whether
 * it's a top-level category or a nested subcategory. The legacy nested map
 * built by cats_load() only exposes top-level keys, so for child rows we hit
 * the DB directly (with per-request caching).
 */
function cat_get($slug) {
    $cats = cats_load();
    if (isset($cats[$slug])) return $cats[$slug];

    // Slug not at top level — could be a subcategory. Walk the nested map.
    foreach ($cats as $parent_slug => $cat) {
        $subs = $cat['subcategories'] ?? [];
        if (isset($subs[$slug])) {
            // Hydrate the nested-shape sub into the same shape callers expect.
            $sub = $subs[$slug];
            return [
                'name'          => $sub['name'] ?? $slug,
                'short'         => $sub['name'] ?? $slug,
                'language'      => $cat['language'] ?? 'en',
                'sort_order'    => 100,
                'status'        => 'active',
                'parent_slug'   => $parent_slug,
                'subcategories' => [],
            ];
        }
    }

    // Final fallback: query the DB row directly (handles any unusual hierarchy).
    if (db_available()) {
        $stmt = db()->prepare(
            'SELECT slug, parent_slug, name, language, sort_order, status
               FROM categories WHERE slug = ?'
        );
        $stmt->execute([$slug]);
        $r = $stmt->fetch();
        if (!$r) return null;
        return [
            'name'          => $r['name'],
            'short'         => $r['name'],
            'language'      => $r['language']    ?? 'en',
            'sort_order'    => (int) $r['sort_order'],
            'status'        => $r['status']      ?? 'active',
            'parent_slug'   => $r['parent_slug'],
            'subcategories' => [],
        ];
    }
    return null;
}

function cat_subs($cat_slug) {
    $cat = cat_get($cat_slug);
    return $cat['subcategories'] ?? [];
}

function cat_sub_get($cat_slug, $sub_slug) {
    $subs = cat_subs($cat_slug);
    return $subs[$sub_slug] ?? null;
}


/* ════════════════════════════════════════
   POST QUERIES
   ════════════════════════════════════════ */

/**
 * Filter, sort and paginate posts.
 *
 * @param array $args  cat, sub, q (search), tag, sort (recent|popular|oldest),
 *                     limit, offset, exclude_slug
 * @return array       ['items' => [...], 'total' => int]
 */
/**
 * AQZ_POSTS_FILE — JSON store for posts. Auto-seeded from $POSTS on first read.
 * Lets the admin panel write changes that the public site immediately reads.
 */
define('AQZ_POSTS_FILE', __DIR__ . '/../database/posts.json');

/**
 * Posts — MySQL-backed with a JSON fallback if the database isn't reachable.
 *
 * The legacy array shape returned by posts_load() is preserved so every admin
 * page, blog template, post detail and feed reader keeps working unchanged.
 *
 * Storage:
 *   posts (table)            ← rich-typed columns
 *   posts.tags_json          ← array  (was $p['tags'])
 *   posts.sections_json      ← array  (was $p['sections'])
 *   posts.meta_title/desc/keys ← merged back into $p['meta'] for callers
 *   posts.published_at       ← DATETIME, exposed as $p['date'] (ISO Y-m-d)
 *   posts.updated_at         ← DATETIME, exposed as $p['updated']
 */

/** Convert one DB row into the legacy associative-array shape. */
function _post_row_to_legacy(array $r): array {
    return [
        'slug'          => $r['slug'],
        'title'         => $r['title'],
        'excerpt'       => $r['excerpt'],
        'body'          => $r['body'] ?? '',
        'category'      => $r['category_slug'],
        'subcategory'   => $r['subcategory_slug'] ?? null,
        'tags'          => is_string($r['tags_json']     ?? null) ? (json_decode($r['tags_json'],     true) ?: []) : [],
        'sections'      => is_string($r['sections_json'] ?? null) ? (json_decode($r['sections_json'], true) ?: []) : [],
        'faq'           => is_string($r['faq_json']      ?? null) ? (json_decode($r['faq_json'],      true) ?: []) : [],
        'recommended'   => is_string($r['recommended_json'] ?? null) ? (json_decode($r['recommended_json'], true) ?: []) : [],
        'image'         => $r['image_url'] ?? '',
        'image_alt'     => $r['image_alt'] ?? '',
        'author'        => $r['author'],
        'date'          => $r['published_at'] ? substr($r['published_at'], 0, 10) : '',
        'updated'       => $r['updated_at']   ? substr($r['updated_at'],   0, 10) : '',
        'read_time'     => (int) $r['read_time'],
        'word_count'    => (int) $r['word_count'],
        'featured'      => (bool) $r['featured'],
        'views'         => (int) $r['views'],
        'comments'      => 0, // legacy field; live count comes from comments table
        'status'        => $r['status'] ?? 'published',
    ];
}

/** One-time JSON → DB importer for posts. Idempotent. */
function posts_seed_from_json(): int {
    return db_seed_from_json('posts', AQZ_POSTS_FILE, function (PDO $pdo, array $posts): int {
        $rows = 0;
        $ins = $pdo->prepare(
            'INSERT INTO posts
                (slug, title, excerpt, body, category_slug, subcategory_slug,
                 tags_json, sections_json, faq_json, recommended_json,
                 image_url, image_alt, author, published_at,
                 read_time, word_count, featured, views, status)
             VALUES
                (:slug, :title, :excerpt, :body, :category_slug, :subcategory_slug,
                 :tags_json, :sections_json, :faq_json, :recommended_json,
                 :image_url, :image_alt, :author, :published_at,
                 :read_time, :word_count, :featured, :views, :status)'
        );
        foreach ($posts as $p) {
            if (!is_array($p) || empty($p['slug'])) continue;
            try {
                $ins->execute([
                    ':slug'             => (string) $p['slug'],
                    ':title'            => (string) ($p['title']    ?? $p['slug']),
                    ':excerpt'          => (string) ($p['excerpt']  ?? ''),
                    ':body'             => (string) ($p['body']     ?? ''),
                    ':category_slug'    => (string) ($p['category'] ?? 'uncategorised'),
                    ':subcategory_slug' => $p['subcategory'] ?? null,
                    ':tags_json'        => json_encode($p['tags']     ?? [], JSON_UNESCAPED_UNICODE),
                    ':sections_json'    => json_encode($p['sections'] ?? [], JSON_UNESCAPED_UNICODE),
                    ':faq_json'         => json_encode($p['faq']      ?? [], JSON_UNESCAPED_UNICODE),
                    ':recommended_json' => json_encode($p['recommended'] ?? [], JSON_UNESCAPED_UNICODE),
                    ':image_url'        => (string) ($p['image']     ?? ''),
                    ':image_alt'        => (string) ($p['image_alt'] ?? ''),
                    ':author'           => (string) ($p['author']    ?? 'AQZ Team'),
                    ':published_at'     => !empty($p['date']) ? (substr($p['date'], 0, 10) . ' 00:00:00') : date('Y-m-d H:i:s'),
                    ':read_time'        => (int) ($p['read_time']    ?? 1),
                    ':word_count'       => (int) ($p['word_count']   ?? 0),
                    ':featured'         => !empty($p['featured']) ? 1 : 0,
                    ':views'            => (int) ($p['views']        ?? 0),
                    ':status'           => 'published',
                ]);
                $rows++;
            } catch (PDOException) { /* skip dupes */ }
        }
        return $rows;
    });
}

/** Read all posts (DB-backed, JSON fallback). Returns the legacy array shape. */
function posts_load() {
    if (isset($GLOBALS['__aqz_posts_cache'])) return $GLOBALS['__aqz_posts_cache'];

    if (!db_available()) {
        // JSON fallback — same code path as before for dev without MySQL.
        $items = [];
        if (is_file(AQZ_POSTS_FILE)) {
            $raw = file_get_contents(AQZ_POSTS_FILE);
            $decoded = json_decode((string) $raw, true);
            if (is_array($decoded)) $items = $decoded;
        }
        if (!$items) {
            global $POSTS;
            $items = is_array($POSTS) ? $POSTS : [];
        }
        $GLOBALS['__aqz_posts_cache'] = $items;
        return $items;
    }

    posts_seed_from_json();

    $rows = db()->query(
        'SELECT * FROM posts ORDER BY published_at DESC, id DESC'
    )->fetchAll();

    $items = array_map('_post_row_to_legacy', $rows);
    $GLOBALS['__aqz_posts_cache'] = $items;
    return $items;
}

/**
 * Bulk-replace the entire posts table. Used by category slug-rename to retag
 * posts. Wrapped in a transaction so partial writes can't half-corrupt.
 */
function posts_save_all(array $posts) {
    if (!db_available()) return false;
    $pdo = db();
    // Reuse an outer transaction if the caller already started one (e.g.
    // cat_save() wraps a slug-rename + this cascade). MySQL/PDO has no nested
    // transactions, so calling beginTransaction() again would throw and its
    // rollBack() would silently undo the caller's outer work. Only own the
    // transaction lifecycle when no transaction is active.
    $owns_tx = !$pdo->inTransaction();
    try {
        if ($owns_tx) $pdo->beginTransaction();
        $upd = $pdo->prepare('UPDATE posts SET category_slug = :cat, subcategory_slug = :sub WHERE slug = :slug');
        foreach ($posts as $p) {
            if (empty($p['slug'])) continue;
            $upd->execute([
                ':cat'  => (string) ($p['category'] ?? ''),
                ':sub'  => $p['subcategory'] ?? null,
                ':slug' => (string) $p['slug'],
            ]);
        }
        if ($owns_tx) $pdo->commit();
    } catch (PDOException $e) {
        if ($owns_tx && $pdo->inTransaction()) $pdo->rollBack();
        return false;
    }
    unset($GLOBALS['__aqz_posts_cache']);
    return true;
}

/** Upsert a single post (admin form). Returns the saved post or false. */
function post_save(array $data) {
    if (!db_available()) return false;
    $slug = trim((string) ($data['slug'] ?? ''));
    if ($slug === '') return false;

    $original_slug = trim((string) ($data['_original_slug'] ?? '')) ?: $slug;
    unset($data['_original_slug']);

    $pdo = db();
    posts_seed_from_json();

    // Reject duplicate slugs (a different post already uses this slug).
    if ($slug !== $original_slug) {
        $stmt = $pdo->prepare('SELECT 1 FROM posts WHERE slug = ?');
        $stmt->execute([$slug]);
        if ($stmt->fetch()) return false;
    }

    // Defaults for new posts.
    $now = date('Y-m-d');
    if (empty($data['date']))      $data['date']     = $now;
    if (empty($data['author']))    $data['author']   = setting('org.author', 'AQZ Team');
    if (!isset($data['featured'])) $data['featured'] = false;
    if (!isset($data['tags'])     || !is_array($data['tags']))     $data['tags']     = [];
    if (!isset($data['sections']) || !is_array($data['sections'])) $data['sections'] = [];

    if (empty($data['read_time']) || !is_numeric($data['read_time'])) {
        $section_text = '';
        foreach ($data['sections'] as $s) {
            $section_text .= ' ' . ($s['title'] ?? '') . ' ' . strip_tags($s['content'] ?? '');
        }
        $wc = (int) ($data['word_count']
            ?? str_word_count(strip_tags(($data['body'] ?? '') . ' ' . ($data['excerpt'] ?? '') . ' ' . $section_text)));
        $data['word_count'] = $wc;
        $data['read_time']  = max(1, (int) round($wc / 200));
    }

    $row = [
        ':slug'             => $slug,
        ':title'            => (string) ($data['title']     ?? $slug),
        ':excerpt'          => (string) ($data['excerpt']   ?? ''),
        ':body'             => (string) ($data['body']      ?? ''),
        ':category_slug'    => (string) ($data['category']  ?? 'uncategorised'),
        ':subcategory_slug' => !empty($data['subcategory']) ? $data['subcategory'] : null,
        ':tags_json'        => json_encode($data['tags']     ?? [], JSON_UNESCAPED_UNICODE),
        ':sections_json'    => json_encode($data['sections'] ?? [], JSON_UNESCAPED_UNICODE),
        ':faq_json'         => json_encode($data['faq']      ?? [], JSON_UNESCAPED_UNICODE),
        ':recommended_json' => json_encode(array_values(array_filter((array) ($data['recommended'] ?? []))), JSON_UNESCAPED_UNICODE),
        ':image_url'        => (string) ($data['image']      ?? ''),
        ':image_alt'        => (string) ($data['image_alt']  ?? ''),
        ':author'           => (string) $data['author'],
        ':published_at'     => substr((string) $data['date'], 0, 10) . ' 00:00:00',
        ':read_time'        => (int) $data['read_time'],
        ':word_count'       => (int) $data['word_count'],
        ':featured'         => !empty($data['featured']) ? 1 : 0,
        ':views'            => (int) ($data['views'] ?? 0),
        ':status'           => (string) ($data['status'] ?? 'published'),
    ];

    try {
        // Upsert by original_slug so renames work in-place.
        $exists = $pdo->prepare('SELECT 1 FROM posts WHERE slug = ?');
        $exists->execute([$original_slug]);
        if ($exists->fetch()) {
            $sql = 'UPDATE posts SET
                slug = :slug, title = :title, excerpt = :excerpt, body = :body,
                category_slug = :category_slug,
                subcategory_slug = :subcategory_slug, tags_json = :tags_json,
                sections_json = :sections_json, faq_json = :faq_json,
                recommended_json = :recommended_json,
                image_url = :image_url, image_alt = :image_alt,
                author = :author, published_at = :published_at,
                read_time = :read_time, word_count = :word_count,
                featured = :featured, views = :views, status = :status
              WHERE slug = :original_slug';
            $row[':original_slug'] = $original_slug;
            $stmt = $pdo->prepare($sql);
            $stmt->execute($row);
        } else {
            $sql = 'INSERT INTO posts
                (slug, title, excerpt, body, category_slug, subcategory_slug,
                 tags_json, sections_json, faq_json, recommended_json,
                 image_url, image_alt, author, published_at,
                 read_time, word_count, featured, views, status)
                VALUES
                (:slug, :title, :excerpt, :body, :category_slug, :subcategory_slug,
                 :tags_json, :sections_json, :faq_json, :recommended_json,
                 :image_url, :image_alt, :author, :published_at,
                 :read_time, :word_count, :featured, :views, :status)';
            $stmt = $pdo->prepare($sql);
            $stmt->execute($row);
        }
    } catch (PDOException $e) {
        return false;
    }

    unset($GLOBALS['__aqz_posts_cache']);
    return post_get($slug);
}

/** Delete a post by slug. */
function post_delete($slug) {
    if (!db_available()) return false;
    $stmt = db()->prepare('DELETE FROM posts WHERE slug = ?');
    $stmt->execute([$slug]);
    unset($GLOBALS['__aqz_posts_cache']);
    return $stmt->rowCount() > 0;
}

/** Increment view counter atomically. Called from public post detail. */
function post_inc_views($slug): bool {
    if (!db_available()) return false;
    $stmt = db()->prepare('UPDATE posts SET views = views + 1 WHERE slug = ?');
    $stmt->execute([$slug]);
    if (isset($GLOBALS['__aqz_posts_cache'])) unset($GLOBALS['__aqz_posts_cache']);
    return $stmt->rowCount() > 0;
}

/**
 * URL-friendly slug from any string.
 */
function slugify($str) {
    $str = (string) $str;
    if (function_exists('iconv')) {
        $cleaned = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $str);
        if ($cleaned !== false) $str = $cleaned;
    }
    $str = strtolower(trim($str));
    $str = preg_replace('~[^a-z0-9]+~', '-', $str);
    $str = trim((string) $str, '-');
    return $str !== '' ? $str : 'untitled';
}

function post_query($args = []) {
    $items = posts_load();

    // Status gate. Public callers get published posts only — drafts and
    // archived posts must never surface in blog listings, related widgets,
    // the sitemap, or homepage teasers. Admin passes status='any' to see
    // everything; a specific status string filters to just that one.
    $status = $args['status'] ?? 'published';
    if ($status !== 'any') {
        $items = array_filter($items, fn($p) => ($p['status'] ?? 'published') === $status);
    }

    if (!empty($args['cat'])) {
        $items = array_filter($items, fn($p) => $p['category'] === $args['cat']);
    }
    if (!empty($args['sub'])) {
        $items = array_filter($items, fn($p) => ($p['subcategory'] ?? '') === $args['sub']);
    }
    if (!empty($args['tag'])) {
        $items = array_filter($items, fn($p) => in_array($args['tag'], $p['tags'] ?? [], true));
    }
    if (!empty($args['exclude_slug'])) {
        $items = array_filter($items, fn($p) => $p['slug'] !== $args['exclude_slug']);
    }
    if (!empty($args['q'])) {
        $needle = mb_strtolower(trim($args['q']));
        $items = array_filter($items, function ($p) use ($needle) {
            $hay = mb_strtolower($p['title'] . ' ' . $p['excerpt'] . ' ' . implode(' ', $p['tags'] ?? []));
            return mb_strpos($hay, $needle) !== false;
        });
    }

    // Sort
    $sort = $args['sort'] ?? 'recent';
    usort($items, function ($a, $b) use ($sort) {
        if ($sort === 'popular') return ($b['views'] ?? 0) <=> ($a['views'] ?? 0);
        if ($sort === 'oldest')  return strcmp($a['date'], $b['date']);
        return strcmp($b['date'], $a['date']); // recent
    });

    $total = count($items);
    $items = array_values($items);

    $limit  = $args['limit']  ?? null;
    $offset = $args['offset'] ?? 0;
    if ($limit !== null) {
        $items = array_slice($items, $offset, $limit);
    }

    return ['items' => $items, 'total' => $total];
}

function post_get($slug) {
    foreach (posts_load() as $p) {
        if ($p['slug'] === $slug) return $p;
    }
    return null;
}

function post_featured() {
    $posts = posts_load();
    foreach ($posts as $p) {
        if (!empty($p['featured'])) return $p;
    }
    return $posts[0] ?? null;
}

/**
 * Related posts — same subcategory first, then category, then global recency.
 */
function post_related($post, $limit = 3) {
    $r = post_query([
        'sub'          => $post['subcategory'] ?? null,
        'exclude_slug' => $post['slug'],
        'limit'        => $limit,
    ]);
    if (count($r['items']) >= $limit) return $r['items'];

    $more = post_query([
        'cat'          => $post['category'],
        'exclude_slug' => $post['slug'],
        'limit'        => $limit - count($r['items']),
    ]);
    $combined = array_merge($r['items'], $more['items']);

    // De-dup by slug
    $seen = [];
    $out  = [];
    foreach ($combined as $p) {
        if (isset($seen[$p['slug']])) continue;
        $seen[$p['slug']] = true;
        $out[] = $p;
        if (count($out) >= $limit) break;
    }
    return $out;
}

function post_count_in_cat($cat_slug, $sub_slug = null) {
    $r = post_query(['cat' => $cat_slug, 'sub' => $sub_slug]);
    return $r['total'];
}

/**
 * Resolve a post's cover image URL.
 *
 * - If the post has an explicit external URL (http://, https://, //) → use it.
 * - If it has a local path (starts with /) → run through url() so BASE_PATH is added.
 * - Otherwise → return null (caller falls back to the gradient+emoji block).
 */
function post_image($post) {
    $img = $post['image'] ?? null;
    if (!$img) return null;
    if (preg_match('~^(?:[a-z]+:)?//~i', $img)) return $img;  // external URL
    return url($img);                                          // local path
}

/**
 * Comment count for a post (defaults to 0 if not set).
 */
function post_comments($post) {
    return (int) ($post['comments'] ?? 0);
}

/**
 * Human-friendly relative time. "5 minutes ago", "2 hours ago",
 * "3 days ago", "1 month ago". Falls back to absolute date for >1 year.
 */
function time_ago($iso) {
    if (!$iso) return '';
    $ts = strtotime($iso);
    if (!$ts) return $iso;
    $diff = time() - $ts;
    if ($diff < 60)        return 'just now';
    if ($diff < 3600)      return floor($diff / 60)   . ' minute'  . (floor($diff / 60)   === 1 ? '' : 's') . ' ago';
    if ($diff < 86400)     return floor($diff / 3600) . ' hour'    . (floor($diff / 3600) === 1 ? '' : 's') . ' ago';
    if ($diff < 2592000)   return floor($diff / 86400) . ' day'    . (floor($diff / 86400) === 1 ? '' : 's') . ' ago';
    if ($diff < 31536000)  return floor($diff / 2592000) . ' month' . (floor($diff / 2592000) === 1 ? '' : 's') . ' ago';
    return date('M j, Y', $ts);
}

/**
 * Return a post's FAQ array (Q&A pairs) or null if none defined.
 * Posts can carry their own FAQ via the optional 'faq' field.
 */
function post_faq($post) {
    return !empty($post['faq']) && is_array($post['faq']) ? $post['faq'] : null;
}

/**
 * Build a tag cloud — every unique tag with how many posts use it,
 * sorted by usage descending. Used for the sidebar "Popular Tags" widget.
 *
 * @param int $limit  cap on number of tags returned (0 = no cap)
 * @return array      [['tag' => 'zakat', 'count' => 4], ...]
 */
function tag_cloud($limit = 0) {
    $counts = [];
    foreach (posts_load() as $p) {
        if (($p['status'] ?? 'published') !== 'published') continue;
        foreach (($p['tags'] ?? []) as $t) {
            $key = mb_strtolower(trim($t));
            if ($key === '') continue;
            $counts[$key] = ($counts[$key] ?? 0) + 1;
        }
    }
    arsort($counts);
    $out = [];
    foreach ($counts as $tag => $count) {
        $out[] = ['tag' => $tag, 'count' => $count];
        if ($limit > 0 && count($out) >= $limit) break;
    }
    return $out;
}

/* ════════════════════════════════════════
   TAGS REGISTRY (admin-managed first-class entity)
   Tag *names* live on every post inside posts.tags_json. The `tags`
   table owns the canonical list, language, and sort order — admins
   can pre-create tags before any post uses them, and renames cascade
   through every post's tags_json automatically.
   ════════════════════════════════════════ */

/** Slugify a tag name — same rules as the rest of the codebase. */
function tag_slugify($s) { return slugify((string) $s); }

/**
 * Load all tags from the registry, each annotated with `post_count` — the
 * number of posts whose tags_json contains the tag's name (case-insensitive).
 * Returns rows ordered by sort_order, then name.
 */
function tags_db_load() {
    if (!db_available()) return [];
    $rows = db()->query(
        'SELECT id, slug, name, language, sort_order FROM tags ORDER BY sort_order ASC, name ASC'
    )->fetchAll();

    // Build a {lowercased_name => post_count} map once, then attach.
    $counts = [];
    foreach (posts_load() as $p) {
        foreach (($p['tags'] ?? []) as $t) {
            $k = mb_strtolower(trim((string) $t));
            if ($k === '') continue;
            $counts[$k] = ($counts[$k] ?? 0) + 1;
        }
    }
    foreach ($rows as &$r) {
        $r['post_count'] = (int) ($counts[mb_strtolower($r['name'])] ?? 0);
    }
    return $rows;
}

/** Single tag row by id, or null. */
function tag_db_get($id) {
    if (!db_available()) return null;
    $stmt = db()->prepare('SELECT id, slug, name, language, sort_order FROM tags WHERE id = ?');
    $stmt->execute([(int) $id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

/**
 * Insert or update a tag. When `id` is supplied, this is an update — and the
 * old name cascades through every post's tags_json so the public widget +
 * filter URLs stay consistent.
 *
 * @return true|string  true on success, error string for the UI
 */
function tag_db_save(array $data) {
    if (!db_available()) return 'Database not reachable.';

    $name = trim((string) ($data['name'] ?? ''));
    if ($name === '') return 'Tag name is required.';
    if (mb_strlen($name) > 100) return 'Tag name is too long (max 100).';

    // Use the explicit slug only when the form actually supplied one;
    // otherwise derive it from the name. slugify() returns 'untitled' for
    // empty input, so check the raw value before passing it in.
    $raw_slug = trim((string) ($data['slug'] ?? ''));
    $slug     = tag_slugify($raw_slug !== '' ? $raw_slug : $name);
    if ($slug === '' || $slug === 'untitled') return 'Could not derive a slug from the name.';

    $lang = trim((string) ($data['language'] ?? 'en')) ?: 'en';
    $sort = (int) ($data['sort_order'] ?? 100);
    $id   = isset($data['id']) ? (int) $data['id'] : 0;

    $pdo = db();

    // Slug-uniqueness guard (excluding self on update)
    $check = $pdo->prepare('SELECT id FROM tags WHERE slug = ? AND id <> ?');
    $check->execute([$slug, $id]);
    if ($check->fetch()) return "Slug '{$slug}' is already used by another tag.";

    try {
        if ($id > 0) {
            // Look up the OLD name so we can cascade-rename across posts.
            $old = tag_db_get($id);
            if (!$old) return 'Tag not found.';

            $upd = $pdo->prepare(
                'UPDATE tags SET slug = :slug, name = :name, language = :language, sort_order = :sort_order WHERE id = :id'
            );
            $upd->execute([
                ':slug' => $slug,
                ':name' => $name,
                ':language' => $lang,
                ':sort_order' => $sort,
                ':id' => $id,
            ]);

            // Cascade rename through posts.tags_json (lower-case match — same as the cloud)
            if (mb_strtolower($old['name']) !== mb_strtolower($name)) {
                tag_cascade_rename($pdo, $old['name'], $name);
            }
        } else {
            $ins = $pdo->prepare(
                'INSERT INTO tags (slug, name, language, sort_order) VALUES (:slug, :name, :language, :sort_order)'
            );
            $ins->execute([
                ':slug' => $slug,
                ':name' => $name,
                ':language' => $lang,
                ':sort_order' => $sort,
            ]);
        }
    } catch (PDOException $e) {
        return 'Database error: ' . $e->getMessage();
    }

    unset($GLOBALS['__aqz_posts_cache']);
    return true;
}

/**
 * Delete a tag. Also strips the tag name from every post's tags_json so
 * the public widget stops showing it immediately.
 *
 * @return bool true if deleted, false if not found / db unavailable
 */
function tag_db_delete($id) {
    if (!db_available()) return false;
    $row = tag_db_get($id);
    if (!$row) return false;

    $pdo = db();
    $pdo->prepare('DELETE FROM tags WHERE id = ?')->execute([(int) $id]);
    tag_cascade_delete($pdo, $row['name']);
    unset($GLOBALS['__aqz_posts_cache']);
    return true;
}

/**
 * Rewrite every post's tags_json: replace $old with $new (case-insensitive).
 * If a post already has $new, the duplicate is collapsed.
 *
 * Returns the number of posts touched.
 */
function tag_cascade_rename(PDO $pdo, string $old, string $new): int {
    $old_k = mb_strtolower(trim($old));
    $rows = $pdo->query('SELECT id, tags_json FROM posts')->fetchAll();
    $upd  = $pdo->prepare('UPDATE posts SET tags_json = :json WHERE id = :id');
    $n = 0;
    foreach ($rows as $r) {
        $tags = json_decode((string) ($r['tags_json'] ?? '[]'), true);
        if (!is_array($tags)) $tags = [];
        $next = [];
        $changed = false;
        foreach ($tags as $t) {
            $k = mb_strtolower(trim((string) $t));
            if ($k === $old_k) { $t = $new; $changed = true; }
            if (!in_array($t, $next, true)) $next[] = $t;
            else                            $changed = true;
        }
        if (!$changed) continue;
        $upd->execute([
            ':json' => json_encode(array_values($next), JSON_UNESCAPED_UNICODE),
            ':id'   => (int) $r['id'],
        ]);
        $n++;
    }
    return $n;
}

/** Strip a tag name from every post. Returns count of posts touched. */
function tag_cascade_delete(PDO $pdo, string $tag): int {
    $tag_k = mb_strtolower(trim($tag));
    $rows = $pdo->query('SELECT id, tags_json FROM posts')->fetchAll();
    $upd  = $pdo->prepare('UPDATE posts SET tags_json = :json WHERE id = :id');
    $n = 0;
    foreach ($rows as $r) {
        $tags = json_decode((string) ($r['tags_json'] ?? '[]'), true);
        if (!is_array($tags)) $tags = [];
        $next = array_values(array_filter($tags, fn($t) => mb_strtolower(trim((string) $t)) !== $tag_k));
        if (count($next) === count($tags)) continue;
        $upd->execute([
            ':json' => json_encode($next, JSON_UNESCAPED_UNICODE),
            ':id'   => (int) $r['id'],
        ]);
        $n++;
    }
    return $n;
}


/**
 * Find the previous and next post relative to a given post, ordered by date desc.
 * Used for prev/next navigation at the bottom of post pages.
 *
 * @return array ['prev' => ?array, 'next' => ?array]
 */
function post_prev_next($post) {
    $all = post_query(['sort' => 'recent'])['items']; // newest first
    $idx = -1;
    foreach ($all as $i => $p) {
        if ($p['slug'] === $post['slug']) { $idx = $i; break; }
    }
    if ($idx === -1) return ['prev' => null, 'next' => null];
    return [
        'prev' => $all[$idx + 1] ?? null,  // older = prev
        'next' => $idx > 0 ? $all[$idx - 1] : null,  // newer = next
    ];
}


/* ════════════════════════════════════════
   FORMATTING
   ════════════════════════════════════════ */

function fmt_date($iso, $format = 'M j, Y') {
    if (!$iso) return '';
    $ts = strtotime($iso);
    return $ts ? date($format, $ts) : $iso;
}

function fmt_date_iso($iso) {
    $ts = strtotime($iso);
    return $ts ? date('c', $ts) : $iso;
}

function fmt_views($n) {
    if ($n >= 1000000) return round($n / 1000000, 1) . 'M';
    if ($n >= 1000)    return round($n / 1000, 1) . 'k';
    return (string) $n;
}

function e($s) { return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }


/* ════════════════════════════════════════
   SOCIAL LINKS (header + footer render from one list)
   ════════════════════════════════════════ */

/**
 * Return every enabled, non-empty social link with its icon SVG, label, and
 * CSS class. Header + footer iterate this single source of truth so that
 * removing or toggling a network in admin updates both at once.
 *
 * Shape: [
 *   ['key' => 'facebook', 'url' => '...', 'label' => 'Facebook', 'class' => 'fb', 'svg' => '<svg>...</svg>'],
 *   ...
 * ]
 */
function social_links_active(): array {
    $s = (array) setting('social', []);
    if (!$s) return [];

    // (key, label, css class, raw SVG)
    $defs = [
        'facebook'  => ['Facebook',  'fb',  '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>'],
        'instagram' => ['Instagram', 'ig',  '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zM12 0C8.741 0 8.333.014 7.053.072 2.695.272.273 2.69.073 7.052.014 8.333 0 8.741 0 12c0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98C8.333 23.986 8.741 24 12 24c3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0zm0 5.838a6.162 6.162 0 100 12.324 6.162 6.162 0 000-12.324zM12 16a4 4 0 110-8 4 4 0 010 8zm6.406-11.845a1.44 1.44 0 100 2.881 1.44 1.44 0 000-2.881z"/></svg>'],
        'twitter'   => ['X / Twitter', 'tw', '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>'],
        'linkedin'  => ['LinkedIn',  'li',  '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433a2.062 2.062 0 01-2.063-2.065 2.063 2.063 0 112.063 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z"/></svg>'],
        'whatsapp'  => ['WhatsApp',  'wa',  '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M.057 24l1.687-6.163a11.867 11.867 0 01-1.587-5.946C.16 5.335 5.495 0 12.05 0a11.817 11.817 0 018.413 3.488 11.824 11.824 0 013.48 8.414c-.003 6.557-5.338 11.892-11.893 11.892a11.9 11.9 0 01-5.688-1.448L.057 24zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.711.306 1.265.489 1.697.626.713.226 1.362.194 1.875.118.572-.085 1.758-.719 2.006-1.413.247-.694.247-1.289.173-1.413z"/></svg>'],
        'youtube'   => ['YouTube',   'yt',  '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg>'],
        'pinterest' => ['Pinterest', 'pin', '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M12.017 0C5.396 0 .029 5.367.029 11.987c0 5.079 3.158 9.417 7.618 11.162-.105-.949-.199-2.403.041-3.439.219-.937 1.406-5.957 1.406-5.957s-.359-.72-.359-1.781c0-1.663.967-2.911 2.168-2.911 1.024 0 1.518.769 1.518 1.688 0 1.029-.653 2.567-.992 3.992-.285 1.193.6 2.165 1.775 2.165 2.128 0 3.768-2.245 3.768-5.487 0-2.861-2.063-4.869-5.008-4.869-3.41 0-5.409 2.562-5.409 5.199 0 1.033.394 2.143.889 2.741.099.12.112.225.085.345-.09.375-.293 1.199-.334 1.363-.053.225-.172.271-.402.165-1.495-.69-2.433-2.878-2.433-4.646 0-3.776 2.748-7.252 7.92-7.252 4.158 0 7.392 2.967 7.392 6.923 0 4.135-2.607 7.462-6.233 7.462-1.214 0-2.354-.629-2.758-1.379l-.749 2.848c-.269 1.045-1.004 2.352-1.498 3.146 1.123.345 2.306.535 3.55.535 6.607 0 11.985-5.365 11.985-11.987C23.97 5.39 18.592.026 11.985.026L12.017 0z"/></svg>'],
        'tiktok'    => ['TikTok',    'tt',  '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-5.2 1.74 2.89 2.89 0 0 1 2.31-4.64 2.93 2.93 0 0 1 .88.13V9.4a6.84 6.84 0 0 0-1-.05A6.33 6.33 0 0 0 5.8 20.1a6.34 6.34 0 0 0 10.86-4.43V8.79a8.16 8.16 0 0 0 4.77 1.52v-3.4a4.85 4.85 0 0 1-1.84-.22z"/></svg>'],
    ];

    $out = [];
    foreach ($defs as $key => [$label, $cls, $svg]) {
        $url = trim((string) ($s[$key] ?? ''));
        if ($url === '') continue;
        // Default to enabled when the toggle key is absent (legacy installs).
        $enabled = array_key_exists($key . '_enabled', $s)
                    ? (bool) $s[$key . '_enabled']
                    : true;
        if (!$enabled) continue;
        $out[] = ['key' => $key, 'url' => $url, 'label' => $label, 'class' => $cls, 'svg' => $svg];
    }
    return $out;
}


/* ════════════════════════════════════════
   BREADCRUMBS (visible + structured)
   ════════════════════════════════════════ */

/**
 * Build a breadcrumb trail.
 * Each item: ['name' => string, 'url' => string|null]
 * The last item should have url = null (current page).
 */
function breadcrumbs_render($items) {
    if (empty($items)) return '';
    $html = '<nav class="breadcrumbs" aria-label="Breadcrumb"><ol>';
    foreach ($items as $i => $item) {
        $is_last = ($i === count($items) - 1);
        $html .= '<li>';
        if (!$is_last && !empty($item['url'])) {
            $html .= '<a href="' . e($item['url']) . '">' . e($item['name']) . '</a>';
        } else {
            $html .= '<span aria-current="page">' . e($item['name']) . '</span>';
        }
        if (!$is_last) {
            $html .= '<span class="breadcrumbs-sep" aria-hidden="true">›</span>';
        }
        $html .= '</li>';
    }
    $html .= '</ol></nav>';
    return $html;
}

/* ════════════════════════════════════════
   SEO HELPERS — STUBBED
   ════════════════════════════════════════
   The full SEO machinery (Open Graph, Twitter Cards, JSON-LD schema, canonical
   URLs, breadcrumb structured data) was removed pending a fresh SEO module
   that will be plugged in via a separate config file.

   These stubs let templates that still call the helpers continue to work
   without rendering anything. They can be deleted (with their callers) once
   the new SEO module lands.
*/
function jsonld_organization()           { return []; }
function jsonld_website()                { return []; }
/* ════════════════════════════════════════
   SEO HELPERS (Phase 1 of CLAUDE.md / PHP-GUIDE.md rollout)
   ════════════════════════════════════════ */

/**
 * Emit a JSON-LD <script> block. Accepts a single graph node or an array
 * of nodes (will wrap into @graph).
 */
function jsonld_render($data): void {
    if (empty($data)) return;
    // If it looks like a list of graph nodes (numeric-keyed), wrap into @graph
    $is_list = array_keys($data) === range(0, count($data) - 1);
    $payload = $is_list
        ? ['@context' => 'https://schema.org', '@graph' => $data]
        : $data;
    echo "\n<script type=\"application/ld+json\">"
       . json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
       . "</script>\n";
}

/**
 * Build a BreadcrumbList schema node from breadcrumb items.
 * Each item: ['name' => 'X', 'url' => '/path' or null for current page]
 */
function breadcrumbs_jsonld(array $items): array {
    if (empty($items)) return [];
    $list = [];
    foreach ($items as $i => $b) {
        $entry = [
            '@type'    => 'ListItem',
            'position' => $i + 1,
            'name'     => (string) ($b['name'] ?? ''),
        ];
        if (!empty($b['url'])) {
            // Make absolute if relative
            $u = $b['url'];
            if (strpos($u, 'http') !== 0) $u = absolute_url($u);
            $entry['item'] = $u;
        }
        $list[] = $entry;
    }
    return [
        '@type' => 'BreadcrumbList',
        'itemListElement' => $list,
    ];
}

/**
 * Build an Article (BlogPosting) schema node for a blog post array.
 */
function jsonld_blogposting($post): array {
    if (!is_array($post) || empty($post['slug'])) return [];
    $url = absolute_url(parse_url(post_url($post['slug']), PHP_URL_PATH) . (parse_url(post_url($post['slug']), PHP_URL_QUERY) ? '?' . parse_url(post_url($post['slug']), PHP_URL_QUERY) : ''));
    $img = !empty($post['cover']) ? absolute_url($post['cover']) : (defined('SITE_OG_DEFAULT') ? absolute_url(SITE_OG_DEFAULT) : '');
    $node = [
        '@type'         => 'BlogPosting',
        '@id'           => $url . '#article',
        'headline'      => (string) ($post['title'] ?? ''),
        'description'   => (string) ($post['excerpt'] ?? ''),
        'url'           => $url,
        'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $url],
    ];
    if (!empty($post['date']))     $node['datePublished'] = date('c', strtotime($post['date']));
    if (!empty($post['updated']))  $node['dateModified']  = date('c', strtotime($post['updated']));
    if (!empty($post['author']))   $node['author']        = ['@type' => 'Person', 'name' => $post['author']];
    if ($img)                      $node['image']         = $img;
    if (defined('SITE_NAME')) {
        $node['publisher'] = [
            '@type' => 'Organization',
            'name'  => SITE_NAME,
            'logo'  => ['@type' => 'ImageObject', 'url' => absolute_url('/assets/img/logo.png')],
        ];
    }
    return $node;
}

/**
 * Build an ItemList schema node for a list of blog posts (used on /blog).
 */
function jsonld_itemlist($posts, $name): array {
    if (empty($posts) || !is_array($posts)) return [];
    $items = [];
    foreach ($posts as $i => $p) {
        if (empty($p['slug'])) continue;
        $items[] = [
            '@type'    => 'ListItem',
            'position' => $i + 1,
            'name'     => (string) ($p['title'] ?? ''),
            'url'      => absolute_url(parse_url(post_url($p['slug']), PHP_URL_PATH)),
        ];
    }
    return [
        '@type'           => 'ItemList',
        'name'            => (string) $name,
        'itemListElement' => $items,
    ];
}

/* ────── Tool URL canonicalization (Phase 7) ──────
 * Single source of truth for tool URLs. Maps the short DB category slug
 * (`islamic`, `generators`, `health`) to the longer SEO-friendly URL
 * slug (`islamic-tools`, `generator-tools`, `health-tools`) per
 * CLAUDE.md/PHP-GUIDE.md URL structure rules.
 *
 * Public canonical URL pattern: /<category-url-slug>/<tool-slug>/
 *   e.g. /islamic-tools/zakat-calculator/
 *        /generator-tools/instagram-bio-generator/
 *        /health-tools/water-fasting-calculator/
 *
 * Mapping source: setting('category.url_map') — admin-editable JSON map.
 * When a category isn't in the map (e.g. admin just added "seo"), fallback
 * is "<slug>-tools". So adding a new category needs ZERO code changes;
 * the URL `/<slug>-tools/` becomes its canonical automatically.
 */

/**
 * Get the cat→url-slug map from settings.
 *
 * No static cache here on purpose — `setting()` already caches at the
 * `$GLOBALS['__aqz_settings_cache']` layer (which `set_setting()` busts
 * properly). A second static cache here would survive past set_setting()
 * and cause stale URL slugs after admin edits the map.
 */
function _tool_category_url_map(): array {
    if (function_exists('setting')) {
        $m = setting('category.url_map', null);
        if (is_array($m) && $m) return $m;
    }
    // Hardcoded fallback when settings aren't loaded yet (very early boot)
    return ['islamic' => 'islamic-tools', 'generators' => 'generator-tools', 'health' => 'health-tools'];
}

/**
 * Map a DB category slug → public URL slug.
 *
 * Resolution order:
 *   1. Admin-stored override in setting('category.url_map')
 *   2. Irregular-plural lookup (built-in nice forms — admin can override)
 *   3. Auto-derive: "<slug>-tools"   (e.g. "seo" → "seo-tools")
 *
 * The irregular-plural table is for slugs that don't pluralise nicely as
 * "<slug>-tools" — `generators` would become `generators-tools` (awkward),
 * so we map it to `generator-tools`. Add new entries here if/when needed.
 */
function tool_category_url_slug(string $cat): string {
    static $irregular = [
        'generators' => 'generator-tools',
    ];
    $map = _tool_category_url_map();
    if (isset($map[$cat]))        return $map[$cat];
    if (isset($irregular[$cat]))  return $irregular[$cat];
    if (preg_match('/-tools$/', $cat)) return $cat;  // already suffixed
    return $cat . '-tools';
}

/**
 * Reverse: URL slug → DB category slug.
 * Checks explicit map first, then strips the "-tools" suffix as a fallback.
 */
function tool_category_from_url_slug(string $url_slug): ?string {
    $map = _tool_category_url_map();
    $flip = array_flip($map);
    if (isset($flip[$url_slug])) return $flip[$url_slug];
    // Fallback: strip "-tools" suffix and try as raw slug
    if (preg_match('/^(.+)-tools$/', $url_slug, $m)) return $m[1];
    return null;
}

// BC-compat: keep the old constant for any code/tests that referenced it.
// Reads from settings on first access so it always matches current map.
if (!defined('TOOL_CATEGORY_URL_MAP')) {
    define('TOOL_CATEGORY_URL_MAP', json_encode(_tool_category_url_map()));
}

/**
 * Browser-side relative URL for a tool — includes BASE_PATH for dev.
 * Use this in HTML href attributes. e.g. "/aqz-tools/islamic-tools/zakat-calculator/"
 */
function tool_url(string $id): string {
    $t = tool_get($id);
    if (!$t) return '#';
    $cat_url = tool_category_url_slug($t['category'] ?? '');
    $slug    = $t['slug'] ?? $id;
    return url('/' . $cat_url . '/' . $slug . '/');
}

/**
 * Production absolute canonical URL for a tool — never includes BASE_PATH.
 * Use this for canonical tags, JSON-LD, sitemap, OG urls.
 * e.g. "https://aqztools.com/islamic-tools/zakat-calculator/"
 */
function tool_canonical_url(string $id): string {
    $t = tool_get($id);
    if (!$t) return rtrim(SITE_URL, '/') . '/';
    $cat_url = tool_category_url_slug($t['category'] ?? '');
    $slug    = $t['slug'] ?? $id;
    return rtrim(SITE_URL, '/') . '/' . $cat_url . '/' . $slug . '/';
}

/**
 * Production absolute canonical URL for a category landing page.
 * e.g. "https://aqztools.com/islamic-tools/"
 */
function category_canonical_url(string $cat): string {
    return rtrim(SITE_URL, '/') . '/' . tool_category_url_slug($cat) . '/';
}

/* ────── Tool relationship + freshness helpers (Phase 6) ────── */

/**
 * Pick N related tools from the same category as $tool_id (excluding itself).
 * Used for the "Related tools" block on tool pages — internal linking that
 * boosts dwell-time + topical authority for SEO.
 *
 * Returns an array of compact tool arrays: ['name', 'tagline', 'emoji', 'url'].
 */
function tool_related(string $tool_id, int $limit = 3): array {
    $current = tool_get($tool_id);
    if (!$current || empty($current['category'])) return [];

    $siblings = tools_in_category($current['category'], 'active');
    $picks = [];
    foreach ($siblings as $t) {
        if (($t['id'] ?? null) === $tool_id) continue;
        $picks[] = [
            'name'    => $t['name'] ?? '',
            'tagline' => $t['tagline'] ?? '',
            'emoji'   => $t['emoji'] ?? '🔧',
            'url'     => tool_url($t['id']),  // browser-relative new canonical URL
        ];
        if (count($picks) >= $limit) break;
    }
    return $picks;
}

/**
 * Last-updated timestamp for a tool, used by the "Last updated: X" badge.
 * Falls back to the file mtime of the tool's PHP source — so the badge
 * always reflects when the tool was actually last touched, with no manual
 * date-bumping required.
 */
function tool_last_updated(string $tool_id): ?int {
    $t = tool_get($tool_id);
    if (!$t) return null;
    // Allow an explicit override in the legacy $TOOLS rich registry
    global $TOOLS;
    if (is_array($TOOLS ?? null) && !empty($TOOLS[$tool_id]['last_updated'])) {
        $ts = strtotime($TOOLS[$tool_id]['last_updated']);
        if ($ts) return $ts;
    }
    // Fall back to file mtime
    $file = __DIR__ . '/../tools/' . ($t['file'] ?? '');
    return @filemtime($file) ?: null;
}

/**
 * Render the small "Last updated: X" badge — used at the top of tool pages.
 * Returns HTML string so callers can echo it directly.
 */
function tool_last_updated_badge(string $tool_id): string {
    $ts = tool_last_updated($tool_id);
    if (!$ts) return '';
    $iso  = date('c', $ts);
    $disp = date('M j, Y', $ts);
    return '<span class="last-updated-badge" title="When this tool was last improved">'
         . '<svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.4"><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15 14"/></svg>'
         . 'Updated <time datetime="' . e($iso) . '">' . e($disp) . '</time>'
         . '</span>';
}

/* ────── Schema graph builders (Phase 3) ────── */

/**
 * Sitewide Organization node. Used as @id reference target by other nodes.
 */
function schema_organization(): array {
    $sociallinks = array_values(array_filter([
        $GLOBALS['SOCIAL_LINKS']['facebook']  ?? null,
        $GLOBALS['SOCIAL_LINKS']['instagram'] ?? null,
        $GLOBALS['SOCIAL_LINKS']['twitter']   ?? null,
        $GLOBALS['SOCIAL_LINKS']['linkedin']  ?? null,
        $GLOBALS['SOCIAL_LINKS']['youtube']   ?? null,
    ]));
    return [
        '@type'       => 'Organization',
        '@id'         => rtrim(SITE_URL, '/') . '/#organization',
        'name'        => SITE_NAME,
        'url'         => rtrim(SITE_URL, '/') . '/',
        'logo'        => [
            '@type'  => 'ImageObject',
            'url'    => defined('SITE_LOGO') ? SITE_LOGO : absolute_url('/assets/img/logo.png'),
            'width'  => 512,
            'height' => 512,
        ],
        'description' => SITE_DESCRIPTION,
        'sameAs'      => $sociallinks,
    ];
}

/**
 * Sitewide WebSite node with SearchAction. Lets Google enable a sitelinks
 * search box in the SERP.
 */
function schema_website(): array {
    return [
        '@type'       => 'WebSite',
        '@id'         => rtrim(SITE_URL, '/') . '/#website',
        'url'         => rtrim(SITE_URL, '/') . '/',
        'name'        => SITE_NAME,
        'description' => SITE_DESCRIPTION,
        'publisher'   => ['@id' => rtrim(SITE_URL, '/') . '/#organization'],
        'inLanguage'  => SITE_LANG,
        'potentialAction' => [
            '@type'       => 'SearchAction',
            'target'      => [
                '@type'       => 'EntryPoint',
                'urlTemplate' => rtrim(SITE_URL, '/') . '/blog.php?q={search_term_string}',
            ],
            'query-input' => 'required name=search_term_string',
        ],
    ];
}

/**
 * Homepage schema bundle — Organization + WebSite (+ optional WebPage).
 * Returns an array of @graph nodes ready to merge into $SEO['jsonld'].
 */
function schema_homepage(): array {
    return [
        schema_organization(),
        schema_website(),
        [
            '@type'       => 'WebPage',
            '@id'         => rtrim(SITE_URL, '/') . '/#webpage',
            'url'         => rtrim(SITE_URL, '/') . '/',
            'name'        => SITE_NAME . ' — ' . SITE_TAGLINE,
            'description' => SITE_DESCRIPTION,
            'isPartOf'    => ['@id' => rtrim(SITE_URL, '/') . '/#website'],
            'about'       => ['@id' => rtrim(SITE_URL, '/') . '/#organization'],
            'inLanguage'  => SITE_LANG,
        ],
    ];
}

/**
 * Tool-page schema bundle — SoftwareApplication + FAQPage + HowTo
 * (optional pieces only emitted when data provided).
 *
 * @param string $tool_id      Tool slug (matches data.php key)
 * @param array  $faqs         Optional [['q' => '...', 'a' => '...'], ...]
 * @param array  $how_to_steps Optional [['name' => '...', 'text' => '...'], ...]
 */
function schema_tool(string $tool_id, array $faqs = [], array $how_to_steps = []): array {
    global $TOOLS;
    $rich = is_array($TOOLS ?? null) ? ($TOOLS[$tool_id] ?? []) : [];
    $db   = tool_get($tool_id) ?? [];
    $t    = array_merge($rich, $db);
    if (empty($t)) return [];

    $name = $t['name'] ?? $tool_id;
    $desc = $t['meta_desc'] ?? ($t['tagline'] ?? '');
    $url  = tool_canonical_url($tool_id);

    $nodes = [
        schema_organization(),
        [
            '@type'              => 'SoftwareApplication',
            '@id'                => $url . '#software',
            'name'               => $name,
            'description'        => $desc,
            'url'                => $url,
            'applicationCategory'=> 'UtilitiesApplication',
            'operatingSystem'    => 'All',
            'browserRequirements'=> 'Requires JavaScript. Modern browser (Chrome, Firefox, Safari, Edge).',
            'offers'             => [
                '@type'         => 'Offer',
                'price'         => '0',
                'priceCurrency' => 'USD',
            ],
            'publisher'          => ['@id' => rtrim(SITE_URL, '/') . '/#organization'],
        ],
    ];

    if (!empty($faqs)) {
        $faq_entities = [];
        foreach ($faqs as $f) {
            if (empty($f['q']) || empty($f['a'])) continue;
            $faq_entities[] = [
                '@type' => 'Question',
                'name'  => $f['q'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
            ];
        }
        if ($faq_entities) {
            $nodes[] = ['@type' => 'FAQPage', 'mainEntity' => $faq_entities];
        }
    }

    if (!empty($how_to_steps)) {
        $steps = [];
        foreach ($how_to_steps as $i => $s) {
            if (empty($s['name'])) continue;
            $steps[] = [
                '@type'    => 'HowToStep',
                'position' => $i + 1,
                'name'     => $s['name'],
                'text'     => $s['text'] ?? '',
            ];
        }
        if ($steps) {
            $nodes[] = [
                '@type' => 'HowTo',
                'name'  => 'How to use ' . $name,
                'step'  => $steps,
            ];
        }
    }

    return $nodes;
}

/**
 * Category-page schema bundle — CollectionPage + ItemList of tools.
 *
 * @param string $cat_id       Category slug
 * @param array  $tools_list   List of tool arrays (with name/url) to enumerate
 */
function schema_category(string $cat_id, array $tools_list): array {
    $cats = function_exists('cat_all') ? cat_all() : [];
    $cat  = $cats[$cat_id] ?? null;
    $name = $cat['name'] ?? ucfirst($cat_id);
    $url  = absolute_url('/index.php#' . $cat_id);

    $items = [];
    foreach ($tools_list as $i => $t) {
        if (empty($t['name'])) continue;
        $items[] = [
            '@type'    => 'ListItem',
            'position' => $i + 1,
            'name'     => $t['name'],
            'url'      => !empty($t['url']) ? $t['url'] : ($t['slug'] ? absolute_url('/tools/' . ($t['file'] ?? $t['slug'] . '.php')) : ''),
        ];
    }

    return [
        schema_organization(),
        [
            '@type'       => 'CollectionPage',
            '@id'         => $url . '#webpage',
            'url'         => $url,
            'name'        => $name,
            'description' => $cat['description'] ?? '',
            'isPartOf'    => ['@id' => rtrim(SITE_URL, '/') . '/#website'],
        ],
        [
            '@type'           => 'ItemList',
            'name'            => $name,
            'itemListElement' => $items,
        ],
    ];
}

/**
 * Smart SEO defaults — computes canonical / description / OG image from
 * site config + current request when callers don't supply them.
 */
function seo_defaults($overrides = []) {
    $site_name = defined('SITE_NAME')        ? SITE_NAME        : '';
    $site_desc = defined('SITE_DESCRIPTION') ? SITE_DESCRIPTION : '';
    $site_url  = defined('SITE_URL')         ? rtrim(SITE_URL, '/') : '';

    // Default canonical = current request URL on the production domain,
    // with BASE_PATH (e.g. "/aqz-tools") stripped and query-string trimmed
    // — so dev hosts never leak into the canonical Google sees.
    $req_path = $_SERVER['REQUEST_URI'] ?? '/';
    if (defined('BASE_PATH') && BASE_PATH !== '' && stripos($req_path, BASE_PATH) === 0) {
        $req_path = substr($req_path, strlen(BASE_PATH));
        if ($req_path === '') $req_path = '/';
    }
    if (($q = strpos($req_path, '?')) !== false) $req_path = substr($req_path, 0, $q);
    $canonical_default = $site_url . $req_path;

    $og_default = defined('SITE_OG_DEFAULT') && SITE_OG_DEFAULT
        ? (strpos(SITE_OG_DEFAULT, 'http') === 0 ? SITE_OG_DEFAULT : absolute_url(SITE_OG_DEFAULT))
        : ($site_url ? $site_url . '/assets/img/og-default.jpg' : '');

    return array_merge([
        'title'         => $site_name,
        'description'   => $site_desc,
        'canonical'     => $canonical_default,
        'og_image'      => $og_default,
        'og_type'       => 'website',
        'robots'        => 'index, follow',
        'keywords'      => '',
        'jsonld'        => [],
        'breadcrumbs'   => [],
        'rel_prev'      => null,
        'rel_next'      => null,
        'author'        => defined('SITE_AUTHOR') ? SITE_AUTHOR : (defined('SITE_NAME') ? SITE_NAME . ' Team' : ''),
        'twitter'       => defined('SITE_TWITTER') ? SITE_TWITTER : '',
        'date_published'=> null,
        'date_modified' => null,
    ], $overrides);
}


/* ════════════════════════════════════════
   PAGINATION
   ════════════════════════════════════════ */

/**
 * Build a pagination model: numbered pages with ellipses for large counts.
 * Returns: ['current' => int, 'total' => int, 'items' => [...]]
 *   items: array of ['type' => 'num'|'dots'|'prev'|'next', 'page' => int|null, 'active' => bool, 'disabled' => bool]
 */
function pagination_build($current, $total) {
    $current = max(1, (int) $current);
    $total   = max(1, (int) $total);
    $items   = [];

    $items[] = ['type' => 'prev', 'page' => $current - 1, 'disabled' => $current <= 1];

    // Window: always show 1, current-1..current+1, total, with dots
    $window = [];
    $window[1] = true;
    for ($i = $current - 1; $i <= $current + 1; $i++) {
        if ($i > 1 && $i < $total) $window[$i] = true;
    }
    $window[$total] = true;
    ksort($window);
    $pages = array_keys($window);

    $prev_page = 0;
    foreach ($pages as $p) {
        if ($p - $prev_page > 1) {
            $items[] = ['type' => 'dots'];
        }
        $items[] = ['type' => 'num', 'page' => $p, 'active' => $p === $current];
        $prev_page = $p;
    }

    $items[] = ['type' => 'next', 'page' => $current + 1, 'disabled' => $current >= $total];

    return ['current' => $current, 'total' => $total, 'items' => $items];
}


/* ════════════════════════════════════════
   STATIC PARTIALS (DRY)
   ════════════════════════════════════════ */

/**
 * Render a currency <select> dropdown for any tool that needs one.
 * Pulls from the global $CURRENCIES array in data.php — add a new currency
 * there once and it appears in every tool's dropdown.
 */
function render_currency_select($id = 'currency', $name = 'currency', $selected = 'USD') {
    global $CURRENCIES;
    echo '<select id="' . e($id) . '" name="' . e($name) . '">';
    foreach ($CURRENCIES as $group => $items) {
        echo '<optgroup label="' . e($group) . '">';
        foreach ($items as $code => $info) {
            $sel = $code === $selected ? ' selected' : '';
            printf(
                '<option value="%s" data-symbol="%s"%s>%s — %s</option>',
                e($code), e($info['symbol']), $sel, e($code), e($info['name'])
            );
        }
        echo '</optgroup>';
    }
    echo '</select>';
}

/**
 * Magazine-style blog card with image header + red category overlay
 * + title + author/date/comments/views meta row.
 *
 * Falls back to a colored gradient block + emoji when no image is set.
 */
function render_blog_card($p, $variant_override = null) {
    $variant = $variant_override ?? ($p['thumb_variant'] ?? 1);
    $cat     = cat_get($p['category']);
    $img     = post_image($p);
    $views   = (int) ($p['views'] ?? 0);
    $comm    = post_comments($p);
    ?>
    <article class="bp-card">
      <a href="<?= e(post_url($p['slug'])) ?>" class="bp-card-link" aria-label="<?= e($p['title']) ?>">
        <div class="bp-card-thumb bp-thumb-<?= (int) $variant ?>">
          <?php if ($img): ?>
            <img src="<?= e($img) ?>" alt="<?= e($p['title']) ?>" loading="lazy" />
          <?php else: ?>
            <div class="bp-thumb-fallback">
              <span class="bp-thumb-emoji" aria-hidden="true"><?= e($p['emoji'] ?? '📰') ?></span>
            </div>
          <?php endif; ?>
          <span class="bp-cat-tag"><?= e($cat['short'] ?? $cat['name'] ?? 'Article') ?></span>
        </div>
        <div class="bp-card-body">
          <h3 class="bp-card-title"><?= e($p['title']) ?></h3>
          <p class="bp-card-excerpt"><?= e($p['excerpt']) ?></p>
          <div class="bp-card-meta">
            <span class="bp-meta-author"><?= e($p['author'] ?? 'AQZ Team') ?></span>
            <span class="bp-meta-sep" aria-hidden="true">·</span>
            <time class="bp-meta-date" datetime="<?= e(fmt_date_iso($p['date'])) ?>"><?= e(fmt_date($p['date'])) ?></time>
            <span class="bp-meta-icon" title="Comments">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="13" height="13"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
              <?= $comm ?>
            </span>
            <span class="bp-meta-icon" title="Views">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="14" height="14"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
              <?= e(fmt_views($views)) ?>
            </span>
          </div>
        </div>
      </a>
    </article>
    <?php
}
