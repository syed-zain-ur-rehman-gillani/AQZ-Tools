<?php
require_once __DIR__ . '/includes/auth.php';
admin_require_login(); // enforce login before any output/mutation (security)
require_once __DIR__ . '/../includes/db.php';

$admin_page  = 'database';
$admin_title = 'Database Tools';
$admin_crumbs = [
    ['name' => 'Home',          'url' => url('/admin/')],
    ['name' => 'Database Tools', 'url' => null],
];

// ── POST handler ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['_csrf'] ?? '')) {
        $_SESSION['aqz_flash'] = ['type' => 'error', 'message' => 'Session expired. Please try again.'];
    } else {
        $op = (string) ($_POST['op'] ?? '');

        if ($op === 'export') {
            $report = db_export_all_to_json();
            if (empty($report)) {
                $_SESSION['aqz_flash'] = ['type' => 'error', 'message' => 'Export failed — database is unreachable.'];
            } else {
                $files = count($report);
                $bytes = array_sum($report);
                $_SESSION['aqz_flash'] = [
                    'type'    => 'success',
                    'message' => "Exported {$files} JSON files (" . db_format_bytes($bytes) . ") to database/.",
                ];
            }
        }
        elseif ($op === 'import') {
            // Destructive — TRUNCATEs every table before re-seeding, so live
            // rows not present in the JSON files are lost. Gate behind the
            // admin password, same as reset.
            $pwd = (string) ($_POST['confirm_password'] ?? '');
            if (!admin_verify_password($pwd)) {
                $_SESSION['aqz_flash'] = ['type' => 'error', 'message' => 'Import cancelled — wrong password.'];
                header('Location: ' . url('/admin/database.php'));
                exit;
            }
            $report = db_import_all_from_json();
            if (empty($report)) {
                $_SESSION['aqz_flash'] = ['type' => 'error', 'message' => 'Import failed — database is unreachable.'];
            } else {
                $rows = array_sum(array_filter($report, 'is_int'));
                $_SESSION['aqz_flash'] = [
                    'type'    => 'success',
                    'message' => "Re-imported {$rows} rows from JSON files. " . implode(' · ',
                        array_map(fn($k, $v) => "{$k}: {$v}", array_keys($report), $report)),
                ];
            }
        }
        elseif ($op === 'reset') {
            // Destructive — require the admin password to proceed.
            $pwd = (string) ($_POST['confirm_password'] ?? '');
            if (!admin_verify_password($pwd)) {
                $_SESSION['aqz_flash'] = ['type' => 'error', 'message' => 'Reset cancelled — wrong password.'];
            } else {
                $ok = db_reset_all();
                $_SESSION['aqz_flash'] = $ok
                    ? ['type' => 'success', 'message' => 'All tables truncated. Reload to re-seed from JSON.']
                    : ['type' => 'error',   'message' => 'Reset failed.'];
            }
        }

        header('Location: ' . url('/admin/database.php'));
        exit;
    }
}

// ── Read-only state for the page ─────────────────────────────
$db_ok    = db_available();
$counts   = $db_ok ? db_table_counts() : [];
$db_size  = $db_ok ? db_format_bytes(db_size_bytes()) : '—';
$db_ver   = '—';
$db_host  = '—';
if ($db_ok) {
    try {
        $db_ver  = (string) db()->query('SELECT VERSION()')->fetchColumn();
        $db_host = DB_HOST . ' / ' . DB_NAME;
    } catch (Throwable) { /* ignore */ }
}

// JSON files on disk + their sizes (so the user knows what's stored)
$json_files = [
    'categories.json' => 'Categories',
    'posts.json'      => 'Posts',
    'tools.json'      => 'Tools',
    'pages.json'      => 'Pages',
    'comments.json'   => 'Comments',
    'settings.json'   => 'Settings',
    'visits.json'     => 'Analytics',
];
$json_state = [];
foreach ($json_files as $fname => $label) {
    $full = __DIR__ . '/../database/' . $fname;
    $json_state[$fname] = [
        'label'   => $label,
        'exists'  => is_file($full),
        'bytes'   => is_file($full) ? filesize($full) : 0,
        'mtime'   => is_file($full) ? filemtime($full) : 0,
    ];
}

