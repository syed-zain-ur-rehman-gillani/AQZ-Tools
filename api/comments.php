<?php
/**
 * Public comments API.
 *
 *   GET  ?post=<slug>                       → list approved comments
 *   POST action=create  + post,text,author,author_id → submit new comment
 *   POST action=like    + post,id,author_id → toggle like
 *   POST action=delete  + post,id,author_id → delete (only if author matches)
 *
 * No auth — callers identify themselves with a client-generated `author_id`
 * (kept in localStorage). Comments persist on the server in
 * /database/comments.json.
 *
 * Spam protection (light, no captcha):
 *   - hidden honeypot field `website` must be empty
 *   - per-IP rate limit: 1 comment per 20 seconds, max 5 per minute
 *   - text capped at 2000 chars, author at 64
 */
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function api_json($data, int $status = 200): void {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

/* ════════════════════════════════════════
   GET → list approved comments for a post
   ════════════════════════════════════════ */
if ($method === 'GET') {
    $post_slug = trim((string) ($_GET['post'] ?? ''));
    if ($post_slug === '' || !post_get($post_slug)) {
        api_json(['ok' => false, 'error' => 'Unknown post'], 404);
    }
    $items = comments_for_post($post_slug, 'approved');
    // Strip server-only fields before returning
    $public = array_map(function ($c) {
        unset($c['ip']);
        return $c;
    }, $items);
    api_json([
        'ok'    => true,
        'count' => count($public),
        'items' => $public,
    ]);
}

/* ════════════════════════════════════════
   POST → action dispatcher
   ════════════════════════════════════════ */
if ($method !== 'POST') api_json(['ok' => false, 'error' => 'Method not allowed'], 405);

// Accept JSON body or x-www-form-urlencoded
$body = $_POST;
if (empty($body) && ($raw = file_get_contents('php://input'))) {
    $decoded = json_decode($raw, true);
    if (is_array($decoded)) $body = $decoded;
}

$action    = trim((string) ($body['action']    ?? ''));
$post_slug = trim((string) ($body['post']      ?? ''));
$author_id = trim((string) ($body['author_id'] ?? ''));

if ($post_slug === '' || !post_get($post_slug)) {
    api_json(['ok' => false, 'error' => 'Unknown post'], 404);
}
if ($author_id === '' || strlen($author_id) > 80) {
    api_json(['ok' => false, 'error' => 'Missing user id'], 400);
}

/* ── action=create ────────────────────────────────────────── */
if ($action === 'create') {
    // Honeypot — bots fill in "website"; humans don't see it
    if (!empty($body['website'])) {
        api_json(['ok' => true, 'spam' => true]); // pretend success, drop the comment
    }

    $text   = trim((string) ($body['text']   ?? ''));
    $author = trim((string) ($body['author'] ?? ''));
    if ($text === '' || $author === '') {
        api_json(['ok' => false, 'error' => 'Name and comment are required.'], 400);
    }

    // Per-IP rate limit
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    if (!comments_check_rate_limit($ip)) {
        api_json(['ok' => false, 'error' => 'Slow down — wait a few seconds before posting again.'], 429);
    }

    $saved = comment_create([
        'post_slug' => $post_slug,
        'parent_id' => $body['parent_id'] ?? null,
        'author'    => $author,
        'author_id' => $author_id,
        'text'      => $text,
    ]);
    if (!$saved) api_json(['ok' => false, 'error' => 'Could not save comment.'], 500);

    unset($saved['ip']);
    api_json(['ok' => true, 'comment' => $saved]);
}

/* ── action=like ──────────────────────────────────────────── */
if ($action === 'like') {
    $cid = trim((string) ($body['id'] ?? ''));
    $rec = comment_toggle_like($post_slug, $cid, $author_id);
    if (!$rec) api_json(['ok' => false, 'error' => 'Comment not found'], 404);
    unset($rec['ip']);
    api_json(['ok' => true, 'comment' => $rec]);
}

/* ── action=delete (own comment only) ─────────────────────── */
if ($action === 'delete') {
    $cid = trim((string) ($body['id'] ?? ''));
    $found = comment_find($cid);
    if (!$found) api_json(['ok' => false, 'error' => 'Comment not found'], 404);
    if (($found['comment']['author_id'] ?? null) !== $author_id) {
        api_json(['ok' => false, 'error' => 'Not your comment'], 403);
    }
    if (!comment_delete($post_slug, $cid)) {
        api_json(['ok' => false, 'error' => 'Failed to delete'], 500);
    }
    api_json(['ok' => true]);
}

api_json(['ok' => false, 'error' => 'Unknown action'], 400);


/**
 * Tiny per-IP rate limit using a small JSON file. Allows 1 comment per
 * 20 seconds and at most 5 in any rolling 60-second window.
 */
function comments_check_rate_limit($ip) {
    $file = __DIR__ . '/../database/comments-rate.json';
    $now  = time();
    $data = [];
    if (is_file($file)) {
        $raw = file_get_contents($file);
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) $data = $decoded;
    }
    // Prune anything older than 60s
    $list = $data[$ip] ?? [];
    $list = array_values(array_filter($list, fn($t) => ($now - $t) < 60));

    if (!empty($list) && ($now - $list[count($list) - 1]) < 20) return false;
    if (count($list) >= 5) return false;

    $list[] = $now;
    $data[$ip] = $list;

    // Garbage-collect: drop any IPs whose newest entry is older than 5 min
    foreach ($data as $k => $v) {
        if (empty($v) || ($now - end($v)) > 300) unset($data[$k]);
    }

    @file_put_contents($file, json_encode($data), LOCK_EX);
    return true;
}
