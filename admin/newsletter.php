<?php
/**
 * Admin → Community → Newsletter
 *
 * Manage newsletter subscribers.
 * - View all subscribers (subscribed/unsubscribed)
 * - Add manual subscribers
 * - Export subscriber list
 * - Remove subscribers
 */

require_once __DIR__ . '/includes/auth.php';
admin_require_login(); // enforce login before any output/mutation (security)
require_once __DIR__ . '/../includes/db.php';

$admin_page  = 'newsletter';
$admin_title = 'Newsletter';
$admin_crumbs = [
    ['name' => 'Home',      'url' => url('/admin/')],
    ['name' => 'Community', 'url' => '#'],
    ['name' => 'Newsletter', 'url' => null],
];

/* ────── POST actions ────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['_csrf'] ?? '')) {
        $_SESSION['aqz_flash'] = ['type' => 'error', 'message' => 'Session expired.'];
    } elseif (!db_available()) {
        $_SESSION['aqz_flash'] = ['type' => 'error', 'message' => 'Database is unavailable. Start MySQL and try again.'];
    } else {
        $action = (string) ($_POST['action'] ?? '');

        if ($action === 'add_subscriber') {
            $email = trim((string) ($_POST['email'] ?? ''));
            $name = trim((string) ($_POST['name'] ?? ''));

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $_SESSION['aqz_flash'] = ['type' => 'error', 'message' => 'Invalid email address.'];
            } else {
                $pdo = db();
                try {
                    $pdo->prepare('INSERT INTO newsletter_subscribers (email, name, status) VALUES (?, ?, ?)')
                        ->execute([$email, $name ?: null, 'subscribed']);
                    $_SESSION['aqz_flash'] = ['type' => 'success', 'message' => "✓ {$email} added to newsletter."];
                } catch (PDOException $e) {
                    if (stripos($e->getMessage(), 'duplicate') !== false) {
                        $_SESSION['aqz_flash'] = ['type' => 'error', 'message' => 'Email already subscribed.'];
                    } else {
                        $_SESSION['aqz_flash'] = ['type' => 'error', 'message' => 'Failed to add subscriber.'];
                    }
                }
            }
        } elseif ($action === 'unsubscribe') {
            $id = (int) ($_POST['id'] ?? 0);
            if ($id > 0) {
                $pdo = db();
                $pdo->prepare('UPDATE newsletter_subscribers SET status = ?, unsubscribed_at = NOW() WHERE id = ?')
                    ->execute(['unsubscribed', $id]);
                $_SESSION['aqz_flash'] = ['type' => 'success', 'message' => 'Subscriber unsubscribed.'];
            }
        } elseif ($action === 'resubscribe') {
            $id = (int) ($_POST['id'] ?? 0);
            if ($id > 0) {
                $pdo = db();
                $pdo->prepare('UPDATE newsletter_subscribers SET status = ?, unsubscribed_at = NULL WHERE id = ?')
                    ->execute(['subscribed', $id]);
                $_SESSION['aqz_flash'] = ['type' => 'success', 'message' => 'Subscriber re-subscribed.'];
            }
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            if ($id > 0) {
                $pdo = db();
                $pdo->prepare('DELETE FROM newsletter_subscribers WHERE id = ?')->execute([$id]);
                $_SESSION['aqz_flash'] = ['type' => 'success', 'message' => 'Subscriber deleted.'];
            }
        } elseif ($action === 'export') {
            $pdo = db();
            $rows = $pdo->query('SELECT email, name, status, created_at FROM newsletter_subscribers ORDER BY created_at DESC')->fetchAll();
            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="newsletter-subscribers-' . date('Y-m-d') . '.csv"');
            // Neutralize CSV formula injection: a cell that starts with = + - @
            // (or a control char) is prefixed with an apostrophe so spreadsheet
            // apps treat it as text, not a formula. fputcsv() handles RFC-4180
            // quoting (doubling embedded quotes) which addslashes() did not.
            $csv_safe = function ($v) {
                $v = (string) $v;
                if ($v !== '' && strpbrk($v[0], "=+-@\t\r") !== false) $v = "'" . $v;
                return $v;
            };
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Email', 'Name', 'Status', 'Subscribed Date']);
            foreach ($rows as $r) {
                fputcsv($out, [
                    $csv_safe($r['email']),
                    $csv_safe($r['name'] ?? ''),
                    $csv_safe($r['status']),
                    $csv_safe($r['created_at']),
                ]);
            }
            fclose($out);
            exit;
        }
    }
    header('Location: ' . url('/admin/newsletter.php'));
    exit;
}

/* ────── Read subscribers ────── */
$filter = (string) ($_GET['filter'] ?? 'all');
$search = trim((string) ($_GET['q'] ?? ''));

