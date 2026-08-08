<?php
/**
 * Admin → System Tools → SEO Tools
 *
 * One-stop page for all SEO infrastructure controls:
 *   • Sitemap regen + view
 *   • .htaccess routes regen (canonical URLs + 301 redirects)
 *   • Category URL slug map editor (admin-editable mapping that drives
 *     /<category-slug>/<tool-slug>/ canonical URLs)
 *   • Robots.txt view
 *   • Live SEO health check (canonical, meta, JSON-LD on every URL)
 */

require_once __DIR__ . '/includes/auth.php';
admin_require_login(); // enforce login before any output/mutation (security)

$admin_page  = 'seo-tools';
$admin_title = 'SEO Tools';
$admin_crumbs = [
    ['name' => 'Home',      'url' => url('/admin/')],
    ['name' => 'SEO Tools', 'url' => null],
];

/* ────── Live SEO health check helper ────── */

/**
 * Catalog of every check the health-checker runs. Drives both the "what
 * we check" legend AND the per-issue tooltip. Severity:
 *   error → page won't rank well / is broken (must fix)
 *   warn  → suboptimal per CLAUDE.md guide (should fix)
 *   info  → nice-to-have (consider fixing)
 */
function seo_health_checklist(): array {
    return [
        ['id' => 'http',        'severity' => 'error', 'name' => 'HTTP 200 response',     'detail' => 'Page must return 200 OK. 3xx, 4xx, 5xx and timeouts all fail.'],
        ['id' => 'title',       'severity' => 'error', 'name' => '<title> present',       'detail' => 'Every page must have a non-empty <title>. Missing = no search result.'],
        ['id' => 'title-len',   'severity' => 'warn',  'name' => 'Title length 30–70',    'detail' => 'CLAUDE.md PART 4: 50–60 chars ideal. Outside 30–70 flagged. Google truncates beyond ~60.'],
        ['id' => 'desc',        'severity' => 'error', 'name' => 'Meta description present', 'detail' => 'Required. Empty/missing means Google generates its own snippet from random page text.'],
        ['id' => 'desc-len',    'severity' => 'warn',  'name' => 'Description length 70–170', 'detail' => 'CLAUDE.md PART 4: 150–160 chars ideal. Outside 70–170 flagged. Google truncates beyond ~160.'],
        ['id' => 'canonical',   'severity' => 'error', 'name' => 'Canonical tag present',  'detail' => '<link rel="canonical"> required on every page to prevent duplicate content penalties.'],
        ['id' => 'canon-dev',   'severity' => 'error', 'name' => 'Canonical not leaking dev path', 'detail' => 'Canonical must NOT contain "/aqz-tools/" — that\'s the local subfolder. Production must be clean.'],
        ['id' => 'og-image',    'severity' => 'error', 'name' => 'og:image present',      'detail' => 'Required for Facebook/LinkedIn/WhatsApp share previews. CLAUDE.md PART 5.'],
        ['id' => 'og-title',    'severity' => 'warn',  'name' => 'og:title present',      'detail' => 'Should match meta title. Used in social shares.'],
        ['id' => 'og-desc',     'severity' => 'warn',  'name' => 'og:description present','detail' => 'Should match meta description. Used in social shares.'],
        ['id' => 'og-url',      'severity' => 'warn',  'name' => 'og:url present',        'detail' => 'Should match canonical URL.'],
        ['id' => 'twitter',     'severity' => 'warn',  'name' => 'twitter:card present',  'detail' => 'Without this, X/Twitter renders a tiny text-only preview.'],
        ['id' => 'jsonld',      'severity' => 'error', 'name' => 'JSON-LD schema present','detail' => 'Required per CLAUDE.md PART 6. Drives rich snippets, AI Overviews citations, Knowledge Graph.'],
        ['id' => 'jsonld-valid','severity' => 'error', 'name' => 'JSON-LD parses cleanly','detail' => 'Schema blocks must be valid JSON. Broken JSON-LD is silently ignored by Google.'],
        ['id' => 'h1',          'severity' => 'error', 'name' => 'Exactly one H1',        'detail' => 'CLAUDE.md PART 7: every page must have one H1. Zero or multiple = broken heading hierarchy.'],
        ['id' => 'viewport',    'severity' => 'warn',  'name' => 'Viewport meta tag',     'detail' => 'Required for mobile-friendly ranking. Without it Google flags the page as not mobile-friendly.'],
        ['id' => 'robots',      'severity' => 'error', 'name' => 'Not blocked by robots meta', 'detail' => 'If page has <meta name="robots" content="noindex">, it won\'t appear in Google. Only intentional for /search, /admin.'],
        ['id' => 'speed',       'severity' => 'warn',  'name' => 'Response time < 2.5s',  'detail' => 'CLAUDE.md PART 9: LCP target. Slow server response → bad Core Web Vitals.'],
    ];
}

/**
 * Crawl one URL and return structured diagnostics.
 *
 * Uses curl (preferred — gives status code + timing) with file_get_contents fallback.
 * Returns ['label','url','type','http_code','time_ms','size_kb','title','title_len',
 *          'desc','desc_len','canonical','h1_count','issues' => [...]].
 */
