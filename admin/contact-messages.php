<?php
/**
 * Admin → Community → Contact Messages
 *
 * Manage contact form submissions from the website contact page.
 * - View full messages in a modal (auto-marks a "new" message as read)
 * - Reply by email (opens mail client, marks as replied)
 * - Mark read / unread / replied, delete
 * - Search by name / email / subject / message + status filter tabs
 */

require_once __DIR__ . '/includes/auth.php';
admin_require_login(); // enforce login before any output/mutation (security)
require_once __DIR__ . '/../includes/db.php';

$admin_page  = 'contact-messages';
$admin_title = 'Contact Messages';
$admin_crumbs = [
    ['name' => 'Home',             'url' => url('/admin/')],
    ['name' => 'Community',        'url' => '#'],
    ['name' => 'Contact Messages', 'url' => null],
];

/* ────── POST actions ────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // AJAX status changes send X-Requested-With; reply with JSON instead of redirect.
    $is_ajax = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';

    $fail = function (string $msg) use ($is_ajax) {
        if ($is_ajax) {
            http_response_code(400);
            header('Content-Type: application/json');
            echo json_encode(['ok' => false, 'error' => $msg]);
        } else {
            $_SESSION['aqz_flash'] = ['type' => 'error', 'message' => $msg];
            header('Location: ' . url('/admin/contact-messages.php'));
        }
        exit;
    };

    if (!csrf_check($_POST['_csrf'] ?? '')) $fail('Session expired. Please refresh and try again.');
    if (!db_available())                    $fail('Database is unavailable. Start MySQL and try again.');

    $action = (string) ($_POST['action'] ?? '');
    $id     = (int) ($_POST['id'] ?? 0);

    $status_map = ['mark_read' => 'read', 'mark_replied' => 'replied', 'mark_new' => 'new'];
    $ok  = false;
    $msg = '';

    if ($id > 0 && isset($status_map[$action])) {
        $pdo = db();
        $stmt = $pdo->prepare('UPDATE contact_messages SET status = ? WHERE id = ?');
        $stmt->execute([$status_map[$action], $id]);
        $ok  = true;
        $msg = [
            'mark_read'    => 'Marked as read.',
            'mark_replied' => 'Marked as replied.',
            'mark_new'     => 'Marked as unread.',
        ][$action];
    } elseif ($id > 0 && $action === 'delete') {
        db()->prepare('DELETE FROM contact_messages WHERE id = ?')->execute([$id]);
        $ok  = true;
        $msg = 'Message deleted.';
    } else {
        $fail('Invalid request.');
    }

    if ($is_ajax) {
        // Return fresh status counts so the UI can update without a reload.
        $pdo = db();
        header('Content-Type: application/json');
        echo json_encode([
            'ok'      => $ok,
            'counts'  => [
                'total'   => (int) $pdo->query('SELECT COUNT(*) FROM contact_messages')->fetchColumn(),
                'new'     => (int) $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'new'")->fetchColumn(),
                'read'    => (int) $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'read'")->fetchColumn(),
                'replied' => (int) $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'replied'")->fetchColumn(),
            ],
        ]);
        exit;
    }

    $_SESSION['aqz_flash'] = ['type' => 'success', 'message' => $msg];
    header('Location: ' . url('/admin/contact-messages.php'));
    exit;
}

/* ────── Read messages ────── */
$valid_filters = ['all', 'new', 'read', 'replied'];
$filter = (string) ($_GET['filter'] ?? 'all');
if (!in_array($filter, $valid_filters, true)) $filter = 'all';
$search = trim((string) ($_GET['q'] ?? ''));

$messages      = [];
$total         = 0;
$new_count     = 0;
$read_count    = 0;
$replied_count = 0;
$db_offline    = !db_available();