include __DIR__ . '/includes/admin-header.php';
?>

<!-- ════ STATUS PANEL ════ -->
<section class="ad-panel">
    <header class="ad-panel-head">
        <h2>Connection Status</h2>
        <p>The data layer auto-falls back to JSON files when MySQL is unreachable. This panel reflects the live state.</p>
    </header>
    <div class="ad-form" style="padding: 22px 28px 24px; grid-template-columns: 1fr;">
        <div class="ad-db-state-row">
            <div class="ad-db-state <?= $db_ok ? 'ok' : 'off' ?>">
                <span class="ad-ga-dot"></span>
                <strong><?= $db_ok ? 'MySQL connected' : 'MySQL unreachable — running on JSON fallback' ?></strong>
            </div>
            <code class="ad-db-host"><?= htmlspecialchars($db_host) ?></code>
        </div>
        <div class="ad-db-meta">
            <div><strong>Server</strong><span><?= htmlspecialchars($db_ver) ?></span></div>
            <div><strong>Total size</strong><span><?= htmlspecialchars($db_size) ?></span></div>
            <div><strong>Tables</strong><span><?= count(array_filter($counts, fn($c) => $c !== null)) ?> / <?= count($counts) ?></span></div>
        </div>
    </div>
</section>

<!-- ════ TABLE COUNTS ════ -->
<section class="ad-panel">
    <header class="ad-panel-head">
        <h2>Table Row Counts</h2>
        <p>Live counts from the <code><?= htmlspecialchars(DB_NAME) ?></code> database. Compare against the JSON file sizes below.</p>
    </header>
    <table class="ad-table">
        <thead>
            <tr>
                <th>Table</th>
                <th>Rows</th>
                <th>Source JSON file</th>
                <th>JSON size</th>
                <th>JSON last modified</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $row_map = [
                'categories'         => ['categories.json', 'Categories'],
                'posts'              => ['posts.json',      'Posts'],
                'tools'              => ['tools.json',      'Tools'],
                'pages'              => ['pages.json',      'Pages'],
                'comments'           => ['comments.json',   'Comments'],
                'settings'           => ['settings.json',   'Settings'],
                'analytics_days'     => ['visits.json',     'Analytics days'],
                'analytics_pages'    => ['visits.json',     'Analytics pages'],
                'analytics_referers' => ['visits.json',     'Analytics referers'],
            ];
            foreach ($row_map as $table => [$json_file, $human]):
                $count = $counts[$table] ?? null;
                $j     = $json_state[$json_file] ?? null;
            ?>
            <tr>
                <td><strong><?= htmlspecialchars($table) ?></strong></td>
                <td>
                    <?php if ($count === null): ?>
                        <span class="ad-cm-status-pill status-spam">offline</span>
                    <?php else: ?>
                        <span class="ad-cm-status-pill <?= $count > 0 ? 'status-approved' : 'status-pending' ?>"><?= number_format($count) ?></span>
                    <?php endif; ?>
                </td>
                <td><code><?= htmlspecialchars($json_file) ?></code></td>
                <td><?= $j && $j['exists'] ? htmlspecialchars(db_format_bytes($j['bytes'])) : '<em style="color:var(--ad-text-4);">missing</em>' ?></td>
                <td><?= $j && $j['exists'] ? htmlspecialchars(date('M j, Y · H:i', $j['mtime'])) : '—' ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</section>

