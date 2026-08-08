<?php
/**
 * AQZTools settings store.
 *
 * File-based for simplicity (database/settings.json). One source of truth
 * that the admin panel writes to and the public site reads from. Designed
 * so the storage backend can be swapped to a `settings` table later
 * without touching call sites — every consumer goes through `setting()`.
 *
 * Keys can be dot-notated for nested access:
 *   setting('contact.email')          → "hello@aqztools.com"
 *   setting('social.facebook')        → "https://facebook.com/..."
 *   setting('cookies.enabled', false) → bool
 *
 * Values are cached per-request after the first read.
 */

if (!defined('AQZ_SETTINGS_LOADED')) {
    define('AQZ_SETTINGS_LOADED', true);

    define('AQZ_SETTINGS_FILE', __DIR__ . '/../database/settings.json');

    /**
     * Default settings — used when the JSON file is missing or a key is
     * not yet defined. Also seeds the JSON on the first save.
     */
    $GLOBALS['AQZ_DEFAULT_SETTINGS'] = [
        'general' => [
            'site_name'        => 'AQZTools',
            'site_title'       => 'Free Online Tools for Everyone',
            'home_title'       => 'AQZTools',
            'site_description' => 'Free, fast, and beautifully simple online tools. Calculate, generate, and discover — all in one place. No signup required.',
            'site_keywords'    => ['aqztools', 'free tools', 'online tools', 'calculators', 'generators'],
            'footer_about'     => 'AQZTools is a platform for free, well-designed online tools. Calculate, generate, and discover — all in one place, no signup required.',
            'site_url'         => 'https://aqztools.com',
            'site_locale'      => 'en_US',
            'site_lang'        => 'en',
            'theme_color'      => '#4f46e5',
            'logo_url'         => '/assets/img/logo.png',
            'og_default'       => '/assets/img/og-default.jpg',
            'posts_per_page'   => 9,
        ],
        'org' => [
            'name'    => 'AQZTools',
            'founded' => '2025',
            'author'  => 'AQZ Team',
        ],
        'contact' => [
            'email'   => 'hello@aqztools.com',
            'phone'   => '',
            'address' => '',
        ],
        'social' => [
            // URL per network
            'facebook'  => 'https://facebook.com',
            'instagram' => 'https://instagram.com',
            'twitter'   => 'https://twitter.com',
            'linkedin'  => 'https://linkedin.com',
            'whatsapp'  => 'https://wa.me/',
            'youtube'   => 'https://youtube.com',
            'pinterest' => 'https://pinterest.com',
            'tiktok'    => '',
            // Show/hide toggle per network (true = render on header + footer)
            'facebook_enabled'  => true,
            'instagram_enabled' => true,
            'twitter_enabled'   => true,
            'linkedin_enabled'  => true,
            'whatsapp_enabled'  => true,
            'youtube_enabled'   => true,
            'pinterest_enabled' => true,
            'tiktok_enabled'    => true,
        ],
        'cookies' => [
            'enabled' => true,
            'title'   => 'We use cookies',
            'message' => 'We use cookies to make this site work and to understand how it is used. By clicking "Accept", you agree to our use of cookies.',
            'accept'  => 'Accept',
            'decline' => 'Decline',
            'policy_url' => '/privacy.php',
        ],
        'admin' => [
            // Default credentials — CHANGE these on first login.
            // Stored as a password_hash() so the plain password is never on disk.
            'username'      => 'admin',
            'password_hash' => '$2y$10$iSkwQv79cAioZaXtDmt3S.3.CCbUiUW6unVbXKwIEA3WxsSsx2LZu', // = "admin123"
            // Admin panel theme. `preset` is one of:
            //   emerald, indigo, rose, cyan, amber, slate, violet, custom
            // When preset === 'custom', `custom_color` (hex like "#ff8800") is used
            // and the gradient is auto-derived in PHP.
            'theme' => [
                'preset'       => 'emerald',
                'custom_color' => '#059669',
            ],
        ],
        'analytics' => [
            // Paste your GA4 Measurement ID (e.g. "G-XXXXXXXXXX").
            // When set, gtag.js auto-injects on every public page.
            'ga_id'              => '',
            // Optional Google Search Console site verification meta token.
            'gsc_verification'   => '',
            // When true (default), the site logs simple per-day pageviews to
            // database/visits.json so the dashboard has real local stats —
            // independent of Google Analytics.
            'track_visits'       => true,
            // Skip logging requests whose User-Agent matches this regex.
            'bot_ua_pattern'     => '/bot|crawl|spider|slurp|facebookexternalhit|python|curl|wget|preview/i',
        ],
        'category' => [
            // Admin-editable map: DB category slug → public URL slug.
            // Empty by default so admin can fully manage from /admin/seo-tools.
            //
            // When a category isn't listed here, the helper auto-derives:
            //   tool_category_url_slug('seo') → 'seo-tools'
            //   tool_category_url_slug('generators') → 'generator-tools'  (irregular plural — see helper)
            //
            // Defaults are deliberately NOT seeded here so admin's Delete /
            // Reset actions on the SEO Tools page actually persist (settings'
            // deep-merge would otherwise restore defaults, masking the change).
            'url_map' => [],
        ],
        'ai' => [
            // OpenAI-compatible API key. When set, generators that support AI
            // mode (Instagram bio, TikTok username, …) call the model for
            // premium, context-aware results. Without a key, tools fall back
            // to their built-in template engine.
            //
            // Default provider: Groq (https://console.groq.com) — genuinely
            // free, no credit card, OpenAI-compatible endpoint, sub-second
            // responses. Llama 3.3 70B is competitive with GPT-4o-mini for
            // creative-writing tasks.
            //
            // To use a different provider, change endpoint + model:
            //   OpenAI:     https://api.openai.com/v1/chat/completions   + gpt-4o-mini
            //   OpenRouter: https://openrouter.ai/api/v1/chat/completions + google/gemini-2.0-flash-exp:free
            //   Together:   https://api.together.xyz/v1/chat/completions  + meta-llama/Llama-3.3-70B-Instruct-Turbo-Free
            'api_key'  => '',
            'model'    => 'llama-3.3-70b-versatile',
            'endpoint' => 'https://api.groq.com/openai/v1/chat/completions',
        ],
    ];

    require_once __DIR__ . '/db.php';

    /**
     * One-time JSON → DB import. The legacy file holds a nested map:
     *   { "general": { "site_name": "...", ... }, "admin": {...}, ... }
     * Each top-level section becomes one row in the `settings` table with the
     * section name as the key (e.g. "general") and the value JSON-encoded.
     * Granular dot-key writes go through set_setting() and update the relevant
     * row directly.
     */
    function settings_seed_from_json(): int {
        return db_seed_from_json('settings', AQZ_SETTINGS_FILE, function (PDO $pdo, array $data): int {
            $rows = 0;
            $ins = $pdo->prepare('INSERT INTO settings (name, value) VALUES (:name, :value)');
            foreach ($data as $section => $value) {
                try {
                    $ins->execute([
                        ':name'  => (string) $section,
                        ':value' => json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                    ]);
                    $rows++;
                } catch (PDOException $e) { /* skip dupes */ }
            }
            return $rows;
        });
    }

    /**
     * Read all settings (deep-merged with defaults so missing keys still resolve).
     * Cache is in $GLOBALS so set_setting() can bust it after a write.
     */
    function settings_all() {
        if (isset($GLOBALS['__aqz_settings_cache'])) return $GLOBALS['__aqz_settings_cache'];
        $defaults = $GLOBALS['AQZ_DEFAULT_SETTINGS'];
        $stored = [];

        if (db_available()) {
            settings_seed_from_json();
            $rows = db()->query('SELECT name, value FROM settings')->fetchAll();
            foreach ($rows as $r) {
                $decoded = json_decode((string) $r['value'], true);
                $stored[$r['name']] = $decoded;
            }
        } elseif (is_file(AQZ_SETTINGS_FILE)) {
            $raw = file_get_contents(AQZ_SETTINGS_FILE);
            $decoded = json_decode((string) $raw, true);
            if (is_array($decoded)) $stored = $decoded;
        }

        $GLOBALS['__aqz_settings_cache'] = settings_deep_merge($defaults, $stored);
        return $GLOBALS['__aqz_settings_cache'];
    }

    /**
     * Read a single setting by dot-notated key. Returns $default if not set.
     */
    function setting($key, $default = null) {
        $all = settings_all();
        if ($key === '' || $key === null) return $all;
        $val = $all;
        foreach (explode('.', $key) as $part) {
            if (!is_array($val) || !array_key_exists($part, $val)) return $default;
            $val = $val[$part];
        }
        return $val;
    }

    /**
     * Write a single setting (dot-notated). Returns true on success.
     *
     * Storage model: each top-level section ("general", "admin", ...) is one
     * row in the `settings` table with the value JSON-encoded. Dot-notated
     * writes load the section, mutate the nested key, and write the section
     * back. Falls back to the legacy JSON file when the DB is unavailable.
     */
    function set_setting($key, $value) {
        $parts = explode('.', (string) $key);
        $section = $parts[0];

        if (db_available()) {
            settings_seed_from_json();
            $pdo = db();

            // Load the existing section, mutate, write back.
            $stmt = $pdo->prepare('SELECT value FROM settings WHERE name = ?');
            $stmt->execute([$section]);
            $existing = $stmt->fetchColumn();
            $current = $existing !== false ? json_decode((string) $existing, true) : [];
            if (!is_array($current)) $current = [];

            if (count($parts) === 1) {
                $current = $value;
            } else {
                $ref = &$current;
                for ($i = 1; $i < count($parts); $i++) {
                    $p = $parts[$i];
                    if ($i === count($parts) - 1) {
                        $ref[$p] = $value;
                        break;
                    }
                    if (!isset($ref[$p]) || !is_array($ref[$p])) $ref[$p] = [];
                    $ref = &$ref[$p];
                }
                unset($ref);
            }

            $upsert = $pdo->prepare(
                'INSERT INTO settings (name, value) VALUES (:name, :value)
                 ON DUPLICATE KEY UPDATE value = :value2'
            );
            $json = json_encode($current, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            $upsert->execute([
                ':name'   => $section,
                ':value'  => $json,
                ':value2' => $json,
            ]);

            unset($GLOBALS['__aqz_settings_cache']);
            return true;
        }

        // JSON fallback (dev without MySQL)
        $stored = [];
        if (is_file(AQZ_SETTINGS_FILE)) {
            $raw = file_get_contents(AQZ_SETTINGS_FILE);
            $decoded = json_decode((string) $raw, true);
            if (is_array($decoded)) $stored = $decoded;
        }
        $ref = &$stored;
        foreach ($parts as $p) {
            if (!isset($ref[$p]) || !is_array($ref[$p])) $ref[$p] = [];
            $ref = &$ref[$p];
        }
        $ref = $value;

        $dir = dirname(AQZ_SETTINGS_FILE);
        if (!is_dir($dir)) @mkdir($dir, 0775, true);
        $ok = file_put_contents(
            AQZ_SETTINGS_FILE,
            json_encode($stored, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            LOCK_EX
        ) !== false;
        if ($ok) unset($GLOBALS['__aqz_settings_cache']);
        return $ok;
    }

    /**
     * Bulk-set a section of settings (e.g. all keys under 'general').
     * Useful for the admin form: pass section name + cleaned $_POST array.
     *
     * Merges $values INTO the existing section rather than replacing it, so a
     * tab that only renders a subset of a section's keys (e.g. the General tab
     * edits 6 of the 13 'general' keys) doesn't wipe the keys it doesn't show.
     * Without this, saving the General tab silently reset site_url, theme_color,
     * posts_per_page, etc. to defaults and broke every canonical URL.
     */
    function set_settings_section($section, array $values) {
        $current = (array) setting($section, []);
        return set_setting($section, array_merge($current, $values));
    }

    /**
     * Recursive array merge — values in $b override values in $a, but
     * empty arrays in $b don't replace populated arrays in $a.
     */
    function settings_deep_merge(array $a, array $b) {
        foreach ($b as $k => $v) {
            if (is_array($v) && isset($a[$k]) && is_array($a[$k])) {
                $a[$k] = settings_deep_merge($a[$k], $v);
            } else {
                $a[$k] = $v;
            }
        }
        return $a;
    }
}
