<!DOCTYPE html>
<html>
<head>
    <title>AQZTools - Database Fix</title>
    <style>
        body { font-family: system-ui; margin: 40px; max-width: 600px; }
        .msg { padding: 12px; margin: 8px 0; border-radius: 4px; }
        .success { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
        .error { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
        .info { background: #dbeafe; color: #1e3a8a; border: 1px solid #93c5fd; }
        code { background: #f3f4f6; padding: 2px 6px; border-radius: 3px; }
    </style>
</head>
<body>
    <h1>AQZTools Database Repair</h1>

<?php
set_error_handler(function($errno, $errstr) {
    echo '<div class="msg error">PHP Error: ' . htmlspecialchars($errstr) . '</div>';
});

try {
    echo '<div class="msg info">Step 1: Connecting to MySQL...</div>';

    // Connect to MySQL (without database selection first)
    $mysql = new PDO(
        'mysql:host=localhost;charset=utf8mb4',
        'root',
        '',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    echo '<div class="msg success">✓ MySQL connection OK</div>';

    // Create database if needed
    echo '<div class="msg info">Step 2: Creating database...</div>';
    $mysql->exec('CREATE DATABASE IF NOT EXISTS `aqztools` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    echo '<div class="msg success">✓ Database exists</div>';

    // Switch to our database
    echo '<div class="msg info">Step 3: Switching to aqztools database...</div>';
    $pdo = new PDO(
        'mysql:host=localhost;dbname=aqztools;charset=utf8mb4',
        'root',
        '',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    echo '<div class="msg success">✓ Connected to aqztools</div>';

    // Create newsletter_subscribers table
    echo '<div class="msg info">Step 4: Creating newsletter_subscribers table...</div>';

    $pdo->exec('DROP TABLE IF EXISTS `newsletter_subscribers`');

    $pdo->exec(<<<'SQL'
CREATE TABLE `newsletter_subscribers` (
    `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `email`           VARCHAR(255) NOT NULL UNIQUE,
    `name`            VARCHAR(128),
    `status`          ENUM('subscribed','unsubscribed') NOT NULL DEFAULT 'subscribed',
    `created_at`      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `unsubscribed_at` TIMESTAMP NULL DEFAULT NULL,
    INDEX `idx_email`   (`email`),
    INDEX `idx_status`  (`status`),
    INDEX `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL
    );

    echo '<div class="msg success">✓ Table created</div>';

    // Verify
    echo '<div class="msg info">Step 5: Verifying table...</div>';
    $count = $pdo->query("SELECT COUNT(*) FROM newsletter_subscribers")->fetchColumn();
    echo '<div class="msg success">✓ Table verified with ' . $count . ' rows</div>';

    echo '<div class="msg success"><strong>✓✓✓ All fixes complete!</strong></div>';
    echo '<p>Redirecting to newsletter admin in 3 seconds...</p>';
    require_once __DIR__ . '/includes/config.php';
    $admin_url = BASE_PATH . '/admin/newsletter.php';
    echo '<p><a href="' . htmlspecialchars($admin_url) . '">Or click here to go now</a></p>';

    ?>
    <script>
        setTimeout(() => {
            window.location = <?php echo json_encode($admin_url); ?>;
        }, 3000);
    </script>
    <?php

} catch (Exception $e) {
    echo '<div class="msg error"><strong>✗ Error:</strong><br>' . htmlspecialchars($e->getMessage()) . '</div>';
    echo '<div class="msg info"><strong>Debug info:</strong><br>';
    echo 'Host: localhost<br>';
    echo 'Database: aqztools<br>';
    echo 'User: root<br>';
    echo 'PHP: ' . phpversion() . '<br>';
    echo 'PDO: ' . (extension_loaded('PDO') ? 'loaded' : 'NOT loaded') . '<br>';
    echo '</div>';
}
?>
</body>
</html>