function _seo_check_one_url(array $u): array {
    $url = $u['url'];
    $http_code = 0;
    $time_ms = 0;
    $size = 0;
    $body = false;

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,  // catch 3xx as issue (we want canonical 200s in sitemap)
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_USERAGENT      => 'AQZTools-SEOHealthCheck/2.0',
            CURLOPT_NOBODY         => false,
        ]);
        $body = curl_exec($ch);
        $info = curl_getinfo($ch);
        curl_close($ch);
        $http_code = (int) ($info['http_code'] ?? 0);
        $time_ms   = (int) round((float) ($info['total_time'] ?? 0) * 1000);
        $size      = $body !== false ? strlen($body) : 0;
    } else {
        $t0 = microtime(true);
        $body = @file_get_contents($url);
        $time_ms = (int) round((microtime(true) - $t0) * 1000);
        $size = $body !== false ? strlen($body) : 0;
        if (isset($http_response_header) && is_array($http_response_header)) {
            foreach ($http_response_header as $h) {
                if (preg_match('#^HTTP/[\d.]+\s+(\d+)#', $h, $m)) { $http_code = (int) $m[1]; break; }
            }
        }
        if ($body !== false && $http_code === 0) $http_code = 200;
    }

    $issues    = [];
    $title     = '';
    $desc      = '';
    $canonical = '';
    $title_len = 0;
    $desc_len  = 0;
    $h1_count  = 0;

    if ($http_code === 0) {
        $issues[] = ['severity' => 'error', 'code' => 'http', 'msg' => 'Failed to load (network error or timeout after 10s)'];
    } elseif ($http_code >= 300 && $http_code < 400) {
        if (($u['type'] ?? '') === 'category') {
            $issues[] = ['severity' => 'warn',  'code' => 'http', 'msg' => "HTTP {$http_code} — category page redirects (per CLAUDE.md PART 6B should be a real CollectionPage with ItemList schema)"];
        } else {
            $issues[] = ['severity' => 'error', 'code' => 'http', 'msg' => "HTTP {$http_code} — page redirects (sitemap should only contain canonical 200 URLs)"];
        }
    } elseif ($http_code !== 200) {
        $issues[] = ['severity' => 'error', 'code' => 'http', 'msg' => "HTTP {$http_code} (expected 200)"];
    } elseif ($body === false || $body === '') {
        $issues[] = ['severity' => 'error', 'code' => 'http', 'msg' => 'Empty response body'];
    } else {
        // ── <title> ──
        if (preg_match('#<title[^>]*>([^<]*)</title>#i', $body, $m)) {
            $title = trim(html_entity_decode($m[1]));
            $title_len = mb_strlen($title);
            if ($title_len === 0) {
                $issues[] = ['severity' => 'error', 'code' => 'title', 'msg' => 'Empty <title> tag'];
            } elseif ($title_len < 30) {
                $issues[] = ['severity' => 'warn', 'code' => 'title-len', 'msg' => "Title too short ({$title_len} chars · target 50–60)"];
            } elseif ($title_len > 70) {
                $issues[] = ['severity' => 'warn', 'code' => 'title-len', 'msg' => "Title too long ({$title_len} chars · target 50–60 · Google truncates beyond ~60)"];
            }
        } else {
            $issues[] = ['severity' => 'error', 'code' => 'title', 'msg' => 'Missing <title> tag'];
        }

        // ── meta description ──
        if (preg_match('#<meta\s+name=["\']description["\']\s+content=["\']([^"\']*)["\']#i', $body, $m)) {
            $desc = trim(html_entity_decode($m[1]));
            $desc_len = mb_strlen($desc);
            if ($desc_len === 0) {
                $issues[] = ['severity' => 'error', 'code' => 'desc', 'msg' => 'Empty meta description'];
            } elseif ($desc_len < 70) {
                $issues[] = ['severity' => 'warn', 'code' => 'desc-len', 'msg' => "Meta description too thin ({$desc_len} chars · target 150–160)"];
            } elseif ($desc_len > 170) {
                $issues[] = ['severity' => 'warn', 'code' => 'desc-len', 'msg' => "Meta description too long ({$desc_len} chars · Google truncates beyond ~160)"];
            }
        } else {
            $issues[] = ['severity' => 'error', 'code' => 'desc', 'msg' => 'Missing meta description'];
        }

        // ── canonical ──
        if (preg_match('#<link\s+rel=["\']canonical["\']\s+href=["\']([^"\']+)["\']#i', $body, $m)) {
            $canonical = $m[1];
            if (stripos($canonical, '/aqz-tools/') !== false) {
                $issues[] = ['severity' => 'error', 'code' => 'canon-dev', 'msg' => "Canonical leaks dev path: {$canonical}"];
            }
        } else {
            $issues[] = ['severity' => 'error', 'code' => 'canonical', 'msg' => 'Missing canonical tag'];
        }

        // ── Open Graph ──
        if (!preg_match('#<meta\s+property=["\']og:image["\']#i', $body))       $issues[] = ['severity' => 'error', 'code' => 'og-image', 'msg' => 'Missing og:image (Facebook/LinkedIn/WhatsApp previews will be broken)'];
        if (!preg_match('#<meta\s+property=["\']og:title["\']#i', $body))       $issues[] = ['severity' => 'warn',  'code' => 'og-title', 'msg' => 'Missing og:title'];
        if (!preg_match('#<meta\s+property=["\']og:description["\']#i', $body)) $issues[] = ['severity' => 'warn',  'code' => 'og-desc',  'msg' => 'Missing og:description'];
        if (!preg_match('#<meta\s+property=["\']og:url["\']#i', $body))         $issues[] = ['severity' => 'warn',  'code' => 'og-url',   'msg' => 'Missing og:url'];

        // ── Twitter Card ──
        if (!preg_match('#<meta\s+name=["\']twitter:card["\']#i', $body))       $issues[] = ['severity' => 'warn',  'code' => 'twitter',  'msg' => 'Missing twitter:card (X/Twitter shows plain text-only preview)'];

        // ── JSON-LD ──
        if (preg_match_all('#<script[^>]*type=["\']application/ld\+json["\'][^>]*>(.*?)</script>#is', $body, $jm)) {
            foreach ($jm[1] as $i => $j) {
                $parsed = json_decode(trim($j), true);
                if ($parsed === null && json_last_error() !== JSON_ERROR_NONE) {
                    $issues[] = ['severity' => 'error', 'code' => 'jsonld-valid', 'msg' => 'JSON-LD block #' . ($i + 1) . ' has parse error: ' . json_last_error_msg()];
                }
            }
        } else {
            $issues[] = ['severity' => 'error', 'code' => 'jsonld', 'msg' => 'No JSON-LD schema (required per CLAUDE.md PART 6)'];
        }

        // ── H1 ──
        if (preg_match_all('#<h1\b[^>]*>(.*?)</h1>#is', $body, $hm)) {
            $h1_count = count($hm[0]);
            if ($h1_count > 1) {
                $issues[] = ['severity' => 'warn', 'code' => 'h1', 'msg' => "Multiple H1 tags ({$h1_count}) — should be exactly one per page"];
            }
        } else {
            $issues[] = ['severity' => 'error', 'code' => 'h1', 'msg' => 'No H1 heading found'];
        }

        // ── viewport ──
        if (!preg_match('#<meta\s+name=["\']viewport["\']#i', $body)) {
            $issues[] = ['severity' => 'warn', 'code' => 'viewport', 'msg' => 'Missing viewport meta — mobile-friendly required for ranking'];
        }

        // ── robots meta ──
        if (preg_match('#<meta\s+name=["\']robots["\']\s+content=["\']([^"\']+)["\']#i', $body, $m)) {
            if (stripos($m[1], 'noindex') !== false) {
                $issues[] = ['severity' => 'error', 'code' => 'robots', 'msg' => "Page is marked noindex — Google won't index it (robots: {$m[1]})"];
            }
        }

        // ── response time ──
        if ($time_ms > 2500) {
            $issues[] = ['severity' => 'warn', 'code' => 'speed', 'msg' => "Slow response ({$time_ms}ms · target < 2500ms for LCP)"];
        } elseif ($time_ms > 1500) {
            $issues[] = ['severity' => 'info', 'code' => 'speed', 'msg' => "Moderate response ({$time_ms}ms · fast pages rank better)"];
        }
    }

    return [
        'label'     => $u['label'],
        'url'       => $url,
        'type'      => $u['type'] ?? 'tool',
        'http_code' => $http_code,
        'time_ms'   => $time_ms,
        'size_kb'   => round($size / 1024, 1),
        'title'     => $title,
        'title_len' => $title_len,
        'desc'      => $desc,
        'desc_len'  => $desc_len,
        'canonical' => $canonical,
        'h1_count'  => $h1_count,
        'issues'    => $issues,
    ];
}

