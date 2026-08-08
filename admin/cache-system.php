<?php
/**
 * Admin → System Tools → Cache System
 *
 * Live cache control panel. Lists every cache layer the site uses and
 * lets the admin clear/inspect each one independently.
 *
 * Cache layers covered:
 *   • PHP request-level caches (settings, tools, categories, posts)
 *     — these reset every request anyway; button just busts the
 *     in-memory copy if PHP is somehow long-running.
 *   • OPcache (PHP opcode cache) — the big one for production.
 *   • Browser asset cache via filemtime() bust on CSS/JS.
 *   • File-based caches (visits.json, etc.).
 */

require_once __DIR__ . '/includes/auth.php';
admin_require_login(); // enforce login before any output/mutation (security)

$admin_page  = 'cache-system';
$admin_title = 'Cache System';
$admin_crumbs = [
    ['name' => 'Home',         'url' => url('/admin/')],
    ['name' => 'Cache System', 'url' => null],
];

/* ────── Helpers ────── */

/** Recursive directory size in bytes. */
function _dir_size(string $dir): int {
    if (!is_dir($dir)) return 0;
    $size = 0;
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS)) as $f) {
        if ($f->isFile()) $size += $f->getSize();
    }
    return $size;
}
function _fmt_bytes(int $bytes): string {
    if ($bytes < 1024) return $bytes . ' B';
    if ($bytes < 1024 * 1024) return round($bytes / 1024, 1) . ' KB';
    if ($bytes < 1024 * 1024 * 1024) return round($bytes / 1024 / 1024, 2) . ' MB';
    return round($bytes / 1024 / 1024 / 1024, 2) . ' GB';
}

/** Bump filemtime on every CSS/JS so asset_url() cache-bust kicks in. */
function _bust_asset_cache(): int {
    $count = 0;
    foreach (['css', 'js'] as $ext) {
        $dir = __DIR__ . '/../assets/' . $ext;
        if (!is_dir($dir)) continue;
        foreach (glob($dir . '/*.' . $ext) as $f) {
            if (@touch($f)) $count++;
        }
    }
    return $count;
}

/* ────── POST actions (POST→redirect→GET pattern) ────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['_csrf'] ?? '')) {
        $_SESSION['aqz_flash'] = ['type' => 'error', 'message' => 'Session expired. Please try again.'];
    } else {
        $action = (string) ($_POST['action'] ?? '');

        if ($action === 'clear_php') {
            unset($GLOBALS['__aqz_settings_cache'], $GLOBALS['__aqz_tools_cache'], $GLOBALS['__aqz_cats_cache'], $GLOBALS['__aqz_pages_cache']);
            $_SESSION['aqz_flash'] = ['type' => 'success', 'message' => 'PHP request caches cleared (settings, tools, categories, pages).'];
        }
        elseif ($action === 'clear_opcache') {
            if (function_exists('opcache_reset')) {
                opcache_reset();
                $_SESSION['aqz_flash'] = ['type' => 'success', 'message' => 'OPcache reset — PHP will recompile every script on the next request.'];
            } else {
                $_SESSION['aqz_flash'] = ['type' => 'error', 'message' => 'OPcache extension is not loaded — nothing to reset.'];
            }
        }
        elseif ($action === 'bust_assets') {
            $n = _bust_asset_cache();
            $_SESSION['aqz_flash'] = ['type' => 'success', 'message' => "Bumped mtime on {$n} CSS/JS file(s) — browsers will re-download assets on next page load."];
        }
        elseif ($action === 'clear_visits') {
            $f = __DIR__ . '/../database/visits.json';
            $existed = is_file($f);
            if ($existed) @unlink($f);
            $_SESSION['aqz_flash'] = $existed
                ? ['type' => 'success', 'message' => 'Pageview log (database/visits.json) cleared.']
                : ['type' => 'info',    'message' => 'No pageview log to clear.'];
        }
        elseif ($action === 'clear_all') {
            unset($GLOBALS['__aqz_settings_cache'], $GLOBALS['__aqz_tools_cache'], $GLOBALS['__aqz_cats_cache'], $GLOBALS['__aqz_pages_cache']);
            $opcache_msg = '';
            if (function_exists('opcache_reset')) { opcache_reset(); $opcache_msg = ' + OPcache'; }
            $assets = _bust_asset_cache();
            $_SESSION['aqz_flash'] = [
                'type'    => 'success',
                'message' => "All caches flushed: PHP request caches{$opcache_msg} + {$assets} asset file(s) busted.",
            ];
        }
        else {
            $_SESSION['aqz_flash'] = ['type' => 'error', 'message' => 'Unknown action.'];
        }
    }
    header('Location: ' . url('/admin/cache-system.php'));
    exit;
}

/* ────── Compute cache state ────── */
$opcache  = function_exists('opcache_get_status') ? @opcache_get_status(false) : null;
$opcache_enabled = $opcache && !empty($opcache['opcache_enabled']);

