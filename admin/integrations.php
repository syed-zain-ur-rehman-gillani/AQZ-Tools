<?php
/**
 * Admin → System Tools → Integrations
 *
 * One central hub for every external API the site talks to. Each integration
 * is a card: what it powers, its key (when it needs one), and a live "Test"
 * button that pings the real service and reports back — all without leaving
 * the page (AJAX).
 *
 * Adding a NEW integration later = add one entry to $INTEGRATIONS plus a
 * matching intg_test_<id>() function. Keyed integrations also read/write a
 * setting via set_setting()/setting().
 */

require_once __DIR__ . '/includes/auth.php';
admin_require_login(); // enforce login before any output/mutation (security)
require_once __DIR__ . '/../includes/functions.php';

$admin_page  = 'integrations';
$admin_title = 'Integrations';
$admin_crumbs = [
    ['name' => 'Home',         'url' => url('/admin/')],
    ['name' => 'Integrations', 'url' => null],
];

/* ────── Shared HTTP helper ────── */
function intg_http(string $url, array $opts = []): array {
    $ch = curl_init($url);
    $co = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => $opts['timeout'] ?? 15,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_USERAGENT      => 'AQZTools/1.0 (+https://aqztools.com)',
    ];
    if (($opts['method'] ?? 'GET') === 'POST') {
        $co[CURLOPT_POST]       = true;
        $co[CURLOPT_POSTFIELDS] = $opts['body'] ?? '';
    }
    if (!empty($opts['headers'])) $co[CURLOPT_HTTPHEADER] = $opts['headers'];
    curl_setopt_array($ch, $co);
    $res    = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err    = curl_error($ch);
    curl_close($ch);
    return ['status' => $status, 'body' => $res === false ? '' : (string) $res, 'error' => $err];
}

/* ────── Per-integration live tests ────── */
function intg_test_ai(): array {
    $key = trim((string) setting('ai.api_key', ''));
    if ($key === '') return ['ok' => false, 'message' => 'No API key saved — paste a Groq key above and click Save first.'];
    $endpoint = trim((string) setting('ai.endpoint', '')) ?: 'https://api.groq.com/openai/v1/chat/completions';
    $model    = trim((string) setting('ai.model', ''))    ?: 'llama-3.3-70b-versatile';
    $payload  = json_encode([
        'model'      => $model,
        'messages'   => [['role' => 'user', 'content' => 'Reply with exactly one word: pong']],
        'max_tokens' => 5,
    ]);
    $r = intg_http($endpoint, [
        'method'  => 'POST',
        'timeout' => 20,
        'headers' => ['Content-Type: application/json', 'Authorization: Bearer ' . $key],
        'body'    => $payload,
    ]);
    if ($r['status'] === 0)   return ['ok' => false, 'message' => 'Network error — could not reach the endpoint.' . ($r['error'] ? ' (' . $r['error'] . ')' : '')];
    if ($r['status'] === 401) return ['ok' => false, 'message' => 'Key rejected (401) — the API key is invalid or expired.'];
    if ($r['status'] === 404) return ['ok' => false, 'message' => '404 — check the model name and endpoint URL below.'];
    if ($r['status'] >= 400) {
        $j = json_decode($r['body'], true);
        return ['ok' => false, 'message' => 'HTTP ' . $r['status'] . ' — ' . ($j['error']['message'] ?? 'upstream error')];
    }
    $j = json_decode($r['body'], true);
    $reply = trim((string) ($j['choices'][0]['message']['content'] ?? ''));
    return ['ok' => true, 'message' => 'Connected ✓ ' . $model . ' replied: "' . mb_substr($reply, 0, 40) . '"'];
}

