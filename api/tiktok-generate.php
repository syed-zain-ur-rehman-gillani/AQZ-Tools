<?php
/**
 * TikTok username generator — AI endpoint.
 *
 * POST a vibe + style toggles + optional name, get back N TikTok-rule-safe
 * usernames from an OpenAI-compatible chat-completions API.
 *
 * The API key is read from `setting('ai.api_key')`. When it's blank, this
 * endpoint returns 501 so the JS client can fall back to template mode.
 *
 * Inputs (form-urlencoded or JSON body):
 *   vibe            string   one of the 11 vibes + 'random'
 *   length          string   short|medium|long
 *   count           int      1..30
 *   name            string   optional, ≤16 chars
 *   useDots         '1'|''   include dots in handles
 *   useUnderscores  '1'|''   include underscores
 *   includeNumbers  '1'|''   sprinkle 07/22/99 etc.
 *   lowercase       '1'|''   force a–z (recommended)
 *
 * Returns:
 *   200  { ok: true,  handles: ["...", "..."], model: "gpt-4o-mini" }
 *   501  { ok: false, error: 'AI not configured' }
 *   4xx  { ok: false, error: '...' }
 *   5xx  { ok: false, error: '...' }
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function api_json(array $data, int $status = 200): void {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    api_json(['ok' => false, 'error' => 'POST only'], 405);
}

$body = $_POST;
if (empty($body)) {
    $raw = file_get_contents('php://input') ?: '';
    if ($raw !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) $body = $decoded;
    }
}

$VIBES = [
    'aesthetic'  => 'soft, dreamy, poetic, golden-hour energy',
    'cute'       => 'pink, playful, coquette, sparkly main-character',
    'vibey'      => 'coastal, slow-living, indie, warm summer',
    'edgy'       => 'dark, alt, gothic, void/grunge energy',
    'funny'      => 'goofy, meme-friendly, silly food/animal humour',
    'foodie'     => 'home-cook, recipes, baking, warm and inviting',
    'fitness'    => 'gym, strength, daily-grind, no-nonsense coach',
    'influencer' => 'creator-economy, daily-vlog, lifestyle TV vibe',
    'gaming'     => 'streamer, esports, edgy callsign, twitch energy',
    'beauty'     => 'glam, skincare, MUA, luxe and dewy',
    'music'      => 'indie artist, songwriter, lofi/synth, late-night',
    'random'     => 'mix of any of the above — vary across the list',
];

$vibe = (string) ($body['vibe'] ?? 'aesthetic');
if (!isset($VIBES[$vibe])) $vibe = 'aesthetic';

$length = (string) ($body['length'] ?? 'medium');
if (!in_array($length, ['short', 'medium', 'long'], true)) $length = 'medium';

$count = max(1, min(30, (int) ($body['count'] ?? 12)));

$name           = trim((string) ($body['name'] ?? ''));
$useDots        = !empty($body['useDots']);
$useUnderscores = !empty($body['useUnderscores']);
$includeNumbers = !empty($body['includeNumbers']);
$lowercase      = !empty($body['lowercase']);

if (strlen($name) > 16) {
    api_json(['ok' => false, 'error' => 'Name too long'], 400);
}

$apiKey   = trim((string) setting('ai.api_key', ''));
$model    = trim((string) setting('ai.model', 'gpt-4o-mini'));
$endpoint = trim((string) setting('ai.endpoint', 'https://api.openai.com/v1/chat/completions'));

if ($apiKey === '') {
    api_json([
        'ok'    => false,
        'error' => 'AI not configured',
        'hint'  => 'Set ai.api_key in admin settings to enable AI mode.',
    ], 501);
}

/* ────────── Build the prompt ────────── */

$lengthHint = [
    'short'  => '4–9 characters, single word or short combo',
    'medium' => '8–16 characters, adjective + noun style',
    'long'   => '14–24 characters, adjective + noun + suffix',
][$length];

$styleParts = [];
if ($useDots)        $styleParts[] = 'allow dots (.)';
if ($useUnderscores) $styleParts[] = 'allow underscores (_)';
if (!$useDots && !$useUnderscores) $styleParts[] = 'no separators (single token)';
if ($includeNumbers) $styleParts[] = 'sprinkle numbers like 07, 22, 99 in some';
if ($lowercase)      $styleParts[] = 'lowercase only';
$styleHint = implode(', ', $styleParts);

$nameLine = $name !== ''
    ? "Weave the user's name \"{$name}\" into about a third of the handles (variations like {$name}.something, miss.{$name}, the.{$name}.tv, etc.). The rest should not use the name."
    : "No user name provided — invent original handles only.";