$css_dir = __DIR__ . '/../assets/css';
$js_dir  = __DIR__ . '/../assets/js';
$css_count = is_dir($css_dir) ? count(glob($css_dir . '/*.css')) : 0;
$js_count  = is_dir($js_dir)  ? count(glob($js_dir  . '/*.js')) : 0;
$css_size  = _dir_size($css_dir);
$js_size   = _dir_size($js_dir);

$visits_file = __DIR__ . '/../database/visits.json';
$visits_size = is_file($visits_file) ? filesize($visits_file) : 0;
$visits_age  = is_file($visits_file) ? time() - filemtime($visits_file) : 0;

// Settings file freshness (also visible if admin.json edits aren't saving)
$settings_file = __DIR__ . '/../database/settings.json';
$settings_size = is_file($settings_file) ? filesize($settings_file) : 0;
$settings_age  = is_file($settings_file) ? time() - filemtime($settings_file) : 0;

// Format an age in seconds into a human-friendly string
$fmt_age = function (int $secs): string {
    if ($secs < 60)         return $secs . 's ago';
    if ($secs < 3600)       return round($secs / 60) . ' min ago';
    if ($secs < 86400)      return round($secs / 3600, 1) . 'h ago';
    return round($secs / 86400, 1) . 'd ago';
};

include __DIR__ . '/includes/admin-header.php';
?>

<!-- Cache stat tiles -->
<?php /* Flash is rendered by admin-header.php from $_SESSION['aqz_flash'] */ ?>
<div class="ad-stats-grid">
    <div class="ad-stat-card stat-1">
        <div class="ad-stat-head"><span class="ad-stat-emoji">⚡</span><span class="ad-stat-trend"><?= $opcache_enabled ? 'on' : 'off' ?></span></div>
        <div class="ad-stat-num"><?= $opcache_enabled && isset($opcache['memory_usage']) ? _fmt_bytes((int) $opcache['memory_usage']['used_memory']) : '—' ?></div>
        <div class="ad-stat-label">OPcache used</div>
        <span class="ad-stat-link muted">
            <?= $opcache_enabled ? 'Hits: ' . number_format((int) ($opcache['opcache_statistics']['hits'] ?? 0)) : 'OPcache disabled' ?>
        </span>
    </div>
    <div class="ad-stat-card stat-2">
        <div class="ad-stat-head"><span class="ad-stat-emoji">🎨</span><span class="ad-stat-trend">CSS</span></div>
        <div class="ad-stat-num"><?= _fmt_bytes($css_size) ?></div>
        <div class="ad-stat-label"><?= $css_count ?> stylesheet(s)</div>
        <span class="ad-stat-link muted">Browser-cached for 1 month</span>
    </div>
    <div class="ad-stat-card stat-3">
        <div class="ad-stat-head"><span class="ad-stat-emoji">📜</span><span class="ad-stat-trend">JS</span></div>
        <div class="ad-stat-num"><?= _fmt_bytes($js_size) ?></div>
        <div class="ad-stat-label"><?= $js_count ?> script(s)</div>
        <span class="ad-stat-link muted">Browser-cached for 1 month</span>
    </div>
    <div class="ad-stat-card stat-4">
        <div class="ad-stat-head"><span class="ad-stat-emoji">📊</span><span class="ad-stat-trend">visits</span></div>
        <div class="ad-stat-num"><?= _fmt_bytes($visits_size) ?></div>
        <div class="ad-stat-label">visits.json log</div>
        <span class="ad-stat-link muted">
            <?= $visits_size > 0 ? 'Updated ' . $fmt_age($visits_age) : 'Empty' ?>
        </span>
    </div>
