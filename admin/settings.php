<?php
require_once __DIR__ . '/includes/auth.php';
admin_require_login(); // enforce login before any output/mutation (security)

$admin_page  = 'settings-localized';
$admin_title = 'Localized Settings';
$admin_crumbs = [
    ['name' => 'Home',          'url' => url('/admin/')],
    ['name' => 'Settings',      'url' => '#'],
    ['name' => 'Localized Settings', 'url' => null],
];

$tabs = ['general', 'contact', 'social', 'cookies', 'ai', 'appearance'];
$tab  = in_array($_GET['tab'] ?? '', $tabs, true) ? $_GET['tab'] : 'general';

// ── POST handler — save the active tab ────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['_csrf'] ?? '')) {
        $_SESSION['aqz_flash'] = ['type' => 'error', 'message' => 'Session expired. Please try again.'];
    } else {
        $posted_tab = in_array($_POST['_tab'] ?? '', $tabs, true) ? $_POST['_tab'] : 'general';

        if ($posted_tab === 'general') {
            $keywords_raw = trim((string) ($_POST['site_keywords'] ?? ''));
            $keywords = array_values(array_filter(
                array_map('trim', explode(',', $keywords_raw)),
                fn($k) => $k !== ''
            ));
            set_settings_section('general', [
                'site_name'        => trim((string) ($_POST['site_name']        ?? '')),
                'site_title'       => trim((string) ($_POST['site_title']       ?? '')),
                'home_title'       => trim((string) ($_POST['home_title']       ?? '')),
                'site_description' => trim((string) ($_POST['site_description'] ?? '')),
                'site_keywords'    => $keywords,
                'footer_about'     => trim((string) ($_POST['footer_about']     ?? '')),
            ]);
        }
        elseif ($posted_tab === 'contact') {
            set_settings_section('contact', [
                'email'   => trim((string) ($_POST['contact_email']   ?? '')),
                'phone'   => trim((string) ($_POST['contact_phone']   ?? '')),
                'address' => trim((string) ($_POST['contact_address'] ?? '')),
            ]);
        }
        elseif ($posted_tab === 'social') {
            $social_keys = ['facebook','instagram','twitter','linkedin','whatsapp','youtube','pinterest','tiktok'];
            $social = [];
            foreach ($social_keys as $k) {
                $social[$k]               = trim((string) ($_POST['social_' . $k] ?? ''));
                $social[$k . '_enabled']  = !empty($_POST['social_' . $k . '_enabled']);
            }
            set_settings_section('social', $social);
        }
        elseif ($posted_tab === 'cookies') {
            set_settings_section('cookies', [
                'enabled'    => !empty($_POST['cookies_enabled']),
                'title'      => trim((string) ($_POST['cookies_title']   ?? '')),
                'message'    => trim((string) ($_POST['cookies_message'] ?? '')),
                'accept'     => trim((string) ($_POST['cookies_accept']  ?? 'Accept')),
                'decline'    => trim((string) ($_POST['cookies_decline'] ?? 'Decline')),
                'policy_url' => trim((string) ($_POST['cookies_policy']  ?? '')),
            ]);
        }
        elseif ($posted_tab === 'ai') {
            // AI provider — used by bio/TikTok/gamertag generators (and any
            // future LLM-backed tools). Google Analytics + Search Console
            // moved to admin → SEO Tools (System Tools section).
            $ai_key = trim((string) ($_POST['ai_api_key'] ?? ''));
            // Strip wrapping quotes from sloppy paste (sk-…, gsk_…)
            $ai_key = preg_replace('/^["\']|["\']$/', '', $ai_key);
            set_setting('ai.api_key', $ai_key);

            $ai_model = trim((string) ($_POST['ai_model'] ?? 'llama-3.3-70b-versatile'));
            if ($ai_model !== '') set_setting('ai.model', $ai_model);

            $ai_endpoint = trim((string) ($_POST['ai_endpoint'] ?? ''));
            if ($ai_endpoint !== '') set_setting('ai.endpoint', $ai_endpoint);
        }
        elseif ($posted_tab === 'appearance') {
            $valid_presets = array_keys(admin_theme_presets());
            $valid_presets[] = 'custom';
            $preset = (string) ($_POST['theme_preset'] ?? 'emerald');
            if (!in_array($preset, $valid_presets, true)) $preset = 'emerald';

            $custom = trim((string) ($_POST['theme_custom_color'] ?? ''));
            if ($custom !== '' && !preg_match('/^#[0-9a-fA-F]{6}$/', $custom)) {
                $custom = '#059669'; // fall back if user typed garbage
            }

            set_setting('admin.theme.preset',       $preset);
            set_setting('admin.theme.custom_color', $custom);
        }

        $_SESSION['aqz_flash'] = ['type' => 'success', 'message' => 'Settings saved successfully.'];
        header('Location: ' . url('/admin/settings.php') . '?tab=' . $posted_tab);
        exit;
    }
}