$systemPrompt = <<<SYS
You are a professional TikTok username strategist. You generate handles that real, popular creators on TikTok would actually pick — modern, on-trend, unique, easy to read, never cringe, never AI-generic.

Hard rules (TikTok platform):
- 4 to 24 characters total.
- Allowed characters: a–z, 0–9, dot (.), underscore (_).
- Must NOT start or end with a dot or underscore.
- Must NOT contain two dots in a row.
- No spaces, no other punctuation, no emoji.

Quality rules:
- Each handle must be UNIQUE in the list — no duplicates, no near-duplicates.
- Match the requested vibe consistently across the list.
- Avoid clichés like "official", "real", "the_", "_xo" unless the vibe actually calls for it.
- Avoid fake-celeb names. Avoid trademarked words (nike, disney, marvel, etc.).
- Prefer handles that sound like a real person/brand a viewer would tap to follow.
SYS;

$userPrompt = <<<USR
Generate {$count} unique TikTok usernames for this profile.

Vibe: {$vibe} ({$VIBES[$vibe]})
Length style: {$length} — {$lengthHint}
Style toggles: {$styleHint}
Name: {$nameLine}

Return ONLY a JSON object in this exact shape, no markdown, no commentary:
{"handles":["handle1","handle2","handle3", ...]}

Generate exactly {$count} handles. Each one must follow ALL the TikTok platform rules above (4–24 chars, only a–z 0–9 . _, no leading/trailing dot, no "..").
USR;

/* ────────── Call OpenAI ────────── */

$payload = [
    'model'           => $model,
    'temperature'     => 0.9,
    'max_tokens'      => 800,
    'response_format' => ['type' => 'json_object'],
    'messages'        => [
        ['role' => 'system', 'content' => $systemPrompt],
        ['role' => 'user',   'content' => $userPrompt],
    ],
];

$ch = curl_init($endpoint);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
    CURLOPT_HTTPHEADER     => [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $apiKey,
    ],
    CURLOPT_TIMEOUT        => 30,
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_SSL_VERIFYPEER => true,
]);
$res    = curl_exec($ch);
$status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
$cerr   = curl_error($ch);
curl_close($ch);

if ($res === false || $status === 0) {
    api_json(['ok' => false, 'error' => 'Network error: ' . ($cerr ?: 'unknown')], 502);
}
if ($status >= 400) {
    $upstream = json_decode((string) $res, true);
    $msg = $upstream['error']['message'] ?? "Upstream HTTP {$status}";
    api_json(['ok' => false, 'error' => 'AI provider: ' . $msg], 502);
}

$decoded = json_decode((string) $res, true);
$content = $decoded['choices'][0]['message']['content'] ?? '';
$parsed  = json_decode($content, true);

if (!is_array($parsed) || !isset($parsed['handles']) || !is_array($parsed['handles'])) {
    api_json(['ok' => false, 'error' => 'AI returned malformed JSON'], 502);
}

/* ────────── Sanitize: enforce TikTok rules + user toggles ────────── */

$normalize = function (string $s) use ($lowercase, $useDots, $useUnderscores): ?string {
    $s = trim($s);
    if ($lowercase) $s = strtolower($s);
    // Strip everything not in the TikTok allowlist
    $s = preg_replace('/[^a-zA-Z0-9._]/', '', $s) ?? '';
    if (!$useDots)        $s = str_replace('.', '', $s);
    if (!$useUnderscores) $s = str_replace('_', '', $s);
    // Collapse repeats — TikTok forbids ".."
    $s = preg_replace('/\.{2,}/', '.', $s) ?? '';
    $s = preg_replace('/_{2,}/', '_', $s) ?? '';
    // No leading/trailing . or _
    $s = preg_replace('/^[._]+|[._]+$/', '', $s) ?? '';
    if (strlen($s) < 4 || strlen($s) > 24) return null;
    return $s;
};

$handles = [];
$seen    = [];
foreach ($parsed['handles'] as $h) {
    if (!is_string($h)) continue;
    $clean = $normalize($h);
    if ($clean === null) continue;
    $key = strtolower($clean);
    if (isset($seen[$key])) continue;
    $seen[$key] = true;
    $handles[] = $clean;
}

if (empty($handles)) {
    api_json(['ok' => false, 'error' => 'AI produced no usable handles'], 502);
}

api_json([
    'ok'      => true,
    'handles' => $handles,
    'model'   => $model,
]);