</div>

<!-- Secondary row: settings file + asset count -->
<div class="ad-stats-grid" style="margin-top: 4px;">
    <div class="ad-stat-card stat-1">
        <div class="ad-stat-head"><span class="ad-stat-emoji">⚙</span><span class="ad-stat-trend">JSON</span></div>
        <div class="ad-stat-num"><?= _fmt_bytes($settings_size) ?></div>
        <div class="ad-stat-label">settings.json (fallback)</div>
        <span class="ad-stat-link muted">
            <?= $settings_size > 0 ? 'Last edit ' . $fmt_age($settings_age) : 'Using DB only' ?>
        </span>
    </div>
    <div class="ad-stat-card stat-2">
        <div class="ad-stat-head"><span class="ad-stat-emoji">🔑</span><span class="ad-stat-trend">PHP</span></div>
        <div class="ad-stat-num" style="font-size: 22px;"><?= htmlspecialchars(PHP_VERSION) ?></div>
        <div class="ad-stat-label">PHP runtime</div>
        <span class="ad-stat-link muted"><?= function_exists('opcache_get_status') ? 'OPcache available' : 'OPcache extension missing' ?></span>
    </div>
    <div class="ad-stat-card stat-3">
        <div class="ad-stat-head"><span class="ad-stat-emoji">🧠</span><span class="ad-stat-trend">RAM</span></div>
        <div class="ad-stat-num" style="font-size: 22px;"><?= _fmt_bytes(memory_get_usage(true)) ?></div>
        <div class="ad-stat-label">Memory used (this request)</div>
        <span class="ad-stat-link muted">Peak: <?= _fmt_bytes(memory_get_peak_usage(true)) ?></span>
    </div>
    <div class="ad-stat-card stat-4">
        <div class="ad-stat-head"><span class="ad-stat-emoji">📁</span><span class="ad-stat-trend">disk</span></div>
        <div class="ad-stat-num" style="font-size: 22px;"><?= _fmt_bytes($css_size + $js_size + $visits_size + $settings_size) ?></div>
        <div class="ad-stat-label">Total cacheable size</div>
        <span class="ad-stat-link muted">CSS + JS + JSON</span>
    </div>
</div>

<!-- ════ NUCLEAR OPTION ════ -->
<div class="ad-panel" style="margin-top: 24px;">
    <header class="ad-panel-head">
        <h2>One-click flush</h2>
        <p>Clear every cache layer at once. Use after a deploy, when CSS/JS edits aren't showing, or to test fresh-state behavior.</p>
    </header>
    <div class="ad-form" style="padding: 22px 28px; grid-template-columns: 1fr;">
        <form method="post" action="">
            <?php csrf_field(); ?>
            <input type="hidden" name="action" value="clear_all">
            <button type="submit" class="ad-btn primary"
                    onclick="return confirm('Flush PHP caches + OPcache + bust browser assets?');">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="14" height="14"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg>
                Flush ALL caches
            </button>
        </form>
    </div>
</div>

