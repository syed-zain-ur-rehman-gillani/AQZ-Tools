<?php
require_once __DIR__ . '/includes/auth.php';
admin_require_login(); // enforce login before any output/mutation (security)
require_once __DIR__ . '/../includes/analytics.php';

// ── Reset analytics (destructive — password gated) ────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['op'] ?? '') === 'reset_analytics') {
    if (!csrf_check($_POST['_csrf'] ?? '')) {
        $_SESSION['aqz_flash'] = ['type' => 'error', 'message' => 'Session expired. Please try again.'];
    } elseif (!admin_verify_password((string) ($_POST['confirm_password'] ?? ''))) {
        $_SESSION['aqz_flash'] = ['type' => 'error', 'message' => 'Analytics reset cancelled — wrong password.'];
    } else {
        analytics_reset();
        $_SESSION['aqz_flash'] = ['type' => 'success', 'message' => '✓ All view counts, visits, top pages and referers have been reset to zero.'];
    }
    header('Location: ' . url('/admin/index.php'));
    exit;
}

$admin_page  = 'dashboard';
$admin_title = 'Dashboard';
$admin_crumbs = [
    ['name' => 'Home', 'url' => url('/admin/')],
    ['name' => 'Dashboard', 'url' => null],
];

// ── Counts ────────────────────────────────────────────────
$total_posts      = post_query(['status' => 'any'])['total'] ?? 0;
$total_categories = count(cat_all());
$total_subcats    = 0;
foreach (cat_all() as $slug => $c) $total_subcats += count(cat_subs($slug));
$total_tools      = count(tools_load());
$total_pages      = count(pages_load());
$pending_comments = function_exists('comments_all_flat') ? count(comments_all_flat('pending')) : 0;
$total_comments   = function_exists('comments_all_flat') ? count(comments_all_flat()) : 0;

// ── Analytics ─────────────────────────────────────────────
$visits_today  = analytics_today();
$visits_7d     = analytics_last_days(7);
$visits_30d    = analytics_last_days(30);
$visits_total  = analytics_total();
$series_14     = analytics_series(14);
$top_pages     = analytics_top_pages(6);
$top_referers  = analytics_top_referers(5);

// ── Per-tool view counts (from the local pageview log) ────────
// Each active tool's canonical path is /<cat-url-slug>/<slug>/ — exactly the
// path analytics logs after the legacy → canonical 301. Match those up so the
// dashboard shows real per-tool traffic on this tools-first site.
$__pages_all = analytics_data()['pages'];
$tool_views  = [];
$__toolpath_label = [];   // path => "emoji name" for friendly Top-Pages labels
foreach (tools_load() as $t) {
    if (($t['status'] ?? 'active') !== 'active') continue;
    $cat_url = function_exists('tool_category_url_slug') ? tool_category_url_slug($t['category'] ?? '') : ($t['category'] ?? '');
    $path    = '/' . $cat_url . '/' . ($t['slug'] ?? '') . '/';
    $views   = (int) ($__pages_all[$path] ?? 0);
    $tool_views[] = [
        'name'  => $t['name'] ?? $t['id'],
        'emoji' => $t['emoji'] ?? '🛠',
        'url'   => function_exists('tool_url') ? tool_url($t['id']) : $path,
        'cat'   => $t['category'] ?? '',
        'views' => $views,
    ];
    $__toolpath_label[$path] = trim(($t['emoji'] ?? '') . ' ' . ($t['name'] ?? $t['id']));
}
usort($tool_views, fn($a, $b) => $b['views'] <=> $a['views']);
$total_tool_views = array_sum(array_column($tool_views, 'views'));
$tools_with_views = count(array_filter($tool_views, fn($v) => $v['views'] > 0));

// Friendly label for any logged path (homepage, blog, tools, else raw path).
$path_label = function (string $p) use ($__toolpath_label) {
    if ($p === '/' )        return '🏠 Homepage';
    if ($p === '/blog')     return '📰 Blog';
    if ($p === '/about')    return 'ℹ️ About';
    if ($p === '/contact')  return '✉️ Contact';
    return $__toolpath_label[$p] ?? $p;
};

