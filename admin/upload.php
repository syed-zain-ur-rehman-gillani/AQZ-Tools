<?php
/**
 * Admin image upload endpoint.
 *
 * Expects multipart/form-data POST with a `file` field. Validates that the
 * file is a real image, generates a safe slug-based filename, stores it
 * under /uploads/posts/, and returns JSON:
 *
 *   { ok: true, url: "/aqz-tools/uploads/posts/abc.jpg", path: "/uploads/posts/abc.jpg" }
 *
 * On failure: { ok: false, error: "..." }
 */
require_once __DIR__ . '/includes/auth.php';
admin_require_login(); // enforce login before any output/mutation (security)

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false, 'error' => 'POST only']);
    exit;
}

if (!csrf_check($_POST['_csrf'] ?? '')) {
    echo json_encode(['ok' => false, 'error' => 'Session expired. Refresh and try again.']);
    exit;
}

if (empty($_FILES['file'])) {
    echo json_encode(['ok' => false, 'error' => 'No file received.']);
    exit;
}

$file = $_FILES['file'];
if ($file['error'] !== UPLOAD_ERR_OK) {
    $msg = match ($file['error']) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'File too large.',
        UPLOAD_ERR_PARTIAL                        => 'Upload was interrupted.',
        UPLOAD_ERR_NO_FILE                        => 'No file was uploaded.',
        default                                   => 'Upload failed (' . $file['error'] . ').',
    };
    echo json_encode(['ok' => false, 'error' => $msg]);
    exit;
}

// Hard cap (5 MB)
if ($file['size'] > 5 * 1024 * 1024) {
    echo json_encode(['ok' => false, 'error' => 'Image must be under 5 MB.']);
    exit;
}

// Verify by MIME, not by extension
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime  = $finfo->file($file['tmp_name']);
$allowed = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
    'image/gif'  => 'gif',
];
if (!isset($allowed[$mime])) {
    echo json_encode(['ok' => false, 'error' => 'Only JPG, PNG, WEBP and GIF images are allowed.']);
    exit;
}
$ext = $allowed[$mime];

// Build a safe filename: <slug>-<random>.<ext>
$base = pathinfo($file['name'], PATHINFO_FILENAME);
$base = slugify($base);
if ($base === '' || $base === 'untitled') $base = 'image';
$base = substr($base, 0, 60);  // keep it short
$rand = bin2hex(random_bytes(4));
$filename = "{$base}-{$rand}.{$ext}";

$target_dir = __DIR__ . '/../uploads/posts';
if (!is_dir($target_dir)) {
    if (!@mkdir($target_dir, 0775, true)) {
        echo json_encode(['ok' => false, 'error' => 'Could not create upload directory.']);
        exit;
    }
}

$target_fs = $target_dir . '/' . $filename;
if (!move_uploaded_file($file['tmp_name'], $target_fs)) {
    echo json_encode(['ok' => false, 'error' => 'Failed to save uploaded file.']);
    exit;
}

// Public path (without BASE_PATH prefix — the front-end uses url() to add it,
// or post_image() resolves it). We store the relative path so the same JSON
// works whether the site is at root or in a subdirectory.
$rel_path = '/uploads/posts/' . $filename;

echo json_encode([
    'ok'   => true,
    'path' => $rel_path,
    'url'  => url($rel_path),  // ready to use as <img src="">
]);
exit;