function intg_test_fx(): array {
    $r = intg_http('https://open.er-api.com/v6/latest/USD', ['timeout' => 15]);
    $j = json_decode($r['body'], true);
    if (($j['result'] ?? '') !== 'success') return ['ok' => false, 'message' => 'HTTP ' . $r['status'] . ' — no rates returned' . ($r['error'] ? ': ' . $r['error'] : '')];
    $pkr = $j['rates']['PKR'] ?? '?';
    return ['ok' => true, 'message' => 'Live ✓ USD→PKR = ' . $pkr . ' · ' . count($j['rates'] ?? []) . ' currencies available'];
}

function intg_test_metals(): array {
    $r = intg_http('https://api.gold-api.com/price/XAU', ['timeout' => 15]);
    $j = json_decode($r['body'], true);
    $p = (float) ($j['price'] ?? 0);
    if ($p <= 0) return ['ok' => false, 'message' => 'HTTP ' . $r['status'] . ' — no gold price returned' . ($r['error'] ? ': ' . $r['error'] : '')];
    return ['ok' => true, 'message' => 'Live ✓ Gold $' . round($p, 2) . '/oz (= $' . round($p / 31.1034768, 2) . '/g spot)'];
}

function intg_test_prayer(): array {
    $d = date('d-m-Y');
    $r = intg_http('https://api.aladhan.com/v1/timings/' . $d . '?latitude=24.8607&longitude=67.0011', ['timeout' => 15]);
    $j = json_decode($r['body'], true);
    $t = $j['data']['timings'] ?? null;
    if (!$t || empty($t['Fajr'])) return ['ok' => false, 'message' => 'HTTP ' . $r['status'] . ' — no prayer timings returned'];
    return ['ok' => true, 'message' => 'Live ✓ (Karachi today) Fajr ' . $t['Fajr'] . ' · Maghrib ' . $t['Maghrib']];
}

function intg_test_geocode(): array {
    $r = intg_http('https://nominatim.openstreetmap.org/search?city=London&country=UK&format=json&limit=1', [
        'timeout' => 15,
        'headers' => ['Accept-Language: en'],
    ]);
    $j = json_decode($r['body'], true);
    if (!is_array($j) || !isset($j[0]['lat'])) return ['ok' => false, 'message' => 'HTTP ' . $r['status'] . ' — no geocoding result'];
    return ['ok' => true, 'message' => 'Live ✓ "London" → ' . round((float) $j[0]['lat'], 3) . ', ' . round((float) $j[0]['lon'], 3)];
}

/* ────── Integration registry (extensible — add a row + intg_test_<id>) ────── */
$INTEGRATIONS = [
    'ai' => [
        'name'     => 'AI Provider (Groq / OpenAI)',
        'icon'     => '🤖',
        'keyed'    => true,
        'provider' => 'Groq · api.groq.com',
        'powers'   => ['Instagram Bio', 'TikTok Username', 'Gamertag'],
        'desc'     => 'Real-time AI generation. Without a key these tools fall back to built-in offline templates. Groq is free — no credit card.',
        'help'     => 'Get a free key at console.groq.com/keys (starts with gsk_).',
    ],
    'fx' => [
        'name'     => 'Currency Exchange Rates',
        'icon'     => '💱',
        'keyed'    => false,
        'provider' => 'open.er-api.com',
        'powers'   => ['Fitrana', 'Qurbani', 'Zakat'],
        'desc'     => 'Live currency conversion across 160+ currencies. Cached 1 hour in the browser. No key required.',
    ],
    'metals' => [
        'name'     => 'Gold & Silver Prices',
        'icon'     => '🥇',
        'keyed'    => false,
        'provider' => 'gold-api.com → swissquote (fallback)',
        'powers'   => ['Zakat Calculator'],
        'desc'     => 'Live spot metal prices for the nisab threshold. Server-cached 6h with a two-provider fallback. No key required.',
    ],
    'prayer' => [
        'name'     => 'Prayer Times',
        'icon'     => '🕌',
        'keyed'    => false,
        'provider' => 'Aladhan API',
        'powers'   => ['Ramadan Calendar', 'Fasting Calculator'],
        'desc'     => 'Daily Fajr / Maghrib (Suhur / Iftar) times by location. No key required.',
    ],
    'geocode' => [
        'name'     => 'City Geocoding',
        'icon'     => '📍',
        'keyed'    => false,
        'provider' => 'OpenStreetMap Nominatim',
        'powers'   => ['Ramadan Calendar'],
        'desc'     => 'Turns a typed city name into coordinates for accurate prayer times. No key required.',
    ],
];