<!-- ════ ACTIONS ════ -->
<div class="ad-dash-row">

    <!-- Export -->
    <section class="ad-panel">
        <header class="ad-panel-head">
            <h2>Export to JSON</h2>
            <p>Dump every table back to <code>database/*.json</code>. Use this for backups or to keep your repo in sync with the live database.</p>
        </header>
        <form method="post" action="" class="ad-form" style="padding: 18px 24px 22px; grid-template-columns: 1fr;">
            <?php csrf_field(); ?>
            <input type="hidden" name="op" value="export">
            <p class="ad-help">Files are overwritten in place. Existing JSON content is replaced with the current DB state.</p>
            <div class="ad-form-actions" style="padding: 4px 0 0; justify-content: flex-start; border: none;">
                <button type="submit" class="ad-btn primary" <?= $db_ok ? '' : 'disabled' ?>>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" width="14" height="14"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    Export DB → JSON
                </button>
            </div>
        </form>
    </section>

    <!-- Import -->
    <section class="ad-panel">
        <header class="ad-panel-head">
            <h2>Re-import from JSON</h2>
            <p>Truncate each table and re-seed it from the matching JSON file. Use this after editing JSON files directly or to recover from a partial migration.</p>
        </header>
        <form method="post" action="" class="ad-form" style="padding: 18px 24px 22px; grid-template-columns: 1fr;"
              onsubmit="return confirm('Replace ALL DB rows with the contents of database/*.json?\n\nLive DB data not present in the JSON files will be lost.');">
            <?php csrf_field(); ?>
            <input type="hidden" name="op" value="import">
            <p class="ad-help"><strong>Destructive:</strong> tables are TRUNCATEd before the JSON files are re-read.</p>
            <div class="ad-form-row" style="grid-template-columns: 220px 1fr;">
                <label class="ad-form-label" for="import_confirm_password">
                    Confirm with password <span class="req">*</span>
                    <small>Required to authorise this destructive action.</small>
                </label>
                <input class="ad-form-input" type="password" id="import_confirm_password" name="confirm_password"
                       required autocomplete="current-password" placeholder="••••••••">
            </div>
            <div class="ad-form-actions" style="padding: 4px 0 0; justify-content: flex-start; border: none;">
                <button type="submit" class="ad-btn ghost" <?= $db_ok ? '' : 'disabled' ?>>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" width="14" height="14"><polyline points="3 7 8 12 13 7"/><line x1="8" y1="3" x2="8" y2="12"/><path d="M21 17v2a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-2"/></svg>
                    Import JSON → DB
                </button>
            </div>
        </form>
    </section>
</div>

<!-- ════ DANGER ZONE ════ -->
<section class="ad-panel ad-danger-zone">
    <header class="ad-panel-head">
        <h2>Danger Zone — Reset Database</h2>
        <p>Truncate every table. Categories, posts, tools, pages, comments, settings, analytics — all wiped. Empty tables auto-re-seed from JSON on the next page load.</p>
    </header>
    <form method="post" action="" class="ad-form" style="padding: 18px 24px 22px;"
          onsubmit="return confirm('TRUNCATE every aqztools table?\n\nAll database rows will be deleted. Tables will re-seed from JSON files on the next request.');">
        <?php csrf_field(); ?>
        <input type="hidden" name="op" value="reset">

        <div class="ad-form-row" style="grid-template-columns: 220px 1fr;">
            <label class="ad-form-label" for="confirm_password">
                Confirm with password <span class="req">*</span>
                <small>Required to authorise this destructive action.</small>
            </label>
            <input class="ad-form-input" type="password" id="confirm_password" name="confirm_password"
                   required autocomplete="current-password" placeholder="••••••••">
        </div>

        <div class="ad-form-actions" style="padding-top: 8px; justify-content: flex-start; border: none;">
            <button type="submit" class="ad-btn ad-btn-danger" <?= $db_ok ? '' : 'disabled' ?>>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" width="14" height="14"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                Truncate all tables
            </button>
        </div>
    </form>
</section>

<?php include __DIR__ . '/includes/admin-footer.php'; ?>