if (!$db_offline) {
    $pdo = db();
    $where = [];
    $params = [];

    if ($filter !== 'all') {
        $where[] = 'status = ?';
        $params[] = $filter;
    }

    if ($search !== '') {
        $where[] = '(name LIKE ? OR email LIKE ? OR subject LIKE ? OR message LIKE ?)';
        $like = "%{$search}%";
        array_push($params, $like, $like, $like, $like);
    }

    $where_sql = count($where) > 0 ? 'WHERE ' . implode(' AND ', $where) : '';
    $stmt = $pdo->prepare("SELECT * FROM contact_messages {$where_sql} ORDER BY created_at DESC");
    $stmt->execute($params);
    $messages = $stmt->fetchAll();

    // Global status counts (independent of the current filter/search)
    $total         = (int) $pdo->query('SELECT COUNT(*) FROM contact_messages')->fetchColumn();
    $new_count     = (int) $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'new'")->fetchColumn();
    $read_count    = (int) $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'read'")->fetchColumn();
    $replied_count = (int) $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'replied'")->fetchColumn();
}

// Full message payload for the client-side modal (no truncation, no DOM scraping).
$msg_map = [];
foreach ($messages as $m) {
    $msg_map[(int) $m['id']] = [
        'name'    => (string) $m['name'],
        'email'   => (string) $m['email'],
        'subject' => (string) $m['subject'],
        'message' => (string) $m['message'],
        'status'  => (string) $m['status'],
        'created' => date('M j, Y · H:i', strtotime($m['created_at'])),
    ];
}

include __DIR__ . '/includes/admin-header.php';
?>

<?php if ($db_offline): ?>
<div class="ad-flash ad-flash-error" style="margin-bottom: 20px;">
    <span>⚠ Database is offline. Start MySQL to view and manage contact messages.</span>
</div>
<?php endif; ?>

<!-- Stat cards -->
<div class="ad-stats-grid">
    <div class="ad-stat-card stat-1">
        <div class="ad-stat-head"><span class="ad-stat-emoji">📧</span><span class="ad-stat-trend">inbox</span></div>
        <div class="ad-stat-num" data-count="total"><?= $total ?></div>
        <div class="ad-stat-label">Total messages</div>
    </div>
    <div class="ad-stat-card stat-2">
        <div class="ad-stat-head"><span class="ad-stat-emoji">✨</span><span class="ad-stat-trend">new</span></div>
        <div class="ad-stat-num" data-count="new"><?= $new_count ?></div>
        <div class="ad-stat-label">Unread</div>
        <span class="cm-attn" style="color:#ef4444;font-weight:700;font-size:12px;<?= $new_count > 0 ? '' : 'display:none;' ?>">Action needed</span>
    </div>
    <div class="ad-stat-card stat-3">
        <div class="ad-stat-head"><span class="ad-stat-emoji">👁</span><span class="ad-stat-trend">read</span></div>
        <div class="ad-stat-num" data-count="read"><?= $read_count ?></div>
        <div class="ad-stat-label">Read</div>
    </div>
    <div class="ad-stat-card stat-4">
        <div class="ad-stat-head"><span class="ad-stat-emoji">✓</span><span class="ad-stat-trend">done</span></div>
        <div class="ad-stat-num" data-count="replied"><?= $replied_count ?></div>
        <div class="ad-stat-label">Replied</div>
    </div>
</div>

<!-- Search -->
<div class="ad-panel" style="margin-top: 24px;">
    <div class="ad-form" style="padding: 16px 24px;">
        <form method="get" action="" style="display: flex; gap: 8px; flex-wrap: wrap;">
            <input type="hidden" name="filter" value="<?= htmlspecialchars($filter) ?>">
            <input class="ad-form-input" type="text" name="q" placeholder="Search by name, email, subject or message…"
                   value="<?= htmlspecialchars($search) ?>" style="flex: 1; min-width: 240px; margin: 0;">
            <button type="submit" class="ad-btn primary" style="padding: 8px 16px;">🔍 Search</button>
            <?php if ($search !== ''): ?>
            <a class="ad-btn" href="?filter=<?= htmlspecialchars($filter) ?>" style="padding: 8px 16px;">Clear</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- Filter tabs -->