// Today vs yesterday delta (used on the Visits Today card)
$visits_yesterday = 0;
if (!empty($series_14)) {
    // Series is ordered oldest→newest; yesterday is the second-to-last bucket.
    $yt = $series_14[count($series_14) - 2] ?? null;
    if ($yt) $visits_yesterday = (int) ($yt['count'] ?? 0);
}
$visits_delta_pct = $visits_yesterday > 0
    ? (int) round((($visits_today - $visits_yesterday) / $visits_yesterday) * 100)
    : ($visits_today > 0 ? 100 : 0);

// "Site at a glance" — surfaces things admin should act on
$draft_posts = 0;
if (function_exists('posts_load')) {
    foreach (posts_load() as $p) {
        if (($p['status'] ?? 'published') === 'draft') $draft_posts++;
    }
}
$missing_alt = 0;
foreach (posts_load() as $p) {
    if (!empty($p['image']) && empty($p['image_alt'])) $missing_alt++;
}
$new_messages = 0;
if (db_available()) {
    try {
        $new_messages = (int) db()->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'new'")->fetchColumn();
    } catch (Throwable) {}
}

$ga_id   = trim((string) setting('analytics.ga_id', ''));
$ga_link = $ga_id !== ''
    ? 'https://analytics.google.com/analytics/web/'
    : 'https://analytics.google.com/';

// Build SVG bar chart geometry for the 14-day series
$max_count = max(1, ...array_column($series_14, 'count'));
$bar_w     = 22;
$gap       = 8;
$chart_w   = count($series_14) * ($bar_w + $gap);
$chart_h   = 110;

include __DIR__ . '/includes/admin-header.php';
?>

<!-- ════ STAT CARDS ════ -->
<div class="ad-stats-grid ad-stats-grid-7">
    <div class="ad-stat-card stat-1">
        <div class="ad-stat-head"><span class="ad-stat-emoji">👁</span><span class="ad-stat-trend">today</span></div>
        <div class="ad-stat-num"><?= htmlspecialchars(fmt_views($visits_today)) ?></div>
        <div class="ad-stat-label">Visits Today</div>
        <div class="ad-stat-delta <?= $visits_delta_pct >= 0 ? 'up' : 'down' ?>">
            <?php if ($visits_delta_pct > 0): ?>
                ↑ <?= $visits_delta_pct ?>% vs yesterday
            <?php elseif ($visits_delta_pct < 0): ?>
                ↓ <?= abs($visits_delta_pct) ?>% vs yesterday
            <?php else: ?>
                — same as yesterday
            <?php endif; ?>
        </div>
    </div>
    <div class="ad-stat-card stat-2">
        <div class="ad-stat-head"><span class="ad-stat-emoji">📈</span><span class="ad-stat-trend">7-day</span></div>
        <div class="ad-stat-num"><?= htmlspecialchars(fmt_views($visits_7d)) ?></div>
        <div class="ad-stat-label">Visits (7 days)</div>
        <span class="ad-stat-link muted">30-day: <?= htmlspecialchars(fmt_views($visits_30d)) ?></span>
    </div>
    <div class="ad-stat-card stat-3">
        <div class="ad-stat-head"><span class="ad-stat-emoji">📰</span><span class="ad-stat-trend">live</span></div>
        <div class="ad-stat-num"><?= (int) $total_posts ?></div>
        <div class="ad-stat-label">Total Posts</div>
        <a class="ad-stat-link" href="<?= htmlspecialchars(url('/admin/posts.php')) ?>">Manage →</a>
    </div>
    <div class="ad-stat-card stat-4">
        <div class="ad-stat-head"><span class="ad-stat-emoji">🛠</span><span class="ad-stat-trend">live</span></div>
        <div class="ad-stat-num"><?= (int) $total_tools ?></div>
        <div class="ad-stat-label">Tools</div>
        <a class="ad-stat-link" href="<?= htmlspecialchars(url('/admin/tools.php')) ?>">Manage →</a>
    </div>
    <div class="ad-stat-card stat-5">
        <div class="ad-stat-head"><span class="ad-stat-emoji">📄</span><span class="ad-stat-trend">live</span></div>
        <div class="ad-stat-num"><?= (int) $total_pages ?></div>
        <div class="ad-stat-label">Pages</div>
        <a class="ad-stat-link" href="<?= htmlspecialchars(url('/admin/pages.php')) ?>">Manage →</a>
    </div>
    <div class="ad-stat-card stat-6">
        <div class="ad-stat-head"><span class="ad-stat-emoji">🗂</span><span class="ad-stat-trend">live</span></div>
        <div class="ad-stat-num"><?= (int) $total_categories ?></div>
        <div class="ad-stat-label">Categories <small>(+ <?= (int) $total_subcats ?> subs)</small></div>
        <a class="ad-stat-link" href="<?= htmlspecialchars(url('/admin/categories.php')) ?>">Manage →</a>
    </div>
    <div class="ad-stat-card stat-7 <?= $pending_comments > 0 ? 'attn' : '' ?>">
        <div class="ad-stat-head"><span class="ad-stat-emoji">💬</span><span class="ad-stat-trend"><?= $pending_comments > 0 ? 'pending' : 'all clear' ?></span></div>
        <div class="ad-stat-num"><?= (int) $pending_comments ?><small style="font-size:14px;font-weight:600;opacity:.6;"> / <?= (int) $total_comments ?></small></div>
        <div class="ad-stat-label">Pending Comments</div>
        <a class="ad-stat-link" href="<?= htmlspecialchars(url('/admin/comments.php')) ?>">Moderate →</a>
    </div>