/**
 * Crawl every indexable URL (home + categories + tools + static pages) and
 * return a structured report with severity-graded issues.
 */
function seo_health_check(): array {
    @set_time_limit(120);

    $local_base = 'http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost')
                . ((defined('BASE_PATH') && BASE_PATH !== '') ? BASE_PATH : '');

    $urls = [['url' => $local_base . '/', 'label' => 'Homepage', 'type' => 'home']];

    // Category landing pages — included so we surface that they currently 302
    // to the homepage anchor (per CLAUDE.md PART 6B they should be real
    // CollectionPage views with ItemList schema).
    $cats_seen = [];
    foreach (tools_load() as $t) {
        if (($t['status'] ?? 'active') !== 'active') continue;
        $c = $t['category'] ?? '';
        if ($c && !isset($cats_seen[$c])) {
            $cats_seen[$c] = true;
            $urls[] = [
                'url'   => $local_base . '/' . tool_category_url_slug($c) . '/',
                'label' => ucwords(str_replace('-', ' ', $c)) . ' (category)',
                'type'  => 'category',
            ];
        }
    }

    // Tool pages
    foreach (tools_load() as $t) {
        if (($t['status'] ?? 'active') !== 'active') continue;
        $urls[] = [
            'url'   => $local_base . '/' . tool_category_url_slug($t['category']) . '/' . $t['slug'] . '/',
            'label' => $t['name'],
            'type'  => 'tool',
        ];
    }

    // Static pages — only include those that actually exist on disk
    foreach (['about', 'contact', 'privacy', 'terms', 'disclaimer'] as $slug) {
        if (is_file(__DIR__ . '/../pages/' . $slug . '.php')) {
            $urls[] = [
                'url'   => $local_base . '/' . $slug,
                'label' => ucfirst($slug),
                'type'  => 'static',
            ];
        }
    }

    $results = [];
    $totals = ['pass' => 0, 'warn' => 0, 'fail' => 0, 'errors' => 0, 'warnings' => 0, 'infos' => 0];

    foreach ($urls as $u) {
        $row = _seo_check_one_url($u);
        $worst = 'ok';
        foreach ($row['issues'] as $i) {
            if ($i['severity'] === 'error')      { $totals['errors']++;   $worst = 'error'; }
            elseif ($i['severity'] === 'warn')   { $totals['warnings']++; if ($worst !== 'error') $worst = 'warn'; }
            elseif ($i['severity'] === 'info')   { $totals['infos']++; }
        }
        $row['worst'] = $worst;
        if ($worst === 'error')      $totals['fail']++;
        elseif ($worst === 'warn')   $totals['warn']++;
        else                          $totals['pass']++;
        $results[] = $row;
    }

    return [
        'totals'  => $totals,
        'tested'  => count($results),
        'results' => $results,
        'ran_at'  => date('Y-m-d H:i:s'),
    ];
}

