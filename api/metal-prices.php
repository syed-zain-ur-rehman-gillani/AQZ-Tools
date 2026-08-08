<?php
/**
 * Live gold & silver spot prices — server-side proxy.
 *
 * Returns the USD price per GRAM of pure (24k / .999) metal. The Zakat
 * calculator's client JS then converts that into the user's selected
 * currency using the existing open.er-api.com FX layer and fills the
 * nisab price fields.
 *
 * Designed to KEEP WORKING long-term (no API key, no single point of failure):
 *   • Multi-provider fallback chain: gold-api.com → swissquote public feed.
 *   • Server-side file cache (database/metal-prices-cache.json, 6h TTL) so we
 *     make very few upstream calls and survive brief provider outages.
 *   • Stale-while-error: if every provider is down, we serve the last cached
 *     value (even if expired) instead of failing.
 *   • Hardcoded last-resort defaults (flagged stale) so this endpoint NEVER
 *     returns an unrecoverable error. The tool also always lets the user type
 *     prices by hand, so accuracy never depends solely on the API.
 *
 * GET  (optional ?refresh=1 to bypass the cache and force a fresh fetch)
 * Returns:
 *   { ok:true, gold_usd_g:<float>, silver_usd_g:<float>,
 *     source:'cache'|'gold-api'|'swissquote'|'stale-cache'|'fallback',
 *     updated_at:<unix>, stale:<bool> }
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

const MP_OZ_TO_G    = 31.1034768;                                   // troy ounce → gram
const MP_CACHE_FILE = __DIR__ . '/../database/metal-prices-cache.json';
const MP_TTL        = 6 * 3600;                                     // 6 hours
// Absolute last-resort approximate USD/gram (only if cache empty AND all providers down)
const MP_FALLBACK   = ['gold' => 125.00, 'silver' => 1.50];

function mp_out(array $d, int $status = 200): void {
    http_response_code($status);
    echo json_encode($d, JSON_UNESCAPED_SLASHES);
    exit;
}

/** GET a URL with short timeouts. Returns the body string, or null on any failure. */
function mp_get(string $url): ?string {
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 12,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_USERAGENT      => 'AQZTools/1.0 (+https://aqztools.com)',
            CURLOPT_HTTPHEADER     => ['Accept: application/json'],
        ]);
        $res  = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return ($res !== false && $code >= 200 && $code < 300) ? (string) $res : null;
    }
    // Fallback if curl is unavailable
    $ctx = stream_context_create(['http' => [
        'timeout' => 12,
        'header'  => "Accept: application/json\r\nUser-Agent: AQZTools/1.0\r\n",
    ]]);
    $res = @file_get_contents($url, false, $ctx);
    return $res !== false ? (string) $res : null;
}

/** Provider 1: gold-api.com — one call each for XAU / XAG, USD per troy oz, no key. */
function mp_provider_goldapi(): ?array {
    $xau = mp_get('https://api.gold-api.com/price/XAU');
    $xag = mp_get('https://api.gold-api.com/price/XAG');
    if ($xau === null || $xag === null) return null;
    $gp = (float) (json_decode($xau, true)['price'] ?? 0);
    $sp = (float) (json_decode($xag, true)['price'] ?? 0);
    if ($gp <= 0 || $sp <= 0) return null;
    return ['gold' => $gp / MP_OZ_TO_G, 'silver' => $sp / MP_OZ_TO_G];
}

/** Provider 2: swissquote public feed — XAU/USD & XAG/USD bid/ask, USD per oz, no key. */
function mp_provider_swissquote(): ?array {
    $mid = function (?string $body): float {
        if ($body === null) return 0.0;
        $p = json_decode($body, true)[0]['spreadProfilePrices'][0] ?? null;
        if (!$p) return 0.0;
        $bid = (float) ($p['bid'] ?? 0);
        $ask = (float) ($p['ask'] ?? 0);
        return ($bid > 0 && $ask > 0) ? ($bid + $ask) / 2 : 0.0;
    };
    $gp = $mid(mp_get('https://forex-data-feed.swissquote.com/public-quotes/bboquotes/instrument/XAU/USD'));
    $sp = $mid(mp_get('https://forex-data-feed.swissquote.com/public-quotes/bboquotes/instrument/XAG/USD'));
    if ($gp <= 0 || $sp <= 0) return null;
    return ['gold' => $gp / MP_OZ_TO_G, 'silver' => $sp / MP_OZ_TO_G];
}

function mp_read_cache(): ?array {
    if (!is_file(MP_CACHE_FILE)) return null;
    $j = json_decode((string) @file_get_contents(MP_CACHE_FILE), true);
    return (is_array($j) && isset($j['gold_usd_g'], $j['silver_usd_g'], $j['t'])) ? $j : null;
}

function mp_write_cache(array $data): void {
    @file_put_contents(MP_CACHE_FILE, json_encode($data, JSON_UNESCAPED_SLASHES), LOCK_EX);
}

/* ── Serve ─────────────────────────────────────────── */
$refresh = isset($_GET['refresh']);
$cache   = mp_read_cache();

// 1) Fresh cache → serve immediately (keeps upstream calls rare)
if (!$refresh && $cache && (time() - (int) $cache['t']) < MP_TTL) {
    mp_out([
        'ok'           => true,
        'gold_usd_g'   => round((float) $cache['gold_usd_g'], 4),
        'silver_usd_g' => round((float) $cache['silver_usd_g'], 4),
        'source'       => 'cache',
        'updated_at'   => (int) $cache['t'],
        'stale'        => false,
    ]);
}

// 2) Try live providers in order
$prices = null;
$source = null;
foreach (['gold-api' => 'mp_provider_goldapi', 'swissquote' => 'mp_provider_swissquote'] as $label => $fn) {
    $prices = $fn();
    if ($prices) { $source = $label; break; }
}

if ($prices) {
    $payload = [
        'gold_usd_g'   => $prices['gold'],
        'silver_usd_g' => $prices['silver'],
        't'            => time(),
        'source'       => $source,
    ];
    mp_write_cache($payload);
    mp_out([
        'ok'           => true,
        'gold_usd_g'   => round($prices['gold'], 4),
        'silver_usd_g' => round($prices['silver'], 4),
        'source'       => $source,
        'updated_at'   => $payload['t'],
        'stale'        => false,
    ]);
}

// 3) All providers down → serve stale cache if we have any (better than nothing)
if ($cache) {
    mp_out([
        'ok'           => true,
        'gold_usd_g'   => round((float) $cache['gold_usd_g'], 4),
        'silver_usd_g' => round((float) $cache['silver_usd_g'], 4),
        'source'       => 'stale-cache',
        'updated_at'   => (int) $cache['t'],
        'stale'        => true,
    ]);
}

// 4) Absolute last resort → hardcoded approximate defaults, clearly flagged stale
mp_out([
    'ok'           => true,
    'gold_usd_g'   => MP_FALLBACK['gold'],
    'silver_usd_g' => MP_FALLBACK['silver'],
    'source'       => 'fallback',
    'updated_at'   => 0,
    'stale'        => true,
]);
