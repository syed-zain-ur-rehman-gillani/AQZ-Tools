<?php
/**
 * AQZTools — database connection + schema bootstrap.
 *
 * On first call, db() lazily opens a PDO connection to MySQL/MariaDB. If the
 * `aqztools` database doesn't exist yet, we create it. If the schema files
 * (database/aqztools.sql) haven't been applied yet, we apply them.
 *
 * If MySQL itself isn't reachable (e.g. dev machine with the service stopped),
 * db_available() returns false so call sites can gracefully fall back to the
 * old JSON files. This keeps the site usable even before MySQL is set up.
 *
 * Override DB_HOST / DB_USER / DB_PASS via includes/config.local.php (not
 * checked into source) for production.
 */

require_once __DIR__ . '/config.php';

if (!defined('DB_HOST')) {
    define('DB_HOST', 'localhost');
    define('DB_NAME', 'aqztools');
    define('DB_USER', 'root');
    define('DB_PASS', '');
    define('DB_CHARSET', 'utf8mb4');
}

define('AQZ_SCHEMA_FILE', __DIR__ . '/../database/aqztools.sql');

/**
 * Lazy-connect to MySQL. Creates the database + applies the schema on first
 * call. Returns the same PDO instance for the rest of the request.
 *
 * Throws PDOException if MySQL isn't running or credentials are wrong — call
 * sites that need a softer failure should use db_available() first.
 */