<div class="cm-tabs">
    <?php
    $tabs = [
        'all'     => ['label' => 'All',     'count' => $total,         'color' => 'var(--ad-primary)'],
        'new'     => ['label' => 'New',     'count' => $new_count,     'color' => '#ef4444'],
        'read'    => ['label' => 'Read',    'count' => $read_count,    'color' => 'var(--ad-text-2)'],
        'replied' => ['label' => 'Replied', 'count' => $replied_count, 'color' => '#16a34a'],
    ];
    foreach ($tabs as $key => $t):
        $active = $filter === $key;
    ?>
    <a class="cm-tab <?= $active ? 'active' : '' ?>"
       href="?filter=<?= $key ?>&q=<?= htmlspecialchars(urlencode($search)) ?>"
       style="--tab-color: <?= $t['color'] ?>;">
        <?= $t['label'] ?> <span class="cm-tab-count"><?= (int) $t['count'] ?></span>
    </a>
    <?php endforeach; ?>
</div>

<!-- Messages -->
<div class="ad-table-wrap cm-table-wrap">
    <?php if (empty($messages)): ?>
        <div class="cm-empty">
            <span class="cm-empty-emoji"><?= $search !== '' || $filter !== 'all' ? '🔍' : '📭' ?></span>
            <h3><?= $search !== '' || $filter !== 'all' ? 'No messages match' : 'No messages yet' ?></h3>
            <p><?= $search !== '' || $filter !== 'all'
                ? 'Try a different search or clear the filter.'
                : 'Messages from your site’s contact form will appear here.' ?></p>
        </div>
    <?php else: ?>
    <table class="ad-table cm-table">
        <thead>
            <tr>
                <th style="width: 44px;"></th>
                <th style="width: 28%;">From</th>
                <th>Subject &amp; Message</th>
                <th style="width: 130px; text-align: center;">Date</th>
                <th style="width: 80px; text-align: center;">Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($messages as $msg):
                $st  = $msg['status'];
                $id  = (int) $msg['id'];
                $ico = $st === 'new' ? '✨' : ($st === 'replied' ? '✓' : '👁');
            ?>
            <tr id="cm-row-<?= $id ?>" class="cm-row cm-st-<?= htmlspecialchars($st) ?>"
                data-id="<?= $id ?>" onclick="cmOpen(<?= $id ?>)">
                <td class="cm-status-cell">
                    <span class="cm-badge cm-badge-<?= htmlspecialchars($st) ?>" title="<?= htmlspecialchars(ucfirst($st)) ?>"><?= $ico ?></span>
                </td>
                <td>
                    <strong class="cm-name"><?= htmlspecialchars($msg['name']) ?></strong><br>
                    <small class="cm-email"><?= htmlspecialchars($msg['email']) ?></small>
                </td>
                <td>
                    <strong><?= htmlspecialchars(mb_strimwidth($msg['subject'], 0, 70, '…')) ?></strong><br>
                    <small class="cm-preview"><?= htmlspecialchars(mb_strimwidth(trim(preg_replace('/\s+/', ' ', strip_tags($msg['message']))), 0, 90, '…')) ?></small>
                </td>
                <td class="cm-date" title="<?= htmlspecialchars(date('D, M j Y · H:i', strtotime($msg['created_at']))) ?>">
                    <?= date('M j', strtotime($msg['created_at'])) ?><br>
                    <small><?= date('H:i', strtotime($msg['created_at'])) ?></small>
                </td>
                <td style="text-align: center;">
                    <button type="button" class="ad-btn cm-view-btn" onclick="event.stopPropagation();cmOpen(<?= $id ?>)">View</button>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<!-- Fallback form for delete (full reload after removing a row) -->
<form id="cmDeleteForm" method="post" action="" style="display:none;">
    <?php csrf_field(); ?>
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" id="cmDeleteId" value="">
</form>

