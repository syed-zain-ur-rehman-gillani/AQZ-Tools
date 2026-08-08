<?php
/**
 * Direct database fix - creates newsletter_subscribers table
 */

// Direct connection to avoid bootstrap logic
$pdo = new PDO(
    'mysql:host=localhost;dbname=aqztools;charset=utf8mb4',
    'root',
    '',
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]
);

try {
    // Check if table exists
    $result = $pdo->query("SHOW TABLES LIKE 'newsletter_subscribers'")->fetch();

    if ($result) {
        echo "✓ Table already exists!\n";
    } else {
        echo "Creating newsletter_subscribers table...\n";

        $pdo->exec(<<<'SQL'
CREATE TABLE `newsletter_subscribers` (
    `id`                INT UNSIGNED  NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `email`             VARCHAR(255)  NOT NULL UNIQUE,
    `name`              VARCHAR(128)  DEFAULT NULL,
    `status`            ENUM('subscribed','unsubscribed') NOT NULL DEFAULT 'subscribed',
    `created_at`        TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    `unsubscribed_at`   TIMESTAMP     DEFAULT NULL,
    INDEX `idx_email`   (`email`),
    INDEX `idx_status`  (`status`),
    INDEX `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );

        echo "✓ Table created successfully!\n";
    }

    // Verify
    $count = $pdo->query("SELECT COUNT(*) FROM newsletter_subscribers")->fetchColumn();
    echo "✓ Verified: table has $count rows\n";

    // Redirect
    require_once __DIR__ . '/includes/config.php';
    header('Location: ' . BASE_PATH . '/admin/newsletter.php');
    exit;

} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    echo "Database: aqztools\n";
    echo "Host: localhost\n";
    echo "User: root\n";
}
?>
