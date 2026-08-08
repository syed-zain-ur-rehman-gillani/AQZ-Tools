<?php
/**
 * AQZTools simple local analytics.
 *
 * File-backed pageview counter that writes to database/visits.json. Designed
 * to be cheap (no DB), bot-aware, and self-trimming — keeps the last 90 days
 * of per-day buckets and the top 200 pages / 100 referers.
 *
 * The dashboard reads from this; Google Analytics (when configured) runs
 * alongside it via gtag.js and is independent of these helpers.
 *
 * Schema (database/visits.json):
 *   {
 *     "days":    { "2026-05-07": 42, ... },          // total visits per day
 *     "pages":   { "/zakat-calculator.php": 18, ... }, // total per path
 *     "referers":{ "google.com": 9, ... },           // total per referer host
 *     "recent":  ["2026-05-07T14:22:11+00:00 /path", ...] // last 25 hits
 *   }
 */

if (!defined('AQZ_ANALYTICS_LOADED')) {
    define('AQZ_ANALYTICS_LOADED', true);

    require_once __DIR__ . '/settings.php';
    require_once __DIR__ . '/db.php';

    define('AQZ_VISITS_FILE', __DIR__ . '/../database/visits.json');

    /**
     * Record one pageview for the current request. Safe to call multiple
     * times — debounces by IP+path within 60s so a refresh hammer doesn't
     * inflate counts. Skips bots and admin paths.
     *
     * Caller passes the public path (e.g. "/zakat-calculator.php"). Defaults
     * to the current REQUEST_URI minus query string.
     */
    function analytics_track($path = null) {
        if (!setting('analytics.track_visits', true)) return;

        // Build path from REQUEST_URI when not supplied
        if ($path === null) {
            $path = (string) ($_SERVER['REQUEST_URI'] ?? '/');
            $q = strpos($path, '?');
            if ($q !== false) $path = substr($path, 0, $q);
        }

        // Strip the BASE_PATH prefix so /aqz-tools/blog.php is logged as /blog.php
        if (defined('BASE_PATH') && BASE_PATH !== '' && strpos($path, BASE_PATH) === 0) {
            $path = substr($path, strlen(BASE_PATH));
            if ($path === '' || $path[0] !== '/') $path = '/' . $path;
        }

        // Normalise duplicate spellings of the same logical page so view counts
        // don't split across variants (/ vs /index.php, /blog vs /blog.php).
        if ($path === '' || $path === '/index.php') $path = '/';
        if (str_ends_with($path, '/index.php'))      $path = substr($path, 0, -9); // ".../index.php" → ".../"
        if ($path === '/blog.php')                   $path = '/blog';

        // Skip admin and api hits
        if (preg_match('#^/(admin|api)(/|$)#i', $path)) return;
        // Skip static assets that occasionally PHP-route through here
        if (preg_match('#\.(css|js|png|jpg|jpeg|gif|svg|webp|ico|map|woff2?|ttf|eot)$#i', $path)) return;

        // Bot filter
        $ua  = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
        $pat = (string) setting('analytics.bot_ua_pattern', '');
        if ($pat !== '' && @preg_match($pat, $ua)) return;

        // 60s dedupe per IP+path via a tiny session cookie of recent hits
        $ip   = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
        $key  = md5($ip . '|' . $path);
        $now  = time();
        $cookie = $_COOKIE['aqz_v'] ?? '';
        $seen   = [];
        if ($cookie !== '' && is_string($cookie)) {
            $decoded = @json_decode($cookie, true);
            if (is_array($decoded)) $seen = $decoded;
        }
        // Drop entries older than 60s
        $seen = array_filter($seen, fn($t) => is_int($t) && ($now - $t) < 60);
        if (isset($seen[$key])) return; // already counted this IP+path recently
        $seen[$key] = $now;
        // Re-emit cookie (only if headers haven't been sent yet)
        if (!headers_sent()) {
            $base_path = defined('BASE_PATH') ? (BASE_PATH ?: '/') : '/';
            @setcookie('aqz_v', json_encode($seen), [
                'expires'  => $now + 120,
                'path'     => $base_path,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }

        // DB-backed counting with proper de-duplication.
        //
        // A "view" is counted once per unique visitor per page per day, and a
        // "visit" (the daily total) once per unique visitor per day. The visitor
        // is identified by a salted hash of IP + User-Agent — the closest thing
        // to a device fingerprint a web server can see (client MAC addresses are
        // never sent over the internet). This means refreshing a page any number
        // of times in a day adds at most one view; the same visitor returning
        // tomorrow is counted fresh.
        if (db_available()) {
            try {
                $pdo = db();
                analytics_seed_from_json($pdo);
                analytics_ensure_seen_table($pdo);

                $today = date('Y-m-d');
                $ipua  = ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0') . '|' . ($_SERVER['HTTP_USER_AGENT'] ?? '');
                $visitor_sig = hash('sha256', 'aqzv1|' . $ipua);              // per-visitor
                $page_sig    = hash('sha256', 'aqzv1|' . $ipua . '|' . $path); // per-visitor-per-page

                $seen = $pdo->prepare('INSERT IGNORE INTO analytics_seen (day, sig) VALUES (:d, :s)');

                // First view of THIS page by THIS visitor today? → +1 page view.
                $seen->execute([':d' => $today, ':s' => $page_sig]);
                if ($seen->rowCount() === 1) {
                    $pdo->prepare(
                        'INSERT INTO analytics_pages (path, count) VALUES (:p, 1)
                         ON DUPLICATE KEY UPDATE count = count + 1'
                    )->execute([':p' => $path]);
                }

                // First hit ANYWHERE by THIS visitor today? → +1 daily visit (+ referer).
                $seen->execute([':d' => $today, ':s' => $visitor_sig]);
                if ($seen->rowCount() === 1) {
                    $pdo->prepare(
                        'INSERT INTO analytics_days (day, count) VALUES (:d, 1)
                         ON DUPLICATE KEY UPDATE count = count + 1'
                    )->execute([':d' => $today]);

                    // Referer host (excluding own host) — counted once per visit.
                    $ref = (string) ($_SERVER['HTTP_REFERER'] ?? '');
                    if ($ref !== '') {
                        $host = parse_url($ref, PHP_URL_HOST) ?: '';
                        $self = parse_url((string) ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST)
                            ?: (string) ($_SERVER['HTTP_HOST'] ?? '');
                        if ($host !== '' && stripos($host, $self) === false) {
                            if (stripos($host, 'www.') === 0) $host = substr($host, 4);
                            $pdo->prepare(
                                'INSERT INTO analytics_referers (host, count) VALUES (:h, 1)
                                 ON DUPLICATE KEY UPDATE count = count + 1'
                            )->execute([':h' => $host]);
                        }
                    }
                }

                unset($GLOBALS['__aqz_visits_cache']);
                return;
            } catch (Throwable $e) {
                // Fall through to JSON path below
            }
        }

        // JSON fallback (dev without MySQL) — keeps visits.json behaviour intact.
        $dir = dirname(AQZ_VISITS_FILE);
        if (!is_dir($dir)) @mkdir($dir, 0775, true);

        $fh = @fopen(AQZ_VISITS_FILE, 'c+');
        if (!$fh) return;
        @flock($fh, LOCK_EX);
        $raw  = stream_get_contents($fh);
        $data = json_decode((string) $raw, true);
        if (!is_array($data)) $data = [];
        $data['days']     = $data['days']     ?? [];
        $data['pages']    = $data['pages']    ?? [];
        $data['referers'] = $data['referers'] ?? [];
        $data['recent']   = $data['recent']   ?? [];

        $today = date('Y-m-d');
        $data['days'][$today] = ($data['days'][$today] ?? 0) + 1;
        $data['pages'][$path] = ($data['pages'][$path] ?? 0) + 1;

        $ref = (string) ($_SERVER['HTTP_REFERER'] ?? '');
        if ($ref !== '') {
            $host = parse_url($ref, PHP_URL_HOST) ?: '';
            $self = parse_url((string) ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST) ?: (string) ($_SERVER['HTTP_HOST'] ?? '');
            if ($host !== '' && stripos($host, $self) === false) {
                if (stripos($host, 'www.') === 0) $host = substr($host, 4);
                $data['referers'][$host] = ($data['referers'][$host] ?? 0) + 1;
            }
        }
        array_unshift($data['recent'], date('c') . ' ' . $path);
        if (count($data['recent']) > 25) $data['recent'] = array_slice($data['recent'], 0, 25);
        if (count($data['days']) > 90)     { ksort($data['days']); $data['days'] = array_slice($data['days'], -90, null, true); }
        if (count($data['pages']) > 200)   { arsort($data['pages']); $data['pages'] = array_slice($data['pages'], 0, 200, true); }
        if (count($data['referers']) > 100){ arsort($data['referers']); $data['referers'] = array_slice($data['referers'], 0, 100, true); }

        ftruncate($fh, 0);
        rewind($fh);
        fwrite($fh, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        @flock($fh, LOCK_UN);
        fclose($fh);
    }

    /**
     * Ensure the per-day de-dup table exists. `sig` is a sha256 hex string
     * (ascii, 64 bytes) of the visitor/page fingerprint; (day, sig) is unique
     * so INSERT IGNORE tells us whether this was the first hit today. Only
     * today's rows matter, so older rows are trimmed occasionally to keep the
     * table tiny. Memoized per request.
     */
    function analytics_ensure_seen_table(PDO $pdo): void {
        static $done = false;
        if ($done) return;
        $done = true;
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS analytics_seen (
                day DATE NOT NULL,
                sig CHAR(64) CHARACTER SET ascii NOT NULL,
                PRIMARY KEY (day, sig)
             ) ENGINE=InnoDB'
        );
        // Housekeeping: drop everything older than today (~1 in 20 requests).
        // Uses PHP's date (not MySQL CURDATE()) so it agrees with the day value
        // rows are written under — the two can differ when PHP and MySQL run in
        // different timezones, which would otherwise trim TODAY's dedup rows.
        if (mt_rand(1, 20) === 1) {
            try {
                $pdo->prepare('DELETE FROM analytics_seen WHERE day < :today')
                    ->execute([':today' => date('Y-m-d')]);
            } catch (Throwable $e) { /* non-critical */ }
        }
    }

    /**
     * One-time importer for visits.json → analytics_days / analytics_pages /
     * analytics_referers. Each table seeds independently because they're
     * separate counter tables.
     */
    function analytics_seed_from_json(PDO $pdo): void {
        if (!is_file(AQZ_VISITS_FILE)) return;

        // Use the first table's emptiness as the marker for the whole import.
        $marker = (int) $pdo->query('SELECT COUNT(*) FROM analytics_days')->fetchColumn();
        if ($marker > 0) return;

        $raw = file_get_contents(AQZ_VISITS_FILE);
        $data = json_decode((string) $raw, true);
        if (!is_array($data)) return;

        if (!empty($data['days']) && is_array($data['days'])) {
            $ins = $pdo->prepare('INSERT IGNORE INTO analytics_days (day, count) VALUES (:d, :n)');
            foreach ($data['days'] as $day => $n) $ins->execute([':d' => $day, ':n' => (int) $n]);
        }
        if (!empty($data['pages']) && is_array($data['pages'])) {
            $ins = $pdo->prepare('INSERT IGNORE INTO analytics_pages (path, count) VALUES (:p, :n)');
            foreach ($data['pages'] as $path => $n) $ins->execute([':p' => $path, ':n' => (int) $n]);
        }
        if (!empty($data['referers']) && is_array($data['referers'])) {
            $ins = $pdo->prepare('INSERT IGNORE INTO analytics_referers (host, count) VALUES (:h, :n)');
            foreach ($data['referers'] as $host => $n) $ins->execute([':h' => $host, ':n' => (int) $n]);
        }
    }

    /**
     * Read the visits store as a single hydrated map. Backed by MySQL when
     * available; otherwise falls back to visits.json.
     */
    function analytics_data() {
        if (isset($GLOBALS['__aqz_visits_cache'])) return $GLOBALS['__aqz_visits_cache'];
        $data = ['days' => [], 'pages' => [], 'referers' => [], 'recent' => []];

        if (db_available()) {
            try {
                $pdo = db();
                analytics_seed_from_json($pdo);
                foreach ($pdo->query('SELECT day, count FROM analytics_days')->fetchAll() as $r) {
                    $data['days'][$r['day']] = (int) $r['count'];
                }
                foreach ($pdo->query('SELECT path, count FROM analytics_pages')->fetchAll() as $r) {
                    $data['pages'][$r['path']] = (int) $r['count'];
                }
                foreach ($pdo->query('SELECT host, count FROM analytics_referers')->fetchAll() as $r) {
                    $data['referers'][$r['host']] = (int) $r['count'];
                }
                $GLOBALS['__aqz_visits_cache'] = $data;
                return $data;
            } catch (Throwable $e) { /* fall through */ }
        }

        if (is_file(AQZ_VISITS_FILE)) {
            $raw = file_get_contents(AQZ_VISITS_FILE);
            $decoded = json_decode((string) $raw, true);
            if (is_array($decoded)) $data = array_merge($data, $decoded);
        }
        $GLOBALS['__aqz_visits_cache'] = $data;
        return $data;
    }

    /** Visits today (server-local date). */
    function analytics_today() {
        $d = analytics_data();
        return (int) ($d['days'][date('Y-m-d')] ?? 0);
    }

    /** Sum of visits over the last $days days, including today. */
    function analytics_last_days($days = 7) {
        $d = analytics_data();
        $sum = 0;
        for ($i = 0; $i < $days; $i++) {
            $key = date('Y-m-d', strtotime("-{$i} days"));
            $sum += (int) ($d['days'][$key] ?? 0);
        }
        return $sum;
    }

    /** All-time visit total. */
    function analytics_total() {
        return array_sum(array_map('intval', analytics_data()['days']));
    }

    /**
     * Day-by-day series for the last $days days (oldest → newest).
     * Returns [['date' => 'Y-m-d', 'count' => int], ...]
     */
    function analytics_series($days = 14) {
        $d = analytics_data();
        $out = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $key = date('Y-m-d', strtotime("-{$i} days"));
            $out[] = ['date' => $key, 'count' => (int) ($d['days'][$key] ?? 0)];
        }
        return $out;
    }

    /** Top N pages by hits all-time. */
    function analytics_top_pages($limit = 5) {
        $p = analytics_data()['pages'];
        arsort($p);
        return array_slice($p, 0, $limit, true);
    }

    /** Top N referer hosts. */
    function analytics_top_referers($limit = 5) {
        $r = analytics_data()['referers'];
        arsort($r);
        return array_slice($r, 0, $limit, true);
    }

    /**
     * Wipe ALL local analytics — daily visits, per-page/tool view counts,
     * referers and the per-day de-dup ledger — back to zero. Also removes the
     * JSON fallback file so a later DB-less run starts clean. Returns true on
     * success. Destructive and irreversible; gate behind the admin password.
     */
    function analytics_reset(): bool {
        $ok = true;
        if (db_available()) {
            try {
                $pdo = db();
                foreach (['analytics_days', 'analytics_pages', 'analytics_referers', 'analytics_seen'] as $t) {
                    try { $pdo->exec("TRUNCATE TABLE `{$t}`"); }
                    catch (Throwable $e) { /* table may not exist yet — ignore */ }
                }
            } catch (Throwable $e) {
                $ok = false;
            }
        }
        if (is_file(AQZ_VISITS_FILE)) { @unlink(AQZ_VISITS_FILE); }
        unset($GLOBALS['__aqz_visits_cache']);
        return $ok;
    }
}
