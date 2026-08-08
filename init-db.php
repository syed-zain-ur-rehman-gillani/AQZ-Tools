<?php
/**
 * Full database initialization - creates database + all tables
 */

try {
    // 1. Bootstrap connection (creates database if needed)
    $bootstrap = new PDO(
        'mysql:host=localhost;charset=utf8mb4',
        'root',
        '',
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]
    );

    $bootstrap->exec('CREATE DATABASE IF NOT EXISTS `aqztools`
        DEFAULT CHARACTER SET utf8mb4
        DEFAULT COLLATE utf8mb4_unicode_ci');

    echo "✓ Database created/exists\n";
    unset($bootstrap);

    // 2. Connect to database
    $pdo = new PDO(
        'mysql:host=localhost;dbname=aqztools;charset=utf8mb4',
        'root',
        '',
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );

    echo "✓ Connected to aqztools\n";

    // 3. Read and execute schema file
    $schema_file = __DIR__ . '/database/aqztools.sql';
    if (!file_exists($schema_file)) {
        throw new Exception("Schema file not found: $schema_file");
    }

    $sql = file_get_contents($schema_file);

    // Remove comments and split on semicolons
    $sql = preg_replace('/^--.*$/m', '', $sql);
    $statements = array_filter(array_map('trim', explode(';', $sql)));

    $count = 0;
    foreach ($statements as $stmt) {
        if (trim($stmt) === '') continue;
        $pdo->exec($stmt);
        $count++;
    }

    echo "✓ Applied $count SQL statements\n";

    // 4. Verify newsletter_subscribers table exists
    $result = $pdo->query("SHOW TABLES LIKE 'newsletter_subscribers'")->fetch();
    if ($result) {
        echo "✓ newsletter_subscribers table verified\n";
    } else {
        throw new Exception("newsletter_subscribers table was not created");
    }

    echo "\n✓✓✓ All fixed! Redirecting...\n";
    header('Location: /AQZ-Tools/admin/newsletter.php');
    exit;

} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    echo "\nDebug info:\n";
    echo "- PHP: " . phpversion() . "\n";
    echo "- MySQL extension: " . (extension_loaded('PDO') ? 'loaded' : 'NOT loaded') . "\n";
    echo "- Host: localhost\n";
    echo "- User: root\n";
}
?>