/* ────── POST actions (POST→redirect→GET pattern) ────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['_csrf'] ?? '')) {
        $_SESSION['aqz_flash'] = ['type' => 'error', 'message' => 'Session expired. Please try again.'];
    } else {
        $action = (string) ($_POST['action'] ?? '');

        if ($action === 'run_health_check') {
            $r = seo_health_check();
            $_SESSION['aqz_seo_health'] = $r;
            $t = $r['totals'];
            if ($t['fail'] === 0 && $t['warn'] === 0) {
                $_SESSION['aqz_flash'] = ['type' => 'success', 'message' => "✓ SEO health: {$t['pass']}/{$r['tested']} pages pass every check. Perfect score."];
            } elseif ($t['fail'] === 0) {
                $_SESSION['aqz_flash'] = ['type' => 'success', 'message' => "✓ SEO health: {$t['pass']}/{$r['tested']} pass · {$t['warn']} have warnings (suboptimal but not broken)."];
            } else {
                $_SESSION['aqz_flash'] = ['type' => 'error', 'message' => "⚠ SEO health: {$t['fail']} page(s) have errors · {$t['warn']} warnings · {$t['pass']} clean. See breakdown below."];
            }
            header('Location: ' . url('/admin/seo-tools.php') . '#health');
            exit;
        }
        elseif ($action === 'regen_htaccess') {
            $ok = htaccess_update_routes();
            $_SESSION['aqz_flash'] = $ok
                ? ['type' => 'success', 'message' => '.htaccess routes regenerated — canonical URLs + 301 redirects are in sync.']
                : ['type' => 'error',   'message' => 'Failed to regenerate .htaccess. Check file permissions.'];
        }
        elseif ($action === 'save_analytics') {
            // Google Analytics 4 ID — strip any pasted "<script>..." mess,
            // keep only the GA4 / UA token if present.
            $ga_id = trim((string) ($_POST['ga_id'] ?? ''));
            if (preg_match('/(G-[A-Z0-9]{6,}|UA-\d{4,}-\d+)/i', $ga_id, $m)) {
                $ga_id = strtoupper($m[1]);
            }
            set_setting('analytics.ga_id', $ga_id);

            // Google Search Console verification token (just the value from
            // the google-site-verification meta tag; we render the meta tag).
            set_setting('analytics.gsc_verification', trim((string) ($_POST['gsc_verification'] ?? '')));

            // Local pageview tracker (independent of Google)
            set_setting('analytics.track_visits', !empty($_POST['track_visits']));

            $_SESSION['aqz_flash'] = [
                'type'    => 'success',
                'message' => 'Google Analytics + Search Console settings saved.'
                           . ($ga_id !== '' ? ' GA tag will inject as ' . $ga_id . '.' : ' GA disabled (no Measurement ID set).'),
            ];
            header('Location: ' . url('/admin/seo-tools.php') . '#analytics');
            exit;
        }
        elseif ($action === 'delete_category_map_entry') {
            // Remove a single explicit URL slug override. Tool URL falls back
            // to the auto-derived "<slug>-tools" pattern.
            $cat = trim((string) ($_POST['cat'] ?? ''));
            $current = (array) (setting('category.url_map') ?? []);
            if ($cat !== '' && isset($current[$cat])) {
                unset($current[$cat]);
                set_setting('category.url_map', $current);
                htaccess_update_routes();
                $_SESSION['aqz_flash'] = ['type' => 'success', 'message' => "Removed URL override for category '{$cat}'. Now auto-derives to /{$cat}-tools/."];
            } else {
                $_SESSION['aqz_flash'] = ['type' => 'info', 'message' => "Category '{$cat}' had no explicit override (already auto-derived)."];
            }
            header('Location: ' . url('/admin/seo-tools.php') . '#categories');
            exit;
        }
        elseif ($action === 'reset_category_map') {
            // Wipe ALL explicit URL overrides — every category falls back
            // to "<slug>-tools" auto-derive.
            set_setting('category.url_map', []);
            htaccess_update_routes();
            $_SESSION['aqz_flash'] = ['type' => 'success', 'message' => 'Category URL map cleared — every category now auto-derives to /<slug>-tools/.'];
            header('Location: ' . url('/admin/seo-tools.php') . '#categories');
            exit;
        }
        elseif ($action === 'save_category_map') {
            $raw = (array) ($_POST['cat_url'] ?? []);
            $map = [];
            foreach ($raw as $db_slug => $url_slug) {
                $db_slug  = trim((string) $db_slug);
                $url_slug = preg_replace('/[^a-z0-9\-]/', '', strtolower(trim((string) $url_slug)));
                if ($db_slug === '' || $url_slug === '') continue;
                $map[$db_slug] = $url_slug;
            }
            set_setting('category.url_map', $map);
            htaccess_update_routes();  // mapping change → .htaccess auto-regen
            $_SESSION['aqz_flash'] = [
                'type'    => 'success',
                'message' => 'Category URL map saved (' . count($map) . ' mapping' . (count($map) === 1 ? '' : 's') . ') + .htaccess regenerated.',
            ];
        }
        else {
            $_SESSION['aqz_flash'] = ['type' => 'error', 'message' => 'Unknown action.'];
        }
    }
    // Redirect so refresh doesn't re-POST (browser warning) and so the
    // header-rendered flash actually shows up.
    header('Location: ' . url('/admin/seo-tools.php'));
    exit;
}

/* ────── Compute current state ────── */
// Browser-side URLs (use url() so they include BASE_PATH in dev) for the
// "Open" buttons. absolute_url() generates the production aqztools.com URL
// which is not reachable on localhost, so the buttons would fail to open
// in dev. The production canonical URLs are listed alongside for reference.
$sitemap_url = url('/sitemap.xml');
$robots_url  = url('/robots.txt');
$ads_url     = url('/ads.txt');
$sitemap_url_prod = absolute_url('/sitemap.xml');
$robots_url_prod  = absolute_url('/robots.txt');
$ads_url_prod     = absolute_url('/ads.txt');

// Tool count by category for the URL map UI
$tool_counts = [];
foreach (tools_load() as $t) {
    if (($t['status'] ?? 'active') !== 'active') continue;
    $c = $t['category'] ?? '';
    if ($c) $tool_counts[$c] = ($tool_counts[$c] ?? 0) + 1;
}

// Stored explicit overrides (admin-edited)
$explicit_map = (array) (setting('category.url_map') ?? []);

// Full display map = explicit + auto-derived for any category that has tools
// but no explicit override yet. The `is_explicit` flag drives the Delete button:
// only explicit overrides can be deleted (auto-derived rows have nothing to delete).
$current_map = $explicit_map;
foreach (array_keys($tool_counts) as $cat) {
    if (!isset($current_map[$cat])) $current_map[$cat] = $cat . '-tools';
}

// Sitemap quick stats — fetch local sitemap.xml using the actual request host
// so we match how the browser sees it (avoids BASE_PATH casing issues).
$_sm_host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_sm_url  = 'http://' . $_sm_host . url('/sitemap.xml');
$sitemap_body  = @file_get_contents($_sm_url);
$sitemap_count = $sitemap_body !== false ? substr_count($sitemap_body, '<url>') : 0;

// Last-regen mtime for .htaccess
$htaccess_mtime = @filemtime(__DIR__ . '/../.htaccess');

include __DIR__ . '/includes/admin-header.php';
?>

<!-- Quick stat tiles -->
<?php /* Flash is rendered by admin-header.php from $_SESSION['aqz_flash'] */ ?>
<div class="ad-stats-grid">
    <div class="ad-stat-card stat-1">
        <div class="ad-stat-head"><span class="ad-stat-emoji">🗺</span><span class="ad-stat-trend">live</span></div>
        <div class="ad-stat-num"><?= (int) $sitemap_count ?></div>
        <div class="ad-stat-label">URLs in sitemap</div>
        <a class="ad-stat-link" href="<?= htmlspecialchars($sitemap_url) ?>" target="_blank">View XML →</a>
    </div>
    <div class="ad-stat-card stat-2">
        <div class="ad-stat-head"><span class="ad-stat-emoji">🛠</span><span class="ad-stat-trend">tools</span></div>
        <div class="ad-stat-num"><?= array_sum($tool_counts) ?></div>
        <div class="ad-stat-label">Indexable tools</div>
        <a class="ad-stat-link" href="<?= htmlspecialchars(url('/admin/tools.php')) ?>">Manage →</a>
    </div>
    <div class="ad-stat-card stat-3">
        <div class="ad-stat-head"><span class="ad-stat-emoji">🗂</span><span class="ad-stat-trend">cats</span></div>
        <div class="ad-stat-num"><?= count($current_map) ?></div>
        <div class="ad-stat-label">Tool categories</div>
        <span class="ad-stat-link muted">URL slug map below</span>
    </div>
    <div class="ad-stat-card stat-4">
        <div class="ad-stat-head"><span class="ad-stat-emoji">⚙</span><span class="ad-stat-trend">cached</span></div>
        <div class="ad-stat-num" style="font-size: 22px;"><?= $htaccess_mtime ? date('M j, H:i', $htaccess_mtime) : '—' ?></div>
        <div class="ad-stat-label">.htaccess last regen</div>
        <span class="ad-stat-link muted">Auto-regens on tool save</span>
    </div>
</div>