$subscribers   = [];
$total         = 0;
$subscribed    = 0;
$unsubscribed  = 0;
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
        $where[] = '(email LIKE ? OR name LIKE ?)';
        $params[] = "%{$search}%";
        $params[] = "%{$search}%";
    }

    $where_sql = count($where) > 0 ? 'WHERE ' . implode(' AND ', $where) : '';
    $query = "SELECT * FROM newsletter_subscribers {$where_sql} ORDER BY created_at DESC";
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $subscribers = $stmt->fetchAll();

    // Counts
    $total = $pdo->query('SELECT COUNT(*) FROM newsletter_subscribers')->fetchColumn();
    $subscribed = $pdo->query("SELECT COUNT(*) FROM newsletter_subscribers WHERE status = 'subscribed'")->fetchColumn();
    $unsubscribed = $pdo->query("SELECT COUNT(*) FROM newsletter_subscribers WHERE status = 'unsubscribed'")->fetchColumn();
}

include __DIR__ . '/includes/admin-header.php';
?>

<!-- Stat cards -->
<div class="ad-stats-grid">
    <div class="ad-stat-card stat-1">
        <div class="ad-stat-head"><span class="ad-stat-emoji">📬</span><span class="ad-stat-trend">total</span></div>
        <div class="ad-stat-num"><?= (int) $total ?></div>
        <div class="ad-stat-label">All subscribers</div>
    </div>
    <div class="ad-stat-card stat-2">
        <div class="ad-stat-head"><span class="ad-stat-emoji">✓</span><span class="ad-stat-trend">active</span></div>
        <div class="ad-stat-num"><?= (int) $subscribed ?></div>
        <div class="ad-stat-label">Active</div>
    </div>
    <div class="ad-stat-card stat-3">
        <div class="ad-stat-head"><span class="ad-stat-emoji">🚪</span><span class="ad-stat-trend">out</span></div>
        <div class="ad-stat-num"><?= (int) $unsubscribed ?></div>
        <div class="ad-stat-label">Unsubscribed</div>
    </div>
    <div class="ad-stat-card stat-4">
        <div class="ad-stat-head"><span class="ad-stat-emoji">📊</span><span class="ad-stat-trend">health</span></div>
        <div class="ad-stat-num" style="font-size: 20px;"><?= $total > 0 ? round($subscribed * 100 / $total) : 0 ?>%</div>
        <div class="ad-stat-label">Engagement rate</div>
    </div>
</div>

<!-- Add subscriber panel -->
<div class="ad-panel" style="margin-top: 24px;">
    <header class="ad-panel-head">
        <h2>Add Subscriber</h2>
        <p>Manually add someone to the newsletter list.</p>
    </header>
    <div class="ad-form" style="padding: 22px 28px;">
        <form method="post" action="" style="display: grid; grid-template-columns: 1fr 1fr auto; gap: 12px; align-items: end;">
            <?php csrf_field(); ?>
            <input type="hidden" name="action" value="add_subscriber">
            <div>
                <label class="ad-form-label">Email</label>
                <input class="ad-form-input" type="email" name="email" required placeholder="subscriber@example.com">
            </div>
            <div>
                <label class="ad-form-label">Name (optional)</label>
                <input class="ad-form-input" type="text" name="name" placeholder="John Doe">
            </div>
            <button type="submit" class="ad-btn primary">✉ Add</button>
        </form>
    </div>
</div>

<!-- Filter + Search -->
<div class="ad-panel" style="margin-top: 24px;">
    <div class="ad-form" style="padding: 16px 24px; display: flex; gap: 12px; align-items: center; flex-wrap: wrap;">
        <form method="get" action="" style="display: flex; gap: 8px; flex: 1; min-width: 300px;">
            <input class="ad-form-input" type="text" name="q" placeholder="Search by email or name..."
                   value="<?= htmlspecialchars($search) ?>" style="flex: 1; margin: 0;">
            <button type="submit" class="ad-btn primary" style="padding: 8px 16px;">🔍 Search</button>
            <?php if ($search !== ''): ?>
            <a class="ad-btn" href="?filter=<?= htmlspecialchars($filter) ?>" style="padding: 8px 16px;">Clear</a>
            <?php endif; ?>
        </form>
        <form method="post" action="" style="display: inline;">
            <?php csrf_field(); ?>
            <input type="hidden" name="action" value="export">
            <button type="submit" class="ad-btn" style="padding: 8px 16px;">📥 Export CSV</button>
        </form>
    </div>
</div>