</div>

<!-- ════ SITE AT A GLANCE — actionable items only ════ -->
<?php
$glance = [];
if ($pending_comments > 0) $glance[] = [
    'type' => 'attn', 'icon' => '💬',
    'text' => $pending_comments . ' comment' . ($pending_comments === 1 ? '' : 's') . ' awaiting moderation',
    'url'  => url('/admin/comments.php'), 'cta' => 'Moderate',
];
if ($new_messages > 0) $glance[] = [
    'type' => 'attn', 'icon' => '📨',
    'text' => $new_messages . ' new contact message' . ($new_messages === 1 ? '' : 's'),
    'url'  => url('/admin/contact-messages.php'), 'cta' => 'View',
];
if ($draft_posts > 0) $glance[] = [
    'type' => 'info', 'icon' => '📝',
    'text' => $draft_posts . ' draft post' . ($draft_posts === 1 ? '' : 's') . ' not yet published',
    'url'  => url('/admin/posts.php'), 'cta' => 'Open',
];
if ($missing_alt > 0) $glance[] = [
    'type' => 'info', 'icon' => '🖼',
    'text' => $missing_alt . ' post' . ($missing_alt === 1 ? '' : 's') . ' missing cover image alt text',
    'url'  => url('/admin/posts.php'), 'cta' => 'Fix',
];
if ($ga_id === '') $glance[] = [
    'type' => 'info', 'icon' => '📊',
    'text' => 'Google Analytics not connected',
    'url'  => url('/admin/settings.php') . '?tab=analytics', 'cta' => 'Connect',
];
?>
<?php if (!empty($glance)): ?>
<section class="ad-panel ad-glance">
    <header class="ad-panel-head">
        <h2>Site at a Glance</h2>
        <p>Actionable items needing your attention.</p>
    </header>
    <ul class="ad-glance-list">
        <?php foreach ($glance as $g): ?>
        <li class="ad-glance-item <?= $g['type'] ?>">
            <span class="ad-glance-icon"><?= $g['icon'] ?></span>
            <span class="ad-glance-text"><?= htmlspecialchars($g['text']) ?></span>
            <a class="ad-glance-cta" href="<?= htmlspecialchars($g['url']) ?>"><?= htmlspecialchars($g['cta']) ?> →</a>
        </li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>