<!-- Message detail modal -->
<div id="cmModal" class="cm-modal" role="dialog" aria-modal="true" aria-labelledby="cmSubject">
    <div class="cm-modal-box">
        <header class="cm-modal-head">
            <span id="cmStatusPill" class="cm-pill"></span>
            <h3 id="cmSubject"></h3>
            <div class="cm-modal-from">
                <span id="cmName"></span>
                &lt;<a id="cmEmail" href="#"></a>&gt;
                <span class="cm-modal-dot">·</span>
                <span id="cmDate" class="cm-modal-date"></span>
            </div>
        </header>
        <div class="cm-modal-body">
            <div id="cmMessage" class="cm-message"></div>
        </div>
        <footer class="cm-modal-foot">
            <a id="cmReply" class="ad-btn primary" href="#">✉ Reply by email</a>
            <button type="button" class="ad-btn" id="cmToggleRead"></button>
            <button type="button" class="ad-btn cm-danger" id="cmDelete">🗑 Delete</button>
            <button type="button" class="ad-btn" id="cmClose" style="margin-left:auto;">Close</button>
        </footer>
    </div>
</div>

<style>
/* Tabs */
.cm-tabs{display:flex;gap:4px;margin-top:16px;border-bottom:1.5px solid var(--ad-border,#e5e7eb);flex-wrap:wrap}
.cm-tab{display:inline-flex;align-items:center;gap:7px;padding:10px 14px;font-weight:600;font-size:13.5px;
    color:var(--ad-text-4);border-bottom:2.5px solid transparent;text-decoration:none;transition:color .15s,border-color .15s;margin-bottom:-1.5px}
.cm-tab:hover{color:var(--tab-color)}
.cm-tab.active{color:var(--tab-color);border-bottom-color:var(--tab-color)}
.cm-tab-count{display:inline-flex;align-items:center;justify-content:center;min-width:20px;height:20px;padding:0 6px;
    border-radius:99px;background:var(--ad-border,#eef2f7);color:var(--ad-text-3);font-size:11.5px;font-weight:700}
.cm-tab.active .cm-tab-count{background:var(--tab-color);color:#fff}

/* Table */
.cm-table-wrap{margin-top:14px}
.cm-row{cursor:pointer;transition:background .12s}
.cm-row:hover{background:var(--ad-hover,rgba(79,70,229,0.05))}
.cm-row.cm-st-new{background:rgba(239,68,68,0.045)}
.cm-row.cm-st-new:hover{background:rgba(239,68,68,0.09)}
.cm-row.cm-st-new .cm-name{position:relative;padding-left:14px}
.cm-row.cm-st-new .cm-name::before{content:"";position:absolute;left:0;top:50%;transform:translateY(-50%);
    width:8px;height:8px;border-radius:50%;background:#ef4444}
.cm-status-cell{text-align:center}
.cm-badge{display:inline-flex;align-items:center;justify-content:center;width:32px;height:32px;border-radius:50%;font-size:13px;font-weight:700}
.cm-badge-new{background:rgba(239,68,68,0.12);color:#ef4444}
.cm-badge-read{background:rgba(107,114,128,0.14);color:#6b7280}
.cm-badge-replied{background:rgba(22,163,74,0.13);color:#16a34a}
.cm-email,.cm-preview{color:var(--ad-text-4)}
.cm-date{text-align:center;font-size:12.5px;font-weight:600;color:var(--ad-text-3);line-height:1.35}
.cm-date small{color:var(--ad-text-4);font-weight:500}
.cm-view-btn{padding:5px 12px;font-size:12px}

/* Empty state */
.cm-empty{padding:56px 24px;text-align:center}
.cm-empty-emoji{font-size:40px;display:block;margin-bottom:10px}
.cm-empty h3{margin:0 0 4px;font-size:16px;color:var(--ad-text-2)}
.cm-empty p{margin:0;color:var(--ad-text-4);font-size:13.5px}

/* Modal */
.cm-modal{display:none;position:fixed;inset:0;background:rgba(15,23,42,0.55);backdrop-filter:blur(2px);
    z-index:9999;align-items:center;justify-content:center;padding:20px;animation:cmFade .15s ease}
.cm-modal.open{display:flex}
@keyframes cmFade{from{opacity:0}to{opacity:1}}
.cm-modal-box{background:#fff;border-radius:16px;max-width:620px;width:100%;max-height:86vh;display:flex;flex-direction:column;
    box-shadow:0 24px 70px rgba(0,0,0,.35);overflow:hidden;animation:cmPop .18s cubic-bezier(.2,.9,.3,1.2)}
@keyframes cmPop{from{transform:translateY(12px) scale(.98);opacity:.5}to{transform:none;opacity:1}}
.cm-modal-head{padding:22px 26px 18px;border-bottom:1px solid var(--ad-border,#e5e7eb)}
.cm-pill{display:inline-block;padding:3px 10px;border-radius:99px;font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.4px;margin-bottom:10px}
.cm-pill.new{background:rgba(239,68,68,0.12);color:#ef4444}
.cm-pill.read{background:rgba(107,114,128,0.14);color:#6b7280}
.cm-pill.replied{background:rgba(22,163,74,0.13);color:#16a34a}
.cm-modal-head h3{margin:0 0 8px;font-size:19px;line-height:1.3;color:var(--ad-text-1,#0f172a);word-break:break-word}
.cm-modal-from{font-size:13px;color:var(--ad-text-4)}
.cm-modal-from #cmName{font-weight:700;color:var(--ad-text-2)}
.cm-modal-from a{color:var(--ad-primary);text-decoration:none}
.cm-modal-from a:hover{text-decoration:underline}
.cm-modal-dot{margin:0 6px}
.cm-modal-body{padding:22px 26px;overflow:auto}
.cm-message{line-height:1.65;color:var(--ad-text-2);white-space:pre-wrap;word-break:break-word;font-size:14.5px}
.cm-modal-foot{padding:16px 26px;border-top:1px solid var(--ad-border,#e5e7eb);display:flex;gap:8px;flex-wrap:wrap;align-items:center}
.cm-danger{color:#b91c1c;border-color:rgba(185,28,28,.25)}
.cm-danger:hover{background:rgba(185,28,28,.06)}
@media(max-width:560px){.cm-modal-foot{flex-direction:column;align-items:stretch}.cm-modal-foot .ad-btn{margin-left:0!important}}
</style>

<script>
(function () {
    const CSRF = <?= json_encode(csrf_token()) ?>;
    const MSGS = <?= json_encode($msg_map, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
    const ENDPOINT = <?= json_encode(url('/admin/contact-messages.php')) ?>;

    const modal = document.getElementById('cmModal');
    let currentId = null;

    function setStatusUI(id, status) {
        const data = MSGS[id];
        if (data) data.status = status;
        const row = document.getElementById('cm-row-' + id);
        if (row) {
            row.className = 'cm-row cm-st-' + status;
            const badge = row.querySelector('.cm-badge');
            if (badge) {
                badge.className = 'cm-badge cm-badge-' + status;
                badge.textContent = status === 'new' ? '✨' : (status === 'replied' ? '✓' : '👁');
                badge.title = status.charAt(0).toUpperCase() + status.slice(1);
            }
        }
    }

    function applyCounts(c) {
        if (!c) return;
        ['total', 'new', 'read', 'replied'].forEach(function (k) {
            document.querySelectorAll('[data-count="' + k + '"]').forEach(function (el) { el.textContent = c[k]; });
        });
        // "Action needed" hint + sidebar badge
        const attn = document.querySelector('.cm-attn');
        if (attn) attn.style.display = c['new'] > 0 ? '' : 'none';
        const navBadge = document.querySelector('a[href*="contact-messages.php"] .ad-nav-badge');
        if (navBadge) {
            if (c['new'] > 0) { navBadge.textContent = c['new']; navBadge.style.display = ''; }
            else navBadge.style.display = 'none';
        }
    }

    function postAction(action, id) {
        const body = new URLSearchParams({ _csrf: CSRF, action: action, id: id });
        return fetch(ENDPOINT, {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded' },
            body: body.toString(),
            credentials: 'same-origin'
        }).then(function (r) { return r.ok ? r.json() : null; }).catch(function () { return null; });
    }

    function renderFooter(status) {
        const toggle = document.getElementById('cmToggleRead');
        if (status === 'new') {
            toggle.textContent = 'Mark as read';
            toggle.dataset.act = 'mark_read';
        } else {
            toggle.textContent = 'Mark as unread';
            toggle.dataset.act = 'mark_new';
        }
    }

    window.cmOpen = function (id) {
        const d = MSGS[id];
        if (!d) return;
        currentId = id;

        document.getElementById('cmSubject').textContent = d.subject || '(no subject)';
        document.getElementById('cmName').textContent = d.name || 'Anonymous';
        const emailEl = document.getElementById('cmEmail');
        emailEl.textContent = d.email;
        emailEl.href = 'mailto:' + d.email;
        document.getElementById('cmDate').textContent = d.created;
        document.getElementById('cmMessage').textContent = d.message || '(empty message)';

        const pill = document.getElementById('cmStatusPill');
        pill.className = 'cm-pill ' + d.status;
        pill.textContent = d.status;

        // Reply link — pre-fills a proper Re: subject and quotes nothing intrusive.
        const reply = document.getElementById('cmReply');
        reply.href = 'mailto:' + encodeURIComponent(d.email) +
            '?subject=' + encodeURIComponent('Re: ' + d.subject);

        renderFooter(d.status);
        modal.classList.add('open');
        document.body.style.overflow = 'hidden';

        // Auto-mark a brand-new message as read on open.
        if (d.status === 'new') {
            postAction('mark_read', id).then(function (res) {
                setStatusUI(id, 'read');
                renderFooter('read');
                const pill2 = document.getElementById('cmStatusPill');
                if (currentId === id) { pill2.className = 'cm-pill read'; pill2.textContent = 'read'; }
                if (res && res.counts) applyCounts(res.counts);
            });
        }
    };

    function closeModal() {
        modal.classList.remove('open');
        document.body.style.overflow = '';
        currentId = null;
    }

    document.getElementById('cmClose').addEventListener('click', closeModal);
    modal.addEventListener('click', function (e) { if (e.target === modal) closeModal(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && modal.classList.contains('open')) closeModal(); });

    // Reply → open mail client + mark replied (no reload)
    document.getElementById('cmReply').addEventListener('click', function () {
        if (!currentId) return;
        const id = currentId;
        postAction('mark_replied', id).then(function (res) {
            setStatusUI(id, 'replied');
            if (currentId === id) {
                renderFooter('replied');
                const pill = document.getElementById('cmStatusPill');
                pill.className = 'cm-pill replied';
                pill.textContent = 'replied';
            }
            if (res && res.counts) applyCounts(res.counts);
        });
        // let the default mailto: navigation proceed
    });

    // Mark read / unread toggle
    document.getElementById('cmToggleRead').addEventListener('click', function () {
        if (!currentId) return;
        const id = currentId, act = this.dataset.act, next = act === 'mark_read' ? 'read' : 'new';
        postAction(act, id).then(function (res) {
            setStatusUI(id, next);
            if (currentId === id) {
                renderFooter(next);
                const pill = document.getElementById('cmStatusPill');
                pill.className = 'cm-pill ' + next;
                pill.textContent = next;
            }
            if (res && res.counts) applyCounts(res.counts);
        });
    });

    // Delete → confirm, then submit the fallback form (full reload)
    document.getElementById('cmDelete').addEventListener('click', function () {
        if (!currentId) return;
        if (!confirm('Delete this message permanently? This cannot be undone.')) return;
        document.getElementById('cmDeleteId').value = currentId;
        document.getElementById('cmDeleteForm').submit();
    });
})();
</script>

<?php include __DIR__ . '/includes/admin-footer.php'; ?>