<!-- Filter tabs -->
<div style="display: flex; gap: 8px; margin-top: 14px; border-bottom: 1.5px solid var(--ad-border, #e5e7eb); flex-wrap: wrap;">
    <a class="ad-btn <?= $filter === 'all' ? 'active' : '' ?>" href="?filter=all&q=<?= htmlspecialchars($search) ?>"
       style="background: transparent; border: 0; padding: 10px 12px; font-weight: 600; color: <?= $filter === 'all' ? 'var(--ad-primary)' : 'var(--ad-text-4)' ?>; border-bottom: 2px solid <?= $filter === 'all' ? 'var(--ad-primary)' : 'transparent' ?>; cursor: pointer;">
        All (<?= count($subscribers) ?>)
    </a>
    <a class="ad-btn <?= $filter === 'subscribed' ? 'active' : '' ?>" href="?filter=subscribed&q=<?= htmlspecialchars($search) ?>"
       style="background: transparent; border: 0; padding: 10px 12px; font-weight: 600; color: <?= $filter === 'subscribed' ? '#16a34a' : 'var(--ad-text-4)' ?>; border-bottom: 2px solid <?= $filter === 'subscribed' ? '#16a34a' : 'transparent' ?>; cursor: pointer;">
        Subscribed (<?= (int) $subscribed ?>)
    </a>
    <a class="ad-btn <?= $filter === 'unsubscribed' ? 'active' : '' ?>" href="?filter=unsubscribed&q=<?= htmlspecialchars($search) ?>"
       style="background: transparent; border: 0; padding: 10px 12px; font-weight: 600; color: <?= $filter === 'unsubscribed' ? '#6b7280' : 'var(--ad-text-4)' ?>; border-bottom: 2px solid <?= $filter === 'unsubscribed' ? '#6b7280' : 'transparent' ?>; cursor: pointer;">
        Unsubscribed (<?= (int) $unsubscribed ?>)
    </a>
</div>

<!-- Subscribers table -->
<div class="ad-table-wrap" style="margin-top: 14px;">
    <?php if (empty($subscribers)): ?>
        <p style="padding: 32px; text-align: center; color: var(--ad-text-4);">
            <?= $search !== '' ? '🔍 No subscribers match your search.' : '📭 No subscribers yet.' ?>
        </p>
    <?php else: ?>
    <table class="ad-table">
        <thead>
            <tr>
                <th style="width: 40px; text-align: center;">Status</th>
                <th style="width: 50%;">Email & Name</th>
                <th style="width: 120px; text-align: center;">Subscribed</th>
                <th style="width: 100px; text-align: center;">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($subscribers as $sub): ?>
            <tr>
                <td style="text-align: center;">
                    <span style="display: inline-block; width: 32px; height: 32px; border-radius: 50%; background: <?= $sub['status'] === 'subscribed' ? 'rgba(22,163,74,0.12)' : 'rgba(107,114,128,0.12)' ?>; color: <?= $sub['status'] === 'subscribed' ? '#16a34a' : '#6b7280' ?>; font-weight: 700; font-size: 12px; line-height: 32px; text-align: center;">
                        <?= $sub['status'] === 'subscribed' ? '✓' : '✕' ?>
                    </span>
                </td>
                <td>
                    <strong><?= htmlspecialchars($sub['email']) ?></strong>
                    <?php if ($sub['name']): ?><br><small style="color: var(--ad-text-4);"><?= htmlspecialchars($sub['name']) ?></small><?php endif; ?>
                </td>
                <td style="text-align: center; font-size: 12px; color: var(--ad-text-4);">
                    <?= date('M j, Y', strtotime($sub['created_at'])) ?>
                </td>
                <td style="text-align: center;">
                    <?php if ($sub['status'] === 'subscribed'): ?>
                    <button type="button" class="ad-btn" style="padding: 4px 8px; font-size: 11px; color: #6b7280;" onclick="unsubscribe(<?= (int) $sub['id'] ?>)">Unsubscribe</button>
                    <?php else: ?>
                    <button type="button" class="ad-btn" style="padding: 4px 8px; font-size: 11px; color: #16a34a;" onclick="resubscribe(<?= (int) $sub['id'] ?>)">Re-subscribe</button>
                    <?php endif; ?>
                    <button type="button" class="ad-btn" style="padding: 4px 8px; font-size: 11px; color: #b91c1c;" onclick="deleteSubscriber(<?= (int) $sub['id'] ?>)">Delete</button>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<!-- Action forms (hidden) -->
<?php foreach ($subscribers as $sub): ?>
<form id="unsubscribe_<?= (int) $sub['id'] ?>" method="post" action="" style="display: none;">
    <?php csrf_field(); ?>
    <input type="hidden" name="action" value="unsubscribe">
    <input type="hidden" name="id" value="<?= (int) $sub['id'] ?>">
</form>
<form id="resubscribe_<?= (int) $sub['id'] ?>" method="post" action="" style="display: none;">
    <?php csrf_field(); ?>
    <input type="hidden" name="action" value="resubscribe">
    <input type="hidden" name="id" value="<?= (int) $sub['id'] ?>">
</form>
<form id="delete_<?= (int) $sub['id'] ?>" method="post" action="" style="display: none;">
    <?php csrf_field(); ?>
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" value="<?= (int) $sub['id'] ?>">
</form>
<?php endforeach; ?>

<script>
function unsubscribe(id) {
    if (confirm('Unsubscribe this email?')) {
        document.getElementById('unsubscribe_' + id).submit();
    }
}

function resubscribe(id) {
    if (confirm('Re-subscribe this email?')) {
        document.getElementById('resubscribe_' + id).submit();
    }
}

function deleteSubscriber(id) {
    if (confirm('Delete this subscriber permanently?')) {
        document.getElementById('delete_' + id).submit();
    }
}
</script>

<?php include __DIR__ . '/includes/admin-footer.php'; ?>