<style>
.ad-reset-analytics{position:relative;font-size:13px}
.ad-reset-analytics>summary{list-style:none;cursor:pointer;user-select:none;color:#e11d48;font-weight:600;padding:6px 12px;border:1px solid #f1c0cb;border-radius:8px;background:#fff5f7;white-space:nowrap}
.ad-reset-analytics>summary::-webkit-details-marker{display:none}
.ad-reset-analytics[open]>summary{background:#e11d48;color:#fff;border-color:#e11d48}
.ad-reset-analytics form{position:absolute;right:0;top:calc(100% + 8px);z-index:20;width:270px;background:#fff;border:1px solid #e5e7eb;border-radius:12px;box-shadow:0 12px 30px rgba(0,0,0,.14);padding:14px 16px;display:flex;flex-direction:column;gap:10px}
.ad-reset-analytics form p{margin:0;font-size:12px;color:#64748b;line-height:1.45}
.ad-reset-analytics form input{width:100%;padding:8px 10px;border:1px solid #d1d5db;border-radius:8px;font-size:13px}
.ad-reset-analytics .ad-btn-danger{background:#e11d48;color:#fff;border:none;padding:8px 14px;border-radius:8px;font-weight:600;cursor:pointer;font-size:13px}
.ad-reset-analytics .ad-btn-danger:hover{background:#be123c}
@media(max-width:640px){.ad-reset-analytics form{right:auto;left:0;width:min(270px,80vw)}}
</style>

<!-- ════ ANALYTICS ROW: CHART + GA CARD ════ -->
<div class="ad-dash-row">

    <section class="ad-panel ad-dash-chart-panel">
        <header class="ad-panel-head ad-panel-head-row">
            <div>
                <h2>Visits — last 14 days</h2>
                <p>Local server-side counter (bots filtered). Each bar is one day.</p>
            </div>
            <details class="ad-reset-analytics">
                <summary title="Reset all view counts &amp; visits">↺ Reset stats</summary>
                <form method="post" action="<?= htmlspecialchars(url('/admin/index.php')) ?>"
                      onsubmit="return confirm('Reset ALL analytics to zero?\n\nView counts, daily visits, top pages and referers will be permanently cleared. This cannot be undone.');">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="op" value="reset_analytics">
                    <p>Wipes every view count &amp; visit stat. Enter your admin password to confirm.</p>
                    <input type="password" name="confirm_password" placeholder="Admin password" required autocomplete="current-password">
                    <button type="submit" class="ad-btn ad-btn-danger">Reset analytics</button>
                </form>
            </details>
        </header>
        <div class="ad-chart-wrap">
            <?php if ($visits_total === 0): ?>
                <div class="ad-empty">
                    <span style="font-size:34px;">📊</span>
                    <strong>No visits logged yet</strong>
                    <small>Open the public site once to start collecting data.<br>
                        Make sure <em>Log local pageviews</em> is on under
                        <a href="<?= htmlspecialchars(url('/admin/settings.php')) ?>?tab=analytics">Settings → Analytics</a>.
                    </small>
                </div>
            <?php else: ?>
                <svg class="ad-chart" viewBox="0 0 <?= $chart_w ?> <?= $chart_h + 28 ?>" preserveAspectRatio="none">
                    <?php foreach ($series_14 as $i => $row):
                        $h    = max(2, round(($row['count'] / $max_count) * $chart_h));
                        $x    = $i * ($bar_w + $gap);
                        $y    = $chart_h - $h;
                        $is_today = $row['date'] === date('Y-m-d');
                    ?>
                        <rect class="ad-chart-bar <?= $is_today ? 'today' : '' ?>"
                              x="<?= $x ?>" y="<?= $y ?>" width="<?= $bar_w ?>" height="<?= $h ?>"
                              rx="3" ry="3">
                            <title><?= htmlspecialchars(date('M j', strtotime($row['date']))) ?>: <?= (int) $row['count'] ?> visit<?= $row['count'] === 1 ? '' : 's' ?></title>
                        </rect>
                        <text class="ad-chart-num"
                              x="<?= $x + $bar_w / 2 ?>" y="<?= $y - 4 ?>" text-anchor="middle"><?= (int) $row['count'] ?></text>
                        <text class="ad-chart-day"
                              x="<?= $x + $bar_w / 2 ?>" y="<?= $chart_h + 14 ?>" text-anchor="middle"><?= htmlspecialchars(date('j', strtotime($row['date']))) ?></text>
                        <?php if ((int) date('j', strtotime($row['date'])) === 1 || $i === 0): ?>
                        <text class="ad-chart-mon"
                              x="<?= $x + $bar_w / 2 ?>" y="<?= $chart_h + 26 ?>" text-anchor="middle"><?= htmlspecialchars(date('M', strtotime($row['date']))) ?></text>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </svg>
            <?php endif; ?>
        </div>
    </section>

    <section class="ad-panel ad-dash-ga-panel">
        <header class="ad-panel-head">
            <h2>Google Analytics</h2>
            <p>Tag injection status &amp; quick link.</p>
        </header>
        <div class="ad-ga-card">
            <?php if ($ga_id !== ''): ?>
                <div class="ad-ga-state ok">
                    <span class="ad-ga-dot"></span>
                    <strong>Tracking active</strong>
                </div>
                <div class="ad-ga-id"><code><?= htmlspecialchars($ga_id) ?></code></div>
                <p class="ad-ga-help">gtag.js is being injected on every public page automatically. Visit numbers appear in your GA property within ~24 hours.</p>
                <div class="ad-ga-actions">
                    <a class="ad-btn primary" href="<?= htmlspecialchars($ga_link) ?>" target="_blank" rel="noopener">
                        Open Google Analytics
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" width="14" height="14"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                    </a>
                    <a class="ad-btn ghost" href="<?= htmlspecialchars(url('/admin/settings.php')) ?>?tab=analytics">Change ID</a>
                </div>
            <?php else: ?>
                <div class="ad-ga-state off">
                    <span class="ad-ga-dot"></span>
                    <strong>Not connected</strong>
                </div>
                <p class="ad-ga-help">Paste your GA4 Measurement ID once and the tracker auto-loads on every page — no template edits required.</p>
                <div class="ad-ga-actions">
                    <a class="ad-btn primary" href="<?= htmlspecialchars(url('/admin/settings.php')) ?>?tab=analytics">
                        Connect Google Analytics
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" width="14" height="14"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>

<!-- ════ TOP TOOLS BY VIEWS ════ -->
<section class="ad-panel">
    <header class="ad-panel-head ad-panel-head-row">
        <div>
            <h2>Top Tools by Views</h2>
            <p>Real page views per tool from the local counter — <?= htmlspecialchars(fmt_views($total_tool_views)) ?> total across <?= (int) $tools_with_views ?> of <?= count($tool_views) ?> tools.</p>
        </div>
        <a class="ad-stat-link" href="<?= htmlspecialchars(url('/admin/tools.php')) ?>">Manage tools →</a>
    </header>
    <?php if (empty($tool_views) || $total_tool_views === 0): ?>
        <div class="ad-empty mini"><small>No tool views recorded yet. Open a tool on the public site to start counting.</small></div>
    <?php else: ?>
        <ul class="ad-toplist ad-toplist-tools">
            <?php $max_tv = max(1, $tool_views[0]['views']); foreach ($tool_views as $tv): ?>
                <li>
                    <a href="<?= htmlspecialchars($tv['url']) ?>" target="_blank" rel="noopener" class="ad-toplist-label" title="<?= htmlspecialchars($tv['name']) ?>">
                        <span style="margin-right:6px;"><?= htmlspecialchars($tv['emoji']) ?></span><?= htmlspecialchars($tv['name']) ?>
                    </a>
                    <span class="ad-toplist-bar"><span style="width: <?= max(3, round($tv['views'] / $max_tv * 100)) ?>%;"></span></span>
                    <span class="ad-toplist-count"><?= htmlspecialchars(fmt_views($tv['views'])) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<!-- ════ TOP PAGES + TOP REFERERS ════ -->
<div class="ad-dash-row">

    <section class="ad-panel ad-dash-half">
        <header class="ad-panel-head">
            <h2>Top Pages</h2>
            <p>Most-visited paths since tracking started.</p>
        </header>
        <?php if (empty($top_pages)): ?>
            <div class="ad-empty mini"><small>No data yet.</small></div>
        <?php else: ?>
            <ul class="ad-toplist">
                <?php $max_p = max($top_pages); foreach ($top_pages as $path => $count): ?>
                    <li>
                        <a href="<?= htmlspecialchars(url($path)) ?>" target="_blank" rel="noopener" class="ad-toplist-label" title="<?= htmlspecialchars($path) ?>">
                            <?= htmlspecialchars($path_label($path)) ?>
                        </a>
                        <span class="ad-toplist-bar"><span style="width: <?= max(4, round($count / $max_p * 100)) ?>%;"></span></span>
                        <span class="ad-toplist-count"><?= htmlspecialchars(fmt_views($count)) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="ad-panel ad-dash-half">
        <header class="ad-panel-head">
            <h2>Top Referers</h2>
            <p>Where visitors came from (excludes direct &amp; same-host).</p>
        </header>
        <?php if (empty($top_referers)): ?>
            <div class="ad-empty mini"><small>No external referers yet.</small></div>
        <?php else: ?>
            <ul class="ad-toplist">
                <?php $max_r = max($top_referers); foreach ($top_referers as $host => $count): ?>
                    <li>
                        <span class="ad-toplist-label"><?= htmlspecialchars($host) ?></span>
                        <span class="ad-toplist-bar"><span style="width: <?= max(4, round($count / $max_r * 100)) ?>%;"></span></span>
                        <span class="ad-toplist-count"><?= htmlspecialchars(fmt_views($count)) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<!-- ════ QUICK ACTIONS ════ -->
<section class="ad-panel">
    <header class="ad-panel-head">
        <h2>Quick Actions</h2>
        <p>Common tasks for managing your site.</p>
    </header>
    <div class="ad-quick-grid">
        <a class="ad-quick-card" href="<?= htmlspecialchars(url('/admin/post-edit.php')) ?>?id=new">
            <span class="ad-quick-icon">📝</span>
            <strong>New Post</strong>
            <span>Write & publish a new blog article</span>
        </a>
        <a class="ad-quick-card" href="<?= htmlspecialchars(url('/admin/comments.php')) ?>">
            <span class="ad-quick-icon">💬</span>
            <strong>Moderate Comments</strong>
            <span><?= $pending_comments > 0 ? $pending_comments . ' pending review' : 'Review and reply to comments' ?></span>
        </a>
        <a class="ad-quick-card" href="<?= htmlspecialchars(url('/admin/settings.php')) ?>?tab=analytics">
            <span class="ad-quick-icon">📊</span>
            <strong>Analytics Setup</strong>
            <span><?= $ga_id !== '' ? 'GA connected — review settings' : 'Connect Google Analytics' ?></span>
        </a>
        <a class="ad-quick-card" href="<?= htmlspecialchars(url('/index.php')) ?>" target="_blank">
            <span class="ad-quick-icon">🚀</span>
            <strong>View Site</strong>
            <span>Open the public site in a new tab</span>
        </a>
    </div>
</section>

<!-- ════ RECENT POSTS + RECENT COMMENTS ════ -->
<div class="ad-dash-row">
    <section class="ad-panel ad-dash-half">
        <header class="ad-panel-head">
            <h2>Recent Posts</h2>
            <p>Latest 5 articles published on the site.</p>
        </header>
        <table class="ad-table">
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Category</th>
                    <th>Date</th>
                    <th>Views</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach (post_query(['status' => 'any', 'sort' => 'recent', 'limit' => 5])['items'] as $p):
                    $rcat = cat_get($p['category']) ?? [];
                ?>
                <tr>
                    <td><strong><?= htmlspecialchars($p['title']) ?></strong></td>
                    <td><span class="ad-tag-pill"><?= htmlspecialchars($rcat['short'] ?? $p['category']) ?></span></td>
                    <td><?= htmlspecialchars(fmt_date($p['date'])) ?></td>
                    <td><?= htmlspecialchars(fmt_views($p['views'] ?? 0)) ?></td>
                    <td><a class="ad-table-link" href="<?= htmlspecialchars(post_url($p['slug'])) ?>" target="_blank">View →</a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>

    <section class="ad-panel ad-dash-half">
        <header class="ad-panel-head">
            <h2>Recent Comments</h2>
            <p>Latest 5 comments across all posts.</p>
        </header>
        <?php $recent_comments = function_exists('comments_all_flat') ? array_slice(comments_all_flat(), 0, 5) : []; ?>
        <?php if (empty($recent_comments)): ?>
            <div class="ad-empty mini"><small>No comments yet.</small></div>
        <?php else: ?>
            <table class="ad-table">
                <thead>
                    <tr><th>Author</th><th>On post</th><th>Status</th><th>When</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_comments as $c): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($c['author'] ?? $c['name'] ?? 'Anon') ?></strong></td>
                        <td><a class="ad-table-link" href="<?= htmlspecialchars(post_url($c['post_slug'])) ?>" target="_blank"><?= htmlspecialchars($c['post_slug']) ?></a></td>
                        <td>
                            <?php $st = $c['status'] ?? 'approved'; ?>
                            <span class="ad-cm-status-pill status-<?= htmlspecialchars($st) ?>"><?= htmlspecialchars(ucfirst($st)) ?></span>
                        </td>
                        <td><?= htmlspecialchars(time_ago(date('Y-m-d H:i:s', $c['created_at'] ?? time()))) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</div>

<?php include __DIR__ . '/includes/admin-footer.php'; ?>
