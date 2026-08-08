<?php
/**
 * Newsletter subscription endpoint
 * POST: { email: string }
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../includes/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$email = trim((string) ($_POST['email'] ?? ''));

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid email']);
    exit;
}

try {
    $pdo = db();

    // Check if already subscribed
    $stmt = $pdo->prepare('SELECT id, status FROM newsletter_subscribers WHERE email = ?');
    $stmt->execute([$email]);
    $existing = $stmt->fetch();

    if ($existing) {
        if ($existing['status'] === 'subscribed') {
            echo json_encode(['success' => false, 'error' => 'Already subscribed']);
            exit;
        } else {
            // Re-subscribe
            $pdo->prepare('UPDATE newsletter_subscribers SET status = ?, unsubscribed_at = NULL WHERE email = ?')
                ->execute(['subscribed', $email]);
        }
    } else {
        // New subscription
        $pdo->prepare('INSERT INTO newsletter_subscribers (email, status) VALUES (?, ?)')
            ->execute([$email, 'subscribed']);
    }

    echo json_encode(['success' => true, 'message' => 'Subscribed successfully']);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database error']);
}