function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;

    // First connect WITHOUT picking a database so we can CREATE DATABASE if needed.
    $bootstrap_dsn = sprintf('mysql:host=%s;charset=%s', DB_HOST, DB_CHARSET);
    $opts = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    $bootstrap = new PDO($bootstrap_dsn, DB_USER, DB_PASS, $opts);
    $bootstrap->exec(
        'CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '`'
        . ' DEFAULT CHARACTER SET ' . DB_CHARSET
        . ' DEFAULT COLLATE utf8mb4_unicode_ci'
    );
    unset($bootstrap);

    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $opts);

    // Apply schema if our marker table is missing (categories is the canonical first table).
    db_ensure_schema($pdo);

    return $pdo;
}

/**
 * True if MySQL is reachable AND the aqztools schema has been initialised.
 * Use this to gate code paths that should fall back to JSON files when the
 * database is unavailable (dev environments without MySQL, fresh installs).
 */
function db_available(): bool {
    static $cached = null;
    if ($cached !== null) return $cached;

    try {
        db();
        $cached = true;
    } catch (Throwable $e) {
        $cached = false;
    }
    return $cached;
}

/**
 * Apply database/aqztools.sql when the schema hasn't been initialised yet.
 * Idempotent: every CREATE TABLE uses IF NOT EXISTS, so this is safe to run
 * on every connect (it's also fast — a single SHOW TABLES query).
 */
function db_ensure_schema(PDO $pdo): void {
    $row = $pdo->query("SHOW TABLES LIKE 'categories'")->fetch();
    if ($row) return;

    if (!is_file(AQZ_SCHEMA_FILE)) {
        throw new RuntimeException('Schema file missing: ' . AQZ_SCHEMA_FILE);
    }

    $sql = file_get_contents(AQZ_SCHEMA_FILE);

    // Strip comments + split on semicolons. PDO::exec() can run multiple
    // statements but errors are easier to attribute one-at-a-time.
    $stripped = preg_replace('/^--.*$/m', '', $sql);
    $statements = array_filter(array_map('trim', explode(';', $stripped)));

    foreach ($statements as $stmt) {
        if ($stmt === '') continue;
        $pdo->exec($stmt);
    }
}

/**
 * Seed a table from a JSON file when the table is empty. Returns the number
 * of rows inserted. Safe to call repeatedly — no-op once the table has rows.
 *
 * $json_path: absolute path to the JSON file
 * $importer:  callable($pdo, $decoded_json) → int rows inserted
 */
function db_seed_from_json(string $table, string $json_path, callable $importer): int {
    if (!db_available()) return 0;
    $pdo = db();
    $count = (int) $pdo->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
    if ($count > 0) return 0;
    if (!is_file($json_path)) return 0;
    $raw = file_get_contents($json_path);
    $decoded = json_decode((string) $raw, true);
    if (!is_array($decoded)) return 0;
    return (int) $importer($pdo, $decoded);
}

/**
 * Row counts for every aqztools table — used by the Database admin page.
 */
function db_table_counts(): array {
    if (!db_available()) return [];
    $tables = ['categories','posts','tools','pages','comments','settings','contact_messages','newsletter_subscribers',
               'analytics_days','analytics_pages','analytics_referers'];
    $out = [];
    foreach ($tables as $t) {
        try {
            $out[$t] = (int) db()->query("SELECT COUNT(*) FROM `{$t}`")->fetchColumn();
        } catch (Throwable) {
            $out[$t] = null;
        }
    }
    return $out;
}

/**
 * Approximate database size in bytes. Reads from information_schema, which
 * is fast even on large schemas.
 */
function db_size_bytes(): int {
    if (!db_available()) return 0;
    $stmt = db()->prepare(
        'SELECT COALESCE(SUM(data_length + index_length), 0) AS bytes
           FROM information_schema.tables WHERE table_schema = ?'
    );
    $stmt->execute([DB_NAME]);
    return (int) $stmt->fetchColumn();
}

function db_format_bytes(int $bytes): string {
    if ($bytes < 1024)        return $bytes . ' B';
    if ($bytes < 1048576)     return number_format($bytes / 1024, 1) . ' KB';
    if ($bytes < 1073741824)  return number_format($bytes / 1048576, 1) . ' MB';
    return number_format($bytes / 1073741824, 2) . ' GB';
}

/**
 * Dump a PHP value to a pretty JSON file. Returns true if the file was
 * written. Used by the admin Database tools to export the live DB back to
 * the legacy `database/*.json` shape (for backups / git tracking).
 */
function db_write_json_file(string $path, $value): bool {
    $dir = dirname($path);
    if (!is_dir($dir)) @mkdir($dir, 0775, true);
    $json = json_encode(
        $value,
        JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
    );
    return file_put_contents($path, $json, LOCK_EX) !== false;
}

/**
 * Export every entity from MySQL back to its legacy `database/*.json` file.
 * Returns a map of friendly-name → bytes-written so the admin can render a
 * report. Lets the user keep JSON files as a git-tracked backup of the DB.
 */
function db_export_all_to_json(): array {
    if (!db_available()) return [];
    require_once __DIR__ . '/functions.php';
    require_once __DIR__ . '/settings.php';
    require_once __DIR__ . '/analytics.php';

    $base = __DIR__ . '/../database/';
    $report = [];

    // Categories — cats_load returns the legacy nested shape
    if (db_write_json_file($base . 'categories.json', cats_load())) {
        $report['categories'] = filesize($base . 'categories.json');
    }

    // Posts — read directly so we get the full body/sections (not just metadata)
    $rows = db()->query('SELECT * FROM posts ORDER BY published_at DESC')->fetchAll();
    $posts_legacy = array_map('_post_row_to_legacy', $rows);
    if (db_write_json_file($base . 'posts.json', $posts_legacy)) {
        $report['posts'] = filesize($base . 'posts.json');
    }

    // Tools (keyed by id)
    if (db_write_json_file($base . 'tools.json', tools_load())) {
        $report['tools'] = filesize($base . 'tools.json');
    }

    // Pages (keyed by id)
    if (db_write_json_file($base . 'pages.json', pages_load())) {
        $report['pages'] = filesize($base . 'pages.json');
    }

    // Comments — keyed by post_slug, list of records
    $comments_by_post = comments_load();
    if (db_write_json_file($base . 'comments.json', $comments_by_post)) {
        $report['comments'] = filesize($base . 'comments.json');
    }

    // Settings — only the override map (what's actually in the table), not the
    // merged-with-defaults view. That keeps the JSON file faithful to the DB.
    $rows = db()->query('SELECT name, value FROM settings')->fetchAll();
    $overrides = [];
    foreach ($rows as $r) {
        $decoded = json_decode((string) $r['value'], true);
        $overrides[$r['name']] = $decoded;
    }
    if (db_write_json_file($base . 'settings.json', $overrides)) {
        $report['settings'] = filesize($base . 'settings.json');
    }

    // Analytics
    $visits = analytics_data();
    if (db_write_json_file($base . 'visits.json', $visits)) {
        $report['analytics'] = filesize($base . 'visits.json');
    }

    return $report;
}

/**
 * Force a re-import from JSON for every entity that has a JSON seed file.
 * Truncates each table first so this is safe to call after schema changes
 * or to recover from a partial migration. Returns rows-imported per entity.
 */
function db_import_all_from_json(): array {
    if (!db_available()) return [];
    require_once __DIR__ . '/functions.php';
    require_once __DIR__ . '/settings.php';
    require_once __DIR__ . '/analytics.php';
    $pdo = db();
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');

    $report = [];

    $pdo->exec('TRUNCATE TABLE categories');
    unset($GLOBALS['__aqz_cats_cache']);
    $report['categories'] = cats_seed_from_json();

    $pdo->exec('TRUNCATE TABLE posts');
    unset($GLOBALS['__aqz_posts_cache']);
    $report['posts'] = posts_seed_from_json();

    $pdo->exec('TRUNCATE TABLE tools');
    unset($GLOBALS['__aqz_tools_cache']);
    $report['tools'] = tools_seed_from_json();

    $pdo->exec('TRUNCATE TABLE pages');
    unset($GLOBALS['__aqz_pages_cache']);
    $report['pages'] = pages_seed_from_json();

    $pdo->exec('TRUNCATE TABLE comments');
    unset($GLOBALS['__aqz_comments_cache']);
    $report['comments'] = comments_seed_from_json();

    $pdo->exec('TRUNCATE TABLE settings');
    unset($GLOBALS['__aqz_settings_cache']);
    $report['settings'] = settings_seed_from_json();

    // Analytics — the seeder takes a $pdo and is gated on the days table being empty.
    $pdo->exec('TRUNCATE TABLE analytics_days');
    $pdo->exec('TRUNCATE TABLE analytics_pages');
    $pdo->exec('TRUNCATE TABLE analytics_referers');
    unset($GLOBALS['__aqz_visits_cache']);
    if (function_exists('analytics_seed_from_json')) {
        analytics_seed_from_json($pdo);
        $report['analytics'] = (int) $pdo->query('SELECT COUNT(*) FROM analytics_days')->fetchColumn();
    }

    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    return $report;
}

/**
 * Truncate all aqztools tables. FK checks toggled so the categories
 * self-reference doesn't block. Caller is responsible for re-seeding.
 */
function db_reset_all(): bool {
    if (!db_available()) return false;
    $pdo = db();
    try {
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        foreach (['analytics_referers','analytics_pages','analytics_days',
                  'comments','pages','tools','posts','categories','settings'] as $t) {
            $pdo->exec("TRUNCATE TABLE `{$t}`");
        }
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    } catch (Throwable $e) {
        return false;
    }
    // Bust every per-request cache.
    foreach (['__aqz_cats_cache','__aqz_posts_cache','__aqz_tools_cache',
              '__aqz_pages_cache','__aqz_comments_cache','__aqz_settings_cache',
              '__aqz_visits_cache'] as $k) {
        unset($GLOBALS[$k]);
    }
    return true;
}
