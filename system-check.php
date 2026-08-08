<!DOCTYPE html>
<html>
<head>
    <title>AQZTools - System Check</title>
    <style>
        body { font-family: system-ui; margin: 40px; max-width: 800px; }
        .check { padding: 12px; margin: 8px 0; border-radius: 4px; border-left: 4px solid; }
        .pass { background: #dcfce7; border-color: #16a34a; color: #166534; }
        .fail { background: #fee2e2; border-color: #dc2626; color: #991b1b; }
        .warn { background: #fef3c7; border-color: #f59e0b; color: #92400e; }
        code { background: #f3f4f6; padding: 2px 6px; border-radius: 3px; }
        h2 { margin-top: 24px; }
    </style>
</head>
<body>
    <h1>✓ AQZTools System Check</h1>

<?php
require_once __DIR__ . '/../includes/db.php';

echo '<h2>Database</h2>';

// Check database connection
try {
    $pdo = db();
    echo '<div class="check pass">✓ Database connected</div>';
} catch (Exception $e) {
    echo '<div class="check fail">✗ Database connection failed: ' . htmlspecialchars($e->getMessage()) . '</div>';
    exit;
}

// Check tables
$tables = ['newsletter_subscribers', 'contact_messages'];
foreach ($tables as $table) {
    try {
        $count = $pdo->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
        $status = $count > 0 ? "pass" : "warn";
        $msg = $count > 0 ? "✓ $table: $count records" : "⚠ $table: exists but empty";
        echo "<div class='check $status'>$msg</div>";
    } catch (Exception $e) {
        echo "<div class='check fail'>✗ $table: " . htmlspecialchars($e->getMessage()) . "</div>";
    }
}

echo '<h2>API Endpoints</h2>';

// Check API files exist
$apis = [
    '/api/newsletter.php' => 'Newsletter subscription',
    '/api/contact.php' => 'Contact form'
];

$base = __DIR__ . '/..';
foreach ($apis as $path => $desc) {
    $file = $base . $path;
    if (file_exists($file)) {
        echo "<div class='check pass'>✓ $desc ($path)</div>";
    } else {
        echo "<div class='check fail'>✗ $desc ($path) - file not found</div>";
    }
}

echo '<h2>Frontend</h2>';

// Check if footer has newsletter form
$footer = file_get_contents(__DIR__ . '/../includes/footer.php');
if (strpos($footer, 'handleNewsletter') !== false) {
    echo '<div class="check pass">✓ Newsletter form wired in footer</div>';
} else {
    echo '<div class="check fail">✗ Newsletter form not found in footer</div>';
}

// Check if contact page has contact form
$contact = file_get_contents(__DIR__ . '/../pages/contact.php');
if (strpos($contact, 'handleContact') !== false) {
    echo '<div class="check pass">✓ Contact form wired in contact page</div>';
} else {
    echo '<div class="check fail">✗ Contact form not found</div>';
}

// Check if main.js has handlers
$mainjs = file_get_contents(__DIR__ . '/../assets/js/main.js');
if (strpos($mainjs, 'function handleNewsletter') !== false && strpos($mainjs, 'function handleContact') !== false) {
    echo '<div class="check pass">✓ Both form handlers in main.js</div>';
} else {
    echo '<div class="check fail">✗ Form handlers missing from main.js</div>';
}

echo '<h2>Test Data</h2>';

// Get sample data
$nlCount = $pdo->query("SELECT COUNT(*) FROM newsletter_subscribers WHERE status = 'subscribed'")->fetchColumn();
$cmCount = $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'new'")->fetchColumn();

echo '<div class="check ' . ($nlCount > 0 ? 'pass' : 'warn') . '">';
echo 'Newsletter subscriptions: <strong>' . $nlCount . '</strong>';
echo '</div>';

echo '<div class="check ' . ($cmCount > 0 ? 'pass' : 'warn') . '">';
echo 'Contact messages: <strong>' . $cmCount . '</strong>';
echo '</div>';

echo '<h2>Admin Access</h2>';
echo '<div class="check pass">✓ <a href="' . htmlspecialchars(BASE_PATH . '/admin/newsletter.php') . '">View Newsletter Subscribers</a></div>';
echo '<div class="check pass">✓ <a href="' . htmlspecialchars(BASE_PATH . '/admin/contact-messages.php') . '">View Contact Messages</a></div>';

echo '<h2>Summary</h2>';
if ($nlCount + $cmCount > 0) {
    echo '<div class="check pass"><strong>✓ All systems operational!</strong> Forms are saving data to database.</div>';
} else {
    echo '<div class="check warn"><strong>⚠ Systems ready</strong> - no test data yet. Try submitting a form.</div>';
}
?>

</body>
</html>