<!-- ════ ACTIONS PANEL ════ -->
<div class="ad-panel" style="margin-top: 24px;">
    <header class="ad-panel-head">
        <h2>One-click maintenance</h2>
        <p>Force-regen the routing &amp; sitemap files. Normally these auto-update when you save a tool / category.</p>
    </header>
    <div class="ad-form" style="padding: 22px 28px; grid-template-columns: 1fr;">
        <form method="post" action="" style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
            <?php csrf_field(); ?>
            <input type="hidden" name="action" value="regen_htaccess">
            <button type="submit" class="ad-btn primary">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="14" height="14"><polyline points="23 4 23 10 17 10"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg>
                Regenerate .htaccess routes
            </button>
        </form>

        <p class="ad-form-help" style="margin: 14px 0 8px;">
            <strong>Live preview links</strong> — open in a new tab to inspect what's actually being served right now:
        </p>
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <a class="ad-btn" href="<?= htmlspecialchars($sitemap_url) ?>" target="_blank" rel="noopener">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" width="14" height="14"><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/></svg>
                sitemap.xml
            </a>
            <a class="ad-btn" href="<?= htmlspecialchars($robots_url) ?>" target="_blank" rel="noopener">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" width="14" height="14"><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/></svg>
                robots.txt
            </a>
            <a class="ad-btn" href="<?= htmlspecialchars($ads_url) ?>" target="_blank" rel="noopener">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" width="14" height="14"><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/></svg>
                ads.txt
            </a>
            <a class="ad-btn" href="<?= htmlspecialchars(url('/.htaccess')) ?>" target="_blank" rel="noopener" title=".htaccess access is blocked by the server (security) — link is for reference only.">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" width="14" height="14"><path d="M18 8a6 6 0 0 0-12 0v3H4v9h16v-9h-2V8z"/></svg>
                .htaccess (admin-only)
            </a>
        </div>

        <details style="margin-top: 14px;">
            <summary style="cursor: pointer; font-weight: 600; color: var(--ad-text-3); padding: 6px 0;">📄 Show inline sitemap.xml preview (<?= (int) $sitemap_count ?> URLs)</summary>
            <pre style="background: var(--ad-bg-soft); padding: 14px 18px; border-radius: 8px; max-height: 360px; overflow: auto; font-size: 11.5px; line-height: 1.55; margin: 10px 0 0;"><?= htmlspecialchars((string) $sitemap_body) ?></pre>
        </details>

        <p class="ad-form-help" style="margin-top: 12px;">
            ✓ Sitemap is generated dynamically per request — always fresh, no regen needed.<br>
            ✓ <code>.htaccess</code> auto-regens whenever you save or delete a tool.<br>
            ✓ Production canonical: <code><?= htmlspecialchars($sitemap_url_prod) ?></code> (submit this URL to Google Search Console after deploy)
        </p>
    </div>
</div>

<!-- ════ CATEGORY URL MAP EDITOR ════ -->
<div class="ad-panel" id="categories" style="margin-top: 24px;">
    <header class="ad-panel-head">
        <h2>Category URL slug map</h2>
        <p>
            Maps each <strong>DB category slug</strong> to its <strong>public URL slug</strong>. The canonical URL becomes
            <code>/&lt;url-slug&gt;/&lt;tool-slug&gt;/</code>. Saving regenerates <code>.htaccess</code> automatically.
            Rows marked <em>auto</em> have no explicit override — they use the <code>&lt;slug&gt;-tools</code> fallback.
        </p>
    </header>
    <div class="ad-form" style="padding: 22px 28px;">
        <form method="post" action="" id="catMapForm">
            <?php csrf_field(); ?>
            <input type="hidden" name="action" value="save_category_map">

            <div class="ad-table-wrap">
                <table class="ad-table">
                    <thead>
                        <tr>
                            <th style="width: 22%;">DB slug</th>
                            <th style="width: 30%;">URL slug</th>
                            <th>Live canonical pattern</th>
                            <th style="text-align: center; width: 70px;">Tools</th>
                            <th style="text-align: center; width: 90px;">Source</th>
                            <th style="text-align: right; width: 90px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($current_map as $db_slug => $url_slug):
                            $is_explicit = isset($explicit_map[$db_slug]);
                        ?>
                        <tr>
                            <td><code><?= htmlspecialchars($db_slug) ?></code></td>
                            <td>
                                <input class="ad-form-input" type="text" name="cat_url[<?= htmlspecialchars($db_slug) ?>]"
                                       value="<?= htmlspecialchars($url_slug) ?>"
                                       pattern="[a-z0-9\-]+" required>
                            </td>
                            <td><code><?= htmlspecialchars(rtrim(SITE_URL, '/')) ?>/<span class="ad-cat-url-preview"><?= htmlspecialchars($url_slug) ?></span>/&lt;tool-slug&gt;/</code></td>
                            <td style="text-align: center;"><strong><?= (int) ($tool_counts[$db_slug] ?? 0) ?></strong></td>
                            <td style="text-align: center;">
                                <?php if ($is_explicit): ?>
                                    <span style="background: rgba(99,102,241,0.10); color: var(--ad-primary, #6366f1); padding: 3px 9px; border-radius: 100px; font-size: 11px; font-weight: 700;">explicit</span>
                                <?php else: ?>
                                    <span style="background: var(--ad-bg-soft, #f3f4f6); color: var(--ad-text-4, #6b7280); padding: 3px 9px; border-radius: 100px; font-size: 11px; font-weight: 700;">auto</span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align: right;">
                                <?php if ($is_explicit): ?>
                                <button type="button" class="ad-btn"
                                        style="padding: 5px 11px; color: #b91c1c; border-color: rgba(185, 28, 28, 0.25);"
                                        onclick="if(confirm('Remove the explicit URL override for &quot;<?= htmlspecialchars($db_slug, ENT_QUOTES) ?>&quot;? It will fall back to /<?= htmlspecialchars($db_slug) ?>-tools/.')) { document.getElementById('del_cat_<?= htmlspecialchars($db_slug) ?>').submit(); }">
                                    Delete
                                </button>
                                <?php else: ?>
                                <small style="color: var(--ad-text-4); font-size: 11px;">— nothing to delete —</small>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="ad-form-actions" style="padding-top: 18px; display: flex; gap: 10px; flex-wrap: wrap;">
                <button type="submit" class="ad-btn primary">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="14" height="14"><polyline points="20 6 9 17 4 12"/></svg>
                    Save map &amp; regenerate routes
                </button>
                <?php if (!empty($explicit_map)): ?>
                <button type="button" class="ad-btn"
                        style="color: #b91c1c; border-color: rgba(185, 28, 28, 0.25);"
                        onclick="if(confirm('Reset all <?= count($explicit_map) ?> explicit override(s)? Every category will fall back to its auto-derived /&lt;slug&gt;-tools/ URL.')) { document.getElementById('resetMapForm').submit(); }">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="14" height="14"><path d="M3 6h18"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg>
                    Reset all to auto-derive
                </button>
                <?php endif; ?>
            </div>
        </form>

        <!-- Hidden delete-row forms (one per explicit row) -->
        <?php foreach (array_keys($explicit_map) as $del_slug): ?>
        <form id="del_cat_<?= htmlspecialchars($del_slug) ?>" method="post" action="" style="display:none;">
            <?php csrf_field(); ?>
            <input type="hidden" name="action" value="delete_category_map_entry">
            <input type="hidden" name="cat" value="<?= htmlspecialchars($del_slug) ?>">
        </form>
        <?php endforeach; ?>

        <!-- Hidden reset-all form -->
        <?php if (!empty($explicit_map)): ?>
        <form id="resetMapForm" method="post" action="" style="display:none;">
            <?php csrf_field(); ?>
            <input type="hidden" name="action" value="reset_category_map">
        </form>
        <?php endif; ?>

        <p class="ad-form-help" style="margin-top: 14px;">
            ⚠ Changing a URL slug for a category that already has indexed pages requires manual 301 setup for the old URL — Google has the old slug cached.
            New categories you add (without an entry above) automatically use <code>&lt;db-slug&gt;-tools</code>.
        </p>
    </div>