<!-- ════ INDIVIDUAL LAYERS ════ -->
<div class="ad-panel" style="margin-top: 24px;">
    <header class="ad-panel-head">
        <h2>Per-layer controls</h2>
        <p>Clear caches one layer at a time when you want surgical control.</p>
    </header>
    <div class="ad-form" style="padding: 22px 28px;">
        <table class="ad-table">
            <thead>
                <tr>
                    <th style="width: 24%;">Cache</th>
                    <th>What it does</th>
                    <th style="width: 200px;">Action</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <strong>PHP request cache</strong><br>
                        <small style="color: var(--text-4);">in-memory $GLOBALS</small>
                    </td>
                    <td>Caches settings, tools, categories, pages within a single PHP request. Resets every request — useful if PHP is long-running (FPM workers).</td>
                    <td>
                        <form method="post" style="margin: 0;">
                            <?php csrf_field(); ?>
                            <input type="hidden" name="action" value="clear_php">
                            <button type="submit" class="ad-btn">Clear</button>
                        </form>
                    </td>
                </tr>
                <tr>
                    <td>
                        <strong>OPcache</strong><br>
                        <small style="color: var(--text-4);"><?= $opcache_enabled ? 'enabled' : 'NOT installed' ?></small>
                    </td>
                    <td>
                        PHP's opcode cache. Keeps compiled bytecode in RAM so PHP doesn't re-parse files. <strong>Production critical.</strong>
                        <?php if ($opcache_enabled && isset($opcache['opcache_statistics'])): ?>
                        <br><small>Hit rate:
                            <?php
                            $stats = $opcache['opcache_statistics'];
                            $hits = (int) ($stats['hits'] ?? 0);
                            $miss = (int) ($stats['misses'] ?? 0);
                            $total = $hits + $miss;
                            echo $total > 0 ? round(($hits / $total) * 100, 1) . '%' : 'n/a';
                            ?>
                            · <?= number_format((int) ($stats['num_cached_scripts'] ?? 0)) ?> scripts cached
                        </small>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($opcache_enabled): ?>
                        <form method="post" style="margin: 0;">
                            <?php csrf_field(); ?>
                            <input type="hidden" name="action" value="clear_opcache">
                            <button type="submit" class="ad-btn">Reset</button>
                        </form>
                        <?php else: ?>
                        <button type="button" class="ad-btn" disabled>N/A</button>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td>
                        <strong>Browser asset cache</strong><br>
                        <small style="color: var(--text-4);">CSS + JS</small>
                    </td>
                    <td>
                        <code>asset_url()</code> appends <code>?v={filemtime}</code> to every CSS/JS reference. Touching the files bumps mtime → URL changes → browsers re-download.
                    </td>
                    <td>
                        <form method="post" style="margin: 0;">
                            <?php csrf_field(); ?>
                            <input type="hidden" name="action" value="bust_assets">
                            <button type="submit" class="ad-btn">Bust</button>
                        </form>
                    </td>
                </tr>
                <tr>
                    <td>
                        <strong>Pageview log</strong><br>
                        <small style="color: var(--text-4);">database/visits.json</small>
                    </td>
                    <td>
                        Local pageview tracker (per-day counters shown on the dashboard).
                        Clearing wipes the log permanently.
                    </td>
                    <td>
                        <form method="post" style="margin: 0;"
                              onsubmit="return confirm('Clear visits.json? Dashboard analytics will reset to zero.');">
                            <?php csrf_field(); ?>
                            <input type="hidden" name="action" value="clear_visits">
                            <button type="submit" class="ad-btn">Clear</button>
                        </form>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- ════ HOW CACHING WORKS ════ -->
<div class="ad-panel" style="margin-top: 24px;">
    <header class="ad-panel-head">
        <h2>How caching is configured</h2>
        <p>Reference for what's cached automatically (no buttons needed).</p>
    </header>
    <div class="ad-form" style="padding: 22px 28px; grid-template-columns: 1fr;">
        <div class="ad-info-card" style="background: var(--bg-soft); padding: 16px 20px; border-radius: 10px; line-height: 1.7;">
            <strong>HTML/PHP responses:</strong> <code>Cache-Control: no-cache, no-store, must-revalidate</code> — never cached, users always see latest.<br>
            <strong>CSS/JS/images:</strong> <code>ExpiresByType ... "access plus 1 month"</code> — aggressively cached.
            Bust via <code>asset_url()</code>'s <code>?v={mtime}</code> URL fragment.<br>
            <strong>Fonts (woff2):</strong> 1 year cache — fonts never change.<br>
            <strong>Sitemap.xml:</strong> <code>max-age=3600</code> — refreshed hourly by crawlers.
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/admin-footer.php'; ?>