/* ────── POST: save AI key, clear it, or run a test (AJAX) ────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $is_ajax = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';

    if (!csrf_check($_POST['_csrf'] ?? '')) {
        if ($is_ajax) { http_response_code(400); header('Content-Type: application/json'); echo json_encode(['ok' => false, 'message' => 'Session expired — refresh and try again.']); exit; }
        $_SESSION['aqz_flash'] = ['type' => 'error', 'message' => 'Session expired.'];
        header('Location: ' . url('/admin/integrations.php')); exit;
    }

    $op = (string) ($_POST['op'] ?? '');

    if ($op === 'test') {
        $id = preg_replace('/[^a-z]/', '', (string) ($_POST['id'] ?? ''));
        $fn = 'intg_test_' . $id;
        $result = ($id !== '' && function_exists($fn)) ? $fn() : ['ok' => false, 'message' => 'Unknown integration.'];
        header('Content-Type: application/json');
        echo json_encode($result);
        exit;
    }

    if ($op === 'save_ai') {
        // Blank field keeps the existing key (avoids accidental wipe on save).
        $key_raw = trim((string) ($_POST['ai_api_key'] ?? ''));
        if ($key_raw !== '') {
            set_setting('ai.api_key', preg_replace('/^["\']|["\']$/', '', $key_raw));
        }
        $model = trim((string) ($_POST['ai_model'] ?? ''));
        if ($model !== '') set_setting('ai.model', $model);
        $endpoint = trim((string) ($_POST['ai_endpoint'] ?? ''));
        if ($endpoint !== '') set_setting('ai.endpoint', $endpoint);
        $_SESSION['aqz_flash'] = ['type' => 'success', 'message' => 'AI provider saved. Click “Test” to verify the connection.'];
        header('Location: ' . url('/admin/integrations.php'));
        exit;
    }

    if ($op === 'clear_ai') {
        set_setting('ai.api_key', '');
        $_SESSION['aqz_flash'] = ['type' => 'success', 'message' => 'AI key removed — generators will use offline templates.'];
        header('Location: ' . url('/admin/integrations.php'));
        exit;
    }
}

// Current AI config (key shown masked only)
$ai_key      = (string) setting('ai.api_key', '');
$ai_model    = (string) setting('ai.model', '') ?: 'llama-3.3-70b-versatile';
$ai_endpoint = (string) setting('ai.endpoint', '') ?: 'https://api.groq.com/openai/v1/chat/completions';
$ai_masked   = $ai_key !== '' ? (substr($ai_key, 0, 4) . str_repeat('•', 6) . substr($ai_key, -4)) : '';

include __DIR__ . '/includes/admin-header.php';
?>

<div class="ad-panel">
    <header class="ad-panel-head">
        <h2>Integrations <span class="ad-muted-count">(<?= count($INTEGRATIONS) ?>)</span></h2>
        <p>Every external service the tools talk to. Add keys where needed and run a live <strong>Test</strong> to confirm each one is reachable — no page reload.</p>
    </header>
</div>

<div class="intg-grid">
    <?php foreach ($INTEGRATIONS as $id => $ig):
        $keyed     = !empty($ig['keyed']);
        $configured = $keyed ? ($ai_key !== '') : true;
        $statusText = $keyed ? ($configured ? 'Configured' : 'Not configured') : 'No key needed';
        $statusCls  = $keyed ? ($configured ? 'ok' : 'warn') : 'neutral';
    ?>
    <section class="intg-card" data-intg="<?= htmlspecialchars($id) ?>">
        <div class="intg-card-head">
            <span class="intg-icon"><?= $ig['icon'] ?></span>
            <div class="intg-titles">
                <h3><?= htmlspecialchars($ig['name']) ?></h3>
                <span class="intg-provider"><?= htmlspecialchars($ig['provider']) ?></span>
            </div>
            <span class="intg-status intg-status-<?= $statusCls ?>"><?= $statusText ?></span>
        </div>

        <p class="intg-desc"><?= htmlspecialchars($ig['desc']) ?></p>

        <div class="intg-powers">
            <span class="intg-powers-label">Powers:</span>
            <?php foreach ($ig['powers'] as $p): ?><span class="intg-chip"><?= htmlspecialchars($p) ?></span><?php endforeach; ?>
        </div>

        <?php if ($keyed): ?>
        <form method="post" action="" class="intg-keyform">
            <?php csrf_field(); ?>
            <input type="hidden" name="op" value="save_ai">
            <?php if ($ai_key !== ''): ?>
                <div class="intg-keystatus">🔑 Saved key: <code><?= htmlspecialchars($ai_masked) ?></code>
                    <button type="submit" form="clearAiForm" class="intg-link-danger">remove</button>
                </div>
            <?php endif; ?>
            <label class="intg-label" for="ai_api_key">API Key</label>
            <input class="intg-input" type="password" id="ai_api_key" name="ai_api_key" autocomplete="off"
                   placeholder="<?= $ai_key !== '' ? 'Paste a new key to replace (blank = keep current)' : 'gsk_… paste your Groq key here' ?>">
            <details class="intg-advanced">
                <summary>Advanced (model &amp; endpoint)</summary>
                <label class="intg-label" for="ai_model">Model</label>
                <input class="intg-input" type="text" id="ai_model" name="ai_model" value="<?= htmlspecialchars($ai_model) ?>">
                <label class="intg-label" for="ai_endpoint">Endpoint</label>
                <input class="intg-input" type="text" id="ai_endpoint" name="ai_endpoint" value="<?= htmlspecialchars($ai_endpoint) ?>">
            </details>
            <p class="intg-help"><?= htmlspecialchars($ig['help'] ?? '') ?></p>
            <div class="intg-actions">
                <button type="submit" class="ad-btn primary">Save</button>
                <button type="button" class="ad-btn intg-test-btn" data-test="<?= htmlspecialchars($id) ?>">⚡ Test connection</button>
            </div>
        </form>
        <?php else: ?>
        <div class="intg-actions">
            <button type="button" class="ad-btn intg-test-btn" data-test="<?= htmlspecialchars($id) ?>">⚡ Test connection</button>
        </div>
        <?php endif; ?>

        <div class="intg-result" data-result hidden></div>
    </section>
    <?php endforeach; ?>
</div>

<!-- separate form so the "remove" link can clear the key -->
<form id="clearAiForm" method="post" action="" style="display:none;">
    <?php csrf_field(); ?>
    <input type="hidden" name="op" value="clear_ai">
</form>

<style>
.intg-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(340px,1fr));gap:18px;margin-top:20px}
.intg-card{background:var(--ad-card,#fff);border:1px solid var(--ad-border,#e5e7eb);border-radius:14px;padding:20px 22px;display:flex;flex-direction:column}
.intg-card-head{display:flex;align-items:center;gap:12px;margin-bottom:12px}
.intg-icon{font-size:26px;flex:none;width:44px;height:44px;display:flex;align-items:center;justify-content:center;background:var(--ad-hover,#f1f5f9);border-radius:11px}
.intg-titles{flex:1;min-width:0}
.intg-titles h3{margin:0;font-size:15.5px;line-height:1.25;color:var(--ad-text-1,#0f172a)}
.intg-provider{font-size:12px;color:var(--ad-text-4,#94a3b8)}
.intg-status{flex:none;font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.3px;padding:4px 9px;border-radius:99px}
.intg-status-ok{background:rgba(22,163,74,.12);color:#16a34a}
.intg-status-warn{background:rgba(245,158,11,.14);color:#b45309}
.intg-status-neutral{background:rgba(79,70,229,.1);color:#4f46e5}
.intg-desc{margin:0 0 12px;font-size:13px;line-height:1.5;color:var(--ad-text-3,#475569)}
.intg-powers{display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin-bottom:14px}
.intg-powers-label{font-size:12px;font-weight:600;color:var(--ad-text-4,#94a3b8)}
.intg-chip{font-size:11.5px;font-weight:600;padding:3px 9px;border-radius:99px;background:var(--ad-hover,#f1f5f9);color:var(--ad-text-2,#334155)}
.intg-keyform{margin-top:auto}
.intg-keystatus{font-size:12.5px;color:var(--ad-text-3,#475569);margin-bottom:10px}
.intg-keystatus code{background:var(--ad-hover,#f1f5f9);padding:2px 6px;border-radius:5px}
.intg-label{display:block;font-size:12px;font-weight:600;color:var(--ad-text-3,#475569);margin:8px 0 4px}
.intg-input{width:100%;padding:9px 12px;border:1px solid var(--ad-border,#e5e7eb);border-radius:9px;font-size:13px;font-family:inherit;box-sizing:border-box;background:var(--ad-bg,#fff);color:var(--ad-text-1,#0f172a)}
.intg-advanced{margin:10px 0 4px}
.intg-advanced summary{font-size:12px;color:var(--ad-text-4,#94a3b8);cursor:pointer}
.intg-help{font-size:11.5px;color:var(--ad-text-4,#94a3b8);margin:8px 0 0}
.intg-actions{display:flex;gap:8px;margin-top:14px;flex-wrap:wrap}
.intg-link-danger{background:none;border:0;color:#b91c1c;font:inherit;font-size:12px;cursor:pointer;text-decoration:underline;padding:0;margin-left:4px}
.intg-test-btn[disabled]{opacity:.6;cursor:default}
.intg-result{margin-top:12px;padding:10px 12px;border-radius:9px;font-size:12.5px;line-height:1.45;word-break:break-word}
.intg-result.ok{background:rgba(22,163,74,.09);border:1px solid rgba(22,163,74,.25);color:#15803d}
.intg-result.bad{background:rgba(225,29,72,.08);border:1px solid rgba(225,29,72,.22);color:#b91c1c}
.intg-result.loading{background:var(--ad-hover,#f1f5f9);border:1px solid var(--ad-border,#e5e7eb);color:var(--ad-text-3,#475569)}
</style>

<script>
(function () {
    const CSRF = <?= json_encode(csrf_token()) ?>;
    const ENDPOINT = <?= json_encode(url('/admin/integrations.php')) ?>;

    document.querySelectorAll('.intg-test-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const id   = btn.dataset.test;
            const card = btn.closest('.intg-card');
            const out  = card.querySelector('[data-result]');
            const label = btn.textContent;

            btn.disabled = true;
            out.hidden = false;
            out.className = 'intg-result loading';
            out.textContent = '⏳ Testing ' + id + '…';

            const body = new URLSearchParams({ _csrf: CSRF, op: 'test', id: id });
            fetch(ENDPOINT, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded' },
                body: body.toString(),
                credentials: 'same-origin'
            })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                out.className = 'intg-result ' + (res.ok ? 'ok' : 'bad');
                out.textContent = (res.ok ? '✅ ' : '❌ ') + (res.message || (res.ok ? 'OK' : 'Failed'));
            })
            .catch(function () {
                out.className = 'intg-result bad';
                out.textContent = '❌ Test request failed. Check your connection and try again.';
            })
            .finally(function () { btn.disabled = false; btn.textContent = label; });
        });
    });
})();
</script>

<?php include __DIR__ . '/includes/admin-footer.php'; ?>
