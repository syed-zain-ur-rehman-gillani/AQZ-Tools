<?php
/**
 * Site-wide configuration.
 *
 * The constants below mirror what's stored in database/settings.json. The
 * admin panel writes to that file; this config layer reads it and exposes
 * stable PHP constants the rest of the codebase already consumes.
 *
 * To change a value:
 *   - In production / live UI: open /admin/settings.php
 *   - To change defaults that ship with the project: edit AQZ_DEFAULT_SETTINGS
 *     in includes/settings.php
 */

require_once __DIR__ . '/settings.php';

if (!defined('AQZ_CONFIG')) {
    define('AQZ_CONFIG', true);

    // ── Base path detection ────────────────────────────────────────────
    // We compute the URL prefix that points at the project root (the folder
    // containing this includes/config.php). config.php lives in
    // <project>/includes/config.php, so the project root is dirname(__DIR__).
    //
    // Approach: find the relative path from the project root to the running
    // script, then strip that suffix off SCRIPT_NAME — what's left is the
    // URL-side prefix (BASE_PATH).
    //
    //   Project root FS:    c:/xampp/htdocs/AQZ-Tools
    //   Running script FS:  c:/xampp/htdocs/AQZ-Tools/admin/index.php
    //   Relative:           /admin/index.php
    //   SCRIPT_NAME:        /aqz-tools/admin/index.php
    //   BASE_PATH:          /aqz-tools                    ✅
    //
    //   Tool rewritten:
    //   FS:                 c:/xampp/htdocs/AQZ-Tools/tools/islamic/zakat-calculator.php
    //   Relative:           /tools/islamic/zakat-calculator.php
    //   SCRIPT_NAME:        /aqz-tools/tools/islamic/zakat-calculator.php
    //   BASE_PATH:          /aqz-tools                    ✅
    $__project_root = realpath(__DIR__ . '/..');
    $__script_fs    = realpath($_SERVER['SCRIPT_FILENAME'] ?? '');
    $__base = '';
    if ($__project_root && $__script_fs) {
        // Normalise to forward slashes for path math (Windows friendliness)
        $__project_root = str_replace('\\', '/', $__project_root);
        $__script_fs    = str_replace('\\', '/', $__script_fs);
        // realpath() on Windows preserves filesystem case (AQZ-Tools); the
        // SCRIPT_FILENAME can come back either way depending on Apache, so
        // compare case-insensitively to find the project-root prefix.
        if (stripos($__script_fs, $__project_root) === 0) {
            $__relative = substr($__script_fs, strlen($__project_root));   // /admin/index.php
            $__script_name = $_SERVER['SCRIPT_NAME'] ?? '';
            if ($__relative !== '' && $__script_name !== ''
                && strcasecmp(substr($__script_name, -strlen($__relative)), $__relative) === 0) {
                $__base = substr($__script_name, 0, -strlen($__relative));
            }
        }
    }
    define('BASE_PATH', rtrim($__base, '/'));
    unset($__project_root, $__script_fs, $__base, $__relative, $__script_name);

    // ── Brand (from settings, with hardcoded fallbacks for empty values) ──
    // The `?:` (Elvis) fallback covers the case where the DB has the key
    // but the stored value is an empty string — common right after seeding.
    define('SITE_NAME',        setting('general.site_name',        'AQZTools') ?: 'AQZTools');
    define('SITE_TAGLINE',     setting('general.site_title',       'Free Online Tools for Everyone') ?: 'Free Online Tools for Everyone');
    define('SITE_DESCRIPTION', setting('general.site_description', '') ?: 'Free online tools — calculators, generators, calendars, and everyday utilities. Fast, beautifully simple, and 100% free. No signup required.');
    define('SITE_URL',         setting('general.site_url',         'https://aqztools.com') ?: 'https://aqztools.com');
    define('SITE_EMAIL',       setting('contact.email',            'hello@aqztools.com') ?: 'hello@aqztools.com');
    define('SITE_LOCALE',      setting('general.site_locale',      'en_US') ?: 'en_US');
    define('SITE_LANG',        setting('general.site_lang',        'en') ?: 'en');
    define('SITE_THEME_COLOR', setting('general.theme_color',      '#4f46e5') ?: '#4f46e5');

    // Logo / OG paths can be relative ("/assets/img/logo.png") or absolute URLs;
    // when relative we resolve against SITE_URL so SEO output stays absolute.
    $__logo = (string) setting('general.logo_url', '/assets/img/logo.png');
    $__og   = (string) setting('general.og_default', '/assets/img/og-default.jpg');
    $__abs  = function ($u) { return preg_match('~^[a-z]+://~i', $u) ? $u : (rtrim(SITE_URL, '/') . '/' . ltrim($u, '/')); };
    define('SITE_LOGO',       $__abs($__logo));
    define('SITE_OG_DEFAULT', $__abs($__og));
    unset($__logo, $__og, $__abs);

    // ── Author / Organization (from settings) ──────────────────────────
    define('ORG_NAME',     setting('org.name',     'AQZTools'));
    define('ORG_FOUNDED',  setting('org.founded',  '2025'));
    define('AUTHOR_NAME',  setting('org.author',   'AQZ Team'));

    // ── Pagination ────────────────────────────────────────────────────
    define('POSTS_PER_PAGE', (int) setting('general.posts_per_page', 9));

    // ── Social URLs (used in JSON-LD sameAs + footer) ──────────────────
    // Filter out empty values so a blank field in admin doesn't render a broken link.
    $GLOBALS['SOCIAL_LINKS'] = array_filter((array) setting('social', []), fn($v) => trim((string) $v) !== '');
}
