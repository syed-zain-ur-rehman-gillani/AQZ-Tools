<?php
/**
 * Instagram bio generator — AI endpoint.
 *
 * POST a vibe + optional persona fields, get back N bios from an OpenAI-
 * compatible chat-completions API.
 *
 * The API key is read from `setting('ai.api_key')`. When it's blank, this
 * endpoint returns 501 so the JS client can fall back to template mode.
 *
 * Inputs (form-urlencoded or JSON body):
 *   vibe       string   one of the 12 vibes (aesthetic, cute, funny, ...)
 *   length     int      2|3|4|5  (lines per bio)
 *   count      int      1|3|6|9  (how many bios)
 *   name       string   optional
 *   city       string   optional
 *   age        string   optional
 *   interest   string   optional, comma-separated
 *
 * Returns:
 *   200  { ok: true,  bios: [["line1","line2",...], ...] }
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

// Accept either JSON body or form-urlencoded
$body = $_POST;
if (empty($body)) {
    $raw = file_get_contents('php://input') ?: '';
    if ($raw !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) $body = $decoded;
    }
}

$VIBES = [
    'aesthetic'  => 'soft, slow-living, poetic, golden-hour energy',
    'cute'       => 'pink, playful, coquette, main-character energy',
    'funny'      => 'witty, self-deprecating, gen-z humour, sarcastic',
    'quotes'     => 'thoughtful, literary, contemplative, well-read',
    'business'   => 'professional, confident, results-oriented, founder/agency',
    'influencer' => 'creator-economy, brand-friendly, lifestyle-content',
    'fitness'    => 'evidence-based coach, no-nonsense, motivational',
    'foodie'     => 'home-cook, recipe-developer, warm and inviting',
    'travel'     => 'slow traveler, honest itineraries, real notes',
    'beauty'     => 'clean-beauty, MUA, honest reviews',
    'music'      => 'indie artist, songwriter, emotional, late-night',
    'gamer'      => 'streamer, esports, community-focused, twitch energy',
];

$vibe = (string) ($body['vibe'] ?? 'aesthetic');
if (!isset($VIBES[$vibe])) $vibe = 'aesthetic';

$length = max(2, min(5, (int) ($body['length'] ?? 3)));
$count  = max(1, min(9, (int) ($body['count']  ?? 3)));

$name     = trim((string) ($body['name']     ?? ''));
$city     = trim((string) ($body['city']     ?? ''));
$age      = trim((string) ($body['age']      ?? ''));
$interest = trim((string) ($body['interest'] ?? ''));

// Sanity caps (defense against junk/abuse)
if (strlen($name) > 40 || strlen($city) > 40 || strlen($age) > 4 || strlen($interest) > 200) {
    api_json(['ok' => false, 'error' => 'Inputs too long'], 400);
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

$personaParts = [];
if ($name !== '')     $personaParts[] = "Name: {$name}";
if ($city !== '')     $personaParts[] = "City: {$city}";
if ($age !== '')      $personaParts[] = "Age: {$age}";
if ($interest !== '') $personaParts[] = "Interests: {$interest}";

$persona = empty($personaParts)
    ? '(no persona details — invent plausible ones, but vary across bios)'
    : implode("\n- ", array_merge([''], $personaParts));

$systemPrompt = <<<SYS
You are a professional Instagram bio writer. Generate authentic, modern bios that feel like things real creators would actually post — never stiff, never AI-generic, never cringe. Hit the requested vibe with confidence.

Rules:
- Each bio is exactly the requested number of lines.
- Each line stays short — typical IG bios are punchy (5–12 words per line).
- Total bio under 150 characters when possible.
- Use the persona's name in line 1 when provided.
- Use modern Instagram conventions: leading dots (·), arrows (↓ ⤵ →), pipes (|), bullets (•), em-dashes (—), tasteful emojis.
- Each bio must be unique — different angles, different language.
- No fake metrics ("trusted by 50+") unless plausible for the persona.
- No cliché AI phrases like "join me on this journey" or "let's connect".
- Match the vibe's voice consistently across all lines of one bio.
SYS;

$userPrompt = <<<USR
Generate {$count} unique Instagram bio(s) for this profile.

Vibe: {$vibe} ({$VIBES[$vibe]})
Lines per bio: {$length}
Persona:{$persona}

Return ONLY a JSON object in this exact shape, no markdown, no commentary:
{"bios":[["line1","line2","line3"], ["line1","line2","line3"], ...]}

Each inner array has exactly {$length} strings. Generate {$count} bios.
USR;

/* ────────── Call OpenAI ────────── */

$payload = [
    'model'           => $model,
    'temperature'     => 0.85,
    'max_tokens'      => 900,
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
    // Surface the upstream error body but don't leak credentials
    $upstream = json_decode((string) $res, true);
    $msg = $upstream['error']['message'] ?? "Upstream HTTP {$status}";
    api_json(['ok' => false, 'error' => 'AI provider: ' . $msg], 502);
}

$decoded = json_decode((string) $res, true);
$content = $decoded['choices'][0]['message']['content'] ?? '';
$parsed  = json_decode($content, true);

if (!is_array($parsed) || !isset($parsed['bios']) || !is_array($parsed['bios'])) {
    api_json(['ok' => false, 'error' => 'AI returned malformed JSON'], 502);
}

// Sanitize: trim each line, enforce length, drop empties
$bios = [];
foreach ($parsed['bios'] as $b) {
    if (!is_array($b)) continue;
    $clean = [];
    foreach ($b as $line) {
        $s = trim((string) $line);
        if ($s !== '' && mb_strlen($s) <= 200) $clean[] = $s;
    }
    if (count($clean) >= 2) {
        // Pad/trim to the requested length
        while (count($clean) < $length) $clean[] = '';
        if (count($clean) > $length) $clean = array_slice($clean, 0, $length);
        $bios[] = $clean;
    }
}

if (empty($bios)) {
    api_json(['ok' => false, 'error' => 'AI produced no usable bios'], 502);
}

api_json([
    'ok'    => true,
    'bios'  => $bios,
    'model' => $model,
]);
