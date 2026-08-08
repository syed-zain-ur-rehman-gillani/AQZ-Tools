<?php
/**
 * Admin auth helpers — session check, CSRF tokens, login/logout.
 *
 * Default credentials (CHANGE on first login):
 *   username: admin
 *   password: admin123
 *
 * The password is stored as a bcrypt hash in settings.json (admin.password_hash).
 * Front-end code never sees the plain password.
 */

if (!defined('AQZ_ADMIN_AUTH')) {
    define('AQZ_ADMIN_AUTH', true);

    require_once __DIR__ . '/../../includes/functions.php';  // brings settings + url helpers

    if (session_status() === PHP_SESSION_NONE) {
        session_start([
            'cookie_httponly' => true,
            'cookie_samesite' => 'Lax',
        ]);
    }

    /**
     * Is the current visitor logged in as admin?
     */
    function admin_is_logged_in() {
        return !empty($_SESSION['aqz_admin']) && $_SESSION['aqz_admin'] === true;
    }

    /**
     * Verify supplied credentials against the stored admin user.
     * Returns true on success and starts the session flag.
     */
    function admin_login($username, $password) {
        $stored_user = setting('admin.username', 'admin');
        $stored_hash = setting('admin.password_hash', '');

        if ($stored_hash === '' || $username === '' || $password === '') return false;
        if (!hash_equals(strtolower($stored_user), strtolower(trim($username)))) return false;
        if (!password_verify($password, $stored_hash)) return false;

        // Regenerate session id to defeat fixation
        session_regenerate_id(true);
        $_SESSION['aqz_admin']         = true;
        $_SESSION['aqz_admin_user']    = $stored_user;
        $_SESSION['aqz_admin_login_at'] = time();
        return true;
    }

    /**
     * Verify the current admin password (used before allowing self-edits).
     */
    function admin_verify_password($password) {
        $hash = setting('admin.password_hash', '');
        if ($hash === '' || $password === '') return false;
        return password_verify($password, $hash);
    }

    /**
     * Update the admin username and/or password. The plain password is
     * hashed via password_hash() before being written to settings.json.
     *
     * Pass null for any field you don't want to change.
     *
     * @return true|string  true on success, error string on failure
     */
    function admin_update_credentials($new_username, $new_password) {
        if ($new_username !== null) {
            $new_username = trim($new_username);
            if ($new_username === '')                          return 'Username cannot be empty.';
            if (!preg_match('/^[A-Za-z0-9._-]{3,32}$/', $new_username)) return 'Username must be 3–32 chars (letters, numbers, dot, dash, underscore).';
            if (!set_setting('admin.username', $new_username)) return 'Failed to save username.';
            // Keep the session label in sync
            $_SESSION['aqz_admin_user'] = $new_username;
        }
        if ($new_password !== null) {
            if (strlen($new_password) < 8)               return 'Password must be at least 8 characters.';
            $hash = password_hash($new_password, PASSWORD_BCRYPT);
            if ($hash === false)                          return 'Failed to hash password.';
            if (!set_setting('admin.password_hash', $hash)) return 'Failed to save password.';
            // Force a session-id regeneration so any other tabs are invalidated
            session_regenerate_id(true);
            $_SESSION['aqz_admin_login_at'] = time();
        }
        return true;
    }

    /**
     * Destroy the admin session and end the cookie.
     */
    function admin_logout() {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path']     ?? '/',
                $params['domain']   ?? '',
                $params['secure']   ?? false,
                $params['httponly'] ?? true
            );
        }
        session_destroy();
    }

    /**
     * Redirect to login if not authenticated. Call at top of every protected page.
     * Preserves the originally-requested URL so login can bounce back.
     */
    function admin_require_login() {
        if (admin_is_logged_in()) return;
        $next = $_SERVER['REQUEST_URI'] ?? url('/admin/');
        $_SESSION['aqz_admin_next'] = $next;
        header('Location: ' . url('/admin/login.php'));
        exit;
    }

    /**
     * After a successful login, send the user back to wherever they were going.
     */
    function admin_redirect_after_login() {
        $to = $_SESSION['aqz_admin_next'] ?? url('/admin/');
        unset($_SESSION['aqz_admin_next']);
        // Don't bounce back to login.php in a loop
        if (strpos($to, 'login.php') !== false) $to = url('/admin/');
        header('Location: ' . $to);
        exit;
    }

    /**
     * Generate (or retrieve) the per-session CSRF token.
     */
    function csrf_token() {
        if (empty($_SESSION['aqz_csrf'])) {
            $_SESSION['aqz_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['aqz_csrf'];
    }

    /**
     * Verify a posted token. Use on every POST handler.
     */
    function csrf_check($token) {
        return !empty($_SESSION['aqz_csrf'])
            && is_string($token)
            && hash_equals($_SESSION['aqz_csrf'], $token);
    }

    /**
     * Hidden form field. Drop into every form.
     */
    function csrf_field() {
        echo '<input type="hidden" name="_csrf" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES) . '">';
    }

    /**
     * Return the request's HTTP_REFERER only when it points back into this
     * site's admin area (same host, path under /admin/). Otherwise return the
     * fallback. Prevents an attacker-supplied Referer from turning a
     * "bounce back" redirect into an open redirect off-site.
     */
    function admin_safe_referer(string $fallback): string {
        $ref = (string) ($_SERVER['HTTP_REFERER'] ?? '');
        if ($ref === '') return $fallback;
        $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
        $p    = parse_url($ref);
        if (($p['host'] ?? '') === $host && str_contains((string) ($p['path'] ?? ''), '/admin/')) {
            return $ref;
        }
        return $fallback;
    }

    /**
     * Built-in admin theme presets. Each yields the four CSS-variable values
     * the panel cares about: --ad-primary, --ad-primary-2, --ad-primary-rgb,
     * and --ad-grad. The `label` is shown in the Appearance picker.
     */
    function admin_theme_presets() {
        return [
            'emerald' => [
                'label' => 'Emerald',
                'hex'   => '#059669',
                'hex2'  => '#10b981',
                'rgb'   => '16, 185, 129',
                'grad'  => 'linear-gradient(135deg, #047857 0%, #10b981 50%, #14b8a6 100%)',
            ],
            'indigo' => [
                'label' => 'Indigo',
                'hex'   => '#4f46e5',
                'hex2'  => '#6366f1',
                'rgb'   => '99, 102, 241',
                'grad'  => 'linear-gradient(135deg, #4f46e5 0%, #6366f1 50%, #8b5cf6 100%)',
            ],
            'violet' => [
                'label' => 'Violet',
                'hex'   => '#7c3aed',
                'hex2'  => '#8b5cf6',
                'rgb'   => '139, 92, 246',
                'grad'  => 'linear-gradient(135deg, #6d28d9 0%, #8b5cf6 50%, #d946ef 100%)',
            ],
            'rose' => [
                'label' => 'Rose',
                'hex'   => '#e11d48',
                'hex2'  => '#f43f5e',
                'rgb'   => '244, 63, 94',
                'grad'  => 'linear-gradient(135deg, #be123c 0%, #f43f5e 50%, #fb7185 100%)',
            ],
            'cyan' => [
                'label' => 'Cyan',
                'hex'   => '#0891b2',
                'hex2'  => '#06b6d4',
                'rgb'   => '6, 182, 212',
                'grad'  => 'linear-gradient(135deg, #0e7490 0%, #06b6d4 50%, #22d3ee 100%)',
            ],
            'amber' => [
                'label' => 'Amber',
                'hex'   => '#d97706',
                'hex2'  => '#f59e0b',
                'rgb'   => '245, 158, 11',
                'grad'  => 'linear-gradient(135deg, #b45309 0%, #f59e0b 50%, #fbbf24 100%)',
            ],
            'slate' => [
                'label' => 'Slate',
                'hex'   => '#475569',
                'hex2'  => '#64748b',
                'rgb'   => '100, 116, 139',
                'grad'  => 'linear-gradient(135deg, #334155 0%, #64748b 50%, #94a3b8 100%)',
            ],
        ];
    }

    /**
     * Convert a #rrggbb hex into "r, g, b" tuple. Returns null on bad input.
     */
    function admin_hex_to_rgb($hex) {
        $hex = ltrim((string) $hex, '#');
        if (!preg_match('/^[0-9a-fA-F]{6}$/', $hex)) return null;
        return (int) hexdec(substr($hex, 0, 2)) . ', '
             . (int) hexdec(substr($hex, 2, 2)) . ', '
             . (int) hexdec(substr($hex, 4, 2));
    }

    /**
     * Lighten a #rrggbb hex by mixing it toward white. $amount in [0..1].
     * Used to derive a 3-stop gradient from a single user-picked custom color
     * so the brand mark/buttons keep their depth without forcing the user to
     * pick three coordinated colors.
     */
    function admin_hex_lighten($hex, $amount) {
        $rgb = admin_hex_to_rgb($hex);
        if ($rgb === null) return $hex;
        $parts = array_map('intval', explode(',', $rgb));
        $a = max(0.0, min(1.0, (float) $amount));
        $out = [];
        foreach ($parts as $c) {
            $out[] = sprintf('%02x', (int) round($c + (255 - $c) * $a));
        }
        return '#' . implode('', $out);
    }

    function admin_hex_darken($hex, $amount) {
        $rgb = admin_hex_to_rgb($hex);
        if ($rgb === null) return $hex;
        $parts = array_map('intval', explode(',', $rgb));
        $a = max(0.0, min(1.0, (float) $amount));
        $out = [];
        foreach ($parts as $c) {
            $out[] = sprintf('%02x', (int) round($c * (1 - $a)));
        }
        return '#' . implode('', $out);
    }

    /**
     * Resolve the four theme CSS variables for the currently-saved theme.
     * Returns ['primary' => '#...', 'primary_2' => '#...', 'rgb' => 'r, g, b', 'grad' => 'linear-gradient(...)'].
     */
    function admin_theme_vars() {
        $preset_name = (string) setting('admin.theme.preset', 'emerald');
        $custom      = (string) setting('admin.theme.custom_color', '');

        if ($preset_name === 'custom' && admin_hex_to_rgb($custom) !== null) {
            $hex   = $custom;
            $hex2  = admin_hex_lighten($hex, 0.18);
            $start = admin_hex_darken($hex, 0.18);
            $end   = admin_hex_lighten($hex, 0.32);
            return [
                'primary'   => $hex,
                'primary_2' => $hex2,
                'rgb'       => admin_hex_to_rgb($hex),
                'grad'      => "linear-gradient(135deg, {$start} 0%, {$hex} 50%, {$end} 100%)",
            ];
        }

        $presets = admin_theme_presets();
        $p = $presets[$preset_name] ?? $presets['emerald'];
        return [
            'primary'   => $p['hex'],
            'primary_2' => $p['hex2'],
            'rgb'       => $p['rgb'],
            'grad'      => $p['grad'],
        ];
    }

    /**
     * Emit a `<style>` block that overrides the four theme variables for the
     * current request. Drop this immediately after the admin.css `<link>` so
     * the cascade picks it up.
     */
    function admin_theme_style_tag() {
        $t = admin_theme_vars();
        echo '<style id="ad-theme-override">:root{'
            . '--ad-primary:'     . $t['primary']   . ';'
            . '--ad-primary-2:'   . $t['primary_2'] . ';'
            . '--ad-primary-rgb:' . $t['rgb']       . ';'
            . '--ad-grad:'        . $t['grad']      . ';'
            . '}</style>';
    }
}
