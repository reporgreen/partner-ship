<?php
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJsonResponse([
        'success' => false,
        'message' => 'Invalid request method'
    ]);
}

$input = json_decode(file_get_contents('php://input'), true);
$email = trim($input['email'] ?? '');

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    sendJsonResponse([
        'success' => false,
        'message' => 'Please enter a valid email address.'
    ]);
}

$stmt = $pdo->prepare(
    "SELECT id FROM users WHERE email = ? AND status = 1 AND role IN ('reseller', 'user')"
);
$stmt->execute([$email]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    sendJsonResponse([
        'success' => true,
        'message' => 'If the account exists, a reset link has been generated.'
    ]);
}

$token = bin2hex(random_bytes(32));
$tokenHash = hash('sha256', $token);
$expiry = date('Y-m-d H:i:s', time() + 1800);

$stmt = $pdo->prepare(
    "INSERT INTO password_resets (user_id, token_hash, expires_at)
     VALUES (?, ?, ?)"
);
$stmt->execute([$user['id'], $tokenHash, $expiry]);

$resetLink = "http://localhost/Partnership-TCE_RGREEN_CSE_WEB_2025_29/reset_password.php?token=" . $token;

sendJsonResponse([
    'success' => true,
    'message' => 'Reset link generated successfully.',
    'reset_link' => $resetLink
]);