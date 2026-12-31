
<?php
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJsonResponse([
        'success' => false,
        'message' => 'Invalid request method.'
    ]);
}

$input = json_decode(file_get_contents('php://input'), true);

$token = $input['token'] ?? '';
$password = $input['password'] ?? '';

if (strlen($password) < 8) {
    sendJsonResponse([
        'success' => false,
        'message' => 'Password must contain at least 8 characters.'
    ]);
}

if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
    sendJsonResponse([
        'success' => false,
        'message' => 'Invalid or expired reset link.'
    ]);
}

try {
    $pdo->beginTransaction();

    $tokenHash = hash('sha256', $token);

    $stmt = $pdo->prepare("
        SELECT id, user_id
        FROM password_resets
        WHERE token_hash = ?
        AND expires_at > NOW()
        AND used_at IS NULL
        FOR UPDATE
    ");

    $stmt->execute([$tokenHash]);
    $reset = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$reset) {
        $pdo->rollBack();

        sendJsonResponse([
            'success' => false,
            'message' => 'Invalid or expired reset link.'
        ]);
    }

    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("
        UPDATE users
        SET password = ?
        WHERE id = ?
    ");

    $stmt->execute([$hashedPassword, $reset['user_id']]);

    $stmt = $pdo->prepare("
        UPDATE password_resets
        SET used_at = NOW()
        WHERE id = ?
    ");

    $stmt->execute([$reset['id']]);

    $pdo->commit();

    sendJsonResponse([
        'success' => true,
        'message' => 'Password updated successfully!'
    ]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    sendJsonResponse([
        'success' => false,
        'message' => 'Unable to reset password. Please try again.'
    ]);
}

