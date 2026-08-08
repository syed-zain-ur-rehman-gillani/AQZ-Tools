<?php
/**
 * Contact form submission endpoint
 * POST: { name, email, subject, message, consent }
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../includes/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$name    = trim((string) ($_POST['name'] ?? ''));
$email   = trim((string) ($_POST['email'] ?? ''));
$subject = trim((string) ($_POST['subject'] ?? 'General question'));
$message = trim((string) ($_POST['message'] ?? ''));
$consent = (bool) ($_POST['consent'] ?? false);

// Validate
if (strlen($name) < 2) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Name required']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Valid email required']);
    exit;
}

if (strlen($message) < 10) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Message too short']);
    exit;
}

if (!$consent) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Must accept privacy policy']);
    exit;
}

try {
    $pdo = db();

    $pdo->prepare('INSERT INTO contact_messages (name, email, subject, message, status) VALUES (?, ?, ?, ?, ?)')
        ->execute([$name, $email, $subject, $message, 'new']);

    echo json_encode(['success' => true, 'message' => 'Message received']);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database error']);
}