</div>

<!-- ════ LIVE SEO HEALTH CHECK ════ -->
<?php
$health = $_SESSION['aqz_seo_health'] ?? null;
unset($_SESSION['aqz_seo_health']);
$checklist = seo_health_checklist();
?>
<style>
/* Severity colors — kept inline so this panel is self-contained */
.seo-sev-error    { background: rgba(239,68,68,0.10);  color: #b91c1c; border: 1px solid rgba(239,68,68,0.22); }
.seo-sev-warn     { background: rgba(245,158,11,0.10); color: #b45309; border: 1px solid rgba(245,158,11,0.25); }
.seo-sev-info     { background: rgba(59,130,246,0.10); color: #1d4ed8; border: 1px solid rgba(59,130,246,0.22); }
.seo-sev-ok       { background: rgba(16,185,129,0.10); color: #047857; border: 1px solid rgba(16,185,129,0.22); }
.seo-chip         { display: inline-flex; align-items: center; gap: 6px; padding: 5px 12px; border-radius: 100px; font-size: 12px; font-weight: 700; line-height: 1.4; }
.seo-tally-chip   { padding: 8px 18px; font-size: 14px; }
.seo-issue-chip   { display: inline-block; padding: 3px 9px; border-radius: 6px; font-size: 11.5px; font-weight: 600; margin: 2px 4px 2px 0; }
.seo-tabs         { display: flex; gap: 4px; border-bottom: 1.5px solid var(--ad-border, #e5e7eb); margin: 14px 0 0; flex-wrap: wrap; }
.seo-tabs button  { background: transparent; border: 0; padding: 9px 14px; font-size: 13px; font-weight: 600; color: var(--ad-text-4, #6b7280); cursor: pointer; border-bottom: 2px solid transparent; margin-bottom: -1.5px; transition: all 0.15s; }
.seo-tabs button:hover  { color: var(--ad-text-2, #1f2937); }
.seo-tabs button.active { color: var(--ad-primary, #6366f1); border-bottom-color: var(--ad-primary, #6366f1); }
.seo-type-badge   { font-size: 10.5px; padding: 2px 7px; border-radius: 100px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.3px; }
.seo-type-home    { background: rgba(99,102,241,0.12); color: #4f46e5; }
.seo-type-category{ background: rgba(245,158,11,0.12); color: #b45309; }
.seo-type-tool    { background: rgba(16,185,129,0.12); color: #047857; }
.seo-type-static  { background: rgba(107,114,128,0.12); color: #4b5563; }
.seo-row-error td { background: rgba(239,68,68,0.025); }
.seo-row-warn td  { background: rgba(245,158,11,0.025); }
.seo-metric       { font-variant-numeric: tabular-nums; font-size: 12px; color: var(--ad-text-3, #4b5563); }
.seo-metric.warn  { color: #b45309; font-weight: 700; }
.seo-metric.err   { color: #b91c1c; font-weight: 700; }
.seo-check-grid   { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 10px; margin-top: 12px; }
.seo-check-card   { padding: 10px 12px; border-radius: 8px; font-size: 12.5px; line-height: 1.45; }
.seo-check-card strong { display: block; font-size: 13px; margin-bottom: 3px; }
.seo-check-card small  { display: block; color: inherit; opacity: 0.78; }
</style>

<div class="ad-panel" id="health" style="margin-top: 24px;">
    <header class="ad-panel-head">
        <h2>Live SEO health check</h2>
        <p>Crawls every indexable URL (homepage + categories + tools + static pages) and validates against the CLAUDE.md SEO guide. Three severity levels: <strong style="color:#b91c1c;">errors</strong> (must fix) · <strong style="color:#b45309;">warnings</strong> (should fix) · <strong style="color:#1d4ed8;">info</strong> (nice to have).</p>
    </header>
    <div class="ad-form" style="padding: 22px 28px; grid-template-columns: 1fr;">

        <!-- ── Run button ── -->
        <form method="post" action="" style="display: flex; gap: 12px; align-items: center; flex-wrap: wrap;">
            <?php csrf_field(); ?>
            <input type="hidden" name="action" value="run_health_check">
            <button type="submit" class="ad-btn primary">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="14" height="14"><path d="M9 12l2 2 4-4"/><path d="M21 12c0 4.97-4.03 9-9 9s-9-4.03-9-9 4.03-9 9-9 9 4.03 9 9z"/></svg>
                <?= $health ? 'Re-run health check' : 'Run health check' ?>
            </button>
            <small class="ad-form-help" style="margin: 0;">
                Checks <strong>18 SEO criteria</strong> on every page · ~2-5 seconds depending on tool count.
                <?php if ($health): ?>Last run: <strong><?= htmlspecialchars($health['ran_at']) ?></strong><?php endif; ?>
            </small>
        </form>

        <!-- ── What we check (legend / explainer) ── -->
        <details style="margin-top: 16px;">
            <summary style="cursor: pointer; font-weight: 700; color: var(--ad-text-2); padding: 6px 0; font-size: 14px;">
                📋 What does this check? (18 criteria — click to expand)
            </summary>
            <div class="seo-check-grid">
                <?php foreach ($checklist as $c): ?>
                <div class="seo-check-card seo-sev-<?= $c['severity'] ?>">
                    <strong>
                        <span class="seo-chip seo-sev-<?= $c['severity'] ?>" style="padding: 1px 7px; font-size: 9.5px;"><?= strtoupper($c['severity']) ?></span>
                        <?= htmlspecialchars($c['name']) ?>
                    </strong>
                    <small><?= htmlspecialchars($c['detail']) ?></small>
                </div>
                <?php endforeach; ?>
            </div>
            <p class="ad-form-help" style="margin-top: 12px;">
                <strong>How error severity is decided:</strong> a page is marked <span class="seo-chip seo-sev-error" style="padding:2px 8px;font-size:11px;">ERROR</span> if it has at least one <code>error</code>-severity issue,
                <span class="seo-chip seo-sev-warn" style="padding:2px 8px;font-size:11px;">WARN</span> if it only has <code>warn</code>-severity issues, and
                <span class="seo-chip seo-sev-ok" style="padding:2px 8px;font-size:11px;">PASS</span> otherwise. <code>info</code> issues never fail a page on their own.
            </p>
        </details>

        <?php if ($health):
            $t = $health['totals'];
        ?>
        <!-- ── Summary chips ── -->
        <div style="display: flex; gap: 10px; flex-wrap: wrap; margin-top: 22px; align-items: center;">
            <span class="seo-chip seo-tally-chip seo-sev-ok">✓ <?= $t['pass'] ?> passing</span>
            <?php if ($t['warn'] > 0): ?>
            <span class="seo-chip seo-tally-chip seo-sev-warn">⚠ <?= $t['warn'] ?> warning<?= $t['warn'] === 1 ? '' : 's' ?></span>
            <?php endif; ?>
            <?php if ($t['fail'] > 0): ?>
            <span class="seo-chip seo-tally-chip seo-sev-error">✗ <?= $t['fail'] ?> error<?= $t['fail'] === 1 ? '' : 's' ?></span>
            <?php endif; ?>
            <span style="color: var(--ad-text-4); font-size: 13px; margin-left: 6px;">
                Tested <strong><?= $health['tested'] ?></strong> URLs ·
                <strong><?= $t['errors'] ?></strong> error issues · <strong><?= $t['warnings'] ?></strong> warnings · <strong><?= $t['infos'] ?></strong> info
            </span>
        </div>

        <!-- ── Filter tabs ── -->
        <div class="seo-tabs" role="tablist">
            <button type="button" data-filter="all" class="active">All (<?= $health['tested'] ?>)</button>
            <?php if ($t['fail'] > 0): ?><button type="button" data-filter="error">Errors (<?= $t['fail'] ?>)</button><?php endif; ?>
            <?php if ($t['warn'] > 0): ?><button type="button" data-filter="warn">Warnings (<?= $t['warn'] ?>)</button><?php endif; ?>
            <?php if ($t['pass'] > 0): ?><button type="button" data-filter="ok">Passing (<?= $t['pass'] ?>)</button><?php endif; ?>
        </div>

        <!-- ── Results table ── -->
        <div class="ad-table-wrap" style="margin-top: 14px;">
            <table class="ad-table" id="seoHealthTable">
                <thead>
                    <tr>
                        <th style="width: 26%;">Page</th>
                        <th style="width: 70px; text-align: center;">Type</th>
                        <th style="width: 60px; text-align: center;">HTTP</th>
                        <th style="width: 70px; text-align: center;">Time</th>
                        <th style="width: 70px; text-align: center;">Title</th>
                        <th style="width: 70px; text-align: center;">Desc</th>
                        <th>Issues</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($health['results'] as $row):
                        $worst_class = $row['worst'] === 'error' ? 'seo-row-error' : ($row['worst'] === 'warn' ? 'seo-row-warn' : '');
                        $http_cls = $row['http_code'] === 200 ? 'seo-sev-ok' : ($row['http_code'] >= 300 && $row['http_code'] < 400 ? 'seo-sev-warn' : 'seo-sev-error');
                        $time_cls = $row['time_ms'] > 2500 ? 'err' : ($row['time_ms'] > 1500 ? 'warn' : '');
                        $title_cls = ($row['title_len'] < 30 || $row['title_len'] > 70) ? 'warn' : '';
                        $desc_cls  = ($row['desc_len']  < 70 || $row['desc_len']  > 170) ? 'warn' : '';
                    ?>
                    <tr class="<?= $worst_class ?>" data-worst="<?= $row['worst'] ?>">
                        <td>
                            <strong style="font-size: 13.5px;"><?= htmlspecialchars($row['label']) ?></strong><br>
                            <small><a href="<?= htmlspecialchars($row['url']) ?>" target="_blank" rel="noopener" style="color: var(--ad-text-4); text-decoration: none;"><?= htmlspecialchars(parse_url($row['url'], PHP_URL_PATH)) ?></a></small>
                            <?php if (!empty($row['title'])): ?>
                                <small style="display: block; color: var(--ad-text-4); margin-top: 4px; font-style: italic;" title="<?= htmlspecialchars($row['title']) ?>">"<?= htmlspecialchars(mb_strimwidth($row['title'], 0, 60, '…')) ?>"</small>
                            <?php endif; ?>
                        </td>
                        <td style="text-align: center;">
                            <span class="seo-type-badge seo-type-<?= htmlspecialchars($row['type']) ?>"><?= htmlspecialchars($row['type']) ?></span>
                        </td>
                        <td style="text-align: center;">
                            <span class="seo-chip <?= $http_cls ?>" style="padding: 2px 8px; font-size: 11.5px;"><?= $row['http_code'] ?: '—' ?></span>
                        </td>
                        <td style="text-align: center;" class="seo-metric <?= $time_cls ?>"><?= $row['time_ms'] ?>ms</td>
                        <td style="text-align: center;" class="seo-metric <?= $title_cls ?>" title="<?= htmlspecialchars($row['title']) ?>"><?= $row['title_len'] ?: '—' ?></td>
                        <td style="text-align: center;" class="seo-metric <?= $desc_cls ?>" title="<?= htmlspecialchars($row['desc']) ?>"><?= $row['desc_len'] ?: '—' ?></td>
                        <td>
                            <?php if (empty($row['issues'])): ?>
                                <span class="seo-chip seo-sev-ok" style="padding: 3px 10px; font-size: 11.5px;">✓ All checks pass</span>
                            <?php else:
                                foreach ($row['issues'] as $i): ?>
                                <span class="seo-issue-chip seo-sev-<?= $i['severity'] ?>" title="Check: <?= htmlspecialchars($i['code']) ?>">
                                    <?= $i['severity'] === 'error' ? '✗' : ($i['severity'] === 'warn' ? '⚠' : 'ℹ') ?>
                                    <?= htmlspecialchars($i['msg']) ?>
                                </span>
                                <?php endforeach;
                            endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <p class="ad-form-help" style="margin-top: 14px;">
            <strong>Tip:</strong> hover the <em>Title</em> / <em>Desc</em> length columns to see the actual content · click any URL to open in a new tab.
            Category-type pages currently redirect to homepage anchors — per <a href="/CLAUDE.md" target="_blank">CLAUDE.md PART 6B</a> they should become proper CollectionPage views with ItemList schema (planned).
        </p>

        <?php else: ?>
        <p class="ad-form-help" style="margin: 14px 0 0;">
            Click <strong>Run health check</strong> above to scan every page. Results appear here with severity-graded breakdown.
        </p>
        <?php endif; ?>
    </div>
</div>

<!-- ════ GOOGLE ANALYTICS + SEARCH CONSOLE ════ -->
<?php
$an = (array) setting('analytics', []);
$ga_id_current  = (string) ($an['ga_id'] ?? '');
$gsc_current    = (string) ($an['gsc_verification'] ?? '');
$track_visits   = !empty($an['track_visits']);
?>
<div class="ad-panel" id="analytics" style="margin-top: 24px;">
    <header class="ad-panel-head">
        <h2>Google Analytics &amp; Search Console</h2>
        <p>Paste your <strong>GA4 Measurement ID</strong> and <strong>Search Console verification token</strong> below — they'll auto-inject into every public page. No template edits needed.</p>
    </header>
    <div class="ad-form" style="padding: 22px 28px;">
        <form method="post" action="">
            <?php csrf_field(); ?>
            <input type="hidden" name="action" value="save_analytics">

            <div class="ad-form-row">
                <label class="ad-form-label" for="ga_id">
                    GA4 Measurement ID
                    <small>Looks like <code>G-XXXXXXXXXX</code>. Leave empty to disable Google Analytics.</small>
                </label>
                <input class="ad-form-input" type="text" id="ga_id" name="ga_id"
                       value="<?= htmlspecialchars($ga_id_current) ?>"
                       placeholder="G-ABC1234DEF"
                       autocomplete="off"
                       pattern="(G-[A-Za-z0-9]{6,}|UA-\d{4,}-\d+)?"
                       title="GA4 IDs start with G- followed by alphanumerics (e.g. G-ABC1234DEF)">
                <?php if ($ga_id_current !== ''): ?>
                <small class="ad-help ok">✓ Tracking active.
                    <a href="https://analytics.google.com/analytics/web/" target="_blank" rel="noopener">Open Google Analytics →</a>
                </small>
                <?php endif; ?>
            </div>

            <div class="ad-form-row">
                <label class="ad-form-label" for="gsc_verification">
                    Search Console Verification Token
                    <small>Optional. The value (NOT the full <code>&lt;meta&gt;</code> tag) from <em>google-site-verification</em>. Get it from <a href="https://search.google.com/search-console" target="_blank" rel="noopener">Google Search Console → Settings → HTML tag method</a>.</small>
                </label>
                <input class="ad-form-input" type="text" id="gsc_verification" name="gsc_verification"
                       value="<?= htmlspecialchars($gsc_current) ?>"
                       placeholder="kx9-aBcDeFgH..."
                       autocomplete="off">
                <?php if ($gsc_current !== ''): ?>
                <small class="ad-help ok">✓ Verification meta tag active sitewide.</small>
                <?php endif; ?>
            </div>

            <div class="ad-form-divider">Local Pageview Tracking</div>

            <div class="ad-form-row">
                <label class="ad-form-toggle">
                    <input type="checkbox" name="track_visits" <?= $track_visits ? 'checked' : '' ?>>
                    <span class="ad-form-toggle-knob" aria-hidden="true"></span>
                    <span class="ad-form-toggle-text">
                        <strong>Log local pageviews</strong>
                        <small>Saves a per-day visit counter to <code>database/visits.json</code> so the admin dashboard shows real numbers without depending on Google. Bots are filtered out automatically.</small>
                    </span>
                </label>
            </div>

            <div class="ad-form-actions" style="padding-top: 18px;">
                <button type="submit" class="ad-btn primary">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="14" height="14"><polyline points="20 6 9 17 4 12"/></svg>
                    Save Analytics &amp; Search Console
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ════ EXTERNAL VERIFY ════ -->
<div class="ad-panel" style="margin-top: 24px;">
    <header class="ad-panel-head">
        <h2>Submit to search engines</h2>
        <p>One-click verifications and submissions. Open in new tabs.</p>
    </header>
    <div class="ad-form" style="padding: 22px 28px; grid-template-columns: 1fr;">
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <a class="ad-btn" href="https://search.google.com/search-console" target="_blank" rel="noopener">
                Google Search Console
            </a>
            <a class="ad-btn" href="https://www.bing.com/webmasters" target="_blank" rel="noopener">
                Bing Webmaster Tools
            </a>
            <a class="ad-btn" href="https://search.google.com/test/rich-results?url=<?= urlencode($sitemap_url_prod) ?>" target="_blank" rel="noopener">
                Test rich results
            </a>
            <a class="ad-btn" href="https://www.google.com/ping?sitemap=<?= urlencode($sitemap_url_prod) ?>" target="_blank" rel="noopener">
                Ping Google sitemap
            </a>
        </div>
    </div>
</div>

<script>
// Live preview the URL slug as user types in the map editor
document.querySelectorAll('input[name^="cat_url["]').forEach(input => {
    const cell = input.closest('tr');
    const preview = cell?.querySelector('.ad-cat-url-preview');
    input.addEventListener('input', () => {
        const v = input.value.toLowerCase().replace(/[^a-z0-9-]/g, '');
        if (preview) preview.textContent = v;
    });
});

// SEO health check — filter tabs (All / Errors / Warnings / Passing)
(function () {
    const tabs = document.querySelectorAll('.seo-tabs button[data-filter]');
    const rows = document.querySelectorAll('#seoHealthTable tbody tr[data-worst]');
    if (!tabs.length || !rows.length) return;
    tabs.forEach(btn => {
        btn.addEventListener('click', () => {
            tabs.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            const filter = btn.dataset.filter;
            rows.forEach(r => {
                const worst = r.dataset.worst; // 'error' | 'warn' | 'ok'
                let show = filter === 'all'
                        || (filter === 'error' && worst === 'error')
                        || (filter === 'warn'  && worst === 'warn')
                        || (filter === 'ok'    && worst === 'ok');
                r.style.display = show ? '' : 'none';
            });
        });
    });
})();
</script>

<?php include __DIR__ . '/includes/admin-footer.php'; ?>
