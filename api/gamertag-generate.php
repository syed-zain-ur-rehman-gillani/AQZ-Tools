<?php
/**
 * Gamertag generator — AI endpoint.
 *
 * POST a style + length + optional name, get back N gamertags from an
 * OpenAI-compatible chat-completions API.
 *
 * The API key is read from `setting('ai.api_key')`. When it's blank, this
 * endpoint returns 501 so the JS client can fall back to template mode.
 *
 * Inputs (form-urlencoded or JSON body):
 *   style           string   one of: cool, funny, pro, cute, mythical, classic, random
 *   length          string   short|medium|long
 *   count           int      1..30
 *   name            string   optional, ≤16 chars
 *   includeNumbers  '1'|''   sprinkle digits like 42, 99, 777
 *
 * Returns:
 *   200  { ok: true,  tags: ["...", "..."], model: "..." }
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

$STYLES = [
    'cool'     => 'dark, edgy, FPS / battle-royale energy (Shadow, Frost, Viper, Phantom, Reaper)',
    'funny'    => 'goofy, meme-y, animal/food humour (PotatoLlama, SoggyWaffle, GrumpyOtter)',
    'pro'      => 'tactical, esports, callsign-style, military-grade (AlphaSniper, EchoVanguard)',
    'cute'     => 'aesthetic, soft, pastel, cottagecore, kawaii (DreamyPetal, MoonBunny)',
    'mythical' => 'legendary, RPG, fantasy, epic gods/monsters (DragonOracle, EternalValkyrie)',
    'classic'  => 'retro 2000s Xbox era — xX_Xx wrappers, underscores, numbers (xXShadowXx, Reaper_99)',
    'random'   => 'mix of any of the above — vary across the list',
];

$style = (string) ($body['style'] ?? 'cool');
if (!isset($STYLES[$style])) $style = 'cool';

$length = (string) ($body['length'] ?? 'medium');
if (!in_array($length, ['short', 'medium', 'long'], true)) $length = 'medium';

$count = max(1, min(30, (int) ($body['count'] ?? 12)));

$name           = trim((string) ($body['name'] ?? ''));
$includeNumbers = !empty($body['includeNumbers']);

if (strlen($name) > 16) {
    api_json(['ok' => false, 'error' => 'Name too long'], 400);
}

$apiKey   = trim((string) setting('ai.api_key', ''));
$model    = trim((string) setting('ai.model', 'llama-3.3-70b-versatile'));
$endpoint = trim((string) setting('ai.endpoint', 'https://api.groq.com/openai/v1/chat/completions'));

if ($apiKey === '') {
    api_json([
        'ok'    => false,
        'error' => 'AI not configured',
        'hint'  => 'Set ai.api_key in admin settings to enable AI mode.',
    ], 501);
}

/* ────────── Build the prompt ────────── */

$lengthHint = [
    'short'  => '4–8 characters, single word or compact combo',
    'medium' => '8–14 characters, adjective + noun style',
    'long'   => '12–20 characters, adjective + noun + suffix or wrapper',
][$length];

$numberHint = $includeNumbers
    ? 'Sprinkle numbers (07, 13, 42, 77, 99, 777, 1337, etc.) into about half the tags. Numbers go at the end.'
    : 'Do NOT include any numbers in the tags.';

$nameHint = $name !== ''
    ? "Weave the user's name \"{$name}\" into about a third of the tags (e.g. {$name}Reaper, ShadowOf{$name}, xX{$name}Xx). The rest should not use the name."
    : "No user name provided — invent original tags only.";

$systemPrompt = <<<SYS
You are a professional gaming-username strategist. You generate gamertags that real, popular streamers / esports players / casual gamers would actually pick — modern, on-trend, never cringe, never AI-generic.

Hard rules (cross-platform compatible):
- 3 to 24 characters total.
- Allowed characters: letters (a–z, A–Z), digits (0–9), and underscores (_).
- No spaces, no dots, no special punctuation, no emoji.
- PascalCase or camelCase preferred (e.g. ShadowReaper, not shadowreaper or SHADOW_REAPER) — except for the "classic" style which uses underscores and xX_Xx wrappers.

Quality rules:
- Each tag must be UNIQUE in the list — no duplicates, no near-duplicates.
- Match the requested style consistently across the list.
- Avoid clichés like "TheRealX", "X_Official", "X_TTV" unless the style calls for it.
- Avoid trademarked names (Fortnite, Valorant, COD, Pokemon, Naruto, etc.).
- Tags should sound like a real gamer, not a bot.
SYS;

$userPrompt = <<<USR
Generate {$count} unique gamertags for this profile.

Style: {$style} ({$STYLES[$style]})
Length: {$length} — {$lengthHint}
Numbers: {$numberHint}
Name: {$nameHint}

Return ONLY a JSON object in this exact shape, no markdown, no commentary:
{"tags":["tag1","tag2","tag3", ...]}

Generate exactly {$count} tags. Each must follow ALL the platform rules above (3–24 chars, only a–z A–Z 0–9 _, no spaces or punctuation).
USR;

/* ────────── Call AI ────────── */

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

if (!is_array($parsed) || !isset($parsed['tags']) || !is_array($parsed['tags'])) {
    api_json(['ok' => false, 'error' => 'AI returned malformed JSON'], 502);
}

/* ────────── Sanitize: enforce platform rules ────────── */

$normalize = function (string $s): ?string {
    $s = trim($s);
    // Strip everything not in [a-zA-Z0-9_]
    $s = preg_replace('/[^a-zA-Z0-9_]/', '', $s) ?? '';
    // Collapse repeated underscores (e.g. "__" → "_")
    $s = preg_replace('/_{3,}/', '__', $s) ?? '';
    if (strlen($s) < 3 || strlen($s) > 24) return null;
    return $s;
};

$tags = [];
$seen = [];
foreach ($parsed['tags'] as $t) {
    if (!is_string($t)) continue;
    $clean = $normalize($t);
    if ($clean === null) continue;
    $key = strtolower($clean);
    if (isset($seen[$key])) continue;
    $seen[$key] = true;
    $tags[] = $clean;
}

if (empty($tags)) {
    api_json(['ok' => false, 'error' => 'AI produced no usable tags'], 502);
}

api_json([
    'ok'    => true,
    'tags'  => $tags,
    'model' => $model,
]);