// ── Read current values ──────────────────────────────────
$g  = (array) setting('general',   []);
$o  = (array) setting('org',       []);
$c  = (array) setting('contact',   []);
$s  = (array) setting('social',    []);
$ck = (array) setting('cookies',   []);

include __DIR__ . '/includes/admin-header.php';
?>

<div class="ad-panel">
    <!-- Tab nav -->
    <nav class="ad-tabs" aria-label="Settings tabs">
        <a class="ad-tab <?= $tab === 'general' ? 'active' : '' ?>" href="?tab=general">General</a>
        <a class="ad-tab <?= $tab === 'contact' ? 'active' : '' ?>" href="?tab=contact">Contact Settings</a>
        <a class="ad-tab <?= $tab === 'social'  ? 'active' : '' ?>" href="?tab=social">Social Media</a>
        <a class="ad-tab <?= $tab === 'cookies'    ? 'active' : '' ?>" href="?tab=cookies">Cookies Warning</a>
        <a class="ad-tab <?= $tab === 'ai'         ? 'active' : '' ?>" href="?tab=ai">AI Provider</a>
        <a class="ad-tab <?= $tab === 'appearance' ? 'active' : '' ?>" href="?tab=appearance">Appearance</a>
    </nav>

    <form class="ad-form" method="post" action="<?= htmlspecialchars(url('/admin/settings.php')) ?>?tab=<?= htmlspecialchars($tab) ?>">
        <?php csrf_field(); ?>
        <input type="hidden" name="_tab" value="<?= htmlspecialchars($tab) ?>">

        <?php if ($tab === 'general'): ?>
            <div class="ad-form-row">
                <label class="ad-form-label" for="site_name">Application Name <span class="req">*</span></label>
                <input class="ad-form-input" type="text" id="site_name" name="site_name" required value="<?= htmlspecialchars($g['site_name'] ?? '') ?>">
            </div>
            <div class="ad-form-row">
                <label class="ad-form-label" for="site_title">Site Title</label>
                <input class="ad-form-input" type="text" id="site_title" name="site_title" value="<?= htmlspecialchars($g['site_title'] ?? '') ?>">
            </div>
            <div class="ad-form-row">
                <label class="ad-form-label" for="home_title">Home Title</label>
                <input class="ad-form-input" type="text" id="home_title" name="home_title" value="<?= htmlspecialchars($g['home_title'] ?? '') ?>">
            </div>
            <div class="ad-form-row">
                <label class="ad-form-label" for="site_description">Site Description</label>
                <textarea class="ad-form-input" id="site_description" name="site_description" rows="3"><?= htmlspecialchars($g['site_description'] ?? '') ?></textarea>
            </div>
            <div class="ad-form-row">
                <label class="ad-form-label" for="site_keywords">Keywords <small>(comma-separated)</small></label>
                <div class="ad-tag-input" data-tag-input>
                    <input class="ad-form-input"
                           type="text"
                           id="site_keywords"
                           name="site_keywords"
                           value="<?= htmlspecialchars(implode(', ', (array) ($g['site_keywords'] ?? []))) ?>"
                           placeholder="aqztools, free tools, online tools, …">
                    <div class="ad-tag-pills" data-tag-pills></div>
                </div>
            </div>
            <div class="ad-form-row">
                <label class="ad-form-label" for="footer_about">Footer About Section</label>
                <textarea class="ad-form-input" id="footer_about" name="footer_about" rows="3"><?= htmlspecialchars($g['footer_about'] ?? '') ?></textarea>
            </div>

        <?php elseif ($tab === 'contact'): ?>
            <div class="ad-form-row">
                <label class="ad-form-label" for="contact_email">Contact Email</label>
                <input class="ad-form-input" type="email" id="contact_email" name="contact_email" value="<?= htmlspecialchars($c['email'] ?? '') ?>" placeholder="hello@example.com">
            </div>
            <div class="ad-form-row">
                <label class="ad-form-label" for="contact_phone">Phone Number</label>
                <input class="ad-form-input" type="tel" id="contact_phone" name="contact_phone" value="<?= htmlspecialchars($c['phone'] ?? '') ?>" placeholder="+1 555 123 4567">
            </div>
            <div class="ad-form-row">
                <label class="ad-form-label" for="contact_address">Address</label>
                <textarea class="ad-form-input" id="contact_address" name="contact_address" rows="3" placeholder="Street, City, Country"><?= htmlspecialchars($c['address'] ?? '') ?></textarea>
            </div>

        <?php elseif ($tab === 'social'): ?>
            <p class="ad-form-help">Toggle off any link to hide it from both the site header and footer. URLs are kept either way.</p>
            <?php
            $socials = [
                'facebook'  => ['Facebook',  'https://facebook.com/your-page'],
                'instagram' => ['Instagram', 'https://instagram.com/your-handle'],
                'twitter'   => ['X (Twitter)','https://x.com/your-handle'],
                'linkedin'  => ['LinkedIn',  'https://linkedin.com/in/...'],
                'whatsapp'  => ['WhatsApp',  'https://wa.me/15551234567'],
                'youtube'   => ['YouTube',   'https://youtube.com/@yourchannel'],
                'pinterest' => ['Pinterest', 'https://pinterest.com/...'],
                'tiktok'    => ['TikTok',    'https://tiktok.com/@yourhandle'],
            ];
            foreach ($socials as $k => [$label, $placeholder]):
                $url     = (string) ($s[$k] ?? '');
                // Back-compat: when the _enabled key is unset on legacy installs,
                // treat the row as enabled if a URL is set so nothing disappears.
                $enabled = array_key_exists($k . '_enabled', $s)
                            ? (bool) $s[$k . '_enabled']
                            : ($url !== '');
            ?>
            <div class="ad-form-row ad-social-row">
                <label class="ad-form-label" for="social_<?= $k ?>"><?= htmlspecialchars($label) ?></label>
                <div class="ad-social-row-fields">
                    <input class="ad-form-input" type="url" id="social_<?= $k ?>" name="social_<?= $k ?>"
                           value="<?= htmlspecialchars($url) ?>"
                           placeholder="<?= htmlspecialchars($placeholder) ?>">
                    <label class="ad-social-toggle" title="Show on site">
                        <input type="checkbox" name="social_<?= $k ?>_enabled" <?= $enabled ? 'checked' : '' ?>>
                        <span class="ad-social-knob" aria-hidden="true"></span>
                        <span class="ad-social-state"><?= $enabled ? 'Shown' : 'Hidden' ?></span>
                    </label>
                </div>
            </div>
            <?php endforeach; ?>
            <style>
                .ad-social-row { grid-template-columns: 220px 1fr !important; }
                .ad-social-row-fields { display: flex; gap: 12px; align-items: center; }
                .ad-social-row-fields .ad-form-input { flex: 1; }
                .ad-social-toggle {
                    display: inline-flex; align-items: center; gap: 8px;
                    padding: 8px 14px; background: var(--ad-bg);
                    border: 1px solid var(--ad-border); border-radius: 100px;
                    cursor: pointer; font-size: 12.5px; font-weight: 600;
                    color: var(--ad-text-3);
                    transition: all 0.2s;
                }
                .ad-social-toggle:hover { border-color: var(--ad-primary); }
                .ad-social-toggle input { display: none; }
                .ad-social-knob {
                    width: 30px; height: 18px; border-radius: 100px;
                    background: var(--ad-border); position: relative;
                    transition: background 0.2s;
                }
                .ad-social-knob::after {
                    content: ''; position: absolute; top: 2px; left: 2px;
                    width: 14px; height: 14px; border-radius: 50%;
                    background: white; transition: transform 0.2s;
                    box-shadow: 0 1px 4px rgba(0,0,0,0.18);
                }
                .ad-social-toggle input:checked ~ .ad-social-knob { background: var(--ad-grad); }
                .ad-social-toggle input:checked ~ .ad-social-knob::after { transform: translateX(12px); }
                .ad-social-toggle input:checked ~ .ad-social-state { color: var(--ad-primary); }
            </style>
            <script>
            // Live-update the "Shown / Hidden" label as the user toggles
            document.querySelectorAll('.ad-social-toggle input').forEach(cb => {
                const label = cb.parentElement.querySelector('.ad-social-state');
                cb.addEventListener('change', () => { label.textContent = cb.checked ? 'Shown' : 'Hidden'; });
            });
            </script>

        <?php elseif ($tab === 'cookies'): ?>
            <div class="ad-form-row">
                <label class="ad-form-toggle">
                    <input type="checkbox" name="cookies_enabled" <?= !empty($ck['enabled']) ? 'checked' : '' ?>>
                    <span class="ad-form-toggle-knob" aria-hidden="true"></span>
                    <span class="ad-form-toggle-text">
                        <strong>Show cookies banner</strong>
                        <small>Display a consent banner to first-time visitors.</small>
                    </span>
                </label>
            </div>
            <div class="ad-form-row">
                <label class="ad-form-label" for="cookies_title">Banner Title</label>
                <input class="ad-form-input" type="text" id="cookies_title" name="cookies_title" value="<?= htmlspecialchars($ck['title'] ?? '') ?>" placeholder="We use cookies">
            </div>
            <div class="ad-form-row">
                <label class="ad-form-label" for="cookies_message">Banner Message</label>
                <textarea class="ad-form-input" id="cookies_message" name="cookies_message" rows="3" placeholder="We use cookies to improve your experience..."><?= htmlspecialchars($ck['message'] ?? '') ?></textarea>
            </div>
            <div class="ad-form-row two">
                <div>
                    <label class="ad-form-label" for="cookies_accept">Accept Button Text</label>
                    <input class="ad-form-input" type="text" id="cookies_accept" name="cookies_accept" value="<?= htmlspecialchars($ck['accept'] ?? 'Accept') ?>">
                </div>
                <div>
                    <label class="ad-form-label" for="cookies_decline">Decline Button Text</label>
                    <input class="ad-form-input" type="text" id="cookies_decline" name="cookies_decline" value="<?= htmlspecialchars($ck['decline'] ?? 'Decline') ?>">
                </div>
            </div>
            <div class="ad-form-row">
                <label class="ad-form-label" for="cookies_policy">Privacy Policy URL</label>
                <input class="ad-form-input" type="text" id="cookies_policy" name="cookies_policy" value="<?= htmlspecialchars($ck['policy_url'] ?? '') ?>" placeholder="/privacy.php">
            </div>

        <?php elseif ($tab === 'ai'): ?>
            <p class="ad-form-help" style="background: rgba(99, 102, 241, 0.06); padding: 12px 16px; border-radius: 8px; border-left: 3px solid var(--ad-primary, #6366f1);">
                💡 Looking for <strong>Google Analytics</strong> &amp; <strong>Search Console</strong>? They've moved to
                <a href="<?= htmlspecialchars(url('/admin/seo-tools.php')) ?>" style="font-weight: 700;">Admin → System Tools → SEO Tools</a>.
            </p>

            <p class="ad-form-help">
                Optional. When you provide an OpenAI-compatible API key, AI-enabled
                generators (Instagram Bio, TikTok Username, …) call a real LLM for
                premium, context-aware results. Without a key, tools fall back
                to their built-in template engine — still functional, just less
                polished.
                <br><br>
                <strong>Default provider: Groq — 100% free, no credit card.</strong>
                Sub-second responses, Llama 3.3 70B output quality is on par with
                paid tier models.
            </p>

            <?php $aiK = (string) setting('ai.api_key', ''); ?>
            <div class="ad-form-row">
                <label class="ad-form-label" for="ai_api_key">
                    API key
                    <small>Stored locally — only sent to the endpoint configured below. Groq keys start with <code>gsk_</code>, OpenAI keys with <code>sk-</code>.</small>
                </label>
                <input class="ad-form-input" type="password" id="ai_api_key" name="ai_api_key"
                       value="<?= htmlspecialchars($aiK) ?>"
                       placeholder="gsk_... or sk-..."
                       autocomplete="off">
                <?php if ($aiK !== ''): ?>
                <small class="ad-help ok">✓ AI generation active. Last 4: <code>…<?= htmlspecialchars(substr($aiK, -4)) ?></code></small>
                <?php else: ?>
                <small class="ad-help">
                    <strong>Free:</strong> get a Groq key at <a href="https://console.groq.com/keys" target="_blank" rel="noopener">console.groq.com/keys</a> (no card required, 14,400 requests/day free).<br>
                    <strong>Paid:</strong> OpenAI key at <a href="https://platform.openai.com/api-keys" target="_blank" rel="noopener">platform.openai.com/api-keys</a> (~$0.0001 per generation).
                </small>
                <?php endif; ?>
            </div>

            <div class="ad-form-row">
                <label class="ad-form-label" for="ai_model">
                    Model
                    <small>For Groq: <code>llama-3.3-70b-versatile</code> (best) or <code>llama-3.1-8b-instant</code> (fastest). For OpenAI: <code>gpt-4o-mini</code>.</small>
                </label>
                <input class="ad-form-input" type="text" id="ai_model" name="ai_model"
                       value="<?= htmlspecialchars((string) setting('ai.model', 'llama-3.3-70b-versatile')) ?>"
                       placeholder="llama-3.3-70b-versatile">
            </div>

            <div class="ad-form-row">
                <label class="ad-form-label" for="ai_endpoint">
                    Endpoint
                    <small>OpenAI-compatible chat-completions URL. Change this to swap providers without touching code.</small>
                </label>
                <input class="ad-form-input" type="text" id="ai_endpoint" name="ai_endpoint"
                       value="<?= htmlspecialchars((string) setting('ai.endpoint', 'https://api.groq.com/openai/v1/chat/completions')) ?>"
                       placeholder="https://api.groq.com/openai/v1/chat/completions">
            </div>

        <?php elseif ($tab === 'appearance'):
            $current_preset = (string) setting('admin.theme.preset', 'emerald');
            $current_custom = (string) setting('admin.theme.custom_color', '#059669');
            $presets        = admin_theme_presets();
        ?>
            <p class="ad-form-help">
                Pick a preset palette or choose a custom color. Your selection applies to every admin page —
                sidebar, buttons, focus rings, badges, charts, and the brand mark — and is saved per-site.
                The public site is unaffected.
            </p>

            <div class="ad-theme-grid">
                <?php foreach ($presets as $key => $p): ?>
                <label class="ad-theme-card <?= $current_preset === $key ? 'selected' : '' ?>">
                    <input type="radio" name="theme_preset" value="<?= htmlspecialchars($key) ?>"
                           <?= $current_preset === $key ? 'checked' : '' ?>>
                    <span class="ad-theme-swatch" style="background: <?= htmlspecialchars($p['grad']) ?>;"></span>
                    <span class="ad-theme-name"><?= htmlspecialchars($p['label']) ?></span>
                    <span class="ad-theme-hex"><?= htmlspecialchars($p['hex']) ?></span>
                </label>
                <?php endforeach; ?>

                <label class="ad-theme-card ad-theme-card-custom <?= $current_preset === 'custom' ? 'selected' : '' ?>">
                    <input type="radio" name="theme_preset" value="custom"
                           <?= $current_preset === 'custom' ? 'checked' : '' ?>>
                    <span class="ad-theme-swatch" id="customSwatch"
                          style="background: linear-gradient(135deg,
                            <?= htmlspecialchars($current_custom) ?>,
                            <?= htmlspecialchars($current_custom) ?>);"></span>
                    <span class="ad-theme-name">Custom</span>
                    <span class="ad-theme-hex" id="customHexLabel"><?= htmlspecialchars($current_custom) ?></span>
                </label>
            </div>

            <div class="ad-form-divider">Custom Color</div>

            <div class="ad-form-row">
                <label class="ad-form-label" for="theme_custom_color">
                    Pick any color
                    <small>Used when "Custom" is selected above. The gradient is auto-derived (darker → base → lighter) so the brand mark and primary buttons keep their depth.</small>
                </label>
                <div style="display:flex; align-items:center; gap:12px;">
                    <input class="ad-form-input ad-color-input" type="color"
                           id="theme_custom_color" name="theme_custom_color"
                           value="<?= htmlspecialchars($current_custom !== '' ? $current_custom : '#059669') ?>">
                    <code id="customHexCode" style="font-size:13px; color:var(--ad-text-3);"><?= htmlspecialchars($current_custom !== '' ? $current_custom : '#059669') ?></code>
                </div>
            </div>

            <script>
            // Live-update the Custom swatch + hex label when the color picker changes
            (() => {
                const picker     = document.getElementById('theme_custom_color');
                const swatch     = document.getElementById('customSwatch');
                const hexLabel   = document.getElementById('customHexLabel');
                const hexCode    = document.getElementById('customHexCode');
                const customCard = document.querySelector('.ad-theme-card-custom');
                const customRadio= customCard?.querySelector('input[type="radio"]');
                if (!picker || !swatch) return;

                const lighten = (hex, amt) => {
                    const r = parseInt(hex.slice(1,3), 16),
                          g = parseInt(hex.slice(3,5), 16),
                          b = parseInt(hex.slice(5,7), 16);
                    const m = (c) => Math.round(c + (255 - c) * amt).toString(16).padStart(2, '0');
                    return '#' + m(r) + m(g) + m(b);
                };
                const darken = (hex, amt) => {
                    const r = parseInt(hex.slice(1,3), 16),
                          g = parseInt(hex.slice(3,5), 16),
                          b = parseInt(hex.slice(5,7), 16);
                    const m = (c) => Math.round(c * (1 - amt)).toString(16).padStart(2, '0');
                    return '#' + m(r) + m(g) + m(b);
                };

                const sync = () => {
                    const v = picker.value;
                    swatch.style.background = `linear-gradient(135deg, ${darken(v, 0.18)} 0%, ${v} 50%, ${lighten(v, 0.32)} 100%)`;
                    hexLabel.textContent = v;
                    hexCode.textContent  = v;
                };
                picker.addEventListener('input', sync);
                // When user touches the color picker, auto-select the Custom radio
                picker.addEventListener('input', () => { if (customRadio) customRadio.checked = true; });
                sync();

                // Mark the .selected class on whichever card's radio is checked
                document.querySelectorAll('.ad-theme-card input[type="radio"]').forEach((r) => {
                    r.addEventListener('change', () => {
                        document.querySelectorAll('.ad-theme-card').forEach(c => c.classList.remove('selected'));
                        r.closest('.ad-theme-card')?.classList.add('selected');
                    });
                });
            })();
            </script>
        <?php endif; ?>

        <div class="ad-form-actions">
            <button type="reset" class="ad-btn ghost">Reset</button>
            <button type="submit" class="ad-btn primary">
                Save Changes
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="14" height="14"><polyline points="20 6 9 17 4 12"/></svg>
            </button>
        </div>
    </form>
</div>

<?php include __DIR__ . '/includes/admin-footer.php'; ?>
